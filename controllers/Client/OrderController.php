<?php
namespace App\User\Controllers\Client;

use App\User\Controllers\Controller;
use App\User\Services\ClientOrderService;
use App\User\Services\ClientService;
use App\User\Services\ProductService;
use Symfony\Component\HttpFoundation\Request;
use App\User\Core\FranchiseCsrf;
use App\User\Repositories\Franchise\FranchiseOrderRepository;

class OrderController extends Controller
{


    public function __construct(
        private ClientOrderService $clientOrderService,
        private ProductService $productService,
        private ClientService $clientService,
        private FranchiseOrderRepository $preparationOrders
        )
    {

    }

    public function manage()
    {
        $query = $_GET;
        if (!isset($query['date']) && isset($query['date_from'])) $query['date'] = $query['date_from'];
        unset($query['date_from'], $query['date_to']);
        header('Location: ' . ROOT . '/client-orders' . ($query ? '?' . http_build_query($query) : ''), true, 302);
    }

    public function newOrder()
    {
        $query = ['new' => '1'];
        if (is_string($_GET['date'] ?? null)) $query['date'] = $_GET['date'];
        header('Location: ' . ROOT . '/client-orders?' . http_build_query($query), true, 302);
    }

    public function getById($idOrder)
    {
        $order = $this->clientOrderService->getById($idOrder);
        if (!$order) return $this->json(['ok' => false, 'message' => 'ORDER_NOT_FOUND'], 404);
        if ($this->shopId() <= 0 || (int)$order->getIdShop() !== $this->shopId()) return $this->json(['ok' => false], 403);
        return $this->json(['ok' => true, 'data' => $order]);
    }

    public function getEditorById($idOrder)
    {
        try {
            $order = $this->guardOrder((int)$idOrder);
            return $this->json(['ok' => true, 'data' => $order]);
        } catch (\Throwable $e) { return $this->operationError($e); }
    }

    public function editorOptions()
    {
        try {
            if ($this->shopId() <= 0) throw new \RuntimeException('Access denied', 403);
            $include = $_GET['include'] ?? 'all';
            if (!in_array($include, ['all','clients','products'], true)) throw new \RuntimeException('Invalid options', 422);
            $clients = $include === 'products' ? [] : array_merge($this->clientService->getB2BClients(), $this->clientService->getB2CClients());
            $date = $_GET['date'] ?? date('Y-m-d');
            $parsed = is_string($date) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
            if (!$parsed || $parsed->format('Y-m-d') !== $date) throw new \RuntimeException('Invalid date', 422);
            $products = $include === 'clients' ? [] : $this->productService->getAvailableToSale(['date' => $date, 'include' => ['portions']]);
            return $this->json(['ok' => true, 'data' => [
                'clients' => $this->editorValues($clients, ['id','absolute_name','company_name','name','surname','phone']),
                'products' => $this->editorValues($products, ['id','name','portion_price','tax_val_perc','portions']),
            ]]);
        } catch (\Throwable $e) { return $this->operationError($e); }
    }

    private function editorValues(array $values, array $fields): array
    {
        return array_values(array_map(static fn($value) => array_intersect_key(
            $value instanceof \JsonSerializable ? $value->jsonSerialize() : (array)$value,
            array_flip($fields)
        ), $values));
    }

    private function shopId(): int
    {
        $user = \GlobalRegistry::get('user');
        return is_object($user) ? (int)$user->getIdShop() : 0;
    }

    private function guardOrder(int $id): array
    {
        $shop = $this->shopId();
        if ($shop <= 0) throw new \RuntimeException('Access denied', 403);
        $scoped = $this->preparationOrders->getOrder($shop, $id);
        // Legacy editing does not synchronize webshop reservations, slots or payments.
        if (($scoped['channel'] ?? 'internal') === 'webshop') throw new \RuntimeException('Webshop editing unavailable', 409);
        if (!in_array((int)($scoped['id_order_status'] ?? 0), [1, 5], true)) throw new \RuntimeException('Order is locked', 409);
        $order = $this->clientOrderService->getEditorOrder($id);
        if ((int)($order['id_shop'] ?? 0) !== $shop || (int)($order['id'] ?? 0) !== $id) throw new \RuntimeException('Access denied', 403);
        if (!in_array((int)($order['id_order_status'] ?? 0), [1, 5], true)) throw new \RuntimeException('Order is locked', 409);
        return $order;
    }

