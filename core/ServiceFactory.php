<?php
namespace App\User\Core;

use App\User\Core\Services\Email\EmailTemplateRepository;
use App\User\Core\Services\Email\EmailTemplateService;
use App\User\Repositories\Material\Complaint\MaterialComplaintRepository;
use App\User\Repositories\MaterialPackRepository;
use App\User\Repositories\MaterialPriceRepository;
use App\User\Repositories\MaterialRequisitionRepository;
use App\User\Repositories\MaterialStocktakingRepository;
use App\User\Repositories\MaterialSupplierContactRepository;
use App\User\Repositories\Product\AvailabilityPeriodRepository;
use App\User\Repositories\Product\Package\ProductPackageRepository;
use App\User\Repositories\RecipeRepository;
use App\User\Repositories\Product\SubrecipeRepository;
use App\User\Repositories\SalesStatisticsRepository;
use App\User\Repositories\Sale\SalesCorrectionRepository;
use App\User\Repositories\ProductionPlanningRepository;
use App\User\Services\Material\Complaint\MaterialComplaintService;
use App\User\Services\MaterialPriceService;
use App\User\Services\MaterialRequisitionService;
use App\User\Services\MaterialSupplierContactService;
use App\User\Services\MaterialSupplierService;
use App\User\Core\CookieManager;
use App\User\Core\JwtService;
use App\User\Repositories\ClientOrderRepository;
use App\User\Repositories\ClientRepository;
use App\User\Repositories\CostRepository;
use App\User\Repositories\DailyShiftRepository;
use App\User\Repositories\DeviceRepository;
use App\User\Repositories\EmailRepository;
use App\User\Repositories\EmployeeRepository;
use App\User\Repositories\DashboardRepository;
use App\User\Repositories\EmployeeRoleRepository;
use App\User\Repositories\MaterialInventoryRepository;
use App\User\Repositories\InvoiceRepository;
use App\User\Repositories\LoginRepository;
use App\User\Core\ApiClient;
use App\User\Repositories\MaterialOrderRepository;
use App\User\Repositories\MaterialRepository;
use App\User\Repositories\MaterialSupplierRepository;
use App\User\Repositories\OfferRepository;
use App\User\Repositories\ProductRepository;
use App\User\Repositories\ReportRepository;
use App\User\Repositories\GlobalParamRepository;
use App\User\Services\GlobalParamService;
use App\User\Repositories\ScheduleRepository;
use App\User\Repositories\ShopCostRepository;
use App\User\Repositories\ShopRepository;
use App\User\Repositories\TransactionProductRepository;
use App\User\Repositories\TransactionRepository;
use App\User\Repositories\UnitRepository;
use App\User\Repositories\UserRepository;
use App\User\Repositories\WeekDayRepository;
use App\User\Repositories\WithdrawingMoneyRepository;
use App\User\Repositories\ZDocRepository;
use App\User\Repositories\Marketing\MarketingMaterialRepository;
use App\User\Services;
use App\User\Services\AuthService;
use App\User\Services\ClientOrderService;
use App\User\Services\ClientService;
use App\User\Services\CostService;
use App\User\Services\DeviceService;
use App\User\Services\EmailService;
use App\User\Services\EmployeeRoleService;
use App\User\Services\EmployeeService;
use App\User\Services\MaterialInventoryService;
use App\User\Services\InvoiceService;
use App\User\Services\MaterialOrderService;
use App\User\Services\MaterialService;
use App\User\Services\OfferService;
use App\User\Services\Product\ProductPackageService;
use App\User\Services\ProductService;
use App\User\Services\RabbitMQProducerService;
use App\User\Services\RecipeService;
use App\User\Services\Product\SubrecipeService;
use App\User\Services\ReportService;
use App\User\Services\SalesStatisticsService;
use App\User\Services\Sale\SalesCorrectionService;
use App\User\Services\ProductionPlanningService;
use App\User\Services\ScheduleService;
use App\User\Services\ShopCostService;
use App\User\Services\ShopMetricTargetService;
use App\User\Services\ShopInsightService;
use App\User\Repositories\ShopMetricTargetRepository;
use App\User\Repositories\ShopInsightRepository;
use App\User\Services\B2BDashboardService;
use App\User\Repositories\B2BDashboardRepository;
use App\User\Services\B2B\B2BClientService;
use App\User\Services\B2B\BelgianCompanyRegister;
use App\User\Repositories\B2B\B2BClientRepository;
use App\User\Services\TransactionProductService;
use App\User\Services\TransactionService;
use App\User\Services\UnitService;
use App\User\Services\UserService;
use App\User\Services\WeekDayService;
use App\User\Services\WithdrawingMoneyService;
use App\User\Services\ZDocService;
use App\User\Services\Marketing\MarketingMaterialService;
use App\User\Services\Material\Price\PriceListService;
use App\User\Repositories\Material\Price\PriceListRepository;
use DailyShiftService;

