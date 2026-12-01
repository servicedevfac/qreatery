<?php

namespace Database\Seeders;

use App\Models\Restaurant;
use App\RestaurantStatus;
use Illuminate\Database\Seeder;

class RestaurantSeeder extends Seeder
{
    /**
     * Restaurant de démonstration. Ne supprime jamais les autres restaurants.
     */
    public function run(): void
    {
        // Crée ou met à jour uniquement le restaurant de démonstration ; les autres restaurants ne sont jamais touchés.
        Restaurant::query()->updateOrCreate(
            ['slug' => 'restaurant-repos'],
            [
                'name' => 'Repos Restaurant',
                'slug' => 'restaurant-repos',
                'description' => 'Restaurant gastronomique et bistronomique équipé de la suite Qreatery (Commande sur table QR, Caisse tactile POS et Écran Cuisine KDS).',
                'address' => 'Rue des Jardins, Cocody Angré 7e Tranche, Abidjan, Côte d\'Ivoire',
                'phone' => '+225 0700000001',
                'email' => 'contact@restaurantrepos.test',
                'currency' => 'XOF',
                'timezone' => 'Africa/Abidjan',
                'status' => RestaurantStatus::Active,
                'settings' => [
                    'tax_rate' => 18,
                    'service_fee_rate' => 0.05,
                    'kds_sound' => true,
                    'auto_accept_orders' => false,
                    'estimated_prep_time_minutes' => 15,
                ],
            ]
        );
    }
}
