<?php
require dirname(__DIR__, 2) . '/public/vendor/autoload.php';
require_once dirname(__DIR__, 2) . '/models/SalesStatisticsDailySummaryModel.php';

function checkPartialCost($condition, $message): void {
    if (!$condition) throw new RuntimeException($message);
}
$details = ['line_count'=>3, 'known_line_count'=>2, 'unknown_line_count'=>1, 'issues'=>[
    ['product_id'=>7, 'product_name'=>'<img src=x onerror=alert(1)>', 'portion_type'=>'ONE_HALF',
     'line_count'=>1, 'quantity'=>2, 'reason'=>'INCOMPLETE_SNAPSHOT',
     'configuration_errors'=>['RECIPE_NOT_CONFIGURED'], 'missing_materials'=>[['material_id'=>592, 'name'=>'Box']]],
]];
$data = ['date'=>'2026-09-09', 'income'=>121, 'material_cost'=>null, 'profit'=>null,
    'cost_complete'=>false, 'cost_details'=>$details,
    'partial_economics'=>['material_cost'=>30, 'material_cost_share'=>30, 'profit'=>50, 'profit_margin'=>50]];
$model = new App\User\Models\SalesStatisticsDailySummaryModel($data);
$serialized = json_decode(json_encode($model), true);
checkPartialCost($serialized['material_cost'] === null && $serialized['profit'] === null, 'Partial values must not overwrite complete fields');
checkPartialCost($serialized['partial_economics'] === $data['partial_economics'], 'Partial figures must survive serialization');
checkPartialCost($serialized['cost_details'] === $details, 'Diagnostics must survive serialization');
checkPartialCost($serialized['cost_complete'] === false, 'Incomplete status must survive serialization');
$legacy = (new App\User\Models\SalesStatisticsDailySummaryModel(['material_cost'=>0]))->jsonSerialize();
checkPartialCost($legacy['cost_complete'] === true, 'Known zero from older API must remain complete');

$root = dirname(__DIR__, 2);
$loader = new Twig\Loader\ChainLoader([
    new Twig\Loader\ArrayLoader(['layouts/operations.twig'=>'<!doctype html><html><head><meta charset="UTF-8"></head><body>{% block content %}{% endblock %}{% block scripts %}{% endblock %}</body></html>']),
    new Twig\Loader\FilesystemLoader($root . '/views'),
]);
$twig = new Twig\Environment($loader, ['autoescape'=>'html']);
$translations = json_decode(file_get_contents($root . '/public/resources/lang/page/pl/statistic.json'), true);
$html = $twig->render('statistic/sales.twig', ['action'=>null, 'root'=>'', 'translations'=>$translations, 'selected_date'=>'2026-09-09','currency_symbol'=>'zł','lang_code'=>'pl']);
checkPartialCost(str_contains($html, 'sales-cost-warning-modal'), 'Warning dialog must render');
checkPartialCost(str_contains($html, '/assets/js/statistic/cost-warnings.js'), 'Warning script must be loaded');
checkPartialCost(!str_contains($html, 'translations.cost_warning_'), 'Warning translations must render');
if (($argv[1] ?? null) === '-') { echo $html; exit; }
if (isset($argv[1])) checkPartialCost(file_put_contents($argv[1], $html) !== false, 'Unable to write browser fixture');
echo "PASS: daily summary model preserves partial data and Twig renders warning dialog\n";