class ServiceFactory {
    private $apiClient;
    private $cookieManager;
    private $jwtService;

    public function __construct() {
        $this->cookieManager = new CookieManager();
        $userHeaderProvider = new UserHeaderProvider();

        $this->apiClient = new ApiClient(API_BASE_URL, $this->cookieManager, $userHeaderProvider);
        $this->jwtService = new JwtService();
    }

    public function createAuthService() {
        $loginRepository = new LoginRepository($this->apiClient);
        $cookieManager = new CookieManager();
        $loginRepository = new LoginRepository($this->apiClient);
        return new AuthService($loginRepository, $cookieManager, $this->jwtService);
    }

    public function getCookieManager() {
        return $this->cookieManager;
    }

    public function getApiClient(): ApiClient
    {
        return $this->apiClient;
    }

    public function createScheduleService() {
        $scheduleRepository = new ScheduleRepository($this->apiClient);
        return new ScheduleService($scheduleRepository);
    }

    public function createEmployeeService() {
        $employeeRepository = new EmployeeRepository($this->apiClient);
        return new EmployeeService($employeeRepository);
    }

    public function createShopService() {
        $shopRepository = new ShopRepository($this->apiClient);
        return new ShopService($shopRepository);
    }

    public function createShopMetricTargetService() {
        $repo = new ShopMetricTargetRepository($this->apiClient);
        return new ShopMetricTargetService($repo);
    }

    public function createShopInsightService() {
        $repo = new ShopInsightRepository($this->apiClient);
        return new ShopInsightService($repo);
    }

    public function createB2BDashboardService() {
        $repo = new B2BDashboardRepository($this->apiClient);
        return new B2BDashboardService($repo);
    }

    public function createB2BClientService(): B2BClientService
    {
        $repo = new B2BClientRepository($this->apiClient);
        return new B2BClientService($repo, new BelgianCompanyRegister());
    }

    public function createEmployeeRoleService() {
        $employeeRoleRepository = new EmployeeRoleRepository($this->apiClient);
        return new EmployeeRoleService($employeeRoleRepository);
    }

    public function createClientService() {
        $clientRepository = new ClientRepository($this->apiClient);
        return new ClientService($clientRepository);
    }

    public function createClientOrderService() {
        $clientOrderRepository = new ClientOrderRepository($this->apiClient);
        return new ClientOrderService($clientOrderRepository);
    }

    public function createTransactionService() {
        $transactionRepository = new TransactionRepository($this->apiClient);
        $deviceService = $this->createDeviceService();

        return new TransactionService($transactionRepository, $deviceService);
    }

    public function createSalesCorrectionService(): SalesCorrectionService
    {
        $salesCorrectionRepository = new SalesCorrectionRepository($this->apiClient);

        return new SalesCorrectionService($salesCorrectionRepository);
    }

    public function createTransactionProductService() {
        $transactionProductRepository = new TransactionProductRepository($this->apiClient);
        return new TransactionProductService($transactionProductRepository);
    }

    public function createDeviceService() {
        $deviceRepository = new DeviceRepository($this->apiClient);
        return new DeviceService($deviceRepository);
    }

    public function createInvoiceService() {
        $invoiceRepository = new InvoiceRepository($this->apiClient);
        return new InvoiceService($invoiceRepository);
    }

    public function createEmailService() {
        $mailingRepository = new EmailRepository($this->apiClient);
        return new EmailService($mailingRepository);
    }

    public function createZDocService() {
        $zDocRepository = new ZDocRepository($this->apiClient);
        return new ZDocService($zDocRepository);
    }

    public function createProductService() {
        $productRepository = new ProductRepository($this->apiClient);
        return new ProductService($productRepository);
    }

    public function createMaterialInventoryService() {
        $inventoryRepository = new MaterialInventoryRepository($this->apiClient);
        return new MaterialInventoryService($inventoryRepository);
    }

    public function createMaterialStocktakingService() {
        $materialStocktakingRepository = new MaterialStocktakingRepository($this->apiClient);
        return new MaterialStocktakingService($materialStocktakingRepository);
    }

    public function createMaterialPackagingService() {
        $materialPackagingRepository = new MaterialPackRepository($this->apiClient);
        return new MaterialPackService($materialPackagingRepository);
    }

    public function createSalesStatisticsService() {
        $salesStatisticsRepository = new SalesStatisticsRepository($this->apiClient);
        return new SalesStatisticsService($salesStatisticsRepository);
    }

