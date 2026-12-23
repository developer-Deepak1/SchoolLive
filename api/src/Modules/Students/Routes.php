<?php
namespace SchoolLive\Modules\Students;

use SchoolLive\Core\Router;

final class Routes {
    public static function register(Router $router): void {
        $router->addRoute('GET', '/api/students', [\SchoolLive\Controllers\StudentController::class, 'list'], true);
        $router->addRoute('POST', '/api/students', [\SchoolLive\Controllers\StudentController::class, 'create'], ['super_admin','client_admin']);
        $router->addRoute('POST', '/api/students/admission', [\SchoolLive\Controllers\StudentController::class, 'admission'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/students/{id}', [\SchoolLive\Controllers\StudentController::class, 'get'], true);
        $router->addRoute('PUT', '/api/students/{id}', [\SchoolLive\Controllers\StudentController::class, 'update'], ['super_admin','client_admin']);
        $router->addRoute('DELETE', '/api/students/{id}', [\SchoolLive\Controllers\StudentController::class, 'delete'], ['super_admin','client_admin']);
        $router->addRoute('POST', '/api/students/{id}/reset-password', [\SchoolLive\Controllers\StudentController::class, 'resetPassword'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/students/getStudentId', [\SchoolLive\Controllers\StudentController::class, 'getStudentId'], true);
    }
}
