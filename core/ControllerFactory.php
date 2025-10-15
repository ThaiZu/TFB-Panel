<?php
namespace App\User\Core;

use App\User\Controllers\Controller;
use App\User\Services\Communication\NotificationService;
use Psr\Container\ContainerInterface;

class ControllerFactory
{
    public function __construct(
        private ContainerInterface $container
    ) {}

    public function make(string $controllerClass): Controller
    {
        /** @var Controller $controller */
        $controller = $this->container->get($controllerClass);

        // ✅ globalny injection dla bazowego kontrolera przez publiczny setter
        if ($controller instanceof Controller) {
            $controller->setNotificationService(
                $this->container->get(NotificationService::class)
            );
        }

        return $controller;
    }
}
