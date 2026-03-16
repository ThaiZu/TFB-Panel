<?php

namespace App\User\Controllers\Demands;

use App\User\Controllers\Controller;
use App\User\Services\Demands\DemandService;
use Symfony\Component\HttpFoundation\Request;

class DemandController extends Controller
{
    public function __construct(
        private DemandService $demandService
    ) {}

    // ----------------------------------------------------------------
    // WEB pages
    // ----------------------------------------------------------------

    /** GET /demands */
    public function index(): void
    {
        $data['demands']       = $this->safeFetch([$this->demandService, 'list'],  $this->errors, [[]], []);

        $data['stats']         = $this->safeFetch([$this->demandService, 'stats'], $this->errors, null, []);
        $data['statuses']      = DemandService::ALLOWED_STATUSES;
        $data['allowedTypes']  = DemandService::ALLOWED_TYPES;
        $data['isAdmin']       = $this->isAdmin();
        $this->view('demands/index', $data);
    }

    /** GET /demands/{id} */
    public function show(int $id): void
    {
        $demand = $this->demandService->getById($id,['attachments']);

        if (!$demand) {
            header('Location: ' . ROOT . '/demands');
            exit;
        }

        $data['demand']     = $demand;
        $data['attachments']= $demand->getAttachments();
        $data['comments']   = $this->safeFetch([$this->demandService, 'getComments'],     $this->errors, $id, []);
        $data['history']    = $this->safeFetch([$this->demandService, 'getStatusHistory'], $this->errors, $id, []);
        $data['statuses']   = DemandService::ALLOWED_STATUSES;
        $data['isAdmin']    = $this->isAdmin();
        $this->view('demands/show', $data);
    }

    // ----------------------------------------------------------------
    // WEB form POST handlers
    // ----------------------------------------------------------------

    /** POST /demands/social-media */
    public function createSocialMedia(): void
    {
        $this->handleCreate('SOCIAL_MEDIA');
    }

    /** POST /demands/new-product */
    public function createNewProduct(): void
    {
        $this->handleCreate('NEW_PRODUCT');
    }

    /** POST /demands/saas-dev */
    public function createSaasDev(): void
    {
        $this->handleCreate('SAAS_DEV');
    }

    // ----------------------------------------------------------------
    // AJAX endpoints (JSON responses)
    // ----------------------------------------------------------------

    /** GET /ajax/demands */
    public function ajaxList(): void
    {
        $request = Request::createFromGlobals();
        $filters = $request->query->all();

        $demands = $this->demandService->list($filters);
        $stats   = $this->demandService->stats();

        $items = array_map(fn($d) => [
            'id'         => $d->getId(),
            'ref'        => $d->getRef(),
            'created_at' => $d->getCreatedAt(),
            'demandeur'  => $d->getDemandeur(),
            'shop_id'    => $d->getShopId(),
            'subject'    => $d->getDisplaySubject(),
            'type'       => $d->getType(),
            'type_label' => $d->getTypeLabel(),
            'platforms'  => $d->getPlatforms(),
            'deadline'   => $d->getDeadlineDate(),
            'priority'   => $d->getPriority(),
            'status'     => $d->getStatus(),
        ], $demands);

        $this->json(['ok' => true, 'data' => $items, 'stats' => $stats])->send();
    }

    /** POST /ajax/demands/{id}/status */
    public function ajaxUpdateStatus(int $id): void
    {
        $request = Request::createFromGlobals();
        $body    = $this->getJson($request);

        $result  = $this->demandService->updateStatus($id, $body['status'] ?? '', $body['comment'] ?? null);

        $code    = $result['code']    ?? ($result['success'] ? 200 : 422);
        $this->json([
            'ok'      => $result['success'] ?? false,
            'message' => $result['message'] ?? ($result['description'] ?? ''),
            'errors'  => $result['errors']  ?? [],
        ], $code)->send();
    }

    /** POST /ajax/demands/{id}/comment */
    public function ajaxAddComment(int $id): void
    {
        $request = Request::createFromGlobals();
        $body    = $this->getJson($request);

        $result  = $this->demandService->addComment($id, $body);

        $code    = $result['code']    ?? ($result['success'] ? 200 : 422);
        $this->json([
            'ok'      => $result['success'] ?? false,
            'message' => $result['message'] ?? ($result['description'] ?? ''),
            'errors'  => $result['errors']  ?? [],
        ], $code)->send();
    }

    /** GET /ajax/demands/attachment/{id}/download */
    public function ajaxDownloadAttachment(int $id): void
    {
        // Pobierz plik z API
        $result = $this->demandService->downloadAttachment($id);

        if (!$result['success']) {
            http_response_code($result['code'] ?? 404);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => $result['description'] ?? 'File not found'
            ]);
            return;
        }

        // Wyślij plik do przeglądarki z wymuszeniem download
        $fileData = $result['data'];
        $filename = $result['filename'] ?? 'download';

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($fileData));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');

        echo $fileData;
        exit;
    }

    // ----------------------------------------------------------------
    // Private helpers
    // ----------------------------------------------------------------

    private function handleCreate(string $type): void
    {
        $data  = $_POST;
        $files = $_FILES ?? [];
        $result = $this->demandService->createDemand($type, $data, $files);

        if (!($result['success'] ?? false)) {
            $this->errors = array_merge(
                $this->errors,
                $result['errors'] ?? [$result['description'] ?? 'Error saving demand.']
            );
            $this->index();
            return;
        }

        $insertedId = $result['inserted_id'] ?? null;

        // Przygotuj komunikaty o załącznikach
        $attachmentsInfo = $result['attachments'] ?? ['uploaded' => [], 'failed' => []];
        $uploadedCount = count($attachmentsInfo['uploaded'] ?? []);
        $failedCount = count($attachmentsInfo['failed'] ?? []);

        // Możesz zapisać komunikaty w sesji do wyświetlenia na następnej stronie
        if ($uploadedCount > 0) {
            // TODO: Dodaj flash message: "Demand created. {$uploadedCount} file(s) uploaded successfully."
        }
        if ($failedCount > 0) {
            // TODO: Dodaj flash warning: "{$failedCount} file(s) failed to upload."
        }

        $redirect = $insertedId ? ROOT . '/demands/' . $insertedId : ROOT . '/demands';
        header('Location: ' . $redirect);
        exit;
    }

    private function isAdmin(): bool
    {
        $user = \GlobalRegistry::get('user');
        return $user && strtolower($user->getRole()) === 'admin';
    }
}
