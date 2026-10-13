<?php

declare(strict_types=1);

require __DIR__ . '/../../public/vendor/autoload.php';

use App\User\Core\ApiClient;
use App\User\Repositories\Material\Complaint\MaterialComplaintRepository;

final class ComplaintPanelApiClient extends ApiClient
{
    public array $calls = [];

    public function __construct()
    {
    }

    public function post($endpoint, $data)
    {
        $this->calls[] = ['method' => 'POST', 'endpoint' => $endpoint, 'data' => $data];

        if ($endpoint === '/material-complaints/non-product') {
            return ['success' => true, 'inserted_id' => 55];
        }

        if ($endpoint === '/material-complaints/55/finalize-export') {
            return ['success' => true];
        }

        return ['success' => false];
    }

    public function postMultipart(string $endpoint, array $fields, array $files = [])
    {
        $this->calls[] = ['method' => 'MULTIPART', 'endpoint' => $endpoint, 'files' => $files];
        return ['success' => true];
    }
}

function panelComplaintAssert(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$api = new ComplaintPanelApiClient();
$repository = new MaterialComplaintRepository($api);

$withoutAttachments = $repository->insertNonProduct(['id_supplier' => 1], []);
panelComplaintAssert($withoutAttachments['finalization']['success'] === true, 'Zgłoszenie bez zdjęć musi zostać sfinalizowane.');
panelComplaintAssert(
    $api->calls[1]['endpoint'] === '/material-complaints/55/finalize-export',
    'Finalizacja bez zdjęć wywołuje niewłaściwy endpoint.'
);

$api->calls = [];
$withAttachments = $repository->insertNonProduct(['id_supplier' => 1], [
    'attachments' => ['name' => ['proof.jpg']],
]);
panelComplaintAssert($withAttachments['finalization']['success'] === true, 'Zgłoszenie ze zdjęciami musi zostać sfinalizowane.');
panelComplaintAssert(
    array_column($api->calls, 'endpoint') === [
        '/material-complaints/non-product',
        '/material-complaints/55/attachments',
        '/material-complaints/55/finalize-export',
    ],
    'Finalizacja musi nastąpić dopiero po udanym uploadzie załączników.'
);

$api->calls = [];
$retry = $repository->retryNonProduct(55, [
    'attachments' => ['name' => ['proof.jpg']],
]);
panelComplaintAssert($retry['finalization']['success'] === true, 'Retry uploadu musi sfinalizować istniejącą reklamację.');
panelComplaintAssert(
    array_column($api->calls, 'endpoint') === [
        '/material-complaints/55/attachments',
        '/material-complaints/55/finalize-export',
    ],
    'Retry nie może ponownie tworzyć reklamacji.'
);

$view = file_get_contents(__DIR__ . '/../../views/order/complaint/overview.twig');
panelComplaintAssert(
    str_contains($view, 'OTHER:       t.compensation_method_other'),
    'Podsumowanie reklamacji nie tłumaczy sposobu rekompensaty OTHER.'
);

echo "Panel non-product complaint contract: OK\n";
