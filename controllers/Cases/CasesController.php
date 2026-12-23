<?php
namespace App\User\Controllers\Cases;

use App\User\Controllers\Controller;
use App\User\Services\Cases\CasesService;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

/**
 * Kontroler modułu Cases.
 *
 * Pierwsza iteracja: widok startowy z zespołem konsultantów
 * i podsumowaniem nadchodzących spotkań.
 * Logika tworzenia case'ów zostanie dodana w kolejnej iteracji.
 */
class CasesController extends Controller
{
    public function __construct(
        private CasesService $casesService
    ) {}

    /**
     * GET /cases  →  przekierowanie na /cases/team (główna sekcja helpdesk).
     */
    public function index(): void
    {
        header('Location: ' . ROOT . '/cases/team');
        exit;
    }

    /**
     * GET /cases/team
     * Dedykowana strona: zespół konsultantów z obszarami odpowiedzialności i obowiązkami.
     */
    public function team(): void
    {
        if ($screen = ShopDashboardScreen::data('support', 'pdb_support', 'consultants')) { $this->view('shop-dashboard/index', $screen); return; }
        $data['team'] = $this->safeFetch([$this->casesService, 'getTeam'], $this->warnings, null, []);
        $this->view('cases/team', $data);
    }

    /**
     * GET /cases/new
     * Formularz nowego zgłoszenia — routing przez obszary odpowiedzialności konsultantów.
     */
    public function newRequest(): void
    {
        if ($screen = ShopDashboardScreen::data('support', 'pdb_support', 'nouvelle')) { $this->view('shop-dashboard/index', $screen); return; }
        $user   = \GlobalRegistry::get('user');
        $idShop = $user?->getIdShop();

        $data['topics']            = $this->safeFetch([$this->casesService, 'getAvailableTopics'],     $this->warnings, null, []);
        $data['consultantsByTopic'] = $this->safeFetch([$this->casesService, 'buildConsultantsByTopic'], $this->warnings, null, []);
        $data['upcoming']          = $idShop
            ? $this->safeFetch([$this->casesService, 'getUpcomingMeetings'], $this->warnings, [$idShop], [])
            : [];

        $this->view('cases/new', $data);
    }

    /**
     * POST /ajax/cases
     * AJAX endpoint — tworzy nowe zgłoszenie (case_request) i opcjonalnie uploaduje załączniki.
     */
    public function ajaxCreate(): void
    {
        $data  = $_POST;
        $files = $_FILES ?? [];
        $result = $this->casesService->create($data, $files);
        $code = $result['code'] ?? ($result['success'] ? 201 : 422);
        $this->json([
            'ok'          => $result['success'] ?? false,
            'inserted_id' => $result['inserted_id'] ?? null,
            'message'     => $result['description'] ?? ($result['message'] ?? ''),
            'errors'      => $result['errors'] ?? [],
        ], $code)->send();
    }

    /**
     * GET /cases/requests
     * Lista zgłoszeń bieżącego użytkownika z modalem do podglądu szczegółów.
     */
    public function requests(): void
    {
        if ($screen = ShopDashboardScreen::data('support', 'pdb_support', ($_GET['tab'] ?? '') === 'reseau' ? 'reseau' : 'demandes')) { $this->view('shop-dashboard/index', $screen); return; }
        $data['stats']           = $this->safeFetch([$this->casesService, 'getStats'], $this->warnings, null, ['total' => 0, 'by_status' => [], 'by_area' => []]);
        $data['statusOptions']   = $this->casesService->getStatusOptions();
        $data['topics']          = $this->safeFetch([$this->casesService, 'getAvailableTopics'], $this->warnings, null, []);
        $this->view('cases/requests', $data);
    }
    /**
     * GET /ajax/cases
     * Lista zgłoszeń (JSON) — używana przez tabelę w widoku /cases/requests.
     */
    public function ajaxList(): void
    {
        $filters = [
            'status'   => $_GET['status']   ?? null,
            'area_key' => $_GET['area_key'] ?? null,
            'q'        => $_GET['q']        ?? null,
        ];
        $items = $this->casesService->listRequests($filters);
        $stats = $this->casesService->getStats();
        $this->json(['ok' => true, 'data' => $items, 'stats' => $stats])->send();
    }
    /**
     * GET /ajax/cases/{id}
     * Szczegóły pojedynczego zgłoszenia (JSON) — wypełnia modal.
     */
    public function ajaxDetails(int $id): void
    {
        $details = $this->casesService->getRequestDetails($id);

        if (!$details) {
            $this->json(['ok' => false, 'message' => 'Case not found'], 404)->send();
            return;
        }
        $this->json(['ok' => true, 'data' => $details])->send();
    }
    /**
     * GET /ajax/cases/attachments/{id}/url
     * Presigned URL do pobrania / podglądu załącznika.
     */
    public function ajaxAttachmentUrl(int $id): void
    {
        $url = $this->casesService->getAttachmentUrl($id);
        if (!$url || empty($url['url'])) {
            $this->json(['ok' => false, 'message' => 'Attachment not found'], 404)->send();
            return;
        }
        $this->json(['ok' => true, 'data' => $url])->send();
    }
}
