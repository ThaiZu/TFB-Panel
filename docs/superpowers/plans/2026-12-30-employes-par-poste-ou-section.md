# Employés par poste ou section : plan

**Goal:** grouper la liste `/employees` par poste ou par section avec un toggle.

**Architecture:** `EmployeeSections` rend une section par poste de travail à partir des lectures de `TeamManagementRepository`. La route `/ajax/employees/sections` la sert. Le script de `overview.twig` range les lignes déjà présentes.

**Spec:** `docs/superpowers/specs/2026-12-30-employes-par-poste-ou-section-design.md`

## Review Focus

- Sections en panne, ou réponse d'erreur : retour sur Poste, message, choix enregistré intact.
- Personne sans poste : groupe « Sans poste » en dernier.
- Tri puis changement de toggle : le tri reste actif dans les nouveaux groupes.
- Filtre qui vide un groupe : titre masqué, nombre juste.
- Nom de poste contenant du HTML : affiché comme texte.

### Task 1: section de chaque poste

- Create `services/Employee/EmployeeSections.php` : `map(array $workstations, array $products): array<int, array{name:?string, counter:bool}>`, `forShop(int $shop): array`
- Modify `core/bootstrap.php`, `core/Routes/Employee/EmployeeRoutes.php`, `controllers/Employee/EmployeeController.php` (`sections()`)
- Test `tests/Team/EmployeeSectionsTest.php`, `tests/Team/TeamManagementRoutesTest.php`

### Task 2: toggle et groupes

- Modify `views/employee/overview.twig`, `public/resources/lang/page/*/employee.json`, `docs/design-system/UI_PATTERNS.md`
- Test `tests/contract/EmployeeGroupsRenderTest.php` (rendu), `tests/contract/employee-groups-ui.cjs` (navigateur)
