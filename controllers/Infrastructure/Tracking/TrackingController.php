<?php
namespace App\User\Controllers\Infrastructure\Tracking;

use App\User\Controllers\Controller;
use App\User\Services\Infrastructure\Tracking\TrackingService;
use Symfony\Component\HttpFoundation\Request;

class TrackingController extends Controller
{

    public function __construct(
        private TrackingService $trackingService
    )
    {
    }

    public function saveTrackingLogToFile()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 200);
        }

        $resp = $this->trackingService->saveTrackingLogToFile($data);
        return $this->json($resp, $resp['code']);
    }
}
