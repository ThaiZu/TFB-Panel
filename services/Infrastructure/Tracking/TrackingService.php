<?php
namespace App\User\Services\Infrastructure\Tracking;

class TrackingService
{
    public  function saveTrackingLogToFile($events)
    {
        if (!is_array($events)) exit;

        $filename = __DIR__ . "/../../../logs/tracking/" . date("Y-m-d") . ".log";

        $lines = "";
        foreach ($events as $event) {

            // scalasz event + meta
            $record = array_merge($event, [
                'id_shop'  => \GlobalRegistry::get("user")->getIdShop(),
                'id_user'  => \GlobalRegistry::get("user")->getId()
            ]);

            $lines .= json_encode($record) . PHP_EOL;
        }

        try {
            file_put_contents(
                $filename,
                $lines,
                FILE_APPEND | LOCK_EX
            );
            return ['code' => 200, 'message' => 'Tracking log saved successfully.'];

        } catch (\Exception $e) {
            return ['code' => 500, 'message' => 'Failed to save tracking log.', 'error' => $e->getMessage()];
        }
    }
}