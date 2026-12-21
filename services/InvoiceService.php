<?php

namespace App\User\Services;

use App\User\Repositories\InvoiceRepository;

class InvoiceService
{
    private $invoiceRepository;

    public function __construct(
        InvoiceRepository $invoiceRepository
    )
    {
        $this->invoiceRepository = $invoiceRepository;
    }

    public function generateFromTicket($data) {
        $data['id_shop'] = \GlobalRegistry::get('user')->getIdShop();

        return $this->invoiceRepository->generateFromTicket($data);
    }

    public function getForCorrection($id)
    {
        return $this->invoiceRepository->getLatestCorrection($id);
    }

    public function getById($id, $include = [], $withCorrections = false)
    {
        return $this->invoiceRepository->getById($id, $include, $withCorrections);
    }

    public function generateFromDeferral($data) {
        $data['id_shop'] = \GlobalRegistry::get('user')->getIdShop();
        return $this->invoiceRepository->generateFromDeferral($data);
    }


    public function getSplittedClients($clients)
    {
        $data['b2b_client'] = [];
        $data['b2c_client'] = [];

        if(!empty($clients)){
            foreach ($clients as $client){
                if($client->getIsB2B() == 1){
                    array_push($data['b2b_client'], $client);
                } else {
                    array_push($data['b2c_client'], $client);
                }
            }
        }

        if(!empty($data['b2b_client'])){
            usort($data['b2b_client'], function($a, $b) {
                return strcmp($a->getCompanyName() ?? '', $b->getCompanyName() ?? '');
            });
        }

        if(!empty($data['b2c_client'])){
            usort($data['b2c_client'], function($a, $b) {
                return strcmp($a->getName() ?? '', $b->getName() ?? '');
            });
        }

        return $data;
    }


    public function getSplittedClientsWithInvoice()
    {
        $clients = $this->invoiceRepository->getClientsWithInvoice(\GlobalRegistry::get('user')->getIdShop());
        return $this->getSplittedClients($clients);
    }

    public function getSplittedClientsWithUnpaidInvoice()
    {
        $clients = $this->invoiceRepository->getClientsWithUnpaidInvoice(\GlobalRegistry::get('user')->getIdShop());
        return $this->getSplittedClients($clients);
    }

    /**
     * Zwraca listę B2B klientów z nieopłaconymi fakturami wraz z ich liczbą (unpaid_count).
     * Dane używane w modalu Payment Reminders.
     */
    public function getB2BClientsWithUnpaidCount(): array
    {
        $idShop  = \GlobalRegistry::get('user')->getIdShop();
        $clients = $this->invoiceRepository->getClientsWithUnpaidInvoice($idShop);

        $result = [];
        foreach ($clients as $client) {
            if (!$client->getIsB2B()) {
                continue;
            }
            $unpaidInvoices = $this->invoiceRepository->getClientUnpaidInvoices($idShop, $client->getId());
            $result[] = [
                'id'           => $client->getId(),
                'company_name' => $client->getCompanyName(),
                'unpaid_count' => count($unpaidInvoices),
            ];
        }

        // Sortuj rosnąco po nazwie
        usort($result, fn($a, $b) => strcmp($a['company_name'] ?? '', $b['company_name'] ?? ''));

        return $result;
    }

    public function getUnpaidDeferral()
    {
        $invoices = $this->invoiceRepository->getUnpaidDeferral(\GlobalRegistry::get('user')->getIdShop());
        if(!empty($invoices)){
            usort($invoices, function($a, $b) {
                return strcmp($b->getInvoicedDate(), $a ->getInvoicedDate());
            });
        }

        return $invoices;
    }

    public function getB2BInvoices()
    {
        $invoices = $this->invoiceRepository->getB2BInvoices(\GlobalRegistry::get('user')->getIdShop());
        if(!empty($invoices)){
            usort($invoices, function($a, $b) {
                return strcmp($b->getInvoicedDate(), $a ->getInvoicedDate());
            });
        }

        return $invoices;
    }

    public function getAllInvoices(?string $date_from = null, ?string $date_to = null)
    {
        $invoices = $this->invoiceRepository->getAllInvoices(
            \GlobalRegistry::get('user')->getIdShop(),
            $date_from,
            $date_to
        );
        if (!empty($invoices)) {
            usort($invoices, fn($a, $b) => strcmp($b->getInvoicedDate(), $a->getInvoicedDate()));
        }
        return $invoices;
    }

