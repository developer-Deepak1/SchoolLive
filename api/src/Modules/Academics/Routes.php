<?php
namespace SchoolLive\Modules\Academics;

use SchoolLive\Core\Router;

final class Routes {
    public static function register(Router $router): void {
        $router->addRoute('GET', '/api/academic/getAcademicYears', [\SchoolLive\Controllers\AcademicController::class, 'getAcademicYears'], true);
        $router->addRoute('POST', '/api/academic/CreateAcademicYears', [\SchoolLive\Controllers\AcademicController::class, 'createAcademicYear'], ['super_admin','client_admin']);
        $router->addRoute('PUT', '/api/academic/UpdateAcademicYears/{id}', [\SchoolLive\Controllers\AcademicController::class, 'updateAcademicYear'], ['super_admin','client_admin']);
        $router->addRoute('DELETE', '/api/academic/DeleteAcademicYears/{id}', [\SchoolLive\Controllers\AcademicController::class, 'deleteAcademicYear'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/academic/getWeeklyOffs', [\SchoolLive\Controllers\AcademicController::class, 'getWeeklyOffs'], true);
        $router->addRoute('POST', '/api/academic/setWeeklyOffs', [\SchoolLive\Controllers\AcademicController::class, 'setWeeklyOffs'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/academic/getHolidays', [\SchoolLive\Controllers\AcademicController::class, 'getHolidays'], true);
        $router->addRoute('POST', '/api/academic/createHoliday', [\SchoolLive\Controllers\AcademicController::class, 'createHoliday'], ['super_admin','client_admin']);
        $router->addRoute('POST', '/api/academic/createHolidayRange', [\SchoolLive\Controllers\AcademicController::class, 'createHolidayRange'], ['super_admin','client_admin']);
        $router->addRoute('DELETE', '/api/academic/deleteHoliday/{id}', [\SchoolLive\Controllers\AcademicController::class, 'deleteHoliday'], ['super_admin','client_admin']);
        $router->addRoute('PUT', '/api/academic/updateHoliday/{id}', [\SchoolLive\Controllers\AcademicController::class, 'updateHoliday'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/academic/getWeeklyReport', [\SchoolLive\Controllers\AcademicController::class, 'getWeeklyReport'], true);
        $router->addRoute('GET', '/api/academic/monthlyWorkingDays', [\SchoolLive\Controllers\AcademicController::class, 'getMonthlyWorkingDays'], true);
        $router->addRoute('GET', '/api/academic/getClasses', [\SchoolLive\Controllers\ClassSectionController::class, 'getClasses'], true);
        $router->addRoute('POST', '/api/academic/CreateClasses', [\SchoolLive\Controllers\ClassSectionController::class, 'createClass'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/academic/classes/{id}', [\SchoolLive\Controllers\ClassSectionController::class, 'getClass'], true);
        $router->addRoute('PUT', '/api/academic/classes/{id}', [\SchoolLive\Controllers\ClassSectionController::class, 'updateClass'], ['super_admin','client_admin']);
        $router->addRoute('DELETE', '/api/academic/classes/{id}', [\SchoolLive\Controllers\ClassSectionController::class, 'deleteClass'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/academic/sections', [\SchoolLive\Controllers\ClassSectionController::class, 'getSections'], true);
        $router->addRoute('POST', '/api/academic/sections', [\SchoolLive\Controllers\ClassSectionController::class, 'createSection'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/academic/sections/{id}', [\SchoolLive\Controllers\ClassSectionController::class, 'getSection'], true);
        $router->addRoute('PUT', '/api/academic/sections/{id}', [\SchoolLive\Controllers\ClassSectionController::class, 'updateSection'], ['super_admin','client_admin']);
        $router->addRoute('DELETE', '/api/academic/sections/{id}', [\SchoolLive\Controllers\ClassSectionController::class, 'deleteSection'], ['super_admin','client_admin']);
    }
}
