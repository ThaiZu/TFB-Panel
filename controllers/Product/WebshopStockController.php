<?php
declare(strict_types=1);
namespace App\User\Controllers\Product;

use App\User\Controllers\Controller;
use App\User\Core\FranchiseCsrf;
use App\User\Services\Product\StockService;
use App\User\Services\Product\WebshopStockService;
use GlobalRegistry;
use RuntimeException;
use Throwable;

/**
 * Boutique en ligne — quantité disponible.
 *
 * Même inventaire que « Stock des produits », lu du point de vue du client :
 * ce qui reste commandable en ligne, produit par produit. L'écriture passe par
 * le service de stock existant, avec le même verrou optimiste (`expected_*`)
 * et la même clé d'idempotence : deux écrans, un seul contrat.
 */
final class WebshopStockController extends Controller
{
    public function __construct(private WebshopStockService $service, private StockService $stock) {}

    public function index(): void
    {
        $data = ['rows' => [], 'channels' => false, 'thresholds' => false,
                 'error' => false, 'errorKey' => 'failed', 'csrf' => ''];
        try {
            $data['csrf'] = FranchiseCsrf::token();
            $data += $this->service->overview($this->shop());
        } catch (Throwable $e) {
            $code = $this->status($e);
            $data['error'] = true;
            $data['errorKey'] = in_array($code, [401, 403, 404], true) ? 'denied' : 'failed';
            http_response_code($code);
            error_log('WebshopStock: list request failed (HTTP ' . $code . ')');
        }
        $data['assetVersion'] = substr(hash('sha256',
            hash_file('sha256', __DIR__ . '/../../public/assets/js/webshop-stock.js')
            . hash_file('sha256', __DIR__ . '/../../public/assets/css/webshop-stock.css')), 0, 12);
        header('Cache-Control: private, no-store');
        $this->view('webshop-stock/index', $data);
    }

    /** Quantité disponible : le serveur reçoit le stock physique correspondant. */
    public function save(string $id): void
    {
        $this->respond(function () use ($id): array {
            $body = $this->body();
            return $this->stock->save($this->shop(), (int) $id, $this->service->quantityPayload($body));
        });
    }

    /** Seuil d'alerte propre à la boutique. 501 tant que TF Buddy ne sert pas le champ. */
    public function threshold(string $id): void
    {
        $this->respond(function () use ($id): array {
            return $this->service->saveThreshold($this->shop(), (int) $id, $this->body());
        });
    }

    private function body(): array
    {
        $raw = file_get_contents('php://input', false, null, 0, 65537);
        if (!is_string($raw) || strlen($raw) > 65536) throw new RuntimeException('size', 413);
        try { $body = json_decode($raw, true, 32, JSON_THROW_ON_ERROR); }
        catch (\JsonException) { throw new RuntimeException('invalid', 422); }
        if (!is_array($body) || array_is_list($body)) throw new RuntimeException('invalid', 422);
        if (!FranchiseCsrf::validate($body['_csrf'] ?? null)) throw new RuntimeException('csrf', 403);
        return $body;
    }

    private function respond(callable $action): void
    {
        header('Cache-Control: private, no-store');
        header('Content-Type: application/json');
        try { echo json_encode(['success' => true, 'data' => $action()], JSON_THROW_ON_ERROR); }
        catch (Throwable $e) {
            $code = $this->status($e);
            http_response_code($code);
            echo json_encode(['success' => false, 'status' => $code, 'reason' => $this->reason($e, $code)]);
        }
    }

    private function reason(Throwable $e, int $code): string
    {
        if ($e->getMessage() === 'threshold_unavailable') return 'threshold_unavailable';
        return match ($code) {
            401, 403 => 'denied',
            409 => 'conflict',
            422 => 'invalid',
            default => 'failed',
        };
    }

    private function shop(): int
    {
        $user = GlobalRegistry::get('user');
        $shop = is_object($user) && method_exists($user, 'getIdShop') ? (int) $user->getIdShop() : 0;
        if ($shop < 1) throw new RuntimeException('access', 403);
        return $shop;
    }

    private function status(Throwable $e): int
    {
        return in_array($e->getCode(), [401, 403, 404, 409, 413, 422, 501, 503], true) ? (int) $e->getCode() : 502;
    }
}
