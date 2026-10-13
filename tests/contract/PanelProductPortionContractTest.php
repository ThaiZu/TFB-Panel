<?php

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "Assertion failed: {$message}\n");
        exit(1);
    }
}

$root = dirname(__DIR__, 2);

function readPanelFile(string $relativePath): string
{
    global $root;

    $path = $root . '/' . $relativePath;
    $content = file_get_contents($path);

    assertTrue($content !== false, "Unable to read {$relativePath}.");

    return $content;
}

function readApiFile(string $relativePath): string
{
    global $root;

    $path = dirname($root) . '/api/' . $relativePath;
    $content = file_get_contents($path);

    assertTrue($content !== false, "Unable to read API {$relativePath}.");

    return $content;
}

$priceController = readPanelFile('controllers/Product/PriceController.php');
assertTrue(str_contains($priceController, "'portions'"), 'Panel pricing should request product portions from API.');
assertTrue(str_contains($priceController, 'ajaxUpdatePortionPrice'), 'Panel pricing should expose portion price update action.');
assertTrue(str_contains($priceController, 'ajaxCostBreakdown'), 'Panel pricing should expose the cost-breakdown AJAX action.');

$priceRoutes = readPanelFile('core/Routes/Product/PriceRoutes.php');
assertTrue(str_contains($priceRoutes, '/ajax/product-portions/{idProductPortion:\d+}/price'), 'Panel should register shop-scoped portion price route without shop id in request path.');
assertTrue(str_contains($priceRoutes, '/ajax/products/{idProduct:\d+}/cost-breakdown'), 'Panel should register a product cost-breakdown route.');

$repository = readPanelFile('repositories/ProductRepository.php');
assertTrue(str_contains($repository, '/shops/{$id_shop}/product-portions/{$id_product_portion}/price'), 'Repository should call API with current shop and portion id.');
assertTrue(str_contains($repository, '/shops/$shopId/products/$productId/cost-breakdown'), 'Panel repository should request the shop product cost breakdown.');

$productModel = readPanelFile('models/ProductModel.php');
assertTrue(str_contains($productModel, 'getPortions'), 'ProductModel should expose API-provided portions.');

$pricingView = readPanelFile('views/product/price/manage.twig');
assertTrue(str_contains($pricingView, 'portion_shop_price'), 'Pricing view should render portion price inputs.');
assertTrue(str_contains($pricingView, 'price_must_be_set_explicitly'), 'Pricing view should show explicit missing price state.');
assertTrue(str_contains($pricingView, 'product_portion_cost_explanation'), 'Pricing view should explain proportional portion cost.');
assertTrue(str_contains($pricingView, 'updatePortionPrice'), 'Pricing view should save portion price through dedicated route.');
assertTrue(str_contains($pricingView, 'data-saved-value'), 'Pricing view should retain the last saved portion price for AJAX errors.');
assertTrue(!str_contains($pricingView, 'window.location.reload()'), 'Saving a portion price must not reload the pricing page.');
assertTrue(str_contains($pricingView, 'sale_price_saved'), 'Pricing view should confirm a saved selling price.');
assertTrue(str_contains($pricingView, 'productCostStatusLabel'), 'Pricing view should render a translated whole-product cost status.');
assertTrue(str_contains($pricingView, 'portionCostStatusLabel'), 'Pricing view should render a translated portion cost status.');
assertTrue(str_contains($pricingView, '{{ portionCostStatusLabel }}'), 'Pricing view must display the translated portion status label.');
assertTrue(str_contains($pricingView, 'cost_missing_material_prices'), 'Pricing view should explain missing material prices with a localized hint.');
assertTrue(str_contains($pricingView, 'data-bs-toggle="tooltip"'), 'Missing material names should be available through a tooltip, not a visible material list.');
assertTrue(str_contains($pricingView, 'id="price-list-search"'), 'Pricing view should provide a product-name search field.');
assertTrue(str_contains($pricingView, 'data-product-name'), 'Pricing rows should expose names for client-side filtering.');
assertTrue(str_contains($pricingView, 'filterByProductName'), 'Pricing view should filter product rows by name without a new API request.');
assertTrue(str_contains($pricingView, 'data-cost-breakdown-trigger'), 'Pricing view should provide a per-product cost-breakdown trigger.');
assertTrue(str_contains($pricingView, 'productCostBreakdownModal'), 'Pricing view should render the cost-breakdown modal.');
assertTrue(str_contains($pricingView, 'costBreakdownSource'), 'Pricing view should label each material price source.');

$shopProductService = readApiFile('app/Services/Product/ShopProductService.php');
assertTrue(str_contains($shopProductService, 'ProductPortionService'), 'Shop product API service should depend on ProductPortionService.');
assertTrue(str_contains($shopProductService, 'includes("portions")'), 'Shop product API service should honor include=portions.');
assertTrue(str_contains($shopProductService, 'getProductPortionsForShop'), 'Shop product API service should attach shop-scoped portion payloads.');

foreach ([
    'models/TransactionProductModel.php',
    'models/Invoice/InvoiceProductModel.php',
    'models/Invoice/InvoiceGroupedProductModel.php',
    'models/Invoice/CreditNote/CreditNoteLineModel.php',
] as $modelFile) {
    assertTrue(str_contains(readPanelFile($modelFile), 'getDisplayProductName'), "{$modelFile} should expose display name with portion snapshot.");
}

$transactionDetails = readPanelFile('views/sale/transaction_details.twig');
assertTrue(str_contains($transactionDetails, 'getDisplayProductName'), 'Transaction details should use display name with portion snapshot.');

$requiredKeys = [
    'product_portion',
    'product_portion_price',
    'product_portion_cost_explanation',
    'no_price',
    'price_must_be_set_explicitly',
    'full_product_equivalent',
    'sold_portions',
    'mc_legacy_weighted',
    'cost_breakdown',
    'price_source',
    'local_price',
    'reference_price',
];

foreach ([
    'public/resources/lang/page/pl/product.json',
    'public/resources/lang/page/en/product.json',
    'public/resources/lang/page/fr/product.json',
    'public/resources/lang/page/it/product.json',
    'public/resources/lang/page/nl/product.json',
    'public/assets/languages/pl.json',
    'public/assets/languages/en.json',
    'public/assets/languages/fr.json',
] as $translationFile) {
    $translations = json_decode(readPanelFile($translationFile), true);
    assertTrue(is_array($translations), "{$translationFile} should contain valid JSON.");

    foreach ($requiredKeys as $key) {
        assertTrue(array_key_exists($key, $translations), "{$translationFile} should define {$key}.");
    }
}

echo "PanelProductPortionContractTest: OK\n";
