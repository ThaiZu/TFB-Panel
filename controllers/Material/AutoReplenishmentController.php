<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Controllers\_404;
use App\User\Core\AutoReplenishment;
use App\User\Services\AutoReplenishmentService;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Onglet « Commande automatique SL Food » des commandes fournisseurs (TEST seulement, voir AutoReplenishment).
 * La page affiche la proposition ; la commande validée part par l'envoi de l'assistant « Nouvelle commande ».
 */
class AutoReplenishmentController extends Controller
{
    public function __construct(private AutoReplenishmentService $service)
    {
    }

    public function index()
    {
        if (!AutoReplenishment::enabled(\GlobalRegistry::get('appMode') ?? 'panel')) {
            http_response_code(404);
            (new _404())->index();
            return;
        }
        header('Cache-Control: private, no-store');
        $supplier = isset($_GET['supplier']) && ctype_digit((string)$_GET['supplier']) ? (int)$_GET['supplier'] : null;
        $now = new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get()));
        $data = $this->safeFetch([$this->service, 'build'], $this->warnings, [$supplier, $now], ['error' => 'auto_load_error']);
        $assets = [];
        foreach (['css' => 'css/franchise-ui/auto-replenishment.css', 'js' => 'js/material-orders/auto-replenishment.js'] as $key => $file) {
            $assets[$key] = substr(hash_file('sha256', __DIR__ . '/../../public/assets/' . $file), 0, 12);
        }
        $this->view('order/auto_replenishment', ['auto' => $data ?: ['error' => 'auto_load_error'], 'autoAssets' => $assets]);
    }
}
