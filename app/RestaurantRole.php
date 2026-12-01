<?php

namespace App;

enum RestaurantRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Manager = 'manager';
    case Staff = 'staff';
    case Cashier = 'cashier';
    case Kitchen = 'kitchen';
    case Waiter = 'waiter';

    /**
     * Libellé affiché dans l'interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Propriétaire',
            self::Admin => 'Administrateur',
            self::Manager => 'Gérant',
            self::Cashier => 'Caissier',
            self::Kitchen => 'Cuisine',
            self::Waiter, self::Staff => 'Salle',
        };
    }

    /**
     * Droits attribués par défaut quand aucun droit n'est précisé à la création.
     *
     * @return list<string>
     */
    public function defaultPermissions(): array
    {
        $operations = [
            RestaurantPermission::RestaurantView->value,
            RestaurantPermission::OrdersView->value,
            RestaurantPermission::OrdersManage->value,
        ];

        return match ($this) {
            self::Owner, self::Admin => array_map(fn (RestaurantPermission $permission) => $permission->value, RestaurantPermission::cases()),
            self::Manager => [
                RestaurantPermission::RestaurantView->value,
                RestaurantPermission::MembersView->value,
                RestaurantPermission::MenuManage->value,
                RestaurantPermission::TablesManage->value,
                RestaurantPermission::QrCodesManage->value,
                RestaurantPermission::OrdersView->value,
                RestaurantPermission::OrdersManage->value,
                RestaurantPermission::PaymentsManage->value,
                RestaurantPermission::ReportsView->value,
            ],
            self::Cashier => [...$operations, RestaurantPermission::PaymentsManage->value],
            self::Kitchen, self::Waiter, self::Staff => $operations,
        };
    }

    /**
     * Page d'arrivée après connexion.
     */
    public function homeUrl(string $restaurantSlug): string
    {
        return match ($this) {
            self::Cashier => "/?view=pos&restaurant={$restaurantSlug}",
            self::Kitchen => "/?view=kds&restaurant={$restaurantSlug}",
            self::Waiter, self::Staff => "/?view=restaurant&section=orders&restaurant={$restaurantSlug}",
            default => "/?view=restaurant&restaurant={$restaurantSlug}",
        };
    }

    /**
     * Message de bienvenue affiché après connexion.
     */
    public function welcomeMessage(string $userName): string
    {
        return match ($this) {
            self::Cashier => "Session caisse ouverte pour {$userName}",
            self::Kitchen => "Session écran cuisine ouverte pour {$userName}",
            self::Waiter, self::Staff => "Session service salle ouverte pour {$userName}",
            default => "Bienvenue sur votre espace de gestion, {$userName}",
        };
    }
}
