<?php
declare(strict_types=1);

namespace App\User\Controllers\Franchise;

use App\User\Controllers\Controller;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

/** Pages that exist only in the new shell: figures by period, idle times, sales analysis, product growth, QR codes, tasks of the day, action plan and Monday briefing. */
final class ShopFiguresController extends Controller
{
    public function week(): void { $this->show('figures', 'pdb_week', 'semaine'); }
    public function month(): void { $this->show('figures', 'pdb_month', 'mois'); }
    public function year(): void { $this->show('figures', 'pdb_year', 'annee'); }
    public function idle(): void { $this->show('figures', 'pdb_idle', 'morts'); }
    public function growth(): void { $this->show('growth', 'pdb_products', 'developpement'); }
    public function analysis(): void { $this->show('analysis', 'pdb_analysis', ''); }
    public function qrCodes(): void { $this->show('qr', 'pdb_qr', ''); }
    public function tasks(): void { $this->show('tasks', 'pdb_tasks', ''); }
    public function actionPlan(): void { $this->show('action-plan', 'pdb_actions', ''); }
    public function briefing(): void { $this->show('briefing', 'pdb_briefing', ''); }

    /** No previous page of the Panel to fall back on: without the new shell, the sales page opens. */
    private function show(string $screen, string $title, string $page): void
    {
        if ($data = ShopDashboardScreen::data($screen, $title, $page)) { $this->view('shop-dashboard/index', $data); return; }
        header('Location: ' . ROOT . '/statistics/sales', true, 302);
    }
}
