<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RestaurantInvitationLinks
{
    public function create(User $user, Restaurant $restaurant): string
    {
        $token = 'invite_'.Str::random(64);
        DB::table('restaurant_invitation_links')->insert([
            'token_hash' => hash('sha256', $token),
            'user_id' => $user->id,
            'restaurant_id' => $restaurant->id,
            'created_at' => now(),
            'expires_at' => now()->addDays(7),
        ]);

        return $token;
    }

    public function resolve(string $token): ?RestaurantMembership
    {
        $invitation = DB::table('restaurant_invitation_links')->where('token_hash', hash('sha256', $token))
            ->where('expires_at', '>', now())->first();

        return $invitation === null ? null : $this->membershipFor($invitation);
    }

    public function accept(string $token, string $email, string $name, string $password): ?RestaurantMembership
    {
        return DB::transaction(function () use ($token, $email, $name, $password): ?RestaurantMembership {
            $candidate = DB::table('restaurant_invitation_links')->where('token_hash', hash('sha256', $token))->first();
            if ($candidate === null) {
                return null;
            }
            User::query()->whereKey($candidate->user_id)->lockForUpdate()->first();

            $invitation = DB::table('restaurant_invitation_links')->where('token_hash', hash('sha256', $token))
                ->where('expires_at', '>', now())->lockForUpdate()->first();
            $membership = $invitation === null ? null : $this->membershipFor($invitation);

            if ($membership === null || mb_strtolower($membership->user->email) !== mb_strtolower($email)) {
                return null;
            }

            $user = $membership->user;
            $user->forceFill([
                'name' => $name,
                'password' => $password,
                'remember_token' => Str::random(60),
                'email_verified_at' => $user->email_verified_at ?? now(),
                'last_login_at' => now(),
            ])->save();
            $this->revoke($user);

            return $membership;
        });
    }

    public function revoke(User $user): void
    {
        DB::table('restaurant_invitation_links')->where('user_id', $user->id)->delete();
    }

    private function membershipFor(object $invitation): ?RestaurantMembership
    {
        return RestaurantMembership::query()->where('restaurant_id', $invitation->restaurant_id)
            ->where('user_id', $invitation->user_id)->where('is_active', true)
            ->whereHas('user', fn ($query) => $query->where('is_active', true)->whereNull('last_login_at'))
            ->with('user', 'restaurant')->first();
    }
}
