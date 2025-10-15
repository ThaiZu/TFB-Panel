<?php

use App\User\Core\ApiClient;
use App\User\Core\ControllerFactory;
use App\User\Core\CookieManager;
use App\User\Core\ServiceFactory;
use App\User\Core\UserHeaderProvider;
use App\User\Repositories\Communication\NotificationRepository;
use App\User\Services\Communication\NotificationService;
use DI\ContainerBuilder;
use Psr\Container\ContainerInterface;

use function DI\get;
use function DI\autowire;
use function DI\factory;

require_once __DIR__ . '/../public/vendor/autoload.php';

$builder = new ContainerBuilder();

//mapowanie innych serwisów i zależności które tego wymagają
$builder->addDefinitions([
    CookieManager::class => \DI\create(),
    UserHeaderProvider::class => \DI\create(),

    ApiClient::class => function (ContainerInterface $c) {
        return new ApiClient(
            API_BASE_URL,
            $c->get(CookieManager::class),
            $c->get(UserHeaderProvider::class)
        );
    },
    ServiceFactory::class => \DI\create()
]);

//$builder->addDefinitions([
//    ControllerFactory::class => \DI\autowire(),
//]);

return $builder->build();