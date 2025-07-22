<?php

namespace App\User\Services;

use App\User\Repositories\ZDocRepository;

class ZDocService
{
    private $zDocRepository;

    /**
     * @param ZDocRepository $zDocRepository
     */
    public function __construct(
        ZDocRepository $zDocRepository
    )
    {
        $this->zDocRepository = $zDocRepository;
    }


    public function displayZDocDaily($date)
    {
        $resp = $this->zDocRepository->getZDocDailyPDF($date, \GlobalRegistry::get('user')->getIdShop());
        $filename = htmlspecialchars($resp['filename']);

        header('Cache-Control: public');
        header('Content-type: application/pdf');
        header("Content-Disposition: attachment; filename={$filename}.pdf");
        header('Content-Length: '.strlen($resp['data']));

        echo $resp['data'];
    }

    public function displayZDocMonthYear($yearMonth)
    {
        $yearMonth = explode("-", $yearMonth);

        $resp = $this->zDocRepository->getZDocMonthYearPDF($yearMonth[0], $yearMonth[1], \GlobalRegistry::get('user')->getIdShop());

        $filename = htmlspecialchars($resp['filename']);

        header('Cache-Control: public');
        header('Content-type: application/pdf');
        header("Content-Disposition: attachment; filename={$filename}.pdf");
        header('Content-Length: '.strlen($resp['data']));

        echo $resp['data'];
    }
}