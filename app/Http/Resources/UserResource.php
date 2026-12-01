<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at,
            'is_active' => $this->is_active,
            'is_platform_admin' => (bool) $this->is_platform_admin,
            'redirect_url' => (function () {
                if ($this->is_platform_admin) {
                    return '/?view=admin';
                }
                $membership = $this->restaurantMemberships()->where('is_active', true)->with('restaurant')->first();
                if ($membership) {
                    return $membership->role->homeUrl($membership->restaurant?->slug ?? 'restaurant-repos');
                }

                return '/?restaurant=restaurant-repos';
            })(),
            'last_login_at' => $this->last_login_at,
            'created_at' => $this->created_at,
        ];
    }
}
