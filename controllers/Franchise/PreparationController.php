<?php
namespace App\User\Controllers\Franchise;

use App\User\Controllers\Controller;
use App\User\Repositories\Franchise\FranchiseOrderRepository;
use DateTimeImmutable;
use GlobalRegistry;
use Throwable;
use App\User\Core\FranchiseCsrf;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class PreparationController extends Controller
{
    public function __construct(private FranchiseOrderRepository $orders) {}

    public function index(): void
    {
        $this->redirectToHub();
    }

    public function redirectToHub(): void
    {
        header('Location: ' . ROOT . '/client-orders' . (!empty($_GET) ? '?' . http_build_query($_GET) : ''), true, 302);
    }

    public function completionSheet(int $id): void
    {
        $data = ['order' => null, 'errorKey' => null];
        try {
            $data['order'] = $this->orders->getOrder($this->shopId(), $id);
        } catch (Throwable $e) {
            $data['errorKey'] = $this->errorKey($e);
        }
        header('Cache-Control: private, no-store');
        $this->view('franchise/completion-sheet', $data);
    }

    public function dashboard(): void
    {
        if ($screen = ShopDashboardScreen::data('orders', 'pdb_orders')) { $this->view('shop-dashboard/index', $screen); return; }
        $this->overviewPage('franchise/dashboard');
    }

    public function transition(int $id): void
    {
        $error = null;
        try {
            if (!FranchiseCsrf::validate($_POST['_csrf'] ?? null)) throw new \RuntimeException('Invalid form token', 403);
            $expected = filter_var($_POST['expected_status'] ?? null, FILTER_VALIDATE_INT);
            $target = filter_var($_POST['target_status'] ?? null, FILTER_VALIDATE_INT);
            if ($expected === false || $target === false) throw new \RuntimeException('Invalid transition', 422);
            $this->orders->transition($this->shopId(), $id, $expected, $target);
        } catch (Throwable $e) {
            $error = $this->errorKey($e);
        }
        if ($error === null) {
            $query = [
                'status' => is_string($_POST['status'] ?? null) ? $_POST['status'] : 'orders',
                'sources' => implode(',', $this->orderSources($_POST['sources'] ?? null)),
            ];
            $dateFrom = $this->validDate($_POST['date_from'] ?? null);
            $dateTo = $this->validDate($_POST['date_to'] ?? null);
            if ($dateFrom !== null && $dateTo !== null && $dateFrom <= $dateTo) {
                $query['date_from'] = $dateFrom;
                $query['date_to'] = $dateTo;
            } else {
                $query['date'] = is_string($_POST['date'] ?? null) ? $_POST['date'] : '';
            }
            header('Location: ' . ROOT . '/client-orders?' . http_build_query($query), true, 303);
            return;
        }
        header('Cache-Control: private, no-store');
        $this->view('franchise/dashboard', ['date' => is_string($_POST['date'] ?? null) ? $_POST['date'] : '',
            'orders' => [], 'summary' => [], 'production' => [], 'errorKey' => $error, 'csrf' => FranchiseCsrf::token()]);
    }

    public function productionSheet(): void
    {
        $this->overviewPage('franchise/production-sheet');
    }

    public function routeProductionSheet(): void
    {
        $date = $this->validDate($_GET['date'] ?? null);
        $routeId = filter_var($_GET['route'] ?? null, FILTER_VALIDATE_INT);
        $data = ['date' => $date ?? '', 'route' => null, 'errorKey' => null];
        if ($date === null || $routeId === false || $routeId <= 0) {
            http_response_code(422); $data['errorKey'] = 'franchise_invalid_date';
        } else {
            try {
                $sheet = $this->orders->getRouteProductionSheet($this->shopId(), $date, $routeId);
                $data = array_merge($data, $sheet);
            } catch (Throwable $e) {
                $data['errorKey'] = $this->errorKey($e);
            }
        }
        header('Cache-Control: private, no-store');
        $this->view('franchise/route-production-sheet', $data);
    }

    public function routeProductionSheetPdf(): void
    {
        $date = $this->validDate($_GET['date'] ?? null);
        $routeId = filter_var($_GET['route'] ?? null, FILTER_VALIDATE_INT);
        try {
            if ($date === null || $routeId === false || $routeId <= 0) throw new \RuntimeException('Invalid route document', 422);
            $document = $this->orders->getRouteProductionSheetPdf($this->shopId(), $date, $routeId);
            header('Cache-Control: private, no-store');
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '-', $document['filename']) . '"');
            echo $document['pdf'];
        } catch (Throwable $e) {
            $code = in_array($e->getCode(), [401, 403, 404, 422], true) ? $e->getCode() : 502;
            http_response_code($code);
            echo 'Unable to generate delivery route production sheet.';
        }
    }

    public function routeOfficeProductionSheet(): void
    {
        $date = $this->validDate($_GET['date'] ?? null);
        $routeId = filter_var($_GET['route'] ?? null, FILTER_VALIDATE_INT);
        $officeId = filter_var($_GET['office'] ?? null, FILTER_VALIDATE_INT);
        $siteId = filter_var($_GET['site'] ?? null, FILTER_VALIDATE_INT);
        $data = ['date' => $date ?? '', 'route' => null, 'office' => null, 'errorKey' => null];
        if ($date === null || $routeId === false || $routeId <= 0 || $officeId === false || $officeId <= 0 || $siteId === false || $siteId <= 0) {
            http_response_code(422); $data['errorKey'] = 'franchise_invalid_date';
        } else {
            try {
                $sheet = $this->orders->getRouteOfficeProductionSheet($this->shopId(), $date, $routeId, $officeId, $siteId);
                $data = array_merge($data, $sheet);
            } catch (Throwable $e) {
                $data['errorKey'] = $this->errorKey($e);
            }
        }
        header('Cache-Control: private, no-store');
        $this->view('franchise/route-production-sheet', $data);
    }

    public function routeOfficeProductionSheetPdf(): void
    {
        $date = $this->validDate($_GET['date'] ?? null);
        $routeId = filter_var($_GET['route'] ?? null, FILTER_VALIDATE_INT);
        $officeId = filter_var($_GET['office'] ?? null, FILTER_VALIDATE_INT);
        $siteId = filter_var($_GET['site'] ?? null, FILTER_VALIDATE_INT);
        try {
            if ($date === null || $routeId === false || $routeId <= 0 || $officeId === false || $officeId <= 0 || $siteId === false || $siteId <= 0) {
                throw new \RuntimeException('Invalid route office document', 422);
            }
            $document = $this->orders->getRouteOfficeProductionSheetPdf($this->shopId(), $date, $routeId, $officeId, $siteId);
            header('Cache-Control: private, no-store');
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '-', $document['filename']) . '"');
            echo $document['pdf'];
        } catch (Throwable $e) {
            $code = in_array($e->getCode(), [401, 403, 404, 422], true) ? $e->getCode() : 502;
            http_response_code($code);
            echo 'Unable to generate delivery route office production sheet.';
        }
    }

    public function routeOfficeProductionList(): void
    {
        [$date, $routeId, $officeId, $siteId] = $this->routeOfficeParameters();
        $data = ['date' => $date ?? '', 'route' => null, 'office' => null, 'production' => [], 'errorKey' => null];
        if ($date === null || $routeId === null || $officeId === null || $siteId === null) {
            http_response_code(422); $data['errorKey'] = 'franchise_invalid_date';
        } else {
            try {
                $data = array_merge($data, $this->orders->getRouteOfficeProductionList($this->shopId(), $date, $routeId, $officeId, $siteId));
            } catch (Throwable $e) {
                $data['errorKey'] = $this->errorKey($e);
            }
        }
        header('Cache-Control: private, no-store');
        $this->view('franchise/office-production-list', $data);
    }

    public function routeOfficeProductionListPdf(): void
    {
        [$date, $routeId, $officeId, $siteId] = $this->routeOfficeParameters();
        try {
            if ($date === null || $routeId === null || $officeId === null || $siteId === null) throw new \RuntimeException('Invalid route office document', 422);
            $document = $this->orders->getRouteOfficeProductionListPdf($this->shopId(), $date, $routeId, $officeId, $siteId);
            header('Cache-Control: private, no-store'); header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '-', $document['filename']) . '"');
            echo $document['pdf'];
        } catch (Throwable $e) {
            http_response_code(in_array($e->getCode(), [401, 403, 404, 422], true) ? $e->getCode() : 502);
            echo 'Unable to generate office production list.';
        }
    }

    public function settings(): void
    {
        $data = ['settings' => ['cutoff_time' => '', 'timezone' => '', 'version' => 0], 'errorKey' => null, 'csrf' => FranchiseCsrf::token()];
        try { $data['settings'] = $this->orders->settings($this->shopId()); }
        catch (Throwable $e) { $data['errorKey'] = $this->errorKey($e); }
        header('Cache-Control: private, no-store');
        $data['timezoneOptions'] = $this->timezoneOptions();
        $this->view('franchise/settings', $data);
    }

    public function saveSettings(): void
    {
        $data = ['settings' => ['cutoff_time' => is_string($_POST['cutoff_time'] ?? null) ? $_POST['cutoff_time'] : '',
            'timezone' => is_string($_POST['timezone'] ?? null) ? $_POST['timezone'] : '',
            'version' => filter_var($_POST['version'] ?? null, FILTER_VALIDATE_INT)], 'errorKey' => null, 'csrf' => FranchiseCsrf::token()];
        try {
            if (!FranchiseCsrf::validate($_POST['_csrf'] ?? null)) throw new \RuntimeException('Invalid form token', 403);
            if ($data['settings']['version'] === false || $data['settings']['version'] < 0) throw new \RuntimeException('Invalid settings version', 422);
            $this->orders->saveSettings($this->shopId(), $data['settings']);
            $returnDate = $this->validDate($_POST['return_date'] ?? null);
            $location = ROOT . '/client-orders';
            if ($returnDate !== null) {
                $location .= '?' . http_build_query(['date' => $returnDate]);
            }
            header('Location: ' . $location, true, 303);
            return;
        } catch (Throwable $e) {
            $data['errorKey'] = $this->errorKey($e);
            if ($e->getCode() === 422) $data['errorKey'] = 'franchise_invalid_settings';
        }
        header('Cache-Control: private, no-store');
        $data['timezoneOptions'] = $this->timezoneOptions();
        $this->view('franchise/settings', $data);
    }

    public function batchSheet(): void { $this->overviewPage('franchise/completion-batch', true); }

    private function overviewPage(string $view, bool $preparationDocument = false): void
    {
        $date = $_GET['date'] ?? date('Y-m-d');
        $rangeRequested = $view === 'franchise/dashboard' && !$preparationDocument
            && (array_key_exists('date_from', $_GET) || array_key_exists('date_to', $_GET));
        $dateFrom = $rangeRequested ? $this->validDate($_GET['date_from'] ?? null) : $this->validDate($date);
        $dateTo = $rangeRequested ? $this->validDate($_GET['date_to'] ?? null) : $dateFrom;
        $data = ['date' => $dateFrom ?? '', 'dateFrom' => $dateFrom ?? '', 'dateTo' => $dateTo ?? '',
            'isDateRange' => $rangeRequested, 'orders' => [], 'summary' => [], 'production' => [],
            'errorKey' => null, 'csrf' => FranchiseCsrf::token()];
        if ($dateFrom === null || $dateTo === null || $dateFrom > $dateTo) {
            http_response_code(422); $data['errorKey'] = 'franchise_invalid_date';
        } else {
            try {
                $response = $rangeRequested
                    ? $this->orders->getOrdersForRange($this->shopId(), $dateFrom, $dateTo)
                    : $this->orders->getOverview($this->shopId(), $dateFrom, $view === 'franchise/dashboard');
                $data = array_merge($data, $response);
                if ($preparationDocument) {
                    // Fail closed during a mixed deployment: the API must
                    // explicitly provide its server-filtered document rows.
                    $data['orders'] = is_array($data['preparation_orders'] ?? null) ? $data['preparation_orders'] : [];
                }
            } catch (Throwable $e) {
                $data['errorKey'] = $this->errorKey($e);
            }
        }
        $data['timezoneOptions'] = $this->timezoneOptions();
        $data['saved'] = ($_GET['saved'] ?? null) === '1';
        // The PWA caches scripts first. Couple each rendered view to its current JS.
        foreach (['editor' => 'customer-order-editor.js', 'hub' => 'customer-order-hub.js', 'timezone' => 'preparation-timezone.js'] as $key => $file) {
            $data['orderAssetVersions'][$key] = substr(hash_file('sha256', __DIR__ . '/../../public/assets/js/' . $file), 0, 12);
        }
        $status = $_GET['status'] ?? 'orders';
        $data['selectedStatus'] = is_string($status) && in_array($status, ['orders', 'new', 'in_production', 'completed', 'picked_up', 'unpicked', 'unknown', 'unpaid'], true) ? $status : 'orders';
        $data['selectedSources'] = $this->orderSources($_GET['sources'] ?? null);
        header('Cache-Control: private, no-store');
        $this->view($view, $data);
    }

    /** @return list<string> */
    private function orderSources(mixed $value): array
    {
        $allowed = ['webshop', 'internal'];
        if ($value === null || !is_string($value)) {
            return $allowed;
        }
        return array_values(array_unique(array_filter(
            array_map('trim', explode(',', $value)),
            static fn(string $source): bool => in_array($source, $allowed, true)
        )));
    }

    private function timezoneOptions(): array
    {
        $result = [];
        foreach (\DateTimeZone::listIdentifiers() as $zone) {
            $result[$zone] = str_replace(['_', '/'], [' ', ' / '], $zone);
        }
        return $result;
    }

    private function shopId(): int
    {
        $user = GlobalRegistry::get('user');
        return is_object($user) && method_exists($user, 'getIdShop') ? (int)$user->getIdShop() : 0;
    }

    private function errorKey(Throwable $e): string
    {
        $code = in_array($e->getCode(), [401, 403, 404, 409, 422], true) ? $e->getCode() : 502;
        http_response_code($code);
        return match ($code) {
            401, 403 => 'franchise_access_denied',
            404 => 'franchise_not_found',
            409 => 'franchise_status_conflict',
            422 => 'franchise_invalid_date',
            default => 'franchise_load_error',
        };
    }

    private function validDate(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            return null;
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $parsed && $parsed->format('Y-m-d') === $value ? $value : null;
    }

    /** @return array{0:?string,1:?int,2:?int,3:?int} */
    private function routeOfficeParameters(): array
    {
        $integer = static function (mixed $value): ?int {
            $parsed = filter_var($value, FILTER_VALIDATE_INT);
            return $parsed === false || $parsed <= 0 ? null : $parsed;
        };
        return [$this->validDate($_GET['date'] ?? null), $integer($_GET['route'] ?? null), $integer($_GET['office'] ?? null), $integer($_GET['site'] ?? null)];
    }
}
