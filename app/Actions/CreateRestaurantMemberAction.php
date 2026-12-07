<?php

namespace App\Actions;

use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\User;
use App\RestaurantRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateRestaurantMemberAction
{
    /** @param array{name: string, email: string, role: string, permissions?: array<string>|null} $data */
    public function handle(Restaurant $restaurant, array $data): RestaurantMembership
    {
        return DB::transaction(function () use ($restaurant, $data): RestaurantMembership {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'password' => Str::password(32)]
            );

            if (! $user->is_active) {
                $user->forceFill(['is_active' => true])->save();
            }

            $role = RestaurantRole::from($data['role']);

            // Un ancien membre retiré de l'équipe puis réinvité retrouve sa fiche, avec son nouveau rôle.
            $membership = $restaurant->memberships()->firstOrNew(['user_id' => $user->id]);
            $membership->fill([
                'role' => $role,
                // Sans droits précisés, le membre reçoit ceux de son rôle (ex. Cuisine : voir et traiter les commandes).
                'permissions' => ($data['permissions'] ?? []) ?: $role->defaultPermissions(),
                'is_active' => true,
            ])->save();

            return $membership->load('user');
        });
    }
}
