<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Les taux de TVA enregistrés en fraction (ex. 0.18) sont convertis en pourcentage (18),
     * l'unité attendue par le calcul des commandes et par le formulaire de paramètres.
     */
    public function up(): void
    {
        DB::table('restaurants')
            ->whereNotNull('settings')
            ->orderBy('id')
            ->each(function (object $restaurant): void {
                $settings = json_decode((string) $restaurant->settings, true);

                if (! is_array($settings) || ! isset($settings['tax_rate'])) {
                    return;
                }

                $taxRate = (float) $settings['tax_rate'];

                if ($taxRate <= 0 || $taxRate >= 1) {
                    return;
                }

                $settings['tax_rate'] = round($taxRate * 100, 2);

                DB::table('restaurants')
                    ->where('id', $restaurant->id)
                    ->update(['settings' => json_encode($settings)]);
            });
    }

    public function down(): void
    {
        // Conversion de données non réversible de manière fiable.
    }
};
