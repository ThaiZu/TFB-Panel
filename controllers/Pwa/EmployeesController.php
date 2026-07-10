<?php
namespace App\User\Controllers\Pwa;

use App\User\Controllers\Controller;
use App\User\Services\EmployeeService;
use App\User\Services\HR\Competency\CompetencyService;
use App\User\Services\OperationalFramework\Structure\SectionService;
use App\User\Services\OperationalFramework\Structure\CategoryService;

class EmployeesController extends Controller
{
    public function __construct(
        private EmployeeService   $employeeService,
        private CompetencyService $competencyService,
        private SectionService    $sectionService,
        private CategoryService   $categoryService
    ) {}

    public function index(): void
    {
        $data['employees']      = $this->safeFetch([$this->employeeService, 'getAll'], $this->errors, null, []);
        $data['pwa_active_nav'] = 'employees';

        $this->view('pwa/employees/index', $data);
    }

    public function competencies(int $id): void
    {
        $data['employee']         = $this->safeFetch(
            [$this->employeeService, 'getById'],
            $this->errors,
            [$id, ['competencies']],
            null
        );
        $data['sections']         = $this->safeFetch([$this->sectionService, 'getAll'], $this->errors, null, []);
        $data['competencies']     = $this->safeFetch([$this->competencyService, 'getAll'], $this->errors, null, []);
        $data['grouped_sections'] = $this->sectionService->groupCategoriesWithSubcategories(
            $data['sections'],
            $this->safeFetch([$this->categoryService, 'getAll'], $this->errors, [['subcategories']], [])
        );
        $data['pwa_active_nav']   = 'employees';

        $this->view('pwa/employees/competencies', $data);
    }

    public function ajaxCompetencies(int $id)
    {
        $employee     = $this->safeFetch([$this->employeeService, 'getById'], $this->errors, [$id, ['competencies']], null);
        $competencies = $this->safeFetch([$this->competencyService, 'getAll'], $this->errors, null, []);
        $sections     = $this->safeFetch([$this->sectionService, 'getAll'], $this->errors, null, []);

        if (!$employee) {
            return $this->json(['success' => false, 'message' => 'Employee not found'], 404);
        }

        $ownedIds = $employee->getCompetencyIds() ?? [];

        $result = [];
        foreach ($sections as $section) {
            $sectionCompetencies = array_filter($competencies, fn($c) => $c->getSectionId() === $section->getId());
            $sectionArr = [];
            foreach ($sectionCompetencies as $competency) {
                $sectionArr[] = [
                    'id'     => $competency->getId(),
                    'name'   => $competency->getName(),
                    'owned'  => in_array($competency->getId(), $ownedIds, true),
                ];
            }
            if (!empty($sectionArr)) {
                $result[] = [
                    'section_id'   => $section->getId(),
                    'section_name' => $section->getName(),
                    'competencies' => $sectionArr,
                ];
            }
        }

        return $this->json(['success' => true, 'data' => $result]);
    }
}