    public function createProductionPlanningService() {
        $productionPlanningRepository = new ProductionPlanningRepository($this->apiClient);
        return new ProductionPlanningService($productionPlanningRepository);
    }

    public function createReportService() {
        $reportRepository = new ReportRepository($this->apiClient);
        return new ReportService($reportRepository);
    }

    public function createDailySalesExportService() {
        return new \App\User\Services\Report\DailySalesExportService(new \App\User\Repositories\Report\DailySalesExportRepository($this->apiClient), new \App\User\Services\Report\SalesExportStore());
    }

    public function createShopCostService() {
        $shopCostRepository = new ShopCostRepository($this->apiClient);
        return new ShopCostService($shopCostRepository);
    }

    public function createCostService() {
        $costRepository = new CostRepository($this->apiClient);
        return new CostService($costRepository);
    }

    public function createMaterialService() {
        $materialRepository = new MaterialRepository($this->apiClient);
        return new MaterialService($materialRepository);
    }

    public function createClientOfferService() {
        $offerRepository = new OfferRepository($this->apiClient);
        return new OfferService($offerRepository);
    }

    public function createRecipeService() {
        $recipeRepository = new RecipeRepository($this->apiClient);
        return new RecipeService($recipeRepository);
    }

    public function createSubrecipeService() {
        $subrecipeRepository = new SubrecipeRepository($this->apiClient);
        return new SubrecipeService($subrecipeRepository);
    }

    public function createDailyShiftService() {
        $dailyShiftRepository = new DailyShiftRepository($this->apiClient);
        $transactionService = $this->createTransactionService();
        $withdrawingMoneyService = $this->createWithdrawingMoneyService();

        return new DailyShiftService($dailyShiftRepository, $transactionService, $withdrawingMoneyService);
    }

    public function createWithdrawingMoneyService(){
        $withdrawingMoneyRepository = new WithdrawingMoneyRepository($this->apiClient);
        return new WithdrawingMoneyService($withdrawingMoneyRepository);
    }

    public function createMaterialSupplierService() {
        $materialSupplierRepository = new MaterialSupplierRepository($this->apiClient);
        return new MaterialSupplierService($materialSupplierRepository);
    }

    public function createMaterialSupplierOrderConfigRepository(): \App\User\Repositories\MaterialSupplierOrderConfigRepository {
        return new \App\User\Repositories\MaterialSupplierOrderConfigRepository($this->apiClient);
    }

    public function createMaterialSupplierContactService() {
        $materialSupplierContactRepository = new MaterialSupplierContactRepository($this->apiClient);
        return new MaterialSupplierContactService($materialSupplierContactRepository);
    }

    public function createMaterialOrderService() {
        $materialOrderRepository = new MaterialOrderRepository($this->apiClient);
        return new MaterialOrderService($materialOrderRepository);
    }

    public function createMaterialPriceService() {
        $materialPriceRepository = new MaterialPriceRepository($this->apiClient);
        return new MaterialPriceService($materialPriceRepository);
    }

    public function createMaterialRequisitionService() {
        $materialRequisitionRepository = new MaterialRequisitionRepository($this->apiClient);
        return new MaterialRequisitionService($materialRequisitionRepository);
    }

    public function createUnitService(){
        $unitRepository = new UnitRepository($this->apiClient);
        return new UnitService($unitRepository);
    }

    public function createWeekDayService(){
        $weekDayRepository = new WeekDayRepository($this->apiClient);
        return new WeekDayService($weekDayRepository);
    }

    public function createEmailTemplateService()
    {
        $emailTemplateRepository = new EmailTemplateRepository($this->apiClient);
        return new EmailTemplateService($emailTemplateRepository);
    }

    public function createAvailabilityPeriodService()
    {
        $availabilityPeriodRepository = new AvailabilityPeriodRepository($this->apiClient);
        return new Services\AvailabilityPeriodService($availabilityPeriodRepository);
    }

    public function createProductPackageService()
    {
        $productPackageRepository = new ProductPackageRepository($this->apiClient);
        return new ProductPackageService($productPackageRepository);
    }

    public function createMarketingMaterialService()
    {
        $marketingMaterialRepository = new MarketingMaterialRepository($this->apiClient);

        return new MarketingMaterialService($marketingMaterialRepository);
    }

    public function createMaterialComplaintService()
    {
        $s = new MaterialComplaintRepository($this->apiClient);
        return new MaterialComplaintService($s);
    }

    public function createPriceListService()
    {
        $priceListRepository = new PriceListRepository($this->apiClient);
        return new PriceListService($priceListRepository);
    }

    public function createGlobalParamService(): GlobalParamService
    {
        return new GlobalParamService(new GlobalParamRepository($this->apiClient));
    }

}
