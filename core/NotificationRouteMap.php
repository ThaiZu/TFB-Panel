<?php

namespace App\User\Core;

/**
 * Mapa symbolicznych nazw nawigacji powiadomień na konkretne ścieżki panelu.
 *
 * Klucz   = wartość zapisana w kolumnie action_url tabeli notification
 * Wartość = rzeczywista ścieżka w tej aplikacji
 *
 * Dzięki temu API/baza nie zna szczegółów routingu żadnej aplikacji frontendowej.
 * Przy budowie aplikacji mobilnej tworzysz analogiczną mapę po swojej stronie.
 */
class NotificationRouteMap
{
    private static array $map = [
        // Dostawcy
        'suppliers_list'            => '/Suppliers',
        'supplier_details'          => '/Suppliers/{id}',

        // Zamówienia
        'orders_list'               => '/Orders',
        'order_details'             => '/Orders/{id}',

        // Katalog
        'catalog_products'          => '/Catalog/Products',
        'catalog_product_details'   => '/Catalog/Products/{id}',

        // Zmiany cennika
        'price_change_batch'        => '/price-change-batches/{id}',
        'price_change_batch_details'=> '/price-change-batches/{id}',

        // Reklamacje
        'complaints_list'           => '/material-complaints',
        'complaint_reviewed'        => '/material-complaints',

        // Inne
        'dashboard'                 => '/Dashboard',
        'settings'                  => '/Settings',

        // Zgloszenia
        'case_requests'             => '/cases/requests',

        // Royalties
        'royalty_invoice_details'   => '/royalties/invoices/{id}',
        'royalties_list'            => '/royalties',
    ];

    /**
     * Zwraca URL dla danej nazwy symbolicznej.
     * Jeśli $id jest podane, podstawia go w miejsce {id}.
     * Jeśli nazwa nie istnieje w mapie, zwraca null.
     */
    public static function resolve(string $name, ?int $id = null): ?string
    {
        if (!isset(self::$map[$name])) {
            return null;
        }

        $url = self::$map[$name];

        if ($id !== null) {
            $url = str_replace('{id}', $id, $url);
        }

        return ROOT . $url;
    }

    public static function getMap(): array
    {
        return self::$map;
    }
}
