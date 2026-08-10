<?php

declare(strict_types=1);

require __DIR__ . '/../../public/vendor/autoload.php';

use App\User\Core\ApiClient;
use App\User\Repositories\MaterialOrderRepository;

final class CapturingPanelApiClient extends ApiClient
{
    public array $calls = [];

    public function __construct()
    {
    }

    public function get($endpoint, $decode_json = true)
    {
        $this->calls[] = [
            'method' => 'GET',
            'endpoint' => $endpoint,
            'decode_json' => $decode_json,
        ];

        return ['success' => true, 'data' => []];
    }
}

function assertPanelContract(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, $message . PHP_EOL);
        fwrite(STDERR, 'Expected: ' . var_export($expected, true) . PHP_EOL);
        fwrite(STDERR, 'Actual:   ' . var_export($actual, true) . PHP_EOL);
        exit(1);
    }
}

function assertPanelContains(string $haystack, string $needle, string $message): void
{
    if (!str_contains($haystack, $needle)) {
        fwrite(STDERR, $message . PHP_EOL);
        fwrite(STDERR, 'Missing: ' . $needle . PHP_EOL);
        exit(1);
    }
}

function assertPanelNotContains(string $haystack, string $needle, string $message): void
{
    if (str_contains($haystack, $needle)) {
        fwrite(STDERR, $message . PHP_EOL);
        fwrite(STDERR, 'Unexpected: ' . $needle . PHP_EOL);
        exit(1);
    }
}

$client = new CapturingPanelApiClient();
$repository = new MaterialOrderRepository($client);

$repository->getSupplierFulfillment(5, 11);
$repository->getSupplierFulfillmentDocuments(5, 11);
$repository->getSupplierFulfillmentCmrStatus(5, 11);
$repository->getSupplierFulfillmentDocument(5, 11, 99);

assertPanelContract([
    'method' => 'GET',
    'endpoint' => '/shops/5/orders/11/supplier-fulfillment',
    'decode_json' => true,
], $client->calls[0], 'supplier fulfillment endpoint mismatch');

assertPanelContract('/shops/5/orders/11/supplier-fulfillment/documents', $client->calls[1]['endpoint'], 'documents endpoint mismatch');
assertPanelContract('/shops/5/orders/11/supplier-fulfillment/documents/cmr/status', $client->calls[2]['endpoint'], 'CMR status endpoint mismatch');
assertPanelContract('/shops/5/orders/11/supplier-fulfillment/documents/99', $client->calls[3]['endpoint'], 'document download endpoint mismatch');
assertPanelContract(false, $client->calls[3]['decode_json'], 'document download must request raw PDF data');

$routes = file_get_contents(__DIR__ . '/../../core/Routes/Material/OrderRoutes.php');
assertPanelContract(true, $routes !== false, 'failed to read panel order routes');
assertPanelContains($routes, "/ajax/material-orders/{idOrder:\\d+}/supplier-fulfillment", 'panel AJAX fulfillment route missing');
assertPanelContains($routes, "/ajax/material-orders/{idOrder:\\d+}/supplier-fulfillment/documents", 'panel AJAX documents route missing');
assertPanelContains($routes, "/ajax/material-orders/{idOrder:\\d+}/supplier-fulfillment/documents/cmr/status", 'panel AJAX CMR status route missing');
assertPanelContains($routes, "/ajax/material-orders/{idOrder:\\d+}/supplier-fulfillment/documents/{documentId:\\d+}", 'panel AJAX document route missing');

$view = file_get_contents(__DIR__ . '/../../views/order/pending.view.php');
assertPanelContract(true, $view !== false, 'failed to read panel pending view');
assertPanelContains($view, 'openSupplierFulfillment', 'pending view does not open supplier fulfillment modal');
assertPanelContains($view, 'renderSupplierFulfillmentError(result.status, result.description)', 'modal does not render API errors');
assertPanelContains($view, "const labels = {403: 'FORBIDDEN', 404: 'NOT_FOUND'}", 'modal does not surface cross-shop 403/404 errors');
assertPanelContains($view, "status === 'REJECTED' || status === 'CANCELLED'", 'modal does not show rejected/cancelled reason');
assertPanelContains($view, 'data.planned_delivery_date', 'modal does not read planned delivery date from API data');
assertPanelContains($view, 'transport.planned_delivery_date || data.planned_delivery_date', 'modal does not show transport planned delivery date fallback');
assertPanelContains($view, 'carrierDisplay(transport)', 'modal does not render carrier data from transport');
assertPanelContains($view, 'transport.carrier_driver_name || transport.driver_name', 'modal does not render carrier driver data');
assertPanelContains($view, 'transport.vehicle_registration_number', 'modal does not render vehicle registration data');
assertPanelContains($view, 'renderSupplierFulfillmentComparison(data.comparison)', 'modal does not render API comparison values');
assertPanelContains($view, 'row.ordered_pack_quantity', 'modal does not read ordered quantity from API comparison items');
assertPanelContains($view, 'row.final_pack_quantity', 'modal does not read final quantity from API comparison items');
assertPanelContains($view, 'row.name, row.product', 'modal does not read product name from API comparison items');
assertPanelContains($view, 'supplier_fulfillment_no_comparison', 'modal does not show empty comparison state for NEW/ACCEPTED');
assertPanelContains($view, 'downloadSupplierFulfillmentDocument', 'modal does not expose generated document download');
assertPanelContains($view, 'doc.download_available', 'modal does not guard download availability');
assertPanelContains($view, '/ajax/material-orders/${idOrder}/supplier-fulfillment/documents/${documentId}', 'modal download URL mismatch');
assertPanelNotContains($view, 'shop_visible', 'panel should rely on API shop_visible filtering instead of local filtering');

echo "Panel supplier fulfillment contract tests passed.\n";
