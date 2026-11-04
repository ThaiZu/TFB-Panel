<?php
declare(strict_types=1);

namespace App\User\Controllers\Production {
    function header(string $value, bool $replace = true, int $status = 0): void
    {
        $GLOBALS['productionHeaders'][] = [$value, $status];
    }
}
namespace {
    require_once __DIR__.'/../../public/vendor/autoload.php';
    require_once __DIR__.'/../../core/ApiClient.php';
    define('ROOT', 'https://panel.test/panel');
    $container = require __DIR__.'/../../core/bootstrap.php';
    $container->set(\App\User\Core\ApiClient::class, new class extends \App\User\Core\ApiClient { public function __construct() {} });
    $controller = $container->get(\App\User\Controllers\Production\ProductionController::class);
    $cases = [
        [[], ROOT.'/production/weekly-template'],
        [['url'=>'production'], ROOT.'/production/weekly-template'],
        [['url'=>'production', 'date'=>'2026-11-02'], ROOT.'/production/weekly-template?date=2026-11-02'],
        [['date'=>'2026-11-02'], ROOT.'/production/weekly-template?date=2026-11-02'],
        [['date'=>"x\r\nLocation: https://other.test"], ROOT.'/production/weekly-template?date=x%0D%0ALocation%3A%20https%3A%2F%2Fother.test'],
    ];
    foreach ($cases as [$query, $target]) {
        $_GET = $query; $GLOBALS['productionHeaders'] = [];
        $controller->index();
        if (!in_array(['Location: '.$target, 302], $GLOBALS['productionHeaders'], true)) throw new \RuntimeException('Default production destination');
    }
    echo "Production default navigation: 5 redirect checks PASS\n";
}
