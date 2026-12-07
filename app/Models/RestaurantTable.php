<?php

namespace App\Models;

use Database\Factories\RestaurantTableFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['restaurant_id', 'label', 'capacity', 'is_active', 'is_occupied', 'archived_at'])]
class RestaurantTable extends Model
{
    /** @use HasFactory<RestaurantTableFactory> */
    use HasFactory;

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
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

    /**
     * Nom affiché : « 4 » devient « Table 4 » ; « Table 1 » ou « Terrasse 1 » restent tels quels.
     */
    public static function displayName(?string $label): string
    {
        $label = trim((string) $label);

        return preg_match('/^\d+$/', $label) === 1 ? 'Table '.$label : $label;
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_occupied' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }
}
