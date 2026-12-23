<?php
namespace SchoolLive\Modules\Attendance;

use SchoolLive\Core\Router;

final class Routes {
    public static function register(Router $router): void {
        $router->addRoute('POST', '/api/employee/attendance/signin', [\SchoolLive\Controllers\EmployeeAttendanceController::class, 'signIn'], true);
        $router->addRoute('POST', '/api/employee/attendance/signout', [\SchoolLive\Controllers\EmployeeAttendanceController::class, 'signOut'], true);
        $router->addRoute('GET', '/api/employee/attendance/today', [\SchoolLive\Controllers\EmployeeAttendanceController::class, 'getEmployeeAttendanceForDate'], true);
        $router->addRoute('GET', '/api/employee/attendance/status', [\SchoolLive\Controllers\EmployeeAttendanceController::class, 'getEmployeeStatusToday'], true);
        $router->addRoute('GET', '/api/employee/attendance/leaveReason', [\SchoolLive\Controllers\EmployeeAttendanceController::class, 'getLeaveReason'], true);
        $router->addRoute('POST', '/api/employee/attendance/requests/create', [\SchoolLive\Controllers\EmployeeAttendanceController::class, 'createRequest'], true);
        $router->addRoute('GET', '/api/employee/attendance/requests', [\SchoolLive\Controllers\EmployeeAttendanceController::class, 'listRequests'], true);
        $router->addRoute('DELETE', '/api/employee/attendance/requests/{id}', [\SchoolLive\Controllers\EmployeeAttendanceController::class, 'cancelRequest'], true);
        $router->addRoute('POST', '/api/employee/attendance/requests/{id}/approve', [\SchoolLive\Controllers\EmployeeAttendanceController::class, 'approveRequest'], true);
        $router->addRoute('POST', '/api/employee/attendance/requests/{id}/reject', [\SchoolLive\Controllers\EmployeeAttendanceController::class, 'rejectRequest'], true);
        $router->addRoute('GET', '/api/employee/attendance/monthly', [\SchoolLive\Controllers\EmployeeAttendanceController::class, 'monthly'], true);
        $router->addRoute('GET', '/api/employee/attendance/details', [\SchoolLive\Controllers\EmployeeAttendanceController::class, 'getAttendanceDetails'], true);
        $router->addRoute('GET', '/api/employee/attendance/user-details', [\SchoolLive\Controllers\EmployeeAttendanceController::class, 'getUserAttendanceDetails'], true);
        $router->addRoute('GET', '/api/attendance', [\SchoolLive\Controllers\AttendanceController::class, 'list'], true);
        $router->addRoute('GET', '/api/attendance/monthly', [\SchoolLive\Controllers\AttendanceController::class, 'monthly'], true);
        $router->addRoute('POST', '/api/attendance', [\SchoolLive\Controllers\AttendanceController::class, 'save'], true);
    }
}
