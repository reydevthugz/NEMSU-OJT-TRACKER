<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/models/User.php';
require_once dirname(__DIR__) . '/app/models/Program.php';
require_once dirname(__DIR__) . '/app/models/DashboardModel.php';
require_once dirname(__DIR__) . '/app/controllers/AuthController.php';
require_once dirname(__DIR__) . '/app/controllers/AdminController.php';
require_once dirname(__DIR__) . '/app/controllers/OperationsController.php';
require_once dirname(__DIR__) . '/app/middleware/AuthMiddleware.php';

start_secure_session();

$routeDefinitions = require dirname(__DIR__) . '/routes/web.php';
$pageValue = $_GET['page'] ?? 'home';
$pageKey = is_string($pageValue) ? $pageValue : 'error/404';
$routeDefinition = $routeDefinitions[$pageKey] ?? null;
if ($routeDefinition === null) {
    http_response_code(404);
    $pageKey = 'error/404';
    $routeDefinition = $routeDefinitions[$pageKey];
}

$middleware = new AuthMiddleware();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    set_flash('error', 'The upload was too large for the server settings. Use a file under 5 MB, or raise upload_max_filesize and post_max_size in php.ini.');
    header('Location: ' . app_route_url($pageKey, app_base_path()), true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $actionValue = $_POST['action'] ?? '';
    $action = is_string($actionValue) ? $actionValue : '';

    if ($action === 'register') {
        (new AuthController())->register();
    }
    if ($action === 'login') {
        (new AuthController())->login();
    }
    if ($action === 'logout') {
        (new AuthController())->logout();
    }

    $adminActionPages = [
        'admin_user_create' => 'admin/users',
        'admin_user_update' => 'admin/user',
        'admin_program_create' => 'admin/programs',
        'admin_program_update' => 'admin/programs',
        'admin_company_create' => 'admin/companies',
        'admin_company_update' => 'admin/companies',
        'admin_supervisor_create' => 'admin/supervisors',
        'admin_supervisor_update' => 'admin/supervisors',
        'admin_position_create' => 'admin/positions',
        'admin_position_update' => 'admin/positions',
        'admin_skill_create' => 'admin/skills',
        'admin_skill_update' => 'admin/skills',
        'admin_requirement_create' => 'admin/requirements',
        'admin_requirement_update' => 'admin/requirements',
    ];
    if (isset(OperationsController::ACTIONS[$action])) {
        [$operationPage, $operationRoles] = OperationsController::ACTIONS[$action];
        if ($pageKey !== $operationPage) {
            http_response_code(404);
            $pageKey = 'error/404';
            $routeDefinition = $routeDefinitions[$pageKey];
        } elseif (!$middleware->requireRole($operationRoles)) {
            $pageKey = 'error/403';
            $routeDefinition = $routeDefinitions[$pageKey];
        } else {
            try {
                (new OperationsController(database_connection()))->handleAction($action, $pageKey);
            } catch (Throwable) {
                error_log('Operational action could not be started.');
                set_flash('error', 'The requested change could not be completed.');
                header('Location: ' . app_route_url($pageKey, app_base_path()), true, 303);
                exit;
            }
        }
    } elseif (isset($adminActionPages[$action])) {
        if ($pageKey !== $adminActionPages[$action]) {
            http_response_code(404);
            $pageKey = 'error/404';
            $routeDefinition = $routeDefinitions[$pageKey];
        } elseif (!$middleware->requireRole(['admin'])) {
            $pageKey = 'error/403';
            $routeDefinition = $routeDefinitions[$pageKey];
        } else {
            try {
                (new AdminController(database_connection()))->handleAction($action, $pageKey);
            } catch (Throwable) {
                error_log('Administrative database operation could not be started.');
                set_flash('error', 'The requested change could not be completed.');
                header('Location: ' . app_route_url($pageKey, app_base_path()), true, 303);
                exit;
            }
        }
    } else {
        http_response_code(404);
        $pageKey = 'error/404';
        $routeDefinition = $routeDefinitions[$pageKey];
    }
}

if (!empty($routeDefinition['guest_only']) && is_authenticated()) {
    redirect_to_dashboard(authenticated_role() ?? 'student');
}
if (isset($routeDefinition['allowed_roles']) && !$middleware->requireRole((array) $routeDefinition['allowed_roles'])) {
    $pageKey = 'error/403';
    $routeDefinition = $routeDefinitions[$pageKey];
}
if ($pageKey === 'download/requirement' || $pageKey === 'download/report') {
    try {
        $downloads = new OperationsController(database_connection());
        if ($pageKey === 'download/requirement') {
            $downloads->downloadRequirement();
        }
        $downloads->exportReport();
    } catch (Throwable) {
        error_log('File download failed.');
        http_response_code(500);
        echo 'The file could not be prepared.';
        exit;
    }
}
$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$assetBase = rtrim($scriptDirectory, '/');
$appBase = preg_replace('~/public$~', '', $assetBase) ?? $assetBase;
$assetBase = $appBase;
$pageTitle = $routeDefinition['title'];
$pageSubtitle = $routeDefinition['subtitle'];
$role = $routeDefinition['role'] ?? null;
$viewPath = dirname(__DIR__) . '/app/views/' . $routeDefinition['view'] . '.php';

