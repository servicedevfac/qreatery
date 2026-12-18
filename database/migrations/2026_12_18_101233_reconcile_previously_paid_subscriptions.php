<?php

use App\Actions\ReconcilePaidSubscriptionsAction;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        app(ReconcilePaidSubscriptionsAction::class)->handle();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Un retour de code ne doit pas annuler des règlements ni révoquer les accès rétablis.
    }
};
