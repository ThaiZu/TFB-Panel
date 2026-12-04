<?php
declare(strict_types=1);

namespace App\User\Controllers\Rental;

use App\User\Controllers\Controller;
use App\User\Core\ApiClient;
use App\User\Core\FranchiseCsrf;
use GlobalRegistry;
use InvalidArgumentException;
use RuntimeException;

final class EquipmentRentalController extends Controller
{
    private const PAGE = '/equipment-rentals';

    public function __construct(private ApiClient $api) {}

    private function endpoint(): string
    {
        $shop = (int) GlobalRegistry::get('user')?->getIdShop();
        if ($shop < 1) {
            throw new RuntimeException('No active shop', 403);
        }
        return '/shops/'.$shop.'/rental-equipment';
    }

    private function read(string $path): array
    {
        $response = $this->api->get($path);
        $data = $response['data']['data'] ?? null;
        if (!($response['success'] ?? false) || !is_array($data)) {
            throw new RuntimeException('Equipment read failed', (int) ($response['code'] ?? 502));
        }
        return $data;
    }

    private function errorPage(int $status): void
    {
        $status = in_array($status, [403, 404, 409, 422], true) ? $status : 502;
        http_response_code($status);
        $this->view('equipment-rentals/error', ['error_key' => 'error_'.$status]);
    }

    private function finishWrite(array $response): void
    {
        if (!($response['success'] ?? false)) {
            $this->errorPage((int) ($response['code'] ?? 502));
            return;
        }
        header('Location: '.ROOT.self::PAGE, true, 303);
    }

    public function index(): void
    {
        header('Cache-Control: private, no-store');
        try {
            $items = $this->read($this->endpoint().'?include_unavailable=1');
        } catch (RuntimeException $error) {
            $this->errorPage($error->getCode());
            return;
        }
        $this->view('equipment-rentals/index', ['items' => $items]);
    }

    public function edit(?int $id = null): void
    {
        $saving = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
        if ($saving && !FranchiseCsrf::validate($_POST['_csrf'] ?? null)) {
            $this->errorPage(403);
            return;
        }

        try {
            $path = $this->endpoint().($id === null ? '' : '/'.$id);
            $item = $id === null ? ['duration_value' => 24, 'duration_unit' => 'hours'] : $this->read($path);
        } catch (RuntimeException $error) {
            $this->errorPage($error->getCode());
            return;
        }

        $errorKey = null;
        $deposit = isset($item['deposit_cents']) ? number_format($item['deposit_cents'] / 100, 2, '.', '') : '';
        if ($saving) {
            foreach (['name', 'description', 'duration_value', 'duration_unit'] as $field) {
                $item[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
            }
            if (($_POST['open_ended'] ?? '') === '1') {
                $item['duration_value'] = null;
                $item['duration_unit'] = null;
            }
            $deposit = is_string($_POST['deposit'] ?? null) ? trim($_POST['deposit']) : '';
            try {
                $payload = self::configuration($item, $deposit);
                if ($id === null) {
                    $response = $this->api->post($path, $payload);
                } else {
                    $payload['expected_version'] = (int) ($_POST['expected_version'] ?? 0);
                    $response = $this->api->put($path, $payload);
                }
                $this->finishWrite($response);
                return;
            } catch (InvalidArgumentException $invalid) {
                $errorKey = $invalid->getMessage();
                http_response_code(422);
                // Keep the version the employee actually saw even after local validation fails.
                if ($id !== null) {
                    $item['version'] = (int) ($_POST['expected_version'] ?? 0);
                }
            }
        }
        $this->view('equipment-rentals/form', [
            'item' => $item,
            'id' => $id,
            'deposit' => $deposit,
            'error_key' => $errorKey,
            'csrf' => FranchiseCsrf::token(),
        ]);
    }

    private static function configuration(array $item, string $deposit): array
    {
        $duration = $item['duration_value'];
        if ($duration !== null || $item['duration_unit'] !== null) {
            $duration = filter_var($duration, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 365],
            ]);
            if ($duration === false || !in_array($item['duration_unit'], ['hours', 'days', 'weeks'], true)) {
                throw new InvalidArgumentException('error_422');
            }
        }
        if ($item['name'] === '' || mb_strlen($item['name']) > 150 || mb_strlen($item['description']) > 2000) {
            throw new InvalidArgumentException('error_422');
        }

        $photo = ($_POST['remove_photo'] ?? '') === '1' ? null : ($item['photo_url'] ?? null);
        return [
            'name' => $item['name'],
            'description' => $item['description'],
            'duration_value' => $duration,
            'duration_unit' => $item['duration_unit'],
            'deposit_cents' => self::depositCents($deposit),
            'photo_url' => self::uploadedPhoto() ?? $photo,
        ];
    }

    private static function depositCents(string $input): int
    {
        // Parse currency in integer cents, including locales that use the decimal comma.
        if (!preg_match('/\A([0-9]{1,5})(?:[,.]([0-9]{1,2}))?\z/', $input, $parts)) {
            throw new InvalidArgumentException('error_422');
        }
        $cents = (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
        if ($cents < 1) {
            throw new InvalidArgumentException('error_422');
        }
        return $cents;
    }

    private static function uploadedPhoto(): ?string
    {
        $file = $_FILES['photo'] ?? [];
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || filesize($file['tmp_name']) > 262144) {
            throw new InvalidArgumentException('error_photo');
        }
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !in_array($info['mime'], ['image/jpeg', 'image/png'], true) || max($info[0], $info[1]) > 2048) {
            throw new InvalidArgumentException('error_photo');
        }
        return 'data:'.$info['mime'].';base64,'.base64_encode(file_get_contents($file['tmp_name']));
    }

    public function releaseInspection(int $id): void
    {
        if (!FranchiseCsrf::validate($_POST['_csrf'] ?? null) || ($_POST['inspected'] ?? '') !== '1') {
            $this->errorPage(403);
            return;
        }
        try {
            $path = $this->endpoint().'/'.$id.'/release-inspection';
            $response = $this->api->post($path, ['expected_version' => (int) ($_POST['expected_version'] ?? 0)]);
        } catch (RuntimeException $error) {
            $this->errorPage($error->getCode());
            return;
        }
        $this->finishWrite($response);
    }
}
