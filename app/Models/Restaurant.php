<?php

namespace App\Models;

use App\RestaurantStatus;
use Database\Factories\RestaurantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'description',
    'logo_path',
    'address',
    'phone',
    'email',
    'currency',
    'timezone',
    'status',
    'settings',
])]
class Restaurant extends Model
{
    /** @use HasFactory<RestaurantFactory> */
    use HasFactory;

    protected $attributes = [
        'currency' => 'XOF',
        'timezone' => 'Africa/Abidjan',
        'status' => 'active',
    ];

    /**
     * Libellé monétaire affiché aux utilisateurs (FCFA pour le code ISO XOF).
     */
    public static function currencyLabelFor(?string $currency): string
    {
        $currency = strtoupper((string) ($currency ?: 'XOF'));

        return $currency === 'XOF' ? 'FCFA' : $currency;
    }

    /**
     * Normalise un taux de TVA en pourcentage (0.18 historique devient 18).
     */
    public static function taxRatePercent(mixed $taxRate): float
    {
        $rate = (float) $taxRate;

        return $rate > 0 && $rate < 1 ? round($rate * 100, 2) : $rate;
    }

    /**
     * Libellé monétaire de l'établissement, prêt pour l'affichage.
     */
    protected function currencyLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::currencyLabelFor($this->currency));
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(RestaurantMembership::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'restaurant_memberships')
            ->withPivot(['role', 'permissions', 'is_active'])
            ->withTimestamps();
    }

    public function openingHours(): HasMany
    {
        return $this->hasMany(RestaurantOpeningHour::class);
    }

    public function closures(): HasMany
    {
        return $this->hasMany(RestaurantClosure::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function optionGroups(): HasMany
    {
        return $this->hasMany(OptionGroup::class);
    }

    public function restaurantTables(): HasMany
    {
        return $this->hasMany(RestaurantTable::class);
    }

    public function qrCodes(): HasMany
    {
        return $this->hasMany(QrCode::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function assistanceRequests(): HasMany
    {
        return $this->hasMany(AssistanceRequest::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'status' => RestaurantStatus::class,
        ];
    }
}