$programOptions = [];
$programLoadError = false;
$adminData = [];
$dashboardData = [];
$dashboardLoadError = false;
$studentPageData = [];
$studentPageLoadError = false;
$opsData = [];
$dashboardExtras = [];
$unreadNotifications = 0;

$operationPages = [
    'notifications', 'student/profile', 'student/skills', 'student/preferences', 'student/requirements',
    'student/attendance', 'student/progress', 'coordinator/students', 'coordinator/student',
    'coordinator/placements', 'coordinator/requirements', 'coordinator/reports', 'supervisor/attendance',
    'supervisor/evaluations', 'adviser/students', 'adviser/student',
];
if (in_array($pageKey, $operationPages, true)) {
    try {
        $opsData = (new OperationsController(database_connection()))->pageData($pageKey);
        if (!empty($opsData['not_found'])) {
            http_response_code(404);
            $pageKey = 'error/404';
            $routeDefinition = $routeDefinitions[$pageKey];
        } elseif (!empty($opsData['forbidden'])) {
            $pageKey = 'error/403';
            $routeDefinition = $routeDefinitions[$pageKey];
        }
    } catch (Throwable) {
        error_log('Operational page could not be loaded.');
        http_response_code(500);
        $pageKey = 'error/500';
        $routeDefinition = $routeDefinitions[$pageKey];
    }
}

if ($pageKey === 'register') {
    try {
        $programOptions = (new Program(database_connection()))->all();
    } catch (Throwable) {
        error_log('Registration program list could not be loaded.');
        $programLoadError = true;
    }
}

if ($pageKey === 'dashboard/admin' || str_starts_with($pageKey, 'admin/')) {
    try {
        $adminData = (new AdminController(database_connection()))->pageData($pageKey);
        if (!empty($adminData['not_found'])) {
            http_response_code(404);
            $pageKey = 'error/404';
            $routeDefinition = $routeDefinitions[$pageKey];
        }
    } catch (Throwable) {
        error_log('Administrative page could not be loaded.');
        http_response_code(500);
        $pageKey = 'error/500';
        $routeDefinition = $routeDefinitions[$pageKey];
    }
}

if (in_array($pageKey, [
    'dashboard/student',
    'dashboard/adviser',
    'dashboard/coordinator',
    'dashboard/supervisor',
], true)) {
    try {
        $userId = (int) (authenticated_user()['user_id'] ?? 0);
        $dashboardData = (new DashboardModel(database_connection()))
            ->forRole(authenticated_role() ?? '', $userId);
    } catch (Throwable) {
        error_log('Role dashboard summary could not be loaded.');
        $dashboardLoadError = true;
    }
}

if (in_array($pageKey, [
    'dashboard/student', 'dashboard/adviser', 'dashboard/coordinator', 'dashboard/supervisor', 'dashboard/admin',
], true)) {
    try {
        $dashboardExtras = (new OperationsController(database_connection()))
            ->dashboardExtras(authenticated_role() ?? '', (int) (authenticated_user()['user_id'] ?? 0));
    } catch (Throwable) {
        error_log('Dashboard action queue could not be loaded.');
    }
}

if (($routeDefinition['layout'] ?? '') === 'app' && is_authenticated()) {
    try {
        $unreadNotifications = (new OperationsController(database_connection()))
            ->unreadCount((int) (authenticated_user()['user_id'] ?? 0));
    } catch (Throwable) {
        $unreadNotifications = 0;
    }
}

if (isset($routeDefinition['student_section'])) {
    try {
        $userId = (int) (authenticated_user()['user_id'] ?? 0);
        $studentPageData = (new DashboardModel(database_connection()))
            ->studentPage($routeDefinition['student_section'], $userId);
    } catch (Throwable) {
        error_log('Student page data could not be loaded.');
        $studentPageLoadError = true;
    }
}

$pageTitle = $routeDefinition['title'];
$pageSubtitle = $routeDefinition['subtitle'];
$role = $routeDefinition['role'] ?? null;
if (($routeDefinition['layout'] ?? '') === 'app' && is_authenticated()) {
    $role = match (authenticated_role()) {
        'student' => 'Student',
        'adviser' => 'Adviser',
        'coordinator' => 'Coordinator',
        'supervisor' => 'Company Supervisor',
        'admin' => 'System Administrator',
        default => $role,
    };
}
$viewPath = dirname(__DIR__) . '/app/views/' . $routeDefinition['view'] . '.php';

$layoutPath = match ($routeDefinition['layout']) {
    'public' => dirname(__DIR__) . '/app/views/layouts/public.php',
    'app' => dirname(__DIR__) . '/app/views/layouts/app.php',
    'auth' => dirname(__DIR__) . '/app/views/layouts/auth.php',
    default => dirname(__DIR__) . '/app/views/layouts/auth.php',
};

require $layoutPath;
