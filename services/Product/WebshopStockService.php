<?php
namespace App\User\Services\Product;

use App\User\Repositories\Product\StockRepository;
use App\User\Repositories\Product\WebshopStockRepository;
use App\User\Repositories\Webshop\SettingsRepository;
use RuntimeException;
use Throwable;

/**
 * Quantité disponible en boutique en ligne.
 *
 * Deux sources, jointes sur l'identifiant produit :
 *   • l'inventaire de la boutique  (/panel/shops/{shop}/inventory)        → stock, réservé, suivi ;
 *   • le catalogue de la boutique  (/panel/shops/{shop}/webshop-products) → ce qui est vendu en ligne, et par quel canal.
 *
 * Le stock est UNIQUE : il n'est pas tenu par canal. Le canal ne filtre donc que
 * la liste des produits offerts — il ne partage pas la quantité. Un produit absent
 * du catalogue en ligne n'apparaît pas ici : cet écran ne sert qu'à ce que le
 * client peut commander.
 */
class WebshopStockService
{
    private const CHANNELS = ['collect' => 'click_and_collect', 'delivery' => 'office_delivery'];

    public function __construct(
        private StockRepository $stock,
        private SettingsRepository $catalogue,
        private WebshopStockRepository $thresholds,
    ) {}

    public function overview(int $shop): array
    {
        if ($shop <= 0) throw new RuntimeException('Shop required', 403);
        $inventory = $this->stock->all($shop);

        // Le catalogue en ligne peut ne pas être servi (TF Buddy ne propose pas
        // encore ces réglages) : on montre alors tout l'inventaire plutôt que rien,
        // et la bascule de canal disparaît — elle n'aurait rien à filtrer.
        $catalogue = null;
        try {
            $catalogue = $this->catalogue->products($shop)['products'] ?? null;
        } catch (Throwable) {
            $catalogue = null;
        }

        $online = [];
        foreach (is_array($catalogue) ? $catalogue : [] as $row) {
            $id = (int) ($row['id_product'] ?? $row['id'] ?? 0);
            if ($id <= 0) continue;
            $own = is_array($row['shop'] ?? null) ? $row['shop'] : [];
            $network = is_array($row['network'] ?? null) ? $row['network'] : [];
            // Mandatory products can also be taken offline after confirmation in the shop settings.
            if (!$this->yes($network['webshop_active'] ?? true) || !$this->yes($own['webshop_active'] ?? true)) continue;
            $channels = [];
            foreach (self::CHANNELS as $channel => $key) {
                $channels[$channel] = $this->yes($network[$key] ?? true)
                    && $this->yes($own[$key] ?? true);
            }
            if (!in_array(true, $channels, true)) continue;
            $online[$id] = [
                'channels' => $channels,
                'category' => (string) ($row['category']['name'] ?? $row['category'] ?? ''),
            ];
        }

        $rows = [];
        foreach (is_array($inventory) ? $inventory : [] as $product) {
            $id = (int) ($product['id_product'] ?? $product['id'] ?? 0);
            if ($id <= 0) continue;
            $offer = $online[$id] ?? null;
            if ($catalogue !== null && $offer === null) continue;

            $tracked = !empty($product['inventory_initialized_at']);
            $stock = (float) ($product['in_stock'] ?? 0);
            $reserved = (float) ($product['reserved_quantity'] ?? 0);
            $available = $tracked ? max(0.0, $stock - $reserved) : null;
            $threshold = $this->threshold($product);

            $rows[] = [
                'id' => $id,
                'name' => (string) ($product['name'] ?? ''),
                'category' => $offer['category'] ?? '',
                'channels' => $offer['channels'] ?? array_fill_keys(array_keys(self::CHANNELS), true),
                'tracked' => $tracked,
                'available' => $available,
                'availableText' => $available === null ? '' : $this->number($available),
                'reserved' => $reserved,
                'reservedText' => $this->number($reserved),
                'threshold' => $threshold,
                'state' => $this->state($tracked, $available, $threshold),
                // Les produits au poids et les produits divisibles ne sont pas comptés à la pièce :
                // l'éditeur de stock les refuse déjà, on ne propose donc pas la saisie ici.
                'editable' => (int) ($product['is_piece_based'] ?? 1) === 1 && (int) ($product['is_divisible'] ?? 0) !== 1,
                // Rejoués tels quels au moment d'écrire : le serveur refuse une écriture
                // fondée sur un état périmé plutôt que d'écraser le comptage d'un collègue.
                'expected_in_stock' => $this->number($stock),
                'expected_initialized_at' => is_string($product['inventory_initialized_at'] ?? null) ? $product['inventory_initialized_at'] : null,
                'expected_movement_id' => preg_match('/^(0|[1-9][0-9]{0,18})$/D', (string) ($product['last_movement_id'] ?? '')) ? (string) $product['last_movement_id'] : '0',
            ];
        }

        usort($rows, static fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

        return [
            'rows' => $rows,
            'counts' => $this->counts($rows),
            'channels' => $online !== [],
            'thresholds' => $this->thresholdsServed($inventory),
        ];
    }

    /** Le disponible saisi est absolu : le serveur reçoit le stock physique, réservations comprises. */
    public function quantityPayload(array $data): array
    {
        foreach (['available', 'reserved'] as $field) {
            if (!is_scalar($data[$field] ?? null) || !preg_match('/^\d{1,8}(?:\.\d{1,4})?$/D', (string) $data[$field])) {
                throw new RuntimeException('Invalid quantity', 422);
            }
        }
        $total = (float) $data['available'] + (float) $data['reserved'];
        return [
            'in_stock' => rtrim(rtrim(number_format($total, 4, '.', ''), '0'), '.') ?: '0',
            'expected_in_stock' => (string) ($data['expected_in_stock'] ?? ''),
            'expected_initialized_at' => $data['expected_initialized_at'] ?? null,
            'expected_movement_id' => (string) ($data['expected_movement_id'] ?? '0'),
            'idempotency_key' => (string) ($data['idempotency_key'] ?? ''),
        ];
    }

    /** Champ vide = retour au seuil global, comme côté webshop. */
    public function saveThreshold(int $shop, int $product, array $data): array
    {
        if ($shop <= 0) throw new RuntimeException('Shop required', 403);
        if ($product <= 0) throw new RuntimeException('Invalid product', 422);
        $raw = $data['min'] ?? null;
        if ($raw === '' || $raw === null) return $this->thresholds->saveThreshold($shop, $product, null);
        if (!is_scalar($raw) || !preg_match('/^\d{1,6}$/D', (string) $raw)) throw new RuntimeException('Invalid threshold', 422);
        return $this->thresholds->saveThreshold($shop, $product, (int) $raw);
    }

    /** Comptes de départ : le script les recalcule à chaque saisie et à chaque changement de canal. */
    private function counts(array $rows): array
    {
        $counts = ['live' => 0, 'low' => 0, 'out' => 0, 'untracked' => 0];
        $reserved = 0.0;
        foreach ($rows as $row) {
            $counts[$row['state']]++;
            $reserved += (float) $row['reserved'];
        }
        $counts['reserved'] = $this->number($reserved);
        return $counts;
    }

    /** Quantités en produits entiers : pas de zéros inutiles, jamais de séparateur de milliers. */
    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.') ?: '0';
    }

    private function threshold(array $product): ?int
    {
        foreach (['min_threshold', 'alert_threshold', 'threshold'] as $key) {
            $value = $product[$key] ?? null;
            if (is_numeric($value)) return (int) $value;
        }
        return null;
    }

    /** Le seuil ne s'édite que si l'inventaire porte déjà le champ : rien n'est supposé. */
    private function thresholdsServed(mixed $inventory): bool
    {
        foreach (is_array($inventory) ? $inventory : [] as $product) {
            if (!is_array($product)) continue;
            foreach (['min_threshold', 'alert_threshold', 'threshold'] as $key) {
                if (array_key_exists($key, $product)) return true;
            }
        }
        return false;
    }

    private function state(bool $tracked, ?float $available, ?int $threshold): string
    {
        if (!$tracked || $available === null) return 'untracked';
        if ($available <= 0) return 'out';
        return $threshold !== null && $available <= $threshold ? 'low' : 'live';
    }

    private function yes(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1';
    }
}
