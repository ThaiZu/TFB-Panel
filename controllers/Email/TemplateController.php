<?php

namespace App\User\Controllers\Email;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use Symfony\Component\HttpFoundation\Request;

class TemplateController extends Controller
{
    private $emailTemplateService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->emailTemplateService = $serviceFactory->createEmailTemplateService();
    }

    public function invoice()
    {
        $this->renderTemplate('invoice', 'email/template/invoice');
    }
    public function offer()
    {
        $this->renderTemplate('offer', 'email/template/offer');
    }
    public function materialOrder()
    {
        $this->renderTemplate('material_order', 'email/template/material_order');
    }
    public function softPaymentReminder()
    {
        $this->renderTemplate('soft_payment_reminder', 'email/template/soft_reminder');
    }
    public function hardPaymentReminder()
    {
        $this->renderTemplate('hard_payment_reminder', 'email/template/hard_reminder');
    }

    public function updateTemplate($idTemplate)
    {
        $request = Request::createFromGlobals();
        $data = $this->getJson($request);

        $response = $this->emailTemplateService->patch($idTemplate, $data);
        return $this->json($response, $response['code']);
    }

    private function renderTemplate(string $type, string $view): void
    {
        if ($screen = ShopDashboardScreen::data('settings', 'pdb_settings', 'modeles')) {
            $screen['screenConfig']['model'] = $type;
            $this->view('shop-dashboard/index', $screen);
            return;
        }
        $locale = $this->getTemplateLocale();
        $this->view($view, [
            'template' => $this->emailTemplateService->getByType($type, $locale),
            'template_locale' => $locale,
        ]);
    }

    private function getTemplateLocale(): string
    {
        $locale = strtolower(trim((string)($_GET['locale'] ?? 'fr')));
        $locale = explode('-', str_replace('_', '-', $locale))[0] ?? 'fr';

        return in_array($locale, ['fr', 'nl', 'en', 'pl'], true) ? $locale : 'fr';
    }

}
