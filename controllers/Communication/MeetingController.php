<?php
namespace App\User\Controllers\Communication;

use App\User\Controllers\Controller;
use App\User\Services\Communication\MeetingService;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class MeetingController extends Controller
{
    public function __construct(
        private MeetingService $meetingService
    ) {}

    /**
     * Harmonogram spotkań — widok główny (nadchodzące + historia).
     */
    public function schedule(): void
    {
        if ($screen = ShopDashboardScreen::data('support', 'pdb_support', 'reunions')) { $this->view('shop-dashboard/index', $screen); return; }
        $data['upcoming'] = $this->safeFetch(
            [$this->meetingService, 'getUpcomingForCurrentShop'],
            $this->warnings
        );
        $data['past'] = $this->safeFetch(
            [$this->meetingService, 'getPastForCurrentShop'],
            $this->warnings
        );

        $this->view('communication/meeting_schedule', $data);
    }

    /**
     * AJAX — wszystkie spotkania (nadchodzące + historia) jako JSON.
     */
    public function ajaxGetAll(): \Symfony\Component\HttpFoundation\JsonResponse
    {
        $meetings = $this->safeFetch(
            [$this->meetingService, 'getMeetingsForCurrentShop'],
            $this->warnings
        );
        return $this->json(['data' => $meetings]);
    }
}

