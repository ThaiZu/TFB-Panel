<?php
require __DIR__ . '/../../core/BrowserTelemetry.php';
use App\User\Core\BrowserTelemetry;
$checks=0;
function check($value,$message){global $checks;if(!$value)throw new RuntimeException($message);$checks++;}
foreach(['PANEL_TELEMETRY_ENABLED','PANEL_TELEMETRY_DSN','PANEL_TELEMETRY_RELEASE','PANEL_TELEMETRY_ENVIRONMENT','PANEL_TELEMETRY_MAX_EVENTS','PANEL_TELEMETRY_SAMPLE_RATE'] as $key)putenv($key);
check(BrowserTelemetry::configuration('product/manage')===null,'Default must be disabled');
putenv('PANEL_TELEMETRY_ENABLED=1');
check(BrowserTelemetry::configuration('product/manage')===null,'Missing DSN/release fails closed');
putenv('PANEL_TELEMETRY_DSN=https://aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa@errors.example.invalid/2');
putenv('PANEL_TELEMETRY_RELEASE=panel@abc123');
$config=BrowserTelemetry::configuration('product/manage');
check($config['screen']==='products','Fixed screen catalog');
check($config['maxEvents']===5 && $config['sampleRate']===1.0,'Bounded defaults');
foreach(['http://aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa@errors.example.invalid/2','https://aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa:admin-secret@errors.example.invalid/2','https://aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa@errors.example.invalid/2?token=SECRET','https://aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa@errors.example.invalid/2#SECRET',"https://aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa@errors.example.invalid/2\n"] as $dsn){
 putenv('PANEL_TELEMETRY_DSN='.$dsn);
 check(BrowserTelemetry::configuration('dashboard')===null,'Reject unsafe DSN');
}
putenv('PANEL_TELEMETRY_DSN=http://aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa@127.0.0.1:8091/2');
putenv('PANEL_TELEMETRY_ENVIRONMENT=local');
check(BrowserTelemetry::configuration('dashboard')['screen']==='dashboard','Local HTTP explicit');
putenv('PANEL_TELEMETRY_MAX_EVENTS=999');putenv('PANEL_TELEMETRY_SAMPLE_RATE=99');
$config=BrowserTelemetry::configuration('client/CANARY-person@example.invalid');
check($config['maxEvents']===5 && $config['sampleRate']===1.0,'Clamp budgets');
check($config['screen']==='clients' && !str_contains(json_encode($config),'CANARY'),'No route values');
putenv('PANEL_TELEMETRY_RELEASE=private user@example.invalid');
check(BrowserTelemetry::configuration('dashboard')===null,'Release restricted');
putenv('PANEL_TELEMETRY_RELEASE=panel@abc123');
$json=BrowserTelemetry::json(['value'=>'</script><script>CANARY</script>']);
check(!str_contains($json,'</script>'),'JSON cannot escape element');
$start=hrtime(true);for($i=0;$i<10000;$i++)BrowserTelemetry::configuration('product/manage');
$enabledMs=(hrtime(true)-$start)/1e6;
putenv('PANEL_TELEMETRY_ENABLED=0');
$start=hrtime(true);for($i=0;$i<10000;$i++)BrowserTelemetry::configuration('product/manage');
$disabledMs=(hrtime(true)-$start)/1e6;
echo json_encode(['checks'=>$checks,'pass'=>true,'iterations'=>10000,'enabled_ms'=>$enabledMs,'disabled_ms'=>$disabledMs],JSON_PRETTY_PRINT)."\n";
