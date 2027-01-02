<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use App\User\Core\ApiClient;
use App\User\Models\EmployeeModel;
use App\User\Services\B2B\BelgianCompanyRegister;
use LogicException;

/**
 * The shop dashboard screens of the Panel (orders, preparation, delivery routes, offices, production, till, invoices, costs, royalties, reports, products, purchases, complaints, clients, offers, competitors, team, marketing, webshop, support, settings, sales figures, tasks of the day, Monday briefing, loyalty, promotions, mailbox of the shop).
 *
 * The modules next to this file are ported from the shop dashboard with their rules unchanged; gateway.php replaces
 * its connection to TF Buddy with the Panel session. One request, one shop: the shop of the signed-in user.
 */
final class ShopDashboard
{
    private static ?ApiClient $api = null;
    private static int $shop = 0;
    private static ?int $employee = null;
    /** @var array<string, mixed> body of the current request */
    public static array $body = [];
    /** The official record of Belgian companies; a test puts its own here. */
    public static ?BelgianCompanyRegister $companies = null;
    /** Opens a session at the mail server: (server, address, password) → BmImap; a test puts its own here. @var callable|null */
    public static mixed $mailbox = null;
    /** Hands one e-mail over: (server, address, password, from, recipients, message); a test puts its own here. @var callable|null */
    public static mixed $smtp = null;

    public static function open(ApiClient $api, int $shop, ?int $employee, array $body = []): void
    {
        foreach (['gateway', 'common', 'order_state', 'offices', 'orders', 'preparation', 'deliveries', 'production',
            'till', 'invoices', 'royalties', 'reports', 'report_files', 'documents', 'costs', 'cost_screen', 'products',
            'purchases', 'complaint_rules', 'complaints', 'competitors', 'competition', 'competition_photos', 'campaigns', 'webshop', 'support', 'settings', 'email_footer',
            'staff', 'team', 'team_record', 'team_data', 'attendance', 'person_report', 'person_report_pdf', 'week_assistant', 'client_cleanup', 'offers', 'offers_data', 'offer_pdf', 'offer_sheet', 'receipt', 'files',
            'readings', 'monthly_readings', 'sales_rules', 'idle', 'analysis', 'day_figures', 'period_figures', 'period_comparison', 'production_needs', 'channel_figures', 'frequency', 'figures', 'tasks', 'briefing_rules', 'briefing', 'loyalty', 'promotions', 'promotion_sales', 'marketing', 'mail_protocol', 'mail_sorting', 'mailbox', 'mail_sending'] as $module) {
            require_once __DIR__ . '/' . $module . '.php';
        }
        self::$api = $api;
        self::$shop = $shop;
        self::$employee = $employee;
        unset($body['shop']);
        self::$body = $body;
        // The modules read the shop from the request; whatever the browser sent, it is the shop of the session.
        $_GET['shop'] = (string) $shop;
    }

    public static function api(): ApiClient { return self::$api ?? throw new LogicException('Shop dashboard not opened'); }
    public static function companies(): BelgianCompanyRegister { return self::$companies ??= new BelgianCompanyRegister(); }
    public static function shop(): int { return self::$shop; }
    /** The signed-in employee, whom TF Buddy records on an order. */
    public static function employee(): ?int { return self::$employee; }

    /** The answer to one call of a screen; the HTTP code is set with http_response_code(). */
    public static function handle(string $method, string $path): array
    {
        foreach ([pcoRoute(...), livRoute(...), prpRoute(...), ptfRoute(...), self::offices(...), self::documents(...),
            caiRoute(...), facRoute(...), costRoute(...), redRoute(...), rptRoute(...),
            pdtRoute(...), achRoute(...), rcRoute(...), cnqRoute(...), cpgRoute(...), btqRoute(...), astRoute(...),
            rglRoute(...), pstRoute(...), eqfRoute(...), ptgRoute(...), personReportRoute(...), self::team(...), offerRoute(...), figureRoute(...), freqRoute(...), dayFollowRoute(...), clientValueRoute(...), marketingRoute(...), mailRoute(...)] as $module) {
            $answer = $module($method, $path);
            if ($answer !== null) return $answer;
        }
        http_response_code(404);
        return ['error' => 'route inconnue'];
    }

    /** The receipt for the previous page of the tickets; returns when TF Buddy's own file must be sent. */
    public static function sendReceipt(int $id, string $lang): void
    {
        [$ticket] = caiTicketBrut(self::$shop, $id);
        if ($ticket !== null) sendReceiptSheet(self::$shop, $ticket, $lang);
    }

    /** The yearly report of a person as a PDF; returns the error when it cannot be written. */
    public static function sendPersonReport(EmployeeModel $employee, int $year, string $lang): array
    {
        return sendPersonReport(self::$shop, $employee, $year, $lang);
    }

    /** Each of these sends its file and ends the request, or answers with the error to show. */
    private static function documents(string $method, string $path): ?array
    {
        return match ($method . ' ' . $path) {
            'GET /dashboard/caisse/document' => tillDocument(self::$shop),
            'GET /dashboard/factures/document' => invoiceDocument(self::$shop),
            'GET /dashboard/rapports/document' => reportDocument(self::$shop),
            'GET /dashboard/produits/document' => ep_produits_document(),
            'GET /dashboard/achats/document' => ep_achats_document(),
            default => null,
        };
    }

    private static function team(string $method, string $path): ?array
    {
        return match ($method . ' ' . $path) {
            'GET /dashboard/equipe/carte' => ep_equipe_carte(),
            'POST /dashboard/equipe/postes' => wr_equipe_postes(),
            'GET /dashboard/equipe/planning' => ep_equipe_planning(),
            'GET /dashboard/equipe/planning/pdf' => ep_equipe_planning_pdf(),
            'POST /dashboard/equipe/service' => wr_equipe_service_creer(),
            'PATCH /dashboard/equipe/service' => wr_equipe_service_modifier(),
            'DELETE /dashboard/equipe/service' => wr_equipe_service_supprimer(),
            'GET /dashboard/equipe/semaine/recopie' => ep_equipe_recopie(),
            'GET /dashboard/equipe/semaine/chiffre' => ep_equipe_chiffre(),
            'POST /dashboard/equipe/semaine/creer' => wr_equipe_semaine_creer(),
            default => null,
        };
    }

    /** The clients, the offices, and the requests received from outside the delivery area. */
    private static function offices(string $method, string $path): ?array
    {
        if ($path === '/dashboard/bureaux-dev/hors-zone' && $method === 'GET') return outOfAreaRequests(self::$shop);
        if ($path === '/dashboard/bureaux-dev/hors-zone/statut' && $method === 'POST') return wr_boutique_demande(self::$body, self::$shop);
        if ($path === '/dashboard/clients/nettoyage') return $method === 'POST' ? wr_client_cleanup(self::$shop) : ep_client_cleanup(self::$shop);
        if ($path === '/dashboard/clients/profil' && $method === 'GET') return ep_company_profile(self::$shop);
        return pclRoute($method, $path);
    }
}
