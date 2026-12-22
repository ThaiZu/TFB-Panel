<?php
/** Text written in Polish in the code reaches every shop. It belongs in the language files. */
$root = dirname(__DIR__, 2);
$langs = ['fr', 'nl', 'en', 'it', 'pl'];
$fail = function (string $message): never { throw new RuntimeException($message); };
$checks = 0;

// 1. No Polish sentence in a page, a message or a script. Fallbacks after ?? or default() only serve a missing key.
$skip = '~(\.min\.js|panel-telemetry|/Assistant/|/libs?/|vendor|navigation_items\.twig|phone-alert\.twig)~';
// Pages of the first Panel, replaced by Twig versions and no longer linked from any menu.
$retired = ['views/employee/manage.view.php', 'views/order/order.view.php', 'views/franchise/schedule.view.php'];
$words = 'Brak|Nie znaleziono|Nie uda|Podaj|Dodaj|Dodano|Edytuj|Zapisano|Zapisz|Wybierz|Wybrano|Potwierdzam|Nowe|W toku|Anulowane|Dostawca|Surowiec|Pozycje|Pobieranie|Dane |Przyjmowanie|Transakcja|Taka pozycja|Niepoprawne|Mapowanie|dzisiaj|jutro|wczoraj|dni temu';
$leaks = [];
foreach (['views', 'controllers', 'services', 'models', 'core', 'public/assets/js'] as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS)) as $file) {
        $path = substr($file->getPathname(), strlen($root) + 1);
        if (!preg_match('/\.(php|twig|js)$/', $path) || preg_match($skip, $path) || in_array($path, $retired, true)) continue;
        $source = file_get_contents($file->getPathname());
        $blank = fn($m) => preg_replace('/[^\n]/', '', $m[0]);
        $source = preg_replace_callback('~\{#.*?#\}|/\*.*?\*/|<!--.*?-->~s', $blank, $source);
        foreach (explode("\n", $source) as $i => $line) {
            $line = preg_replace('~(?<![:\'"])//.*$|^\s*(#|\*).*$|console\.\w+\(.*$~u', '', $line);
            $line = preg_replace('~(\|\s*default\(|\?\?|\|\||\?:)\s*(\'[^\']*\'|"[^"]*"|`[^`]*`)~u', '', $line);
            if (preg_match('~[ąćęńśźżĄĆĘŃŚŹŻ]~u', $line) || preg_match("~['\"`>]\s*($words)~u", $line)) $leaks[] = "$path:" . ($i + 1) . ' ' . mb_substr(trim($line), 0, 110);
            $checks++;
        }
    }
}
if ($leaks) $fail(count($leaks) . " Polish texts in the code:\n" . implode("\n", $leaks));

// 2. Shared messages exist in every language.
$messages = [];
foreach ($langs as $lang) $messages[$lang] = json_decode(file_get_contents("$root/public/resources/lang/page/$lang/messages.json"), true, 512, JSON_THROW_ON_ERROR);
foreach ($langs as $lang) {
    if (array_keys($messages[$lang]) !== array_keys($messages['fr'])) $fail("messages.json differs in $lang");
    foreach ($messages[$lang] as $key => $text) { if (trim($text) === '') $fail("Empty $lang message $key"); $checks++; }
}

// 3. Every message asked for in the code exists.
foreach (['controllers', 'services', 'models', 'core'] as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS)) as $file) {
        preg_match_all("/panelMessage\('([a-z_]+)'/", file_get_contents($file->getPathname()), $found);
        foreach ($found[1] as $key) { if (!isset($messages['fr'][$key])) $fail("Unknown message $key in " . $file->getFilename()); $checks++; }
    }
}

// 4. Meetings and requests speak the language of the shop.
require $root . '/public/vendor/autoload.php';
require_once $root . '/core/functions.php';
require_once $root . '/models/Communication/MeetingModel.php';
require_once $root . '/core/GlobalRegistry.php';
$meeting = new App\User\Models\Communication\MeetingModel(['meeting_date' => '2026-12-23']);
foreach (['fr' => ['DÉC', 'décembre', 'mercredi'], 'nl' => ['DEC', 'december', 'woensdag'], 'en' => ['DEC', 'December', 'Wednesday'], 'it' => ['DIC', 'dicembre', 'mercoledì'], 'pl' => ['GRU', 'grudnia', 'środa']] as $lang => $expected) {
    GlobalRegistry::set('lang_code', $lang);
    $actual = [$meeting->getMonthShort(), $meeting->getMonthFull(), $meeting->getDayOfWeek()];
    if ($actual !== $expected) $fail("Meeting date in $lang: " . implode(', ', $actual));
    $checks++;
}
echo "PASS: $checks checks, no Polish text outside the language files\n";
