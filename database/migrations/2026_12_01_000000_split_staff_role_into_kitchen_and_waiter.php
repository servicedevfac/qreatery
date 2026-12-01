<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Les membres « staff » deviennent « kitchen » (cuisine) ou « waiter » (salle).
     * La colonne role est une chaîne : aucun changement de structure n'est nécessaire.
     */
    public function up(): void
    {
        $kitchenUserIds = DB::table('users')
            ->where(function ($query): void {
                $query->whereRaw('LOWER(email) LIKE ?', ['%cook%'])
                    ->orWhereRaw('LOWER(email) LIKE ?', ['%kds%'])
                    ->orWhereRaw('LOWER(email) LIKE ?', ['%cuisine%']);
            })
            ->pluck('id');

        DB::table('restaurant_memberships')
            ->where('role', 'staff')
            ->whereIn('user_id', $kitchenUserIds)
            ->update(['role' => 'kitchen']);

        DB::table('restaurant_memberships')
            ->where('role', 'staff')
            ->update(['role' => 'waiter']);
    }

    public function down(): void
    {
        DB::table('restaurant_memberships')
            ->whereIn('role', ['kitchen', 'waiter'])
            ->update(['role' => 'staff']);
    }
};
