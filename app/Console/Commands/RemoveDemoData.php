<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Restaurant;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionStatusHistory;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RemoveDemoData extends Command
{
    protected $signature = 'qreatery:remove-demo-data {--force : Supprimer sans demander de confirmation}';

    protected $description = 'Supprime le restaurant de démonstration et les comptes de démo, sans toucher aux autres données';

    public const DEMO_RESTAURANT_SLUG = 'restaurant-repos';

    /**
     * Anciennes adresses de démo créées par les premières versions des seeders.
     *
     * @var list<string>
     */
    public const LEGACY_DEMO_EMAILS = [
        'admin@qreatery.test',
        'owner@qreatery.test',
        'manager@qreatery.test',
        'cashier@qreatery.test',
        'cook@qreatery.test',
        'waiter@qreatery.test',
        'owner2@qreatery.test',
        'staff2@qreatery.test',
        'owner3@qreatery.test',
        'owner4@qreatery.test',
    ];

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Suppression des données de démonstration interdite en production pour préserver les comptes et les établissements.');

            return self::FAILURE;
        }

        $restaurant = Restaurant::query()->where('slug', self::DEMO_RESTAURANT_SLUG)->first();
        [$usersToDelete, $usersKept] = $this->demoUsers($restaurant);

        if (! $restaurant && $usersToDelete->isEmpty() && $usersKept->isEmpty()) {
            $this->info('Aucune donnée de démonstration trouvée. Rien à supprimer.');

            return self::SUCCESS;
        }

        $this->line('Données de démonstration qui seront supprimées :');
        $this->line($restaurant
            ? "  • Restaurant « {$restaurant->name} » ({$restaurant->slug}) avec ses commandes, paiements, tables, QR codes, carte, équipe, abonnements et journaux"
            : '  • Aucun restaurant de démonstration');
        $usersToDelete->each(fn (User $user) => $this->line("  • Compte {$user->email} ({$user->name})"));

        foreach ($usersKept as $email => $reason) {
            $this->warn("  Conservé : {$email} — {$reason}");
        }

        if (! $this->option('force') && ! $this->confirm('Confirmer la suppression définitive de ces données ?')) {
            $this->info('Annulé. Rien n\'a été supprimé.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($restaurant, $usersToDelete): void {
            if ($restaurant) {
                $subscriptionIds = Subscription::query()->where('restaurant_id', $restaurant->id)->pluck('id');
                SubscriptionPayment::query()->whereIn('subscription_id', $subscriptionIds)->delete();
                SubscriptionStatusHistory::query()->whereIn('subscription_id', $subscriptionIds)->delete();
                Subscription::query()->whereIn('id', $subscriptionIds)->delete();
                AuditLog::query()->where('restaurant_id', $restaurant->id)->delete();
                // Les commandes, paiements, tables, QR codes, carte et membres sont supprimés en cascade.
                $restaurant->delete();
            }

            User::query()->whereIn('id', $usersToDelete->pluck('id'))->each(function (User $user): void {
                $user->tokens()->delete();
                $user->delete();
            });
        });

        $this->info('Données de démonstration supprimées.');

        return self::SUCCESS;
    }

    /**
     * Comptes de démo à supprimer, et ceux conservés avec la raison.
     *
     * @return array{0: Collection<int, User>, 1: array<string, string>}
     */
    private function demoUsers(?Restaurant $demoRestaurant): array
    {
        $candidates = User::query()
            ->where(fn ($query) => $query->where('email', 'like', '%@repos.test')->orWhereIn('email', self::LEGACY_DEMO_EMAILS))
            ->get();

        $realAdminExists = User::query()
            ->where('is_platform_admin', true)
            ->where('is_active', true)
            ->whereNotIn('id', $candidates->pluck('id'))
            ->exists();

        $kept = [];
        $toDelete = $candidates->filter(function (User $user) use ($demoRestaurant, $realAdminExists, &$kept): bool {
            $otherRestaurants = $user->restaurantMemberships()
                ->when($demoRestaurant, fn ($query) => $query->where('restaurant_id', '!=', $demoRestaurant->id))
                ->exists();

            if ($otherRestaurants) {
                $kept[$user->email] = 'rattaché à un autre restaurant';

                return false;
            }

            if ($user->is_platform_admin && ! $realAdminExists) {
                $kept[$user->email] = 'seul compte super admin ; créez-en un autre avec « php artisan platform:admin votre@email »';

                return false;
            }

            return true;
        })->values();

        return [$toDelete, $kept];
    }
}
