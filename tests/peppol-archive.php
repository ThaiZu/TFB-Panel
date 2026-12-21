<?php
// Isolated controller → service → repository → client test. Intercept cURL before any I/O.
namespace App\User\Core {
    final class ArchiveFixture {
        public static string $url;
        public static string $type = 'application/json';
        public static string $body = '[]';
        public static int $status = 200;
        public static string $header = "Content-Disposition: attachment; filename=\"peppol-7-8.xml\"\r\n\r\n";
    }

    function curl_init($url) { ArchiveFixture::$url = $url; return null; }
    function curl_setopt(...$args) {}
    function curl_close($handle) {}
    function curl_exec($handle) { return ArchiveFixture::$header.ArchiveFixture::$body; }
    function curl_getinfo($handle, $field) {
        return match ($field) {
            CURLINFO_HTTP_CODE => ArchiveFixture::$status,
            CURLINFO_CONTENT_TYPE => ArchiveFixture::$type,
            CURLINFO_HEADER_SIZE => strlen(ArchiveFixture::$header),
        };
    }
}

namespace {
    use App\User\Controllers\Document\InvoiceController;
    use App\User\Core\{ApiClient, ArchiveFixture, CookieManager, UserHeaderProvider};
    use App\User\Repositories\InvoiceRepository;
    use App\User\Services\{EmailService, InvoiceService, ProductService};

    require __DIR__.'/../public/vendor/autoload.php';
    function checkArchive(bool $ok): void {
        if (!$ok) throw new RuntimeException('check failed at '.debug_backtrace()[0]['line']);
    }
    $cookies = new class extends CookieManager {
        public function __construct() {}
        public function getAccessToken() { return null; }
    };
    $client = new ApiClient('https://fixture.invalid', $cookies, new UserHeaderProvider());
    $controller = new InvoiceController(
        new class extends ProductService { public function __construct() {} },
        new InvoiceService(new InvoiceRepository($client)),
        new class extends EmailService { public function __construct() {} }
    );
    foreach (['PEPPOL','PDF','REVIEW'] as $channel) {
        ArchiveFixture::$body = json_encode(['channel'=>$channel,'raw'=>'private']);
        $response = $controller->ajaxInvoiceDeliveryChannel(7);
        checkArchive(ArchiveFixture::$url === 'https://fixture.invalid/invoices/7/delivery-channel');
        checkArchive($response->headers->hasCacheControlDirective('no-store'));
        checkArchive(json_decode($response->getContent(),true) === ['success'=>true,'data'=>['channel'=>$channel]]);
    }
    ArchiveFixture::$body = '{"channel":"UNKNOWN"}';
    checkArchive($controller->ajaxInvoiceDeliveryChannel(7)->getStatusCode() === 503);
    ArchiveFixture::$body = '[]';
    checkArchive($controller->ajaxPeppolHistory(7)->getStatusCode() === 200);
    checkArchive(ArchiveFixture::$url === 'https://fixture.invalid/invoices/7/peppol-history');
    ArchiveFixture::$body = '{"error":true}';
    checkArchive($controller->ajaxPeppolHistory(7)->getStatusCode() === 503);
    foreach (['text/html','application/json',''] as $type) {
        ArchiveFixture::$type = $type;
        $error = $controller->downloadPeppolXml(7,8);
        checkArchive($error->getStatusCode() === 503 && !$error->headers->has('Content-Disposition'));
    }
    ArchiveFixture::$body = "<Invoice>Łódź</Invoice>\r\n";
    ArchiveFixture::$type = 'application/xml; charset=utf-8';
    $xml = $controller->downloadPeppolXml(7,8);
    checkArchive(ArchiveFixture::$url === 'https://fixture.invalid/invoices/7/peppol-history/8/xml');
    checkArchive($xml->getStatusCode() === 200 && $xml->getContent() === ArchiveFixture::$body);
    checkArchive($xml->headers->hasCacheControlDirective('no-store'));
    checkArchive($controller->downloadPeppolXml(7,9)->getStatusCode() === 503);
    foreach ([0=>503,401=>401,403=>403,404=>404,500=>503,502=>503] as $upstream=>$expected) {
        ArchiveFixture::$status = $upstream;
        checkArchive($controller->downloadPeppolXml(7,8)->getStatusCode() === $expected);
        checkArchive($controller->ajaxPeppolHistory(7)->getStatusCode() === $expected);
    }
    echo "Peppol archive controller passed\n";
}
