<?php
namespace App\User\Services\Cases;

use App\User\Models\Consultant\ConsultantModel;
use App\User\Models\Communication\MeetingModel;
use App\User\Repositories\Cases\CaseRequestRepository;
use App\User\Repositories\Consultant\ConsultantRepository;
use App\User\Repositories\Communication\MeetingRepository;

/**
 * Serwis obsługujący widok startowy modułu Cases w aplikacji panel.
 *
 * Pierwsza iteracja: wyłącznie warstwa prezentacyjna —
 *   — getTeam()           → lista aktywnych konsultantów z obszarami
 *   — getUpcomingForShop() → nadchodzące spotkania dla bieżącego sklepu
 *
 * Kolejne iteracje rozbudują serwis o logikę tworzenia i zarządzania case'ami.
 */
class CasesService
{
    public function __construct(
        private ConsultantRepository  $consultantRepository,
        private MeetingRepository     $meetingRepository,
        private CaseRequestRepository $caseRequestRepository,
    ) {}

    /**
     * Zwraca aktywny zespół konsultantów wraz z ich obszarami odpowiedzialności.
     *
     * @return ConsultantModel[]
     */
    public function getTeam(): array
    {
        return $this->consultantRepository->getActiveTeam();
    }

    /**
     * Buduje mapę routingu: area_key → dane konsultanta.
     * Używana przez formularz nowego zgłoszenia do automatycznego przypisania konsultanta.
     *
     * Format wyjściowy:
     * [
     *   'sales' => [
     *     'area_key'   => 'sales',
     *     'area_label' => 'Sprzedaż',
     *     'consultant' => ['membership_id' => 1, 'full_name' => '...', 'initials' => '...', 'position' => '...']
     *   ],
     *   ...
     * ]
     *
     * @return array<string, array>
     */
    public function buildRoutingMap(): array
    {
        $team = $this->getTeam();
        $map  = [];

        foreach ($team as $consultant) {
            foreach ($consultant->getAreas() as $area) {
                $key = $area['key'] ?? $area['area_key'] ?? null;
                if (!$key || isset($map[$key])) {
                    continue; // pierwszy konsultant per obszar wygrywa
                }
                $map[$key] = [
                    'area_key'    => $key,
                    'area_label'  => $area['label'] ?? $key,
                    'consultant'  => [
                        'membership_id' => $consultant->getMembershipId(),
                        'full_name'     => $consultant->getFullName(),
                        'initials'      => $consultant->getInitials(),
                        'position'      => $consultant->getPositionName() ?? '',
                    ],
                ];
            }
        }

        return $map;
    }

    /**
     * Buduje mapę: area_key → lista WSZYSTKICH konsultantów posiadających ten obszar.
     * Używana przez formularz, by pokazać wszystkich konsultantów mogących zająć się
     * sprawą (nie wskazujemy jednego konkretnego — przypisanie należy do administratora).
     *
     * Format wyjściowy:
     * [
     *   'sales' => [
     *     'area_key'    => 'sales',
     *     'area_label'  => 'Sprzedaż',
     *     'consultants' => [
     *        ['membership_id' => 1, 'full_name' => '...', 'initials' => '...', 'position' => '...', 'email' => '...'],
     *        ...
     *     ]
     *   ]
     * ]
     *
     * @return array<string, array>
     */
    public function buildConsultantsByTopic(): array
    {
        $team = $this->getTeam();
        $map  = [];

        foreach ($team as $consultant) {
            foreach ($consultant->getAreas() as $area) {
                $key = $area['key'] ?? $area['area_key'] ?? null;
                if (!$key) {
                    continue;
                }

                if (!isset($map[$key])) {
                    $map[$key] = [
                        'area_key'    => $key,
                        'area_label'  => $area['label'] ?? $key,
                        'consultants' => [],
                    ];
                }

                $map[$key]['consultants'][] = [
                    'membership_id' => $consultant->getMembershipId(),
                    'full_name'     => $consultant->getFullName(),
                    'initials'      => $consultant->getInitials(),
                    'position'      => $consultant->getPositionName() ?? '',
                    'email'         => $consultant->getEmail() ?? '',
                ];
            }
        }

        return $map;
    }

