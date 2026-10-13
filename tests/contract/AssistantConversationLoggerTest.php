<?php
require_once __DIR__.'/../../public/vendor/autoload.php';
require_once __DIR__.'/../../core/GlobalRegistry.php';
require_once __DIR__.'/../../services/Assistant/AssistantConversationLogger.php';
use App\User\Core\ApiClient;
use App\User\Services\Assistant\AssistantConversationLogger;
$api = new class extends ApiClient {
    public array $calls = [];
    public bool $fail = false;
    public function __construct() {}
    public function post($endpoint, $data, ?int $timeoutMs = null) {
        $this->calls[] = [$endpoint,$data,$timeoutMs];
        if ($this->fail) throw new RuntimeException('simulated outage');
        return ['success'=>true];
    }
};
function checkLog($condition, $message) { if (!$condition) throw new RuntimeException($message); }
session_start();
GlobalRegistry::set('user',new class { public function getIdShop(){return 2;} public function getId(){return 12;} });
$logger = new AssistantConversationLogger($api);
$answer = ['answer'=>'Cześć!', 'links'=>[], 'source'=>'friendly'];
$logger->record('Cześć', $answer);
$logger->record('Dziękuję', $answer);
checkLog($api->calls[0][1]['conversation_key']===$api->calls[1][1]['conversation_key'], 'Session grouping failed');
checkLog($api->calls[0][1]['exchange_key']!==$api->calls[1][1]['exchange_key'], 'Exchange IDs collided');
checkLog($api->calls[0][2]===2000, 'Timeout missing');
$_SESSION['assistant_conversation']['last_at'] = time()-1801;
$logger->record('Hej', $answer);
checkLog($api->calls[1][1]['conversation_key']!==$api->calls[2][1]['conversation_key'], 'Idle session not rotated');
GlobalRegistry::set('user',new class { public function getIdShop(){return 3;} public function getId(){return 12;} });
$logger->record('Hej', $answer);
checkLog($api->calls[2][1]['conversation_key']!==$api->calls[3][1]['conversation_key'], 'Shop change not isolated');
$api->fail = true;
$logger->record('Outage', $answer);
GlobalRegistry::set('user', null);
$logger->record('Anonymous', $answer);
checkLog(count($api->calls)===5, 'Anonymous conversation logged');
session_destroy();
echo "PASS: session grouping, expiry, shop isolation, timeout, failure tolerance, anonymous exclusion\n";