    private function checkToken(): void
    {
        if (!FranchiseCsrf::validate($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) throw new \RuntimeException('Invalid form token', 403);
    }

    private function operationError(\Throwable $e)
    {
        $code = in_array($e->getCode(), [403,404,409,422], true) ? $e->getCode() : 502;
        return $this->json(['ok' => false, 'code' => $code], $code);
    }


    public function update($idOrder)
    {
        try {
            $this->checkToken();
            $order = $this->guardOrder((int)$idOrder);
            $data = $this->getJson(Request::createFromGlobals());
            if (!$data || array_diff(array_keys($data), ['pick_up_datetime', 'comment', 'products', 'id_client', 'po_hash'])) throw new \RuntimeException('Invalid fields', 422);
            $data = $this->validateData($data, false);
            if (isset($data['products']) && $order['id_transaction'] !== null) throw new \RuntimeException('Paid order lines are locked', 409);
            $resp = $this->clientOrderService->patch($idOrder, $data);
            return $this->json($resp, $resp['code']);
        } catch (\Throwable $e) { return $this->operationError($e); }
    }

    public function delete($idOrder)
    {
        try {
            $this->checkToken();
            $order = $this->guardOrder((int)$idOrder);
            if ($order['id_transaction'] !== null) throw new \RuntimeException('Paid order cannot be deleted', 409);
            $resp = $this->clientOrderService->delete($idOrder);
            return $this->json($resp, $resp['code']);
        } catch (\Throwable $e) { return $this->operationError($e); }
    }

    public function insertOrder()
    {
        try {
            $this->checkToken();
            if ($this->shopId() <= 0) throw new \RuntimeException('Access denied', 403);
            $data = $this->getJson(Request::createFromGlobals());
            if (array_diff(array_keys($data), ['id_client', 'pick_up_datetime', 'comment', 'po_hash', 'products'])) throw new \RuntimeException('Invalid fields', 422);
            $data = $this->validateData($data, true);
            $resp = $this->clientOrderService->insert($data);
            return $this->json($resp, $resp['code']);
        } catch (\Throwable $e) { return $this->operationError($e); }
    }

    private function validateData(array $data, bool $create): array
    {
        if ($create && (!isset($data['id_client'], $data['pick_up_datetime'], $data['products']))) throw new \RuntimeException('Required fields missing', 422);
        if (array_key_exists('id_client', $data) && filter_var($data['id_client'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) === false) throw new \RuntimeException('Invalid client', 422);
        if (array_key_exists('pick_up_datetime', $data)) {
            $value = $data['pick_up_datetime'];
            $date = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value) : false;
            if (!$date || $date->format('Y-m-d H:i:s') !== $value) throw new \RuntimeException('Invalid pickup date', 422);
        }
        foreach (['comment', 'po_hash'] as $key) {
            if (array_key_exists($key, $data) && !is_string($data[$key]) && $data[$key] !== null) throw new \RuntimeException('Invalid text', 422);
        }
        if (array_key_exists('products', $data)) {
            if (!is_array($data['products']) || !$data['products'] || !array_is_list($data['products'])) throw new \RuntimeException('Missing products', 422);
            foreach ($data['products'] as &$line) {
                if (!is_array($line) || (int)($line['id_product'] ?? 0) <= 0) throw new \RuntimeException('Invalid product', 422);
                foreach (['quantity', 'unit_gross_price'] as $key) {
                    if (!is_numeric($line[$key] ?? null) || !is_finite((float)$line[$key]) || (float)$line[$key] < 0) throw new \RuntimeException('Invalid amount', 422);
                }
                if ((float)$line['quantity'] <= 0) throw new \RuntimeException('Invalid quantity', 422);
                $discount = $line['item_discount_value'] ?? 0;
                $subtotal = (float)$line['quantity'] * (float)$line['unit_gross_price'];
                if (!is_numeric($discount) || !is_finite((float)$discount) || $discount < 0 || $discount > $subtotal) throw new \RuntimeException('Invalid discount', 422);
                $line['total_gross_value_after_discount'] = round($subtotal - (float)$discount, 2);
            }
            unset($line);
        }
        return $data;
    }
}
