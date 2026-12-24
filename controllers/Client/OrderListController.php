<?php
declare(strict_types=1);

namespace App\User\Controllers\Client;

use App\User\Controllers\Controller;
use App\User\Services\Client\OrderListService;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/** Printed lists of the customer orders, for the day or the period on screen: with the filters of the hub, or the channel of the dashboard screen. */
class OrderListController extends Controller
{
    private const STATUSES = ['orders', 'new', 'in_production', 'completed', 'picked_up', 'unpicked', 'unknown'];

    public function __construct(private OrderListService $lists) {}

    public function clients(): void { $this->printed('clients'); }

    public function products(): void { $this->printed('products'); }

    public function production(): void { $this->printed('production'); }

    private function printed(string $kind): void
    {
        $from = $this->day($_GET['date_from'] ?? null);
        $to = $this->day($_GET['date_to'] ?? null);
        $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : 'orders';
        $sources = array_values(array_intersect(['webshop', 'internal'], explode(',', is_string($_GET['sources'] ?? null) ? $_GET['sources'] : 'webshop,internal')));
        $channel = $_GET['channel'] ?? null;
        $known = $channel === null || in_array($channel, OrderListService::CHANNELS, true);
        $data = ['kind' => $kind, 'days' => [], 'errorKey' => null, 'channel' => $known ? $channel ?? 'all' : 'all',
            'readAt' => new DateTimeImmutable('now', new DateTimeZone('Europe/Brussels')),
            // date_from would open the hub in place of the dashboard screen, which reads one day.
            'backQuery' => $from === null || $to === null ? '' : http_build_query($channel !== null ? ['date' => $from]
                : ['date_from' => $from, 'date_to' => $to, 'status' => $status, 'sources' => implode(',', $sources)])];
        if ($from === null || $to === null || $from > $to || !in_array($status, self::STATUSES, true) || !$known) {
            http_response_code(422);
            $data['errorKey'] = 'franchise_invalid_date';
        } else {
            try {
                $user = \GlobalRegistry::get('user');
                $data['days'] = $this->lists->days($kind, is_object($user) ? (int)$user->getIdShop() : 0, $from, $to, $sources, $status, $channel);
            } catch (Throwable $e) {
                $denied = in_array($e->getCode(), [401, 403], true);
                http_response_code($denied ? $e->getCode() : 502);
                $data['errorKey'] = $denied ? 'franchise_access_denied' : 'franchise_load_error';
            }
        }
        header('Cache-Control: private, no-store');
        $this->view('franchise/order-list', $data);
    }

    private function day(mixed $value): ?string
    {
        $day = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        return $day && $day->format('Y-m-d') === $value ? $value : null;
    }
}
