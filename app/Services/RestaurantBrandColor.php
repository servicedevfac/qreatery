<?php

namespace App\Services;

use App\Models\Order;
use App\Models\QrCode;
use App\Models\Restaurant;
use Illuminate\Http\Request;

/**
 * Couleur principale choisie par chaque établissement pour ses pages
 * (menu client, suivi de commande, espace gérant, caisse, écran cuisine).
 */
class RestaurantBrandColor
{
    public const DefaultColor = '#F97316';

    /**
     * Couleur minimale de contraste avec le texte blanc posé sur les boutons.
     * L'orange d'origine est à environ 2,8 : on refuse seulement les couleurs trop claires (jaune, pastel…).
     */
    public const MinimumContrastWithWhite = 2.5;

    /**
     * Couleurs proposées en un clic dans les paramètres.
     *
     * @var array<string, string>
     */
    public const Presets = [
        '#F97316' => 'Orange',
        '#DC2626' => 'Rouge',
        '#DB2777' => 'Framboise',
        '#7C3AED' => 'Violet',
        '#4F46E5' => 'Indigo',
        '#2563EB' => 'Bleu',
        '#0D9488' => 'Turquoise',
        '#16A34A' => 'Vert',
        '#92400E' => 'Chocolat',
        '#334155' => 'Ardoise',
    ];

    /**
     * Couleur de l'établissement, ou null s'il garde l'orange d'origine.
     */
    public function colorFor(?Restaurant $restaurant): ?string
    {
        $color = $restaurant?->settings['brand_color'] ?? null;

        if (! is_string($color) || ! $this->isValidHex($color) || strtoupper($color) === self::DefaultColor) {
            return null;
        }

        return strtoupper($color);
    }

    /**
     * Variables CSS qui remplacent l'orange du thème par la couleur de l'établissement.
     */
    public function cssFor(?Restaurant $restaurant): ?string
    {
        $color = $this->colorFor($restaurant);

        if ($color === null) {
            return null;
        }

        $dark = "color-mix(in srgb, {$color} 78%, black)";
        $light = "color-mix(in srgb, {$color} 9%, white)";

        return ':root{'
            ."--color-brand-orange:{$color};--color-brand-orange-dark:{$dark};--color-brand-light:{$light};"
            ."--color-primary:{$color};--color-primary-hover:{$dark};--color-primary-500:{$color};--color-primary-600:{$dark};--color-primary-700:{$dark};--color-primary-50:{$light};"
            ."--brand-orange:{$color};--brand-orange-dark:{$dark};--brand-light:{$light};"
            .'}';
    }

    /**
     * Établissement affiché par la page en cours : par son adresse, son QR code ou un suivi de commande.
     */
    public function restaurantFromRequest(Request $request): ?Restaurant
    {
        if ($request->filled('restaurant')) {
            return Restaurant::query()->where('slug', (string) $request->query('restaurant'))->first();
        }

        if ($request->filled('qr')) {
            return QrCode::query()->where('token', (string) $request->query('qr'))->first()?->restaurant;
        }

        if ($request->filled('tracking')) {
            return Order::query()->where('tracking_token', (string) $request->query('tracking'))->first()?->restaurant;
        }

        return null;
    }

    public function isValidHex(string $color): bool
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1;
    }

    /**
     * Rapport de contraste WCAG entre la couleur et du texte blanc.
     */
    public function contrastWithWhite(string $color): float
    {
        $channels = array_map(function (string $pair): float {
            $value = hexdec($pair) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($color, '#'), 2));

        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

        return 1.05 / ($luminance + 0.05);
    }

    public function isReadableWithWhiteText(string $color): bool
    {
        return $this->isValidHex($color) && $this->contrastWithWhite($color) >= self::MinimumContrastWithWhite;
    }
}