    public function getLastYearInvoices()
    {
        $date_to   = date('Y-m-d');
        $date_from = date('Y-m-d', strtotime('-1 year'));
        return $this->getAllInvoices($date_from, $date_to);
    }

    public function getB2BDeferrals()
    {
        return $this->invoiceRepository->getB2BDeferrals(\GlobalRegistry::get('user')->getIdShop());
    }

    public function getInvoiceDates()
    {
        $apiResponse = $this->invoiceRepository->getInvoiceDates(\GlobalRegistry::get('user')->getIdShop())['data'];
        if(empty($apiResponse) || !$apiResponse) return [];

        $resp['dates'] = array_unique(array_map(function($date) {
            return $date['invoiced_date'];
        }, $apiResponse));
        sort($resp['dates']);

        $resp['years'] = array_unique(array_map(function($date) {
            return substr($date['invoiced_date'], 0, 4);
        }, $apiResponse));
        sort($resp['years']);

        $resp['year_months'] = array_unique(array_map(function($date) {
            return substr($date['invoiced_date'], 0, 7);
        }, $apiResponse));
        sort($resp['year_months']);


        return $resp;
    }

    public function getInvoiceData($id_invoice)
    {
        return $this->invoiceRepository->getInvoiceData($id_invoice);
    }

    public function getDeferralsByB2CClient($id_client)
    {
        return $this->invoiceRepository->getDeferralsByB2BClient(\GlobalRegistry::get('user')->getIdShop(), $id_client);
    }

    public function patch($id, $data)
    {
        return $this->invoiceRepository->patch($id, $data);
    }

    public function saveInvoiceCorrection($id, $data)
    {
        return $this->invoiceRepository->saveInvoiceCorrection($id, $data);
    }

    public function getClientInvoices($id_client)
    {
        $invoices = $this->invoiceRepository->getClientInvoices(\GlobalRegistry::get('user')->getIdShop(), $id_client);

        if(!empty($invoices)){
            usort($invoices, function($a, $b) {
                return strcmp($b->getInvoicedDate(), $a ->getInvoicedDate());
            });
        }
        return $invoices;
    }

    public function getClientUnpaidInvoices($id_client)
    {
        $invoices = $this->invoiceRepository->getClientUnpaidInvoices(\GlobalRegistry::get('user')->getIdShop(), $id_client);

        if(!empty($invoices)){
            usort($invoices, function($a, $b) {
                return strcmp($b->getInvoicedDate(), $a ->getInvoicedDate());
            });
        }
        return $invoices;
    }

    public function getClientInvoicesByDate($date)
    {
        $invoices = $this->invoiceRepository->getClientInvoicesByDate(\GlobalRegistry::get('user')->getIdShop(), $date);

        if(!empty($invoices)){
            usort($invoices, function($a, $b) {
                return strcmp($b->getInvoicedDate(), $a ->getInvoicedDate());
            });
        }
        return $invoices;
    }

    public function getB2CInvoices()
    {
        $invoices = $this->invoiceRepository->getB2CInvoices(\GlobalRegistry::get('user')->getIdShop());

        if(!empty($invoices)){
            usort($invoices, function($a, $b) {
                return strcmp($b->getInvoicedDate(), $a ->getInvoicedDate());
            });
        }
        return $invoices;
    }

    public function getUniqueB2BClientsWithGeneratedInvoice($invoices)
    {
        $clients = [];

        if(!empty($invoices)){
            foreach ($invoices as $invoice){
                if(!isset($clients[$invoice->getIdClient()])){
                    $clients[$invoice->getIdClient()] = [
                        'id' => $invoice->getIdClient(),
                        'name' => $invoice->getConsigneeName()
                    ];
                }
            }
        }

        return $clients;
    }

    public function getUniqueB2BClientsWithGeneratedDeferral()
    {
        $deferrals = $this->getB2BDeferrals();
        $clients = [];

        if(!empty($deferrals)){
            foreach ($deferrals as $invoice){
                if(!isset($clients[$invoice->getIdClient()])){
                    $clients[$invoice->getIdClient()] = [
                        'id' => $invoice->getIdClient(),
                        'name' => $invoice->getConsigneeName()
                    ];
                }
            }
        }

        return $clients;
    }

