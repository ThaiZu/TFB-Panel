<?php
/**
 * The Panel for tests/browser/mailbox.cjs and email-footer.cjs: real routes, controllers, views and mailbox code; TF Buddy's answers are examples.
 * Started with: php -S 127.0.0.1:<port> -t public tests/fixtures/mailbox-panel.php, and only for this machine.
 */
if (PHP_SAPI !== 'cli-server' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(404); exit; }
$root = dirname(__DIR__, 2);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (str_starts_with($path, '/panel/assets/')) {
    $file = realpath($root . '/public' . substr($path, 6));
    if (!$file || !str_starts_with($file, $root . '/public/assets/')) { http_response_code(404); exit; }
    header('Content-Type: ' . (['css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'woff2' => 'font/woff2'][pathinfo($file, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
    readfile($file); exit;
}
ini_set('display_errors', '1');   // as in the Panel (core/config.php, DEBUG)
chdir($root . '/public');
require $root . '/public/vendor/autoload.php';
require_once $root . '/core/GlobalRegistry.php';
require_once $root . '/core/functions.php';
define('ROOT', 'http://localhost:' . $_SERVER['SERVER_PORT'] . '/panel');
define('API_BASE_URL', 'https://api.test/' . getenv('MAILBOX_RUN'));
foreach (['SHARED_FILES_URL' => '', 'APP_CURRENCY_SYMBOL' => '€', 'THEME_CONFIG_PATH' => '/nowhere'] as $name => $value) { define($name, $value); }

require_once __DIR__ . '/FakeFooterApi.php';
final class ExampleApi extends App\User\Core\ApiClient
{
    use FakeFooterApi;
    public function __construct() {}
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        if (str_contains($endpoint, '/email-footer')) { return $this->footerRequest($method, $endpoint, $body); }
        $client = static fn (int $id, string $first, string $last, array $more = []): array => $more + ['id' => $id, 'name' => $first, 'surname' => $last, 'email' => strtolower($first) . '@example.be'];
        $lines = [['id_product' => 1, 'product_name' => 'Tarte aux fraises', 'quantity' => 2, 'unit_price' => 24, 'final_total_price' => 48]];
        $offers = [412 => ['name' => 'Goûter', 'event_day' => '2027-01-14 15:00:00', 'client' => $client(5, 'Sophie', 'Lambert')], 411 => ['name' => 'Réunion', 'client' => $client(6, 'Marc', 'Petit', ['is_b2b' => 1, 'company_name' => 'Voisin SRL'])]];
        foreach ($offers as $id => &$o) { $o += ['id' => $id, 'id_shop' => 3, 'products' => $lines, 'active' => 1]; }
        unset($o);
        $invoice = ['id' => 12, 'id_shop' => 3, 'invoice_number' => 'HA-2026-12', 'invoice_value' => 48, 'consignee_name' => 'Voisin SRL', 'consignee_tax_number' => 'BE0123456789', 'is_b2b_client' => 1, 'invoiced_date' => date('Y') . '-01-02'];
        $answer = match (true) {
            $endpoint === '/shops/3' => ['id' => 3, 'name' => 'Atelier by Max - Halle', 'email' => 'halle@example.be', 'street' => 'rue du Four', 'street_num' => '1', 'zip' => '1500', 'city' => 'Halle', 'phone' => '02.123.45.67',
                'opening_hour' => 7, 'closing_hour' => 19, 'billing_name' => 'SRL EXEMPLE', 'full_tax_number' => 'BE0123456789'],
            str_starts_with($endpoint, '/employees/7?') => ['id' => 7, 'id_shop' => 3, 'name' => 'Julie', 'surname' => 'Martin', 'positions' => [['name' => 'Responsable du magasin']]],
            str_starts_with($endpoint, '/shops/3/products/available?') => array_map(static fn (array $p): array => ['id' => $p[0], 'name' => $p[str_ends_with($endpoint, 'nl') ? 2 : 1], 'category_name' => $p[3], 'portion_price_gross' => $p[4], 'office_delivery' => $p[5],
                'webshop' => ['webshop_image' => ['url' => 'https://pub-' . str_repeat('0', 32) . '.r2.dev/webshop/products/' . $p[0] . '/a.webp']]], [[41, 'Galette Frangipane', 'Frangipanetaart', 'Galettes', '24.90', 0], [42, 'Plateau mini sandwiches', 'Schotel mini broodjes', 'Plateaux', '70.00', 1]]),
            $endpoint === '/panel/shops/3/webshop-mail-settings' => ['enabled' => 1, 'configured' => true, 'from_email' => 'halle@example.be', 'updated_at' => '2026-12-01'],
            str_starts_with($endpoint, '/shops/3/clients?type=b2c') => [$client(5, 'Sophie', 'Lambert', ['city' => 'Halle']),
                $client(8, 'Sam', 'Verheyden', ['city' => 'Corbais', 'email' => 'sam.verheyden@example.be'])],
            str_starts_with($endpoint, '/shops/3/clients?type=b2b') => [$client(6, 'Marc', 'Petit', ['is_b2b' => 1, 'company_name' => 'Voisin SRL', 'city' => 'Halle']),
                $client(9, 'Anne', 'Samyn', ['is_b2b' => 1, 'company_name' => 'Samyn & Fils SRL', 'city' => 'Mont-Saint-Guibert', 'email' => 'compta@samyn-fils.be'])],
            str_starts_with($endpoint, '/shops/3/material-suppliers/21/contacts') => [['id' => 71, 'name' => 'Marc Dubois', 'email' => 'marc@sambre-boissons.be', 'phone' => '071 11 22 33']],
            (bool) preg_match('~^/shops/3/material-suppliers/\d+/contacts~', $endpoint) => [],
            str_starts_with($endpoint, '/shops/3/material-suppliers') => [['id' => 21, 'name' => 'Sambre Boissons', 'email' => 'commandes@sambre-boissons.be', 'city' => 'Charleroi'],
                ['id' => 22, 'name' => 'Délice Farines', 'email' => 'info@delice-farines.be', 'city' => 'Jodoigne']],
            str_starts_with($endpoint, '/shops/3/offers?') => array_values($offers),
            preg_match('~^/offers/(\d+)\?~', $endpoint, $m) === 1 => $offers[(int) $m[1]] ?? null,
            str_starts_with($endpoint, '/invoices/12?') => $invoice,
            preg_match('~^/(offers|invoices)/\d+/document~', $endpoint) === 1 => "%PDF-1.4\n%%EOF",
            str_contains($endpoint, 'invoices') => [$invoice],
            default => null,
        };
        return ['code' => $answer === null ? 404 : 200, 'type' => '', 'data' => $answer];
    }
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    { return array_map(function (string $e): array { $r = $this->exchange('GET', $e); return ['success' => $r['code'] === 200, 'code' => $r['code'], 'data' => $r['data']]; }, $endpoints); }
}

// In the unprivileged browser suite the messages seen in Sent come from the loopback SMTP capture.
if (getenv('MAILBOX_FAKE_IMAP') === '1') {
    require_once __DIR__ . '/FakeMailbox.php';
    $dir = dirname((string) getenv('PANEL_FOOTER_FOLDER'));
    if (dirname($dir) !== sys_get_temp_dir() || !preg_match('/^panel-footer-[A-Za-z0-9]+$/D', basename($dir))) { exit; }
    App\User\Services\ShopDashboard\ShopDashboard::$mailbox = static function () use ($dir): FakeMailbox {
        $sent = [];
        foreach (glob("$dir/sent/*") as $file) {
            $sent[count($sent) + 1] = ['raw'=>file_get_contents($file), 'flags'=>['\Seen']];
        }
        return new FakeMailbox([
            'INBOX'=>['role'=>'inbox', 'mails'=>[1=>['raw'=>file_get_contents("$dir/mail/halle@example.be/new/1700000000.M1.test"), 'flags'=>[]]]],
            'INBOX.Sent'=>['role'=>'sent', 'mails'=>$sent],
        ]);
    };
}

GlobalRegistry::set('user', new class {
    public function getIdShop(): int { return 3; }
    public function getId(): int { return 7; }
    public function getDisplayName(): string { return 'Camille'; }
    public function getRole(): string { return 'franchise'; }
    public function __call(string $name, array $arguments): mixed { return null; }
});
GlobalRegistry::set('lang_code', 'fr'); GlobalRegistry::set('appMode', 'panel');
GlobalRegistry::set('panel_shop_context', ['shop_name' => 'Halle', 'is_supervisor' => false, 'context_version' => 1]);
$found = FastRoute\simpleDispatcher(require $root . '/core/Routes/Franchise/ShopDashboardRoutes.php')->dispatch($_SERVER['REQUEST_METHOD'], substr($path, 6));
if ($found[0] !== FastRoute\Dispatcher::FOUND) { http_response_code(404); exit; }
[, ['controller' => $class, 'method' => $method], $arguments] = $found;
$controller = $class === App\User\Controllers\Franchise\ShopDashboardController::class
    ? new $class(new ExampleApi(), (new ReflectionClass(App\User\Services\Office\OfficeDocumentService::class))->newInstanceWithoutConstructor()) : new $class();
$answer = $controller->$method(...$arguments);
if ($answer instanceof Symfony\Component\HttpFoundation\Response) { $answer->send(); }
