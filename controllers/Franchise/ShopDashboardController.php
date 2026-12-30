<?php
declare(strict_types=1);

namespace App\User\Controllers\Franchise;

use App\User\Controllers\Controller;
use App\User\Core\ApiClient;
use App\User\Core\FranchiseCsrf;
use App\User\Core\PanelDashboard;
use App\User\Services\Office\OfficeDocumentService;
use App\User\Services\ShopDashboard\ShopDashboard;
use GlobalRegistry;
use RuntimeException;
use Throwable;

/** Data of the screens taken from the shop dashboard. Answers only while the new shell is switched on. */
final class ShopDashboardController extends Controller
{
    private const MAX_BODY = 262144;
    /** Up to four photos of 6 MB, in base64: complaints, a campaign picture, a file sent to the consultants, the files of an e-mail, the photo of a competitor's product, the pictures of the footer of the e-mails. The PDF of an offer sends small ones. */
    private const MAX_PHOTO_BODY = 34 * 1024 * 1024;
    private const PHOTO_PATHS = ['reclamations', 'reclamations/photos', 'achats/hors-produit', 'campagnes/image', 'assistance/piece', 'offres-client/pdf', 'boite/envoyer', 'concurrents/photo', 'reglages/pied'];
    private const WEEK = '1,2,3,4,5,6,7';

    public function __construct(private ApiClient $api, private OfficeDocumentService $officeDocuments) {}

    public function data(string $path, string $area = 'dashboard'): mixed
    {
        header('Cache-Control: private, no-store');
        try {
            $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
            $this->open($method !== 'GET' ? $this->body(in_array($path, self::PHOTO_PATHS, true) ? self::MAX_PHOTO_BODY : self::MAX_BODY) : []);
            // The screens of figures read several addresses at once: none waits for the session of the other.
            if ($method === 'GET') session_write_close();
            set_time_limit(180);
            $path = ($area === '' ? '' : '/' . $area) . '/' . $path;
            if ($method === 'POST' && $path === '/dashboard/clients/bureaux/pdf') return $this->officeDocument();
            http_response_code(200);
            $answer = ShopDashboard::handle($method, $path);
            return $this->json($answer, http_response_code() ?: 200);
        } catch (Throwable $error) { return $this->failure($error); }
    }

    public function offers(string $path): mixed { return $this->data($path, 'exploitation'); }

    /** The sales figures keep the addresses of the shop dashboard: /ventes, /analyse, /stores, /production and /plan. */
    public function figures(string $area, string $path): mixed { return $this->data($path, $area); }
    public function yearPlan(): mixed { return $this->data('plan', ''); }

    /** The documents of these screens are the Panel's own; the two period reports come straight from TF Buddy. */
    public function document(string $module): mixed
    {
        header('Cache-Control: private, no-store');
        try {
            $this->open([]);
            $type = $this->text('type');
            if ($module === 'production' && in_array($type, ['planification', 'planogramme'], true)) return $this->periodReport($type);
            $target = $module === 'production' ? $this->productionDocument($type) : $this->preparationDocument($type);
            header('Location: ' . ROOT . $target, true, 302);
            return null;
        } catch (Throwable $error) { return $this->failure($error); }
    }

    private function preparationDocument(string $type): string
    {
        $date = ['date' => $this->date('date')];
        $route = fn(): array => $date + ['route' => $this->id('tournee')];
        $office = fn(): array => $route() + ['office' => $this->id('bureau'), 'site' => $this->id('site')];
        return match ($type) {
            'production' => '/client-orders/production-sheet?' . http_build_query($date),
            'fiches' => '/client-orders/completion-batch?' . http_build_query($date),
            'fiche' => '/client-orders/' . $this->id('id') . '/completion-sheet',
            'tournee' => '/client-orders/route-production-sheet/pdf?' . http_build_query($route()),
            'bureau' => '/client-orders/route-office-production-list/pdf?' . http_build_query($office()),
            'bureau-commandes' => '/client-orders/route-office-production-sheet/pdf?' . http_build_query($office()),
            default => throw new RuntimeException('Document inconnu.', 404),
        };
    }

    private function productionDocument(string $type): string
    {
        if ($type !== 'liste') throw new RuntimeException('Document inconnu.', 404);
        $mandatory = $this->text('obligatoire');
        return '/production/weekly-template/pdf?' . http_build_query([
            'days' => $this->list('jours', '/^[1-7](,[1-7]){0,6}$/D', self::WEEK),
            'shelf_lives' => $this->list('durees', '/^(SSL|MSL|LSL)(,(SSL|MSL|LSL)){0,2}$/D', 'SSL,MSL,LSL'),
            'mandatory' => in_array($mandatory, ['mandatory', 'optional'], true) ? $mandatory : 'all',
        ]);
    }

