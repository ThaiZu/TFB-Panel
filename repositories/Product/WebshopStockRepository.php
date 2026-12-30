<?php
namespace App\User\Repositories\Product;

use App\User\Core\ApiClient;
use RuntimeException;

/**
 * Seuil d'alerte d'un produit, propre à la boutique.
 *
 * Contrat attendu côté TF Buddy — POST /panel/shops/{shop}/inventory/{product}/threshold
 *   corps     : {"min": <entier >= 0>} ou {"min": null} pour revenir au seuil global
 *   réponse   : {"success": true, "data": {"min": <entier|null>, "effective": <entier>}}
 *   404 / 501 : le seuil par produit n'est pas (encore) servi — l'écran bascule la
 *               colonne en lecture seule au lieu d'inventer une valeur.
 *
 * Le même contrat existe déjà côté webshop (`POST /franchisee/stock-threshold`,
 * migration 0054 : `ws_product_shops.min_threshold`, NULL = paramètre global).
 */
class WebshopStockRepository
{
    public function __construct(private ApiClient $api) {}

    public function saveThreshold(int $shop, int $product, ?int $min): array
    {
        $response = $this->api->post('/panel/shops/' . $shop . '/inventory/' . $product . '/threshold', ['min' => $min]);
        $code = (int) ($response['code'] ?? 0);
        if (in_array($code, [404, 501], true)) throw new RuntimeException('threshold_unavailable', 501);
        if (!($response['success'] ?? false)) throw new RuntimeException('Threshold request failed', $code ?: 502);
        $data = $response['data'] ?? [];
        return is_array($data) ? $data : [];
    }
}
