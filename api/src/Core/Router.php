<?php
namespace SchoolLive\Core;

class Router {
    private $routes = [];

    public function __construct() {
        $this->initializeRoutes();
    }

    private function initializeRoutes() {
    // Role definitions are loaded lazily when needed. Do not require the file here
    // to avoid startup failures when it's absent during lightweight runs.

    // Authentication routes (public)
    $this->routes['POST']['/api/auth/login'] = ['handler' => ['SchoolLive\Controllers\LoginController', 'login'], 'roles' => null];
    $this->routes['POST']['/api/auth/refresh'] = ['handler' => ['SchoolLive\Controllers\LoginController', 'refresh'], 'roles' => null];
       // User password change (self-service). Expects POST /api/users/changepassword with JSON { oldPassword, newPassword }
    $this->routes['POST']['/api/users/changepassword'] = ['handler' => ['SchoolLive\\Controllers\\LoginController', 'changePassword'], 'roles' => true];

    $this->routes['GET']['/api/academic/getAcademicYears'] = ['handler' => ['SchoolLive\Controllers\AcademicController', 'getAcademicYears'], 'roles' => true];
    $this->routes['POST']['/api/academic/CreateAcademicYears'] = ['handler' => ['SchoolLive\Controllers\AcademicController', 'createAcademicYear'], 'roles' => ['super_admin','client_admin']];
    $this->routes['PUT']['/api/academic/UpdateAcademicYears/{id}'] = ['handler' => ['SchoolLive\Controllers\AcademicController', 'updateAcademicYear'], 'roles' => ['super_admin','client_admin']];
    $this->routes['DELETE']['/api/academic/DeleteAcademicYears/{id}'] = ['handler' => ['SchoolLive\Controllers\AcademicController', 'deleteAcademicYear'], 'roles' => ['super_admin','client_admin']];

    // Academic calendar: weekly offs, holidays, reports
    $this->routes['GET']['/api/academic/getWeeklyOffs'] = ['handler' => ['SchoolLive\Controllers\AcademicController', 'getWeeklyOffs'], 'roles' => true];
    $this->routes['POST']['/api/academic/setWeeklyOffs'] = ['handler' => ['SchoolLive\Controllers\AcademicController', 'setWeeklyOffs'], 'roles' => ['super_admin','client_admin']];
    $this->routes['GET']['/api/academic/getHolidays'] = ['handler' => ['SchoolLive\Controllers\AcademicController', 'getHolidays'], 'roles' => true];
    $this->routes['POST']['/api/academic/createHoliday'] = ['handler' => ['SchoolLive\Controllers\AcademicController', 'createHoliday'], 'roles' => ['super_admin','client_admin']];
    $this->routes['POST']['/api/academic/createHolidayRange'] = ['handler' => ['SchoolLive\Controllers\AcademicController', 'createHolidayRange'], 'roles' => ['super_admin','client_admin']];
    $this->routes['DELETE']['/api/academic/deleteHoliday/{id}'] = ['handler' => ['SchoolLive\Controllers\AcademicController', 'deleteHoliday'], 'roles' => ['super_admin','client_admin']];
    $this->routes['PUT']['/api/academic/updateHoliday/{id}'] = ['handler' => ['SchoolLive\Controllers\AcademicController', 'updateHoliday'], 'roles' => ['super_admin','client_admin']];
    $this->routes['GET']['/api/academic/getWeeklyReport'] = ['handler' => ['SchoolLive\Controllers\AcademicController', 'getWeeklyReport'], 'roles' => true];
    $this->routes['GET']['/api/academic/monthlyWorkingDays'] = ['handler' => ['SchoolLive\Controllers\AcademicController', 'getMonthlyWorkingDays'], 'roles' => true];

    $this->routes['GET']['/api/academic/getClasses'] = ['handler' => ['SchoolLive\Controllers\ClassSectionController', 'getClasses'], 'roles' => true];
    $this->routes['POST']['/api/academic/CreateClasses'] = ['handler' => ['SchoolLive\Controllers\ClassSectionController', 'createClass'], 'roles' => ['super_admin','client_admin']];
    $this->routes['GET']['/api/academic/classes/{id}'] = ['handler' => ['SchoolLive\Controllers\ClassSectionController', 'getClass'], 'roles' => true];
    $this->routes['PUT']['/api/academic/classes/{id}'] = ['handler' => ['SchoolLive\Controllers\ClassSectionController', 'updateClass'], 'roles' => ['super_admin','client_admin']];
    $this->routes['DELETE']['/api/academic/classes/{id}'] = ['handler' => ['SchoolLive\Controllers\ClassSectionController', 'deleteClass'], 'roles' => ['super_admin','client_admin']];

    // Sections routes
    $this->routes['GET']['/api/academic/sections'] = ['handler' => ['SchoolLive\Controllers\ClassSectionController', 'getSections'], 'roles' => true];
    $this->routes['POST']['/api/academic/sections'] = ['handler' => ['SchoolLive\Controllers\ClassSectionController', 'createSection'], 'roles' => ['super_admin','client_admin']];
    $this->routes['GET']['/api/academic/sections/{id}'] = ['handler' => ['SchoolLive\Controllers\ClassSectionController', 'getSection'], 'roles' => true];
    $this->routes['PUT']['/api/academic/sections/{id}'] = ['handler' => ['SchoolLive\Controllers\ClassSectionController', 'updateSection'], 'roles' => ['super_admin','client_admin']];
    $this->routes['DELETE']['/api/academic/sections/{id}'] = ['handler' => ['SchoolLive\Controllers\ClassSectionController', 'deleteSection'], 'roles' => ['super_admin','client_admin']];

    // Dashboard summary (authenticated)
    $this->routes['GET']['/api/dashboard/summary'] = ['handler' => ['SchoolLive\Controllers\DashboardController', 'summary'], 'roles' => true];
    // Student specific dashboard
    $this->routes['GET']['/api/dashboard/student'] = ['handler' => ['SchoolLive\Controllers\StudentDashboardController', 'summary'], 'roles' => true];
    // Student monthly attendance lightweight endpoint
    $this->routes['GET']['/api/dashboard/student/monthlyAttendance'] = ['handler' => ['SchoolLive\Controllers\StudentDashboardController', 'getMonthlyAttendance'], 'roles' => true];
    // Teacher specific dashboard
    $this->routes['GET']['/api/dashboard/teacher'] = ['handler' => ['SchoolLive\Controllers\TeacherDashboardController', 'getMonthlyAttendance'], 'roles' => true];

    // Students routes
    $this->routes['GET']['/api/students'] = ['handler' => ['SchoolLive\Controllers\StudentController', 'list'], 'roles' => true];
    $this->routes['POST']['/api/students'] = ['handler' => ['SchoolLive\Controllers\StudentController', 'create'], 'roles' => ['super_admin','client_admin']];
    $this->routes['POST']['/api/students/admission'] = ['handler' => ['SchoolLive\Controllers\StudentController', 'admission'], 'roles' => ['super_admin','client_admin']];
    $this->routes['GET']['/api/students/{id}'] = ['handler' => ['SchoolLive\Controllers\StudentController', 'get'], 'roles' => true];
    $this->routes['PUT']['/api/students/{id}'] = ['handler' => ['SchoolLive\Controllers\StudentController', 'update'], 'roles' => ['super_admin','client_admin']];
    $this->routes['DELETE']['/api/students/{id}'] = ['handler' => ['SchoolLive\Controllers\StudentController', 'delete'], 'roles' => ['super_admin','client_admin']];
    $this->routes['POST']['/api/students/{id}/reset-password'] = ['handler' => ['SchoolLive\\Controllers\\StudentController', 'resetPassword'], 'roles' => ['super_admin','client_admin']];
    $this->routes['GET']['/api/students/getStudentId'] = ['handler' => ['SchoolLive\\Controllers\\StudentController', 'getStudentId'], 'roles' => true];
    // Employees routes
    $this->routes['GET']['/api/employees'] = ['handler' => ['SchoolLive\\Controllers\\EmployeesController', 'list'], 'roles' => true];
    $this->routes['POST']['/api/employees'] = ['handler' => ['SchoolLive\\Controllers\\EmployeesController', 'create'], 'roles' => ['super_admin','client_admin']];
    $this->routes['GET']['/api/employees/{id}'] = ['handler' => ['SchoolLive\\Controllers\\EmployeesController', 'get'], 'roles' => true];
    $this->routes['PUT']['/api/employees/{id}'] = ['handler' => ['SchoolLive\\Controllers\\EmployeesController', 'update'], 'roles' => ['super_admin','client_admin']];
    $this->routes['DELETE']['/api/employees/{id}'] = ['handler' => ['SchoolLive\\Controllers\\EmployeesController', 'delete'], 'roles' => ['super_admin','client_admin']];
    $this->routes['GET']['/api/getEmployeeId'] = ['handler' => ['SchoolLive\\Controllers\\EmployeesController', 'getEmployeeId'], 'roles' => true];
    // Return current authenticated user id (delegated to UsersController)
    $this->routes['GET']['/api/getUserId'] = ['handler' => ['SchoolLive\\Controllers\\UsersController', 'getUserId'], 'roles' => true];
    // Reset password for an employee (admin action)
    $this->routes['POST']['/api/employees/{id}/reset-password'] = ['handler' => ['SchoolLive\\Controllers\\EmployeesController', 'resetPassword'], 'roles' => ['super_admin','client_admin']];

    // Roles helper endpoint - lightweight implementation using UserModel's PDO to avoid creating a separate RolesController
    $this->routes['GET']['/api/roles'] = ['handler' => function($params = []) {
        // Lazy-load model and fetch roles
        $um = new \SchoolLive\Models\UserModel();
        $pdo = $um->getPdo();
    // Some databases may not have an IsActive column on Tm_Roles; avoid filtering by it to be compatible.
    $stmt = $pdo->prepare("SELECT RoleID, RoleName, RoleDisplayName FROM Tm_Roles ORDER BY RoleDisplayName");
        $stmt->execute();
    $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $rows]);
    }, 'roles' => true];
    
        // Users endpoints (profiles and user management)
        $this->routes['GET']['/api/users'] = ['handler' => ['SchoolLive\\Controllers\\UsersController', 'list'], 'roles' => true];
        $this->routes['GET']['/api/users/{id}'] = ['handler' => ['SchoolLive\\Controllers\\UsersController', 'get'], 'roles' => true];
        $this->routes['POST']['/api/users'] = ['handler' => ['SchoolLive\\Controllers\\UsersController', 'create'], 'roles' => ['super_admin','client_admin']];
        $this->routes['PUT']['/api/users/{id}'] = ['handler' => ['SchoolLive\\Controllers\\UsersController', 'update'], 'roles' => true];
        $this->routes['DELETE']['/api/users/{id}'] = ['handler' => ['SchoolLive\\Controllers\\UsersController', 'delete'], 'roles' => true];
        $this->routes['GET']['/api/profile'] = ['handler' => ['SchoolLive\\Controllers\\UsersController', 'profile'], 'roles' => true];

    // Schools endpoints
    $this->routes['GET']['/api/schools/{id}'] = ['handler' => ['SchoolLive\\Controllers\\SchoolsController', 'get'], 'roles' => true];
    $this->routes['GET']['/api/schools/by-user/{userId}'] = ['handler' => ['SchoolLive\\Controllers\\SchoolsController', 'getByUser'], 'roles' => true];

    // Employee attendance endpoints (sign in/out and today's record)
    $this->routes['POST']['/api/employee/attendance/signin'] = ['handler' => ['SchoolLive\\Controllers\\EmployeeAttendanceController', 'signIn'], 'roles' => true];
    $this->routes['POST']['/api/employee/attendance/signout'] = ['handler' => ['SchoolLive\\Controllers\\EmployeeAttendanceController', 'signOut'], 'roles' => true];
    $this->routes['GET']['/api/employee/attendance/today'] = ['handler' => ['SchoolLive\\Controllers\\EmployeeAttendanceController', 'getEmployeeAttendanceForDate'], 'roles' => true];
    $this->routes['GET']['/api/employee/attendance/status'] = ['handler' => ['SchoolLive\\Controllers\\EmployeeAttendanceController', 'getEmployeeStatusToday'], 'roles' => true];
    $this->routes['GET']['/api/employee/attendance/leaveReason'] = ['handler' => ['SchoolLive\\Controllers\\EmployeeAttendanceController', 'getLeaveReason'], 'roles' => true];

    // Employee attendance requests (create/list/cancel)
    $this->routes['POST']['/api/employee/attendance/requests/create'] = ['handler' => ['SchoolLive\Controllers\EmployeeAttendanceController', 'createRequest'], 'roles' => true];
    $this->routes['GET']['/api/employee/attendance/requests'] = ['handler' => ['SchoolLive\Controllers\EmployeeAttendanceController', 'listRequests'], 'roles' => true];
    $this->routes['DELETE']['/api/employee/attendance/requests/{id}'] = ['handler' => ['SchoolLive\Controllers\EmployeeAttendanceController', 'cancelRequest'], 'roles' => true];
    $this->routes['POST']['/api/employee/attendance/requests/{id}/approve'] = ['handler' => ['SchoolLive\Controllers\EmployeeAttendanceController', 'approveRequest'], 'roles' => true];
    $this->routes['POST']['/api/employee/attendance/requests/{id}/reject'] = ['handler' => ['SchoolLive\Controllers\EmployeeAttendanceController', 'rejectRequest'], 'roles' => true];

    // Employee attendance monthly reports
    $this->routes['GET']['/api/employee/attendance/monthly'] = ['handler' => ['SchoolLive\Controllers\EmployeeAttendanceController', 'monthly'], 'roles' => true];
    
    // Employee attendance detail reports (new endpoints)
    $this->routes['GET']['/api/employee/attendance/details'] = ['handler' => ['SchoolLive\Controllers\EmployeeAttendanceController', 'getAttendanceDetails'], 'roles' => true];
    $this->routes['GET']['/api/employee/attendance/user-details'] = ['handler' => ['SchoolLive\Controllers\EmployeeAttendanceController', 'getUserAttendanceDetails'], 'roles' => true];

    // Attendance routes (daily mark & list)
    $this->routes['GET']['/api/attendance'] = ['handler' => ['SchoolLive\\Controllers\\AttendanceController', 'list'], 'roles' => true];
    $this->routes['GET']['/api/attendance/monthly'] = ['handler' => ['SchoolLive\\Controllers\\AttendanceController', 'monthly'], 'roles' => true];
    $this->routes['POST']['/api/attendance'] = ['handler' => ['SchoolLive\\Controllers\\AttendanceController', 'save'], 'roles' => true];

    // Consolidated Fee Management routes (new unified controller)
    $this->routes['GET']['/api/fee-management/fees'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'listFees'], 'roles' => true];
    $this->routes['GET']['/api/fee-management/fees/{id}'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'getFee'], 'roles' => true];
    $this->routes['POST']['/api/fee-management/fees'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'createFee'], 'roles' => true];
    $this->routes['PUT']['/api/fee-management/fees/{id}'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'updateFee'], 'roles' => true];
    $this->routes['PATCH']['/api/fee-management/fees/{id}/status'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'toggleFeeStatus'], 'roles' => true];
    $this->routes['GET']['/api/fee-management/fines'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'listFinePolicies'], 'roles' => true];
    $this->routes['POST']['/api/fee-management/fines'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'createFinePolicy'], 'roles' => true];
    $this->routes['PUT']['/api/fee-management/fines/{id}'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'updateFinePolicy'], 'roles' => true];
    $this->routes['DELETE']['/api/fee-management/fines/{id}'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'deleteFinePolicy'], 'roles' => true];
    $this->routes['POST']['/api/fee-management/payments'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'recordPayments'], 'roles' => true];
    $this->routes['GET']['/api/fee-management/students/{id}/ledger'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'getStudentLedger'], 'roles' => true];
    $this->routes['GET']['/api/fee-management/students/{id}/dues'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'getStudentDues'], 'roles' => true];
    $this->routes['GET']['/api/fee-management/students/{id}/monthly'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'getStudentMonthlyPlan'], 'roles' => true];
    $this->routes['GET']['/api/fee-management/students/{id}/plan'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'getStudentFeePlan'], 'roles' => true];
    $this->routes['POST']['/api/fee-management/students/{id}/monthly/ensure'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'ensureStudentMonthly'], 'roles' => true];
    $this->routes['POST']['/api/fee-management/students/{id}/assign'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'assignStudentFee'], 'roles' => true];

    // Legacy fee endpoints now delegate to the unified controller for backward compatibility
    $this->routes['GET']['/api/fees/list'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'listFees'], 'roles' => true];
    $this->routes['GET']['/api/fees/{id}'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'getFee'], 'roles' => true];
    $this->routes['POST']['/api/fees/create'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'createFee'], 'roles' => true];
    $this->routes['PUT']['/api/fees/update/{id}'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'updateFee'], 'roles' => true];
    $this->routes['PATCH']['/api/fees/{id}/status'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'toggleFeeStatus'], 'roles' => true];
    $this->routes['GET']['/api/fines'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'listFinePolicies'], 'roles' => true];
    $this->routes['POST']['/api/fines'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'createFinePolicy'], 'roles' => true];
    $this->routes['PUT']['/api/fines/{id}'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'updateFinePolicy'], 'roles' => true];
    $this->routes['DELETE']['/api/fines/{id}'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'deleteFinePolicy'], 'roles' => true];
    $this->routes['POST']['/api/fees/payments'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'recordPayments'], 'roles' => true];
    $this->routes['GET']['/api/fees/student/{id}/ledger'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'getStudentLedger'], 'roles' => true];
    $this->routes['GET']['/api/fees/student/{id}/dues'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'getStudentDues'], 'roles' => true];
    $this->routes['GET']['/api/fees/student/{id}/monthly'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'getStudentMonthlyPlan'], 'roles' => true];
    $this->routes['GET']['/api/fees/student/{id}/plan'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'getStudentFeePlan'], 'roles' => true];
    $this->routes['POST']['/api/fees/student/{id}/monthly/ensure'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'ensureStudentMonthly'], 'roles' => true];
    $this->routes['POST']['/api/fees/student/{id}/assign'] = ['handler' => ['SchoolLive\\Controllers\\FeeManagementController', 'assignStudentFee'], 'roles' => true];
    }

    public function dispatch() {
        $httpMethod = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Remove trailing slash
        $uri = rtrim($uri, '/');
        if (empty($uri)) {
            $uri = '/';
        }

        // Try exact match first
        if (isset($this->routes[$httpMethod][$uri])) {
            $route = $this->routes[$httpMethod][$uri];
            $this->callHandler($route['handler'], [], $route['roles']);
            return;
        }

    // Try pattern matching for routes with parameters
    $routesForMethod = isset($this->routes[$httpMethod]) ? $this->routes[$httpMethod] : [];
    foreach ($routesForMethod as $pattern => $handler) {
            if (strpos($pattern, '{') !== false) {
                $params = $this->matchRoute($pattern, $uri);
                if ($params !== false) {
                    // handler here may be stored directly or nested under 'handler'
                    if (is_array($handler) && isset($handler['handler'])) {
                        $this->callHandler($handler['handler'], $params, $handler['roles'] ?? null);
                    } else {
                        $this->callHandler($handler, $params, null);
                    }
                    return;
                }
            }
        }

        // Route not found
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
    }

    /**
     * Register a route programmatically.
     *
     * @param string $method HTTP method (GET, POST, etc.)
     * @param string $path Route path (e.g. '/api/foo' or '/api/items/{id}')
     * @param callable|array $handler Controller handler or callable
     * @param null|callable|array $middleware Optional middleware or roles marker. If callable, it will be invoked before the handler. If non-null and not callable it simply signals authentication is required.
     */
    public function addRoute(string $method, string $path, $handler, $middleware = null) {
        $method = strtoupper($method);
        if (!isset($this->routes[$method])) {
            $this->routes[$method] = [];
        }
        $this->routes[$method][rtrim($path, '/')] = ['handler' => $handler, 'roles' => $middleware];
    }

    private function matchRoute($pattern, $uri) {
        // Convert pattern to regex
        $regex = preg_replace('/\{(\w+)\}/', '(\d+)', $pattern);
        $regex = '#^' . $regex . '$#';

        if (preg_match($regex, $uri, $matches)) {
            array_shift($matches); // Remove full match
            
            // Extract parameter names from pattern
            preg_match_all('/\{(\w+)\}/', $pattern, $paramNames);
            $params = [];
            
            foreach ($paramNames[1] as $index => $name) {
                $params[$name] = $matches[$index] ?? null;
            }
            
            return $params;
        }

        return false;
    }

    private function callHandler($handler, $params = [], $roles = null) {
        // Enforce authentication centrally when a route indicates auth is required.
        // Role arrays enforce membership; controllers enforce resource ownership.
        if ($roles !== null) {
            // If a boolean true is used, treat it as "require login" and call the AuthMiddleware handle()
            if ($roles === true) {
                if (!\SchoolLive\Middleware\AuthMiddleware::handle()) {
                    return;
                }
            // If a callable is provided in the 'roles' slot, treat it as a middleware check.
            } elseif (is_callable($roles)) {
                $result = call_user_func($roles);
                if ($result === false) {
                    return;
                }
            } else {
                // Non-callable, non-boolean 'roles' value signals authentication is required via authenticate().
                $authAuthenticate = [\SchoolLive\Middleware\AuthMiddleware::class, 'authenticate'];
                if (!call_user_func($authAuthenticate)) {
                    return;
                }
                if (!is_array($roles) || !\SchoolLive\Middleware\AuthMiddleware::requireRole($roles)) return;
            }
        }

        if (is_array($handler)) {
            $controller = new $handler[0]();
            $method = $handler[1];
            $controller->$method($params);
        } else if (is_callable($handler)) {
            $handler($params);
        }
    }

    public function apiInfo($params = []) {
        echo json_encode([
            'success' => true,
            'message' => 'SchoolLive API v2.0',
            'version' => '2.0.0',
            'endpoints' => [
                'Authentication' => [
                    'POST /api/auth/login' => 'User login',
                    'POST /api/auth/register' => 'User registration',
                    'POST /api/auth/refresh' => 'Refresh access token'
                ],
                'Users' => [
                    'GET /api/users' => 'Get all users (Admin/Teacher only)',
                    'GET /api/users/{id}' => 'Get user by ID',
                    'POST /api/users' => 'Create new user (Admin only)',
                    'PUT /api/users/{id}' => 'Update user (Admin only)',
                    'DELETE /api/users/{id}' => 'Delete user (Admin only)',
                    'GET /api/profile' => 'Get current user profile'
                ],
                'Students' => [
                    'GET /api/students' => 'Get all students',
                    'GET /api/students/{id}' => 'Get student by ID',
                    'POST /api/students' => 'Create new student',
                    'PUT /api/students/{id}' => 'Update student',
                    'DELETE /api/students/{id}' => 'Delete student (Admin only)'
                ],
                'Academic' => [
                    'GET /api/academic/years' => 'Get academic years',
                    'POST /api/academic/years' => 'Create academic year (Admin only)',
                    'GET /api/academic/classes' => 'Get classes',
                    'POST /api/academic/classes' => 'Create class (Admin only)',
                    'PUT /api/academic/classes/{id}' => 'Update class (Admin only)',
                    'DELETE /api/academic/classes/{id}' => 'Delete class (Admin only)',
                    'GET /api/academic/monthlyWorkingDays' => 'Monthly Working Days (chart data)'
                ],
                'Attendance' => [
                    'GET /api/attendance' => 'Get attendance records',
                    'POST /api/attendance' => 'Mark attendance',
                    'PUT /api/attendance/{id}' => 'Update attendance',
                    'DELETE /api/attendance/{id}' => 'Delete attendance (Admin only)'
                ]
            ]
        ]);
    }
}