    private function periodReport(string $type): mixed
    {
        [$from, $to] = [$this->date('du'), min($this->date('au'), date('Y-m-d'))];
        if ($from > $to || (new \DateTimeImmutable($from))->diff(new \DateTimeImmutable($to))->days > 366) {
            throw new RuntimeException('Choisissez une période d’un an au plus, jusqu’à aujourd’hui.', 422);
        }
        $csv = $type === 'planogramme';
        $period = ['date_from' => $from, 'date_to' => $to];
        $answer = $this->api->exchange('GET', '/shops/' . $this->shop() . ($csv
            ? '/production/raw-planogram/csv?' . http_build_query($period)
            : '/reports/sales/production-planning/products/pdf?' . http_build_query($period + ['week_days' => $this->list('jours', '/^[1-7](,[1-7]){0,6}$/D', self::WEEK)])), null, 90, false);
        $bytes = $answer['data'];
        if ($answer['code'] !== 200 || !is_string($bytes) || $bytes === '' || (!$csv && !str_starts_with($bytes, '%PDF-'))) {
            throw new RuntimeException('TF Buddy ne rend pas ce document (' . $answer['code'] . ').', $answer['code'] === 404 ? 404 : 502);
        }
        return $this->file($bytes, $csv ? 'text/csv; charset=utf-8' : 'application/pdf',
            ($csv ? 'planogramme-' : 'analyse-de-planification-') . $from . '-' . $to . ($csv ? '.csv' : '.pdf'));
    }

    /** Poster, welcome cards and brochure of an office, or a batch of cards already printed. */
    private function officeDocument(): mixed
    {
        $body = ShopDashboard::$body;
        [$office, $batch, $kind] = [(int)($body['bureau'] ?? 0), (string)(int)($body['lot'] ?? 0), $body['type'] ?? null];
        $input = is_array($body['corps'] ?? null) ? $body['corps'] : [];
        try {
            $pdf = match ($kind) {
                'poster', 'cards' => $this->officeDocuments->printDocument($kind, $this->shop(), $office, $input),
                'brochure' => $this->officeDocuments->brochure($this->shop(), $office, $input),
                'lot' => $this->officeDocuments->savedPdf($this->shop(), $office, $batch),
                default => throw new RuntimeException('Document inconnu.', 404),
            };
        } catch (RuntimeException $error) {
            throw new RuntimeException(match ($error->getCode()) {
                403 => 'Votre compte n’a pas accès à ce document.',
                404 => 'Ce document n’existe pas (ou plus).',
                409 => 'Ce lot de cartes a déjà été demandé : relisez le bureau.',
                422 => 'TF Buddy refuse ce document : vérifiez les champs.',
                default => 'TF Buddy ne rend pas ce document.',
            }, $error->getCode());
        }
        return $this->file($pdf, 'application/pdf', 'bureau-' . $office . '-' . $kind . '.pdf');
    }

    private function file(string $bytes, string $type, string $name): null
    {
        header('Content-Type: ' . $type);
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . strlen($bytes));
        echo $bytes;
        return null;
    }

    private function open(array $body): void
    {
        $mode = GlobalRegistry::get('appMode') ?? 'panel';
        if (!PanelDashboard::enabled($mode) && !PanelDashboard::phone($mode)) throw new RuntimeException('Page introuvable.', 404);
        if ($this->shop() <= 0) throw new RuntimeException('Aucun magasin n’est ouvert dans votre session.', 403);
        $user = GlobalRegistry::get('user');
        $employee = method_exists($user, 'getId') ? (int)$user->getId() : 0;
        ShopDashboard::open($this->api, $this->shop(), $employee > 0 ? $employee : null, $body);
    }

    private function body(int $max): array
    {
        if (!FranchiseCsrf::validate($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            throw new RuntimeException('Cette page est ouverte depuis trop longtemps : rechargez-la, puis recommencez.', 403);
        }
        $raw = file_get_contents('php://input', false, null, 0, $max + 1);
        if (!is_string($raw) || strlen($raw) > $max) throw new RuntimeException('Demande trop longue.', 413);
        $body = json_decode($raw, true, 32);
        if (!is_array($body) || ($body !== [] && array_is_list($body))) throw new RuntimeException('Demande illisible.', 422);
        return $body;
    }

    private function shop(): int
    {
        $user = GlobalRegistry::get('user');
        return is_object($user) && method_exists($user, 'getIdShop') ? (int)$user->getIdShop() : 0;
    }

    private function text(string $key): string { return is_string($_GET[$key] ?? null) ? $_GET[$key] : ''; }

    private function list(string $key, string $pattern, string $default): string
    {
        return preg_match($pattern, $this->text($key)) ? $this->text($key) : $default;
    }

    private function id(string $key): int
    {
        if (!preg_match('/^[1-9]\d{0,9}$/D', $this->text($key))) throw new RuntimeException('Ce document demande une commande, une tournée ou un bureau.', 422);
        return (int)$this->text($key);
    }

    private function date(string $key): string
    {
        $value = $this->text($key);
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) throw new RuntimeException('Date invalide.', 422);
        return $value;
    }

    private function failure(Throwable $error): mixed
    {
        $code = $error->getCode();
        $known = $error instanceof RuntimeException && in_array($code, [403, 404, 409, 413, 422, 502, 503], true);
        if (!$known) error_log('Shop dashboard: ' . $error::class . ' ' . $error->getMessage() . ' in ' . basename($error->getFile()) . ':' . $error->getLine());
        return $this->json(['error' => $known ? $error->getMessage() : 'Cette page n’a pas pu être lue. Réessayez dans un moment.'], $known ? $code : 500);
    }
}
