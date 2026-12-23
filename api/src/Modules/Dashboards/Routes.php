<?php
namespace SchoolLive\Modules\Dashboards;

use SchoolLive\Core\Router;

final class Routes {
    public static function register(Router $router): void {
        $router->addRoute('GET', '/api/dashboard/summary', [\SchoolLive\Controllers\DashboardController::class, 'summary'], true);
        $router->addRoute('GET', '/api/dashboard/student', [\SchoolLive\Controllers\StudentDashboardController::class, 'summary'], true);
        $router->addRoute('GET', '/api/dashboard/student/monthlyAttendance', [\SchoolLive\Controllers\StudentDashboardController::class, 'getMonthlyAttendance'], true);
        $router->addRoute('GET', '/api/dashboard/teacher', [\SchoolLive\Controllers\TeacherDashboardController::class, 'getMonthlyAttendance'], true);
    }
}
