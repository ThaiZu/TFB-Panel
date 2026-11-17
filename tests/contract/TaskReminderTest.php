<?php
require __DIR__.'/../../public/vendor/autoload.php';
require_once __DIR__.'/../../repositories/Shop/TaskReminderRepository.php';
require_once __DIR__.'/../../controllers/Shop/TaskReminderController.php';
use App\User\Repositories\Shop\TaskReminderRepository as Repo;
$checks=0;
function check($condition){global $checks;if(!$condition)throw new RuntimeException('Check failed');$checks++;}
function rejected(callable $fn,int $status){try{$fn();throw new LogicException('Expected rejection');}catch(RuntimeException $e){check($e->getCode()===$status);}}
$base=['shop_id'=>7,'overdue_count'=>1,'tasks'=>[['task_id'=>1,'name'=>'<script>alert(1)</script>','status'=>'PENDING','due_at'=>'2026-11-17T12:30:00+01:00']],'valid_until'=>date(DATE_ATOM,time()+120),'timezone'=>'Europe/Brussels'];
$r=Repo::validate($base,7);check($r['count']===1);check($r['tasks'][0]['name']===$base['tasks'][0]['name']);check($r['tasks'][0]['due']==='17.11.2026 12:30');
foreach([['shop_id'=>8],['overdue_count'=>2],['overdue_count'=>'1'],['tasks'=>null],['valid_until'=>'invalid'],['valid_until'=>date(DATE_ATOM,time()-5)],['timezone'=>'invalid']] as $patch)rejected(fn()=>Repo::validate(array_replace($base,$patch),7),503);
foreach(['DONE',null] as $status){$b=$base;$b['tasks'][0]['status']=$status;rejected(fn()=>Repo::validate($b,7),503);}
$b=$base;$b['tasks'][0]['due_at']='invalid';rejected(fn()=>Repo::validate($b,7),503);
$b=$base;$b['tasks']=[];$b['overdue_count']=0;check(Repo::validate($b,7)['count']===0);
class FakeReminderApi extends App\User\Core\ApiClient {public array $calls=[];public array $response=[];public function __construct(){}public function taskReminders(int $shop):array{$this->calls[]='/shops/'.$shop.'/task-reminders';return $this->response;}}
$api=new FakeReminderApi;$api->response=['success'=>true,'data'=>$base];$repo=new Repo($api);$repo->snapshot(7);check($api->calls===['/shops/7/task-reminders']);rejected(fn()=>$repo->snapshot(0),403);
foreach([401,403,500,0] as $code){$api->response=['success'=>false,'code'=>$code];rejected(fn()=>$repo->snapshot(7),in_array($code,[401,403])?$code:503);}
$api->response=['success'=>true,'data'=>$base];GlobalRegistry::set('user',new class{function getIdShop(){return 7;}});$_GET=['shop_id'=>8];$controller=new App\User\Controllers\Shop\TaskReminderController($repo);$result=$controller->data();check($result->getStatusCode()===200);check(end($api->calls)==='/shops/7/task-reminders');
GlobalRegistry::set('user',null);$result=$controller->data();check($result->getStatusCode()===403);
$twig=new Twig\Environment(new Twig\Loader\FilesystemLoader(__DIR__.'/../../views'),['strict_variables'=>true,'autoescape'=>'html']);$output=$argv[1]??sys_get_temp_dir();
foreach(['pl','en','fr','nl','it'] as $lang){$t=json_decode(file_get_contents(__DIR__.'/../../public/resources/lang/page/'.$lang.'/page_components.json'),true,512,JSON_THROW_ON_ERROR);foreach(['title','description','count','task','due','instruction','confirm'] as $key)check(!empty($t['tr_'.$key]));$html=$twig->render('page_components/task_reminder.twig',['task_reminder_enabled'=>true,'root'=>'','task_reminder_asset'=>'fixture','translations'=>$t]);check(str_contains($html,'data-task-dismiss'));file_put_contents($output.'/task-reminder-'.$lang.'.html','<!doctype html><html lang="'.$lang.'"><head><meta name="viewport" content="width=device-width,initial-scale=1"></head><body><a href="/next" id="next">Next</a><input id="work" value="work">'.$html.'</body></html>');}
check($twig->render('page_components/task_reminder.twig',[])==='');
foreach(['base','mobile_base'] as $layout)check(str_contains(file_get_contents(__DIR__.'/../../views/layouts/'.$layout.'.twig'),"include 'page_components/task_reminder.twig'"));
check(str_contains(file_get_contents(__DIR__.'/../../views/page_components/footer.view.php'),'$task_reminder_markup'));
echo "PASS $checks task reminder contract/render checks\n";
