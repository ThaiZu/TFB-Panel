<?php
declare(strict_types=1);

use App\User\Controllers\Shop\ShopController;
use App\User\Core\FranchiseCsrf;
use App\User\Models\Shop\ShopModel;
use App\User\Services\Peppol\PeppolService;
use App\User\Services\ShopService;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

require __DIR__.'/../public/vendor/autoload.php';

function checkParticipant(bool $ok): void {
    if (!$ok) throw new RuntimeException('check failed at '.debug_backtrace()[0]['line']);
}

$token = FranchiseCsrf::token();
GlobalRegistry::set('user',new class { public function getIdShop() { return 7; } });
$service = new class extends PeppolService {
    public int $calls = 0;
    public function __construct() {}
    public function generatePeppolParticipants() {
        $this->calls++;
        return ['success'=>false,'code'=>409];
    }
};
$controller = new ShopController(new class extends ShopService { public function __construct() {} },$service);
checkParticipant($controller->ajaxGeneratePeppolParticipants()->getStatusCode() === 403);
$_SERVER['HTTP_X_CSRF_TOKEN'] = $token;
$_SERVER['HTTP_X_SHOP_ID'] = '8';
checkParticipant($controller->ajaxGeneratePeppolParticipants()->getStatusCode() === 409);
checkParticipant($service->calls === 0);
$_SERVER['HTTP_X_SHOP_ID'] = '7';
checkParticipant($controller->ajaxGeneratePeppolParticipants()->getStatusCode() === 409 && $service->calls === 1);

$twig = new Environment(new ArrayLoader([
    'layouts/operations.twig'=>'{% block content %}{% endblock %}{% block scripts %}{% endblock %}',
    'view'=>file_get_contents(__DIR__.'/../views/shop/current_information.twig'),
]));
foreach (['pl','fr','it','nl','en'] as $lang) {
    $labels = json_decode(file_get_contents(__DIR__.'/../public/resources/lang/page/'.$lang.'/shop.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ([[],[0],[1],[1,0]] as $states) {
        $rows = array_map(fn($active)=>['identifier'=>'<test>', 'is_active'=>$active],$states);
        $html = $twig->render('view',['shop'=>ShopModel::fromArray(['id'=>7,'peppol_identifiers'=>$rows]),
            'translations'=>$labels,'peppol_csrf'=>$token]);
        checkParticipant(str_contains($html,'id="register-peppol"') === ($states !== [1]));
        checkParticipant(!str_contains($html,'<test>'));
        if (in_array(0,$states,true)) checkParticipant(str_contains($html,$labels['inactive']));
        checkParticipant(str_contains($html,$token) && str_contains($html,"'X-Shop-Id':'7'"));
        checkParticipant(strpos($html,'window.confirm(') < strpos($html,"await api('/ajax/peppol-participants/generate'"));
    }
}
echo "Participant form passed\n";
