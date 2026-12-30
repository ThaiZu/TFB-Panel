<?php

namespace App\User\Controllers\Product;

use App\User\Controllers\Controller;
use App\User\Core\FranchiseCsrf;
use App\User\Core\ServiceFactory;
use App\User\Services\Product\ProductPackageService;
use App\User\Services\ProductService;
use App\User\Services\RecipeService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ProductController extends Controller
{
    private ProductService $productService;
    private RecipeService $recipeService;
    private ProductPackageService $productPackageService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->productService = $serviceFactory->createProductService();
        $this->recipeService = $serviceFactory->createRecipeService();
        $this->productPackageService = $serviceFactory->createProductPackageService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function manage()
    {
        $data['products'] = $this->productService->getSortedByNameAvailableToSale(['include' => ['portions']]);
        header('Cache-Control: private, no-store');
        try {
            $data['saleStatuses'] = $this->productService->getSaleStatuses();
        } catch (\Exception $error) {
            error_log('Panel catalog sale diagnostics unavailable');
            $data['saleStatuses'] = [];
        }

        $data['categories'] = array_values(array_filter(
            $this->productService->getUniqueCategories($data['products']),
            static fn (array $category): bool => $category['id'] !== null && !empty($category['name'])
        ));

        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;
        $this->view("product/manage", $data);
    }

    public function details($id)
    {
        $data['product_data'] = $this->safeFetch([$this->productService, 'getById'], $this->errors, [$id,true]);

        $data['recipe_calculation'] = null;
        $data['recipe_data'] = null;

        if ($data['product_data'] && !is_null($data['product_data']->getIdRecipe())) {
            $data['recipe_calculation'] = $this->recipeService->getCalculationByRecipe($data['product_data']->getIdRecipe());
            $data['recipe_data'] = $this->safeFetch([$this->recipeService, 'getById'], $this->errors, $data['product_data']->getIdRecipe());
        }

        if($data['product_data'] && !is_null($data['product_data']->getIdPackage())){
            $data['pack_calculation'] = $this->productPackageService->getCalculationByPackage($data['product_data']->getIdPackage());
            $data['pack_data'] = $this->safeFetch([$this->productPackageService, 'getById'], $this->errors, $data['product_data']->getIdPackage());
        }
        if ($data['product_data'] && $data['product_data']->getIsPieceBased() !== false) {
            header('Cache-Control: private, no-store');
            $data['compositionCsrf'] = FranchiseCsrf::token();
            $data['compositionVersion'] = substr(hash_file('sha256', __DIR__.'/../../public/assets/js/product-composition.js'), 0, 12);
        }
        $this->view("product/details", $data);
    }

    public function composition($id): Response
    {
        header('Cache-Control: private, no-store');
        $request = Request::createFromGlobals();
        $body = null;
        if ($request->isMethod('PUT')) {
            if (!FranchiseCsrf::validate($request->headers->get('X-CSRF-Token'))) {
                return $this->json(['success' => false], 403);
            }
            $body = json_decode($request->getContent(), true);
            if (!is_array($body) || !isset($body['version'], $body['enabled'], $body['items'])) {
                return $this->json(['success' => false], 422);
            }
        }
        try {
            $data = $this->productService->composition((int)$id, (int)$request->headers->get('X-Composition-Shop'), $body);
            return $this->json(['success' => true, 'data' => $data]);
        } catch (\Throwable $error) {
            $code = in_array($error->getCode(), [401, 403, 404, 409, 422, 503], true) ? $error->getCode() : 502;
            return $this->json(['success' => false], $code);
        }
    }

    public function getAllergensDocument()
    {
        $resp = $this->productService->getAllergenSummaryDocument();
        if (!$resp['success']) {
            // jeżeli coś poszło nie tak, zwracamy JSON z kodem błędu
            return $this->json($resp, $resp['code']);
        }

        $pdfData  = $resp['data'];
        $filename = htmlspecialchars($resp['filename']);

        return new Response(
            $pdfData,
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length'      => strlen($pdfData),
            ]
        );
    }

    public function ajaxGetProductCardDocument($id)
    {
        $resp = $this->productService->getProductCardDocument($id);
        if (!$resp['success']) {
            // jeżeli coś poszło nie tak, zwracamy JSON z kodem błędu
            return $this->json($resp, $resp['code']);
        }

        $pdfData  = $resp['data'];
        $filename = htmlspecialchars($resp['filename']);

        return new Response(
            $pdfData,
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length'      => strlen($pdfData),
            ]
        );
    }


}
