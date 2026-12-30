<?php
declare(strict_types=1);

namespace App\User\Controllers\Franchise;

use App\User\Controllers\Controller;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

/**
 * Pages that exist only in the new shell: figures by period, idle times, sales analysis, product growth, QR codes, sales and orders for the production, tasks of the day, action plan, Monday briefing, loyalty,
 * promotions, the mailbox, and the pages still to come (absences, rotations, bonuses, cash plan, budget, vault, social networks,
 * catalogue, automatic messages, training), the order form and the business card. */
final class ShopFiguresController extends Controller
{
    public function week(): void { $this->show('figures', 'pdb_week', 'semaine'); }
    public function month(): void { $this->show('figures', 'pdb_month', 'mois'); }
    public function year(): void { $this->show('figures', 'pdb_year', 'annee'); }
    public function idle(): void { $this->show('figures', 'pdb_idle', 'morts'); }
    public function growth(): void { $this->show('growth', 'pdb_products', 'developpement'); }
    public function analysis(): void { $this->show('analysis', 'pdb_analysis', ''); }
    public function qrCodes(): void { $this->show('qr', 'pdb_qr', ''); }
    public function productionNeeds(): void { $this->show('production', 'pdb_production', 'besoins'); }
    public function tasks(): void { $this->show('tasks', 'pdb_tasks', ''); }
    public function actionPlan(): void { $this->show('action-plan', 'pdb_actions', ''); }
    public function briefing(): void { $this->show('briefing', 'pdb_briefing', ''); }
    public function loyalty(): void { $this->show('loyalty', 'pdb_loyalty', 'p'); }
    public function loyaltyCards(): void { $this->show('loyalty', 'pdb_loyalty_cards', 'c'); }
    public function promotions(): void { $this->show('promotions', 'pdb_promos', ''); }
    public function absences(): void { $this->show('previews', 'pdb_team_absences', 'absences'); }
    public function rotations(): void { $this->show('previews', 'pdb_team_rotations', 'roulements'); }
    public function bonuses(): void { $this->show('previews', 'pdb_team_bonus', 'primes'); }
    public function cash(): void { $this->show('previews', 'pdb_cash', 'tresorerie'); }
    public function budget(): void { $this->show('previews', 'pdb_c_budget', 'budget'); }
    public function vault(): void { $this->show('previews', 'pdb_vault', 'coffre'); }
    public function orderForm(): void { $this->show('order-form', 'pdb_order_form', ''); }
    public function businessCards(): void { $this->show('cards', 'pdb_cards', ''); }
    public function social(): void { $this->show('previews', 'pdb_social', 'reseaux'); }
    public function catalogue(): void { $this->show('previews', 'pdb_catalogue', 'catalogue'); }
    public function mailbox(): void { $this->show(...ShopDashboardScreen::mailbox()); }
    public function mailboxSettings(): void { $this->show(...ShopDashboardScreen::mailboxSettings()); }
    public function emailFooter(): void { $this->show('settings', 'pdb_settings', 'pied'); }
    public function messages(): void { $this->show('previews', 'pdb_z_auto', 'messages'); }
    public function training(): void { $this->show('previews', 'pdb_f_training', 'formations'); }

    /** No previous page of the Panel to fall back on: without the new shell, the sales page opens. */
    private function show(string $screen, string $title, string $page): void
    {
        if ($data = ShopDashboardScreen::data($screen, $title, $page)) { $this->view('shop-dashboard/index', $data); return; }
        header('Location: ' . ROOT . '/statistics/sales', true, 302);
    }
}
