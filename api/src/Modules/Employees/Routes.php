<?php
namespace SchoolLive\Modules\Employees;

use SchoolLive\Core\Router;

final class Routes {
    public static function register(Router $router): void {
        $router->addRoute('GET', '/api/employees', [\SchoolLive\Controllers\EmployeesController::class, 'list'], true);
        $router->addRoute('POST', '/api/employees', [\SchoolLive\Controllers\EmployeesController::class, 'create'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/employees/{id}', [\SchoolLive\Controllers\EmployeesController::class, 'get'], true);
        $router->addRoute('PUT', '/api/employees/{id}', [\SchoolLive\Controllers\EmployeesController::class, 'update'], ['super_admin','client_admin']);
        $router->addRoute('DELETE', '/api/employees/{id}', [\SchoolLive\Controllers\EmployeesController::class, 'delete'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/getEmployeeId', [\SchoolLive\Controllers\EmployeesController::class, 'getEmployeeId'], true);
        $router->addRoute('POST', '/api/employees/{id}/reset-password', [\SchoolLive\Controllers\EmployeesController::class, 'resetPassword'], ['super_admin','client_admin']);
    }
}