    /**
     * Zwraca unikalną listę obszarów (do dropdownu tematów).
     * Tylko obszary faktycznie przypisane do aktywnych konsultantów.
     *
     * @return array<array{key: string, label: string}>
     */
    public function getAvailableTopics(): array
    {
        $byTopic = $this->buildConsultantsByTopic();
        $topics  = [];
        foreach ($byTopic as $entry) {
            $topics[] = [
                'key'   => $entry['area_key'],
                'label' => $entry['area_label'],
            ];
        }
        // sortuj alfabetycznie po label
        usort($topics, fn($a, $b) => strcmp($a['label'], $b['label']));
        return $topics;
    }

    /**
     * Zwraca nadchodzące spotkania dla podanego sklepu.
     *
     * @return MeetingModel[]
     */
    public function getUpcomingMeetings(int $idShop): array
    {
        return $this->meetingRepository->getUpcomingForShop($idShop);
    }

    /**
     * Tworzy nowy case_request przez API.
     */
    public function create(array $data, array $files = []): array
    {
        $user   = \GlobalRegistry::get('user');
        $shopId = $user?->getIdShop();
        $payload = [
            'area_key'    => trim($data['area_key']    ?? ''),
            'title'       => trim($data['title']       ?? ''),
            'description' => trim($data['description'] ?? ''),
            'context'     => isset($data['context']) && $data['context'] !== '' ? trim($data['context']) : null,
            'id_meeting'  => isset($data['id_meeting']) && $data['id_meeting'] !== '' ? (int)$data['id_meeting'] : null,
        ];
        if ($shopId) {
            $payload['shop_id'] = $shopId;
        }
        return $this->caseRequestRepository->create($payload, $files);
    }

    /**
     * Lista zgłoszeń bieżącego użytkownika (lub jego sklepu).
     *
     * @return array Lista rekordów (każdy: ref, area_key, status, title, requester_name,
     *               consultant_name, meeting_*, created_at...)
     */
    public function listRequests(array $filters = []): array
    {
        $response = $this->caseRequestRepository->list($filters);
        $items = $response['data'] ?? [];
        return is_array($items) ? $items : [];
    }
    /**
     * Statystyki zgłoszeń (do nagłówka i filtrowania badge'ów).
     *
     * @return array{total:int, by_status:array<string,int>, by_area:array<string,int>}
     */
    public function getStats(): array
    {
        $response = $this->caseRequestRepository->getStats();
        $data = $response['data'] ?? [];
        return [
            'total'     => (int)($data['total']     ?? 0),
            'by_status' => (array)($data['by_status'] ?? []),
            'by_area'   => (array)($data['by_area']   ?? []),
        ];
    }
    /**
     * Szczegóły zgłoszenia + zasoby pomocnicze do wyświetlenia w modalu
     * (URL podglądu obrazów dołącza się leniwie z poziomu klienta przez
     * osobny endpoint `getAttachmentUrl`).
     */
    public function getRequestDetails(int $id): ?array
    {
        $response = $this->caseRequestRepository->getById($id);
        $data = $response['data'] ?? null;
        if (!is_array($data) || empty($data)) {
            return null;
        }
        return $data;
    }
    /**
     * Presigned URL do pobrania pliku załącznika.
     */
    public function getAttachmentUrl(int $attachmentId): ?array
    {
        $response = $this->caseRequestRepository->getAttachmentUrl($attachmentId);
        $data = $response['data'] ?? null;
        return is_array($data) ? $data : null;
    }
    /**
     * Stała mapa dostępnych statusów (do badge'ów filtrów).
     * Spójna z ALLOWED_STATUSES po stronie API.
     */
    public function getStatusOptions(): array
    {
        return [
            'NEW'         => ['label' => panelMessage('case_new'), 'color' => 'blue'],
            'IN_PROGRESS' => ['label' => panelMessage('case_in_progress'), 'color' => 'yellow'],
            'RESOLVED'    => ['label' => panelMessage('case_resolved'), 'color' => 'green'],
            'CLOSED'      => ['label' => panelMessage('case_closed'), 'color' => 'gray'],
            'CANCELLED'   => ['label' => panelMessage('case_cancelled'), 'color' => 'red'],
        ];
    }
}
