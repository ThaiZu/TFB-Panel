<?php
// Read-only inventory of registered panel routes; no controller is executed.
require __DIR__ . '/../public/vendor/autoload.php';
$collector = new class(new FastRoute\RouteParser\Std(), new FastRoute\DataGenerator\GroupCountBased()) extends FastRoute\RouteCollector {
    public array $inventory = [];
    public function addRoute($httpMethod, $route, $handler) {
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
        foreach ((array) $httpMethod as $method) {
            $this->inventory[] = ['method' => $method, 'route' => $this->currentGroupPrefix . $route,
                'handler' => $handler, 'source' => str_replace(dirname(__DIR__, 2) . '/', '', $trace[0]['file'] ?? '')];
        }
        parent::addRoute($httpMethod, $route, $handler);
    }
};
(require __DIR__ . '/../core/Routes/routes.php')($collector);
echo json_encode($collector->inventory, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), PHP_EOL;