    public function getUniqueB2CClientsWithGeneratedInvoice()
    {
        $invoices = $this->getB2CInvoices();
        $clients = [];

        if(!empty($invoices)){
            foreach ($invoices as $invoice){
                if(!isset($clients[$invoice->getIdClient()])){
                    $clients[$invoice->getIdClient()] = [
                        'id' => $invoice->getIdClient(),
                        'name' => $invoice->getConsigneeName()
                    ];
                }
            }
        }

        return $clients;
    }

    public function displayInvoice($id_invoice)
    {
        $resp = $this->invoiceRepository->getInvoicePDF($id_invoice);

        $filename = htmlspecialchars($resp['filename']);

        header('Cache-Control: public');
        header('Content-type: application/pdf');
        header("Content-Disposition: attachment; filename={$filename}");
        header('Content-Length: '.strlen($resp['data']));

        echo $resp['data'];
    }

    public function generateInvoicePDF($id, ?string $language = null)
    {
        return $this->invoiceRepository->getInvoicePDF($id, $language);
    }

    public function generateCorrectionPDF($id, ?string $language = null)
    {
        return $this->invoiceRepository->getCorrectionPDF($id, $language);
    }

    public function displayDeferral($id_invoice)
    {
        $resp = $this->invoiceRepository->getDeferralPDF($id_invoice);

        $filename = htmlspecialchars($resp['filename']);

        header('Cache-Control: public');
        header('Content-type: application/pdf');
        header("Content-Disposition: attachment; filename={$filename}");
        header('Content-Length: '.strlen($resp['data']));

        echo $resp['data'];
    }


    public function getDeferralDocument($id_invoice)
    {
        return $this->invoiceRepository->getDeferralPDF($id_invoice);
    }

    public function paidDeferral($data)
    {
        return $this->invoiceRepository->paidDeferral($data);
    }

    public function getGroupedInvoicesPDF($invoices)
    {
        return $this->invoiceRepository->getGroupedInvoicesPDF($invoices);
    }

    public function displayOverviewMonthYear($yearMonth)
    {
        $yearMonth = explode("-", $yearMonth);

        $resp = $this->invoiceRepository->getInovicesOverviewMonthYearPDF($yearMonth[0], $yearMonth[1], \GlobalRegistry::get('user')->getIdShop());

        $filename = htmlspecialchars($resp['filename']);

        header('Cache-Control: public');
        header('Content-type: application/pdf');
        header("Content-Disposition: attachment; filename={$filename}");
        header('Content-Length: '.strlen($resp['data']));

        echo $resp['data'];
    }

    public function getB2BInvoicesByDate(string $date)
    {
        $invoices = $this->invoiceRepository->getB2BInvoicesByDate(\GlobalRegistry::get('user')->getIdShop(), $date);
        if (!empty($invoices)) {
            usort($invoices, fn($a, $b) => strcmp($b->getInvoicedDate(), $a->getInvoicedDate()));
        }
        return $invoices;
    }

    public function getB2BInvoicesByYearMonth(string $yearMonth)
    {
        $invoices = $this->invoiceRepository->getB2BInvoicesByYearMonth(\GlobalRegistry::get('user')->getIdShop(), $yearMonth);
        if (!empty($invoices)) {
            usort($invoices, fn($a, $b) => strcmp($b->getInvoicedDate(), $a->getInvoicedDate()));
        }
        return $invoices;
    }

    public function invoiceDeliveryChannel(int $id): array
    {
        return $this->invoiceRepository->invoiceDeliveryChannel($id);
    }

    public function peppolArchive(int $id, ?int $attempt = null): array
    {
        return $this->invoiceRepository->peppolArchive($id, $attempt);
    }

    public function sendInvoiceByPeppol($id)
    {
        return $this->invoiceRepository->sendInvoiceByPeppol($id);
    }

    public function sendCorrectionByPeppol($id)
    {
        return $this->invoiceRepository->sendCorrectionByPeppol($id);
    }

    public function getTransactions($id)
    {
        return $this->invoiceRepository->getTransactions($id);
    }
}