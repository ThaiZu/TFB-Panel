<?php
/** The yearly report of a person as a PDF: who, the line of the year, the figures and what was not read. Fictitious people. (SHOTS=<folder> keeps the files) */
declare(strict_types=1);
$root = dirname(__DIR__, 2);
define('ROOT', '/panel');
define('API_BASE_URL', 'https://person-pdf-' . bin2hex(random_bytes(6)) . '.test');
require $root . '/public/vendor/autoload.php';
require_once $root . '/core/ApiClient.php';
require_once $root . '/services/ShopDashboard/ShopDashboard.php';
use App\User\Core\ApiClient;
use App\User\Models\EmployeeModel;
use App\User\Services\ShopDashboard as SD;
use App\User\Services\ShopDashboard\ShopDashboard;

$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($what); };
$year = (int) date('Y') - 1;

$api = new class($year) extends ApiClient {
    public array $refused = [];
    public function __construct(private int $year) {}
    private function answer(string $path): mixed
    {
        foreach ($this->refused as $start) { if (str_starts_with($path, $start)) return null; }
        $p = strtok($path, '?'); parse_str((string) parse_url($path, PHP_URL_QUERY), $q);
        if ($p === '/shops/7') return ['representative_name' => 'Atelier by Test - Ville', 'billing_name' => 'Test SRL'];
        if ($p === '/shops/7/employees') return [['id' => 1, 'id_shop' => 7, 'name' => 'Anna', 'surname' => 'Test', 'display_name' => 'Anna T.'], ['id' => 2, 'id_shop' => 7, 'name' => 'Noé', 'surname' => 'Lambert', 'display_name' => 'Noé L.'], ['id' => 3, 'id_shop' => 7, 'name' => 'Zoé', 'surname' => 'Petit', 'display_name' => 'Zoé P.']];
        if (preg_match('~^/shops/7/statistics/sales/employees/\d{4}-(\d\d)-(\d\d)$~', $p, $m)) {
            return (int) $m[2] > 10 ? [] : [['display_name' => 'Anna T.', 'transactions_qty' => 60, 'total_receipt_value' => 700.0 + 10 * ($m[1] === '10' ? 30 : (int) $m[1])], ['display_name' => 'Zoé P.', 'transactions_qty' => 50, 'total_receipt_value' => 600.0]];
        }
        if ($p === '/shops/7/schedule') {
            $out = [];
            foreach ([1, 2, 3] as $id) { for ($d = 1; $d <= 10; $d++) $out[] = ['id_schedule' => $id * 100 + $d, 'id_employee' => $id, 'id_shop' => 7, 'work_date' => substr($q['start_date'], 0, 8) . sprintf('%02d', $d), 'start_hour' => '07:00:00', 'end_hour' => '14:00:00']; }
            return $out;
        }
        if ($p === '/employees/1/evaluations') {
            $n = static fn (int $id, string $day, int $rating, string $note = ''): array => ['id' => $id, 'id_employee' => 1, 'evaluated_date' => $day, 'start_hour' => '07:00:00', 'end_hour' => '14:00:00', 'rating' => $rating, 'note' => $note, 'evaluated_by' => 3];
            $y = $this->year;
            return ['data' => [$n(1, "$y-02-14", 4), $n(2, "$y-04-03", 5, 'Très bon accueil <b>client</b>'), $n(3, "$y-04-21", 2, 'Arrivée en retard.'), $n(4, "$y-06-02", 4), $n(5, "$y-06-09", 3), $n(6, "$y-06-16", 5), $n(7, "$y-06-23", 5), $n(8, "$y-11-17", 3, 'Vitrine à soigner en fin de journée.'), $n(9, ($y - 1) . '-12-01', 1, 'Ancienne note')]];
        }
        return [];
    }
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $path): array { $d = $this->answer($path); return ['success' => $d !== null, 'code' => $d === null ? 403 : 200, 'data' => $d]; }, $endpoints);
    }
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        $d = $this->answer($endpoint);
        return ['code' => $d === null ? 403 : 200, 'type' => 'application/json', 'data' => $d];
    }
};
ShopDashboard::open($api, 7, null);

$anna = new EmployeeModel(['id' => 1, 'id_shop' => 7, 'name' => 'Anna', 'surname' => 'Test <i>', 'phone_e164' => '+32470123456', 'pin_set' => true, 'pin' => '4321', 'password' => 'secret', 'login' => 't_ann', 'lang_code' => 'fr', 'soft_delete' => 0, 'money_per_hour' => '19.50',
    'workstations' => [['id' => 1, 'name' => 'Vente']], 'positions' => [['id' => 3, 'name' => 'Opérateur Vente', 'level_id' => 2, 'level_name' => 'Équipier confirmé', 'description' => '', 'level_description' => '', 'level_order' => 2]], 'competencies' => [['id' => 1, 'name' => 'Tenir la caisse'], ['id' => 2, 'name' => 'Conseiller un client']]]);
$noe = new EmployeeModel(['id' => 2, 'id_shop' => 7, 'name' => 'Noé', 'surname' => 'Lambert', 'soft_delete' => 0, 'money_per_hour' => '21.00', 'workstations' => [['id' => 2, 'name' => 'Production Boulangerie']]]);

$sheet = static function (EmployeeModel $e, string $lang = 'fr') use ($year): string {
    [, $id, $team] = SD\personReportTeam(7, (int) $e->getId());
    $months = array_map(static fn (int $m): string => sprintf('%d-%02d', $year, $m), range(1, 12));
    return SD\personReportSheet($e, $year, $year . '-12-31', SD\personReportMonths(7, $id, $team, $months), SD\personReportRecord($id, $team), 'Atelier by Test - Ville', SD\personReportTexts($lang));
};
$text = static fn (string $html): string => trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags(preg_replace(['~<style>.*?</style>~s', '~<[^>]+>~'], ['', '$0 '], $html)), ENT_QUOTES))));
$keep = static function (string $name, string $html) use ($root, $check): void {
    $pdf = SD\sheetPdf($html, 'Atelier by Test - Ville', 'Page', $root . '/public/assets/images/document-logo-print.jpg');
    $check(str_starts_with($pdf, '%PDF-'), 'The PDF of ' . $name);
    if ($to = getenv('SHOTS')) file_put_contents("$to/$name.pdf", $pdf);
};

// 1. The seller.
$html = $sheet($anna); $page = $text($html);
foreach (["Rapport $year", 'Nom de famille Test <i>', 'Prénom Anna', 'Section Vente', 'Statut Actif', 'Salaire 19,50 €/h', 'Opérateur Vente · Équipier confirmé', '+32470123456', 'Compétences Tenir la caisse, Conseiller un client', 'Code PIN Défini',
    // Twelve months of ten days: 120 days of 7 hours, 60 tickets a day.
    'Langue FR', 'CA 93 800 € 7 200 tickets', 'CA / heure 112 € équipe 99 € · +13 %', 'Heures 840 h coût 16 380 €', 'Note 3,9 / 5 8 éval.', 'Janvier 10 70,0 1 365 € 7 100 € 101 € 600 11,83 € —', 'Équipe de vente',
    "Heures du planning, jusqu’au 31/12/$year.", "17/11/$year · 07:00 3 / 5 Vitrine à soigner en fin de journée. Zoé Petit"] as $part) $check(str_contains($page, $part), "On the sheet: $part\n$page");
$check(!str_contains($page, 'Ancienne note') && !str_contains($page, '4321') && !str_contains($page, 'secret'), 'Neither another year, nor the PIN, nor the password');
$check(str_contains($html, 'Test &lt;i&gt;') && str_contains($html, '&lt;b&gt;client'), 'Names and words are text');

// 2. The line of the year.
$line = $text(substr($html, (int) strpos($html, '<table class="fa"'), strpos($html, '<table class="tu"') - strpos($html, '<table class="fa"')));
$check($line === '14 4 3 5 21 2 × 4 4,3 17 3 JANV FÉVR MARS AVR MAI JUIN JUIL AOÛT SEPT OCT meilleur CA/h NOV DÉC', 'Each evaluation on its day, a busy month as one average, the best month: ' . $line);
$keep('pdf-seller', $html);

// 3. The baker: no sales, no evaluation.
$html = $sheet($noe); $page = $text($html);
$check(str_contains($page, 'Section Production Boulangerie') && str_contains($page, "Aucune évaluation en $year.") && !str_contains($page, 'Ticket moyen') && !str_contains($page, 'meilleur CA/h') && !str_contains($page, 'CA TVA'), 'Nothing about sales: ' . $page);
$keep('pdf-baker', $html);

// 4. What TF Buddy refuses is said.
$api->refused = ['/shops/7/schedule', '/employees/1/evaluations'];
$page = $text($html = $sheet($anna));
$check(str_contains($page, 'Heures — ') && str_contains($page, 'Janvier pas lu pas lu pas lu 7 100 €') && str_contains($page, 'Évaluations pas lu') && str_contains($page, 'Total — — — 93 800 €') && !str_contains($page, 'hors CA / heure') && str_contains($page, 'Évaluations : pas lu'), 'Never a zero: ' . $page);
$keep('pdf-refused', $html);
$api->refused = [];

// 5. The other languages, and a year outside the report.
foreach (['nl', 'en', 'it', 'pl'] as $lang) $check(!preg_match('/\{\w+\}/', $text($sheet($anna, $lang))), 'Every text in ' . $lang);
$check(isset(ShopDashboard::sendPersonReport($anna, $year - 9, 'fr')['error']) && isset(ShopDashboard::sendPersonReport(new EmployeeModel(['id' => 99, 'id_shop' => 7]), $year, 'fr')['error']), 'Refused: another time, a person outside the team');
echo "PASS ($checks checks)\n";
