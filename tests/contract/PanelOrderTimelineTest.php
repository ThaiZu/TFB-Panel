<?php
/** The thread of a customer order in the orders drawer: what happened, when, and who did it. Fictitious orders. */
$root = dirname(__DIR__, 2);
define('ROOT', '/panel');
foreach (['gateway', 'common', 'purchases', 'offices', 'order_state', 'orders', 'preparation'] as $module) {
    require_once $root . "/services/ShopDashboard/$module.php";
}
use function App\User\Services\ShopDashboard\prpCommande;

$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { if (!$ok) throw new RuntimeException($message); $checks++; };
$now = '2026-12-10 12:00';
$order = static fn (array $more = []): array => $more + ['id' => 4182, 'id_shop' => 7, 'pick_up_datetime' => '2026-12-10 11:30:00',
    'client' => ['name' => 'Dupont Marie'], 'total_value' => 48.6, 'products' => []];
$thread = static fn (array $more = []): array => prpCommande($order($more), 7, $now)['fil'];
$steps = static fn (array $F): array => array_column($F, 'quoi');

// 1. A counter order, right through: every step TF Buddy times, in order, with the two employees it names.
$F = $thread(['accepting_timestamp' => '2026-12-09 16:20:00', 'accepting_employee_display_name' => 'Lou T.',
    'completion_timestamp' => '2026-12-10 09:58:00', 'issuing_timestamp' => '2026-12-10 11:26:00',
    'issuing_employee_display_name' => 'Noa B.', 'id_order_status' => 3]);
$check($steps($F) === ['Prise au comptoir', 'Prête', 'Remise'], 'The three timed steps, in order');
$check($F[0] === ['quand' => '2026-12-09 16:20', 'quoi' => 'Prise au comptoir', 'par' => 'Lou T.', 'note' => null], 'Who took the order');
$check($F[2]['quand'] === '2026-12-10 11:26' && $F[2]['par'] === 'Noa B.', 'Who handed it over');
$check($F[1]['par'] === null, 'TF Buddy names nobody for "ready": nothing is invented');

// 2. The employee of a step is only the one TF Buddy sends; a blank name stays empty.
$check($thread(['accepting_timestamp' => '2026-12-09 16:20:00', 'accepting_employee_display_name' => '  '])[0]['par'] === null, 'A blank name is no employee');

// 3. A webshop order: taken by nobody, and said so.
$F = $thread(['channel' => 'webshop', 'order_details' => ['created_at' => '2026-12-09 18:42:00'], 'accepting_employee_display_name' => 'Compte webshop']);
$check($F[0]['quoi'] === 'Commande reçue du webshop' && $F[0]['par'] === null, 'A web order carries no employee');
$check($F[0]['quand'] === '2026-12-09 18:42', 'Failing the taking, the thread opens on the creation');

// 4. The step the order is at, which nobody timed, closes the thread without an hour.
$check($steps($thread(['accepting_timestamp' => '2026-12-09 16:20:00', 'id_order_status' => 5])) === ['Prise au comptoir', 'En production'], 'In production: the thread says where it is');
$F = $thread(['accepting_timestamp' => '2026-12-09 16:20:00', 'id_order_status' => 5]);
$check($F[1] === ['quand' => null, 'quoi' => 'En production', 'par' => null, 'note' => null], 'That step has neither hour nor employee');
$check($steps($thread(['completion_timestamp' => '2026-12-10 09:58:00', 'id_order_status' => 2])) === ['Prête'], 'A timed step is not repeated');

// 5. Not collected: its reason is read, even without an hour.
$F = $thread(['completion_timestamp' => '2026-12-10 09:58:00', 'id_order_status' => 4, 'non_collection_id_reason' => 2, 'non_collection_comment' => 'Cliente prévenue, repasse demain']);
$check(end($F) === ['quand' => null, 'quoi' => 'Pas retirée', 'par' => null, 'note' => 'Cliente prévenue, repasse demain'], 'Why it was not collected');

// 6. A delivered order says delivered.
$F = $thread(['issuing_timestamp' => '2026-12-10 11:26:00', 'id_order_status' => 3, 'order_details' => ['fulfilment' => ['mode' => 'delivery']]]);
$check($steps($F) === ['Livrée'], 'A delivery is delivered, not handed over');

// 7. The day the back-end times the production, the step appears on its own.
$F = $thread(['accepting_timestamp' => '2026-12-09 16:20:00', 'production_started_at' => '2026-12-10 07:14:00',
    'production_employee_display_name' => 'Sam K.', 'completion_timestamp' => '2026-12-10 09:58:00', 'id_order_status' => 2]);
$check($steps($F) === ['Prise au comptoir', 'Mise en production', 'Prête'], 'The production step takes its place');
$check($F[1]['par'] === 'Sam K.', 'And its employee with it');

// 8. Whatever order the fields come in, the thread is chronological; the undated steps close it.
$F = $thread(['issuing_timestamp' => '2026-12-10 11:26:00', 'completion_timestamp' => '2026-12-10 09:58:00',
    'accepting_timestamp' => '2026-12-09 16:20:00', 'id_order_status' => 4, 'non_collection_id_reason' => 1]);
$check($steps($F) === ['Prise au comptoir', 'Prête', 'Remise', 'Pas retirée'], 'Sorted by hour, the undated last');

// 9. A timestamp that is not one invents no step, and a new order has nothing to tell yet.
$check($thread(['accepting_timestamp' => 'hier matin', 'id_order_status' => 1]) === [], 'Nothing readable, no thread');
$F = $thread(['completion_timestamp' => '0000-00-00 00:00:00', 'id_order_status' => 2]);
$check($F === [['quand' => null, 'quoi' => 'Prête', 'par' => null, 'note' => null]], 'An unreadable hour leaves the step without one');

// 10. The drawer draws the thread, and the day it holds nothing it draws nothing.
$js = file_get_contents($root . '/public/assets/js/shop-dashboard/orders.js');
$check(str_contains($js, 'function fil(') && str_contains($js, 'd.fil'), 'The drawer has its thread');
$check(str_contains($js, "if (!F.length) { return ''; }"), 'An empty thread shows no section');
$check(preg_match('~\$\{fil\(d\)\}~', $js) === 1 && strpos($js, '${fil(d)}') < strpos($js, 'pco-tir-note'), 'The thread sits under the tiles, above the note');
$css = file_get_contents($root . '/public/assets/css/shop-dashboard/panel.css');
foreach (['.pco-fil-p', '.pco-fil-m', '.pco-fil-h', '.pco-fil-par'] as $rule) {
    $check(str_contains($css, $rule), "The thread is styled: $rule");
}
$check(!preg_match('~\.pco-fil-m\{[^}]*border-radius:\s*(50%|999)~', $css), 'Its marks are rounded rectangles, never dots');

echo "Order thread: $checks checks\n";
