<?php
require __DIR__.'/../../public/vendor/autoload.php';
require_once __DIR__.'/../../services/Assistant/NavigationAssistantService.php';
putenv('OPENAI_API_KEY'); unset($_ENV['OPENAI_API_KEY']);
$service = new App\User\Services\Assistant\NavigationAssistantService();
$base = __DIR__.'/../../public/resources/lang/page/';
$cases = ['pl'=>['Cześć','Jak się masz','Dziękuję','Polish'], 'en'=>['Hello','How are you','Thank you','English'],
    'fr'=>['Bonjour','Comment ça va','Merci','French'], 'nl'=>['Hallo','Hoe gaat het','Bedankt','Dutch']];
$knowledge = require __DIR__.'/../../config/assistant_navigation.php';
$instruction = new ReflectionMethod($service,'languageInstruction');
$link = new ReflectionMethod($service,'link');
function expectLanguage($ok, $message) {if (!$ok) throw new RuntimeException($message);}
foreach ($cases as $lang=>$case) {
    $dict=json_decode(file_get_contents($base.$lang.'/assistant.json'),true,512,JSON_THROW_ON_ERROR);
    foreach (['empty'=>'','greeting'=>$case[0],'status'=>$case[1],'thanks'=>$case[2],'unknown'=>'zzzzzzzzzz'] as $key=>$question) {
        $answer=$service->ask($question,$lang);
        expectLanguage($answer['answer']===$dict[$key], "Wrong $lang $key response");
    }
    expectLanguage($service->ask('Cześć',$lang)['answer']===$dict['greeting'], 'Panel language must override input language');
    expectLanguage(str_contains($instruction->invoke($service), 'Always reply in '.$case[3]), 'Missing model language instruction');
    foreach ($knowledge as $item) {
        foreach (['label','section'] as $key) {
            foreach (explode(' → ', $item[$key]) as $part) expectLanguage(isset($dict['labels'][$part]), 'Missing label '.$lang.': '.$part);
        }
        $localized=$link->invoke($service,$item);
        expectLanguage($localized['url']===$item['url'], 'URL translated');
        if($lang!=='pl') expectLanguage($localized['description']==='', 'Polish description leaked into local fallback');
    }
    $answer=$service->ask($dict['labels']['Płatności internetowe'],$lang);
    expectLanguage(($answer['links'][0]['url']??'')==='/webshop/payments', 'Localized navigation not matched: '.$lang);
    expectLanguage(($answer['links'][0]['label']??'')===$dict['labels']['Płatności internetowe'], 'Wrong link language');
}
expectLanguage($service->ask('Bonjour','fr-BE')['answer']===$service->ask('Bonjour','fr')['answer'],'Regional language handling failed');
expectLanguage($service->ask('Hi','unknown')['answer']===$service->ask('Hi','en')['answer'],'Unsupported language fallback failed');
echo "PASS: four languages, localized navigation, all knowledge labels, locale switching, AI language instructions, English fallback\n";
