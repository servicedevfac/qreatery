<?php

namespace App\Console\Commands;

use App\Actions\ReconcilePaidSubscriptionsAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('subscriptions:reconcile-payments')]
#[Description('Réactive une seule fois les abonnements déjà réglés sans créer de paiement.')]
class ReconcilePaidSubscriptions extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ReconcilePaidSubscriptionsAction $reconcile): int
    {
        $this->info($reconcile->handle().' abonnement(s) réactivé(s). Aucun paiement ajouté.');

        return self::SUCCESS;
    }
}
