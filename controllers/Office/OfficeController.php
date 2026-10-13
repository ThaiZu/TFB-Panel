<?php
namespace App\User\Controllers\Office;

use App\User\Controllers\Controller;
use App\User\Services\Office\OfficeService;
use App\User\Services\Office\OfficeDocumentService;
use GlobalRegistry;
use Throwable;

class OfficeController extends Controller
{
    public function __construct(private OfficeService $service, private OfficeDocumentService $documents) {}

    private function shop(): int
    {
        $user = GlobalRegistry::get('user');
        return is_object($user) && method_exists($user, 'getIdShop') ? (int)$user->getIdShop() : 0;
    }

    public function index(): void
    {
        header('Cache-Control: private, no-store');
        $this->view('offices/index', [
            'shop_id' => $this->shop(),
            'asset_version' => substr(hash_file('sha256', __DIR__ . '/../../public/assets/js/offices.js'), 0, 12),
            'onboarding_version' => substr(hash_file('sha256', __DIR__ . '/../../public/assets/js/offices-onboarding.js'), 0, 12),
            'style_version' => substr(hash_file('sha256', __DIR__ . '/../../public/assets/css/offices.css'), 0, 12),
            'edit_version' => $this->assetVersion('js/offices-edit.js'),
            'sites_version' => $this->assetVersion('js/offices-sites.js'),
            'overview_style_version' => $this->assetVersion('css/offices-overview.css'),
        ]);
    }

    private function assetVersion(string $path): string
    {
        $file = __DIR__ . '/../../public/assets/' . $path;
        return is_file($file) ? substr(hash_file('sha256', $file), 0, 12) : '1';
    }

    public function catalog(int $id): void
    {
        header('Cache-Control: private, no-store');
        $this->view('offices/catalog', [
            'office_id' => $id, 'shop_id' => $this->shop(),
            'catalog_version' => $this->assetVersion('js/office-catalog.js'),
            'catalog_style_version' => $this->assetVersion('css/office-catalog.css'),
        ]);
    }

    public function offers(int $id): void
    {
        header('Cache-Control: private, no-store');
        $this->view('offices/offers', [
            'office_id' => $id, 'shop_id' => $this->shop(),
            'offers_version' => $this->assetVersion('js/office-offers.js'),
            'offers_style_version' => $this->assetVersion('css/office-offers.css'),
        ]);
    }

    public function members(int $id): void
    {
        header('Cache-Control: private, no-store');
        $this->view('offices/members', [
            'office_id' => $id,
            'shop_id' => $this->shop(),
            'members_version' => $this->assetVersion('js/office-members.js'),
            'members_style_version' => $this->assetVersion('css/office-members.css'),
            'office_style_version' => $this->assetVersion('css/offices.css'),
        ]);
    }

    public function brochure(int $id): mixed
    {
        header('Cache-Control: private, no-store');
        try {
            $data=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);
            if(!is_array($data))throw new \RuntimeException('Invalid input',422);
            $pdf=$this->documents->brochure($this->shop(),$id,$data);
            header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="office-'.$id.'-brochure.pdf"');echo $pdf;return null;
        } catch(Throwable $error){return $this->json(['success'=>false,'reason'=>'brochure_error'],in_array($error->getCode(),[403,422],true)?$error->getCode():502);}
    }
    public function data(string $path = ''): mixed
    {
        header('Cache-Control: private, no-store');
        try {
            $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
            if ($method === 'GET') return $this->json(['success' => true, 'data' => $this->service->read($this->shop(), $path, $_GET)], 200);
            $data = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($data)) throw new \RuntimeException('Invalid input', 422);
            return $this->json(['success' => true, 'data' => $this->service->write($this->shop(), $method, $path, $data)], 200);
        } catch (Throwable $error) {
            $code = $error instanceof \JsonException ? 422 : (int)$error->getCode();
            if (!in_array($code, [400,401,403,404,409,422,503], true)) $code = 502;
            $reason = match ($error->getMessage()) {
                'OFFICE_COMPANY_UNAVAILABLE' => 'office_company_unavailable',
                'OFFICE_CONTACT_INVALID' => 'office_contact_invalid',
                'OFFICE_FIELD_INVALID' => 'office_field_invalid',
                'OFFICE_INVITE_MIGRATION_REQUIRED' => 'office_invite_migration_required',
                'OFFICE_DELIVERY_SETTINGS_MIGRATION_REQUIRED' => 'office_delivery_settings_migration_required',
                'OFFICE_WEBSHOP_URL_REQUIRED' => 'office_webshop_url_required',
                'OFFICE_WEBSHOP_URL_INVALID' => 'office_webshop_url_invalid',
                'OFFICE_DELIVERY_SITE_REQUIRED' => 'office_delivery_site_required',
                default => null,
            };
            return $this->json(['success' => false, 'reason' => $reason ?? match ($code) {
                401,403 => 'denied', 409 => 'conflict', 400,422 => 'invalid', 404 => 'not_found', 503 => 'unavailable', default => 'failed',
            }], $code);
        }
    }
}
