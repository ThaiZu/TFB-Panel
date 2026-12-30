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

require_once __DIR__ . '/../services/Assistant/AssistantConversationLogger.php';
require_once __DIR__ . '/../public/vendor/autoload.php';
require_once __DIR__ . '/../controllers/Statistics/SalesStatisticsController.php';
require_once __DIR__ . '/../repositories/Webshop/SettingsApiException.php';

// Office module classes are explicit for installations using a cached Composer classmap.
require_once __DIR__ . '/../repositories/Office/OfficeRepository.php';
require_once __DIR__ . '/../services/Office/OfficeService.php';
require_once __DIR__ . '/../controllers/Office/OfficeController.php';

// Keep the explicit inventory route usable with a cached Composer classmap.
require_once __DIR__ . '/../controllers/Material/InventoryController.php';

// Assistant MVP classes are explicit for installations using a cached Composer classmap.
require_once __DIR__ . '/../services/Assistant/NavigationAssistantService.php';
require_once __DIR__ . '/../controllers/Assistant/AssistantController.php';

// B2C client creation uses the shop-scoped API route rather than legacy /clients.
require_once __DIR__ . '/../repositories/B2C/B2CClientRepository.php';
require_once __DIR__ . '/../services/B2C/B2CClientService.php';
require_once __DIR__ . '/../controllers/B2C/ClientController.php';

// Webshop delivery-interest overview uses explicit files for installations with cached Composer classmaps.
require_once __DIR__ . '/../repositories/Webshop/DeliveryInterestRepository.php';
require_once __DIR__ . '/../services/Webshop/DeliveryInterestService.php';
require_once __DIR__ . '/../controllers/Webshop/DeliveryInterestController.php';

// Production configuration classes are explicit for cached Composer classmaps.
require_once __DIR__ . '/../repositories/Production/ProductionRepository.php';
require_once __DIR__ . '/../services/Production/ProductionService.php';
require_once __DIR__ . '/../controllers/Production/ProductionController.php';
require_once __DIR__.'/../repositories/Production/WeeklyTemplateRepository.php';
require_once __DIR__.'/../controllers/Production/WeeklyTemplateController.php';

require_once __DIR__ . '/../repositories/Shop/PrintAssignmentRepository.php';
require_once __DIR__ . '/../controllers/Shop/DeviceManagementController.php';
require_once __DIR__ . '/../controllers/Shop/MenuAvailabilityController.php';
require_once __DIR__ . '/../controllers/Shop/CombinedProductSettingsController.php';
require_once __DIR__ . '/../controllers/Rental/EquipmentRentalController.php';

// Team management also works with the existing cached Composer classmap.
require_once __DIR__ . '/../repositories/Employee/TeamManagementRepository.php';
require_once __DIR__ . '/../services/Employee/TeamResponsibilityMap.php';
require_once __DIR__ . '/../services/Employee/TeamManagementService.php';
require_once __DIR__ . '/../services/Employee/EmployeeSections.php';
require_once __DIR__ . '/../controllers/Employee/TeamManagementController.php';

require_once __DIR__ . '/../repositories/Shop/TaskReminderRepository.php';
require_once __DIR__ . '/../controllers/Shop/TaskReminderController.php';

require_once __DIR__.'/../controllers/Shop/PanelShopContextController.php';

require_once __DIR__.'/../services/ShopDashboard/ShopDashboard.php';
require_once __DIR__.'/../services/ShopDashboard/ShopDashboardScreen.php';
require_once __DIR__.'/../controllers/Franchise/ShopDashboardController.php';

// Commande automatique SL Food (TEST) : chargée même avec un classmap Composer ancien.
require_once __DIR__.'/AutoReplenishment.php';
require_once __DIR__.'/UnitLabel.php';
require_once __DIR__.'/../services/Order/AutoReplenishmentService.php';
require_once __DIR__.'/../controllers/Material/AutoReplenishmentController.php';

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
    ServiceFactory::class => \DI\create(),
    \App\User\Repositories\Production\ProductionRepository::class => autowire(),
    \App\User\Services\Production\ProductionService::class => autowire(),
    \App\User\Controllers\Production\ProductionController::class => autowire(),

    // Meetings (Communication)
    \App\User\Repositories\Communication\MeetingRepository::class => \DI\autowire(),
    \App\User\Services\Communication\MeetingService::class        => \DI\autowire(),
    \App\User\Controllers\Communication\MeetingController::class  => \DI\autowire(),

    // Cases — zgłoszenia
    \App\User\Repositories\Cases\CaseRequestRepository::class   => \DI\autowire(),

    // Cases — widok startowy (iteracja 1)
    \App\User\Repositories\Consultant\ConsultantRepository::class => \DI\autowire(),
    \App\User\Services\Cases\CasesService::class                  => \DI\autowire(),
    \App\User\Controllers\Cases\CasesController::class            => \DI\autowire(),

    // Billing — subskrypcja
    \App\User\Repositories\Billing\BillingRepository::class => \DI\autowire(),
    \App\User\Controllers\Billing\BillingController::class  => \DI\autowire(),

    // Royalties
    \App\User\Repositories\Royalty\RoyaltyRepository::class => \DI\autowire(),
    \App\User\Controllers\Royalty\RoyaltyController::class  => \DI\autowire(),
    \App\User\Controllers\Royalty\RoyaltyStatusController::class => \DI\autowire(),

    // Navigation assistant
    \App\User\Services\Assistant\NavigationAssistantService::class => \DI\autowire(),
    \App\User\Controllers\Assistant\AssistantController::class => \DI\autowire(),
]);

//$builder->addDefinitions([
//    ControllerFactory::class => \DI\autowire(),
//]);

return $builder->build();
