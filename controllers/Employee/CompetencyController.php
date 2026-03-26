<?php
namespace App\User\Controllers\Employee;

use App\User\Controllers\Controller;
use App\User\Routing\Route;
use App\User\Services\EmployeeService;
use App\User\Services\HR\Competency\CompetencyService;
use App\User\Services\OperationalFramework\Structure\CategoryService;
use App\User\Services\OperationalFramework\Structure\SectionService;

class CompetencyController extends Controller
{
    public function __construct(
        private CompetencyService $competencyService,
        private SectionService $sectionService,
        private CategoryService $categoryService,
        private EmployeeService $employeeService
    )
    {
    }


    #[Route('GET', '/employees/{id:\d+}/competencies')]
    public function employeeCompetenciesOverview($id)
    {
        $data['competencies'] = $this->competencyService->getAll();
        $data['sections'] = $this->sectionService->getAll();
        $data['categories'] = $this->categoryService->getAll(['subcategories']);
        $data['grouped_sections'] = $this->sectionService->groupCategoriesWithSubcategories($data['sections'], $data['categories']);

        $data['employee'] = $this->employeeService->getById($id, ['competencies']);

        $this->view("shop/employee/competency/overview", $data);
    }

}