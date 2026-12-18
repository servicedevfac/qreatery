<?php

namespace App\Providers;

use App\Models\User;
use App\Services\RestaurantBrandColor;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        DB::prohibitDestructiveCommands($this->app->isProduction());

        ResetPassword::toMailUsing(function (User $user, string $token): MailMessage {
            $memberships = $user->is_platform_admin ? collect() : $user->restaurantMemberships()->where('is_active', true)->with('restaurant')->limit(2)->get();
            $restaurant = $memberships->count() === 1 ? $memberships->first()->restaurant : null;
            $name = $restaurant?->name ?? 'Qreatery';
            $expires = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            return (new MailMessage)->subject("Réinitialisez votre mot de passe — {$name}")
                ->view(['html' => 'auth.password-reset-email', 'text' => 'auth.password-reset-email-text'], [
                    'brandName' => $name,
                    'brandColor' => app(RestaurantBrandColor::class)->colorFor($restaurant) ?? RestaurantBrandColor::DefaultColor,
                    'logoUrl' => $restaurant?->logo_path ? url(Storage::disk('public')->url($restaurant->logo_path)) : null,
                    'expiresMinutes' => $expires,
                ])
                ->greeting("Bonjour {$user->name},")
                ->line("Nous avons reçu une demande de réinitialisation du mot de passe de votre compte {$name} sur Qreatery.")
                ->action('Choisir mon nouveau mot de passe', route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]))
                ->line("Ce lien est valable {$expires} minutes et ne peut être utilisé qu’une seule fois.")
                ->line('Si vous n’avez pas demandé ce changement, ignorez cet e-mail : votre mot de passe actuel reste inchangé.')
                ->salutation("L’équipe {$name} · Qreatery");
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $email = Str::transliterate(Str::lower((string) $request->input('email')));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('registration', fn (Request $request): Limit => Limit::perMinute(3)->by($request->ip()));

        RateLimiter::for('password-recovery', function (Request $request): Limit {
            $email = Str::transliterate(Str::lower((string) $request->input('email')));

            return Limit::perMinute(3)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('verification', fn (Request $request): Limit => Limit::perMinute(3)
            ->by(($request->user()?->getAuthIdentifier() ?? 'guest').'|'.$request->ip()));
    }
}
