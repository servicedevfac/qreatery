<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database idempotently for development, testing, and full workflow validation.
     */
    public function run(): void
    {
        if (app()->isProduction() && ! config('qreatery.seed_demo')) {
            $this->command?->warn('Production : aucune donnée de démonstration insérée. Pour les ajouter volontairement, mettez QREATERY_SEED_DEMO=true.');

            return;
        }

        $this->call([
            UserSeeder::class,
            PlanSeeder::class,
            RestaurantSeeder::class,
            RestaurantMembershipSeeder::class,
            SubscriptionSeeder::class,
            CategorySeeder::class,
            OptionGroupSeeder::class,
            ProductSeeder::class,
            RestaurantTableSeeder::class,
            QrCodeSeeder::class,
            OrderSeeder::class,
            PaymentSeeder::class,
            AssistanceRequestSeeder::class,
            AuditLogSeeder::class,
        ]);
    }
}
