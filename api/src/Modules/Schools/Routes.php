<?php
namespace SchoolLive\Modules\Schools;

use SchoolLive\Core\Router;

final class Routes {
    public static function register(Router $router): void {
        $router->addRoute('POST', '/api/public/school-registrations', [\SchoolLive\Modules\Schools\Controllers\SchoolRegistrationController::class, 'submit']);
        $router->addRoute('GET', '/api/schools/registration-requests', [\SchoolLive\Modules\Schools\Controllers\SchoolRegistrationController::class, 'pending'], ['super_admin']);
        $router->addRoute('PATCH', '/api/schools/registration-requests/{id}', [\SchoolLive\Modules\Schools\Controllers\SchoolRegistrationController::class, 'review'], ['super_admin']);
        $router->addRoute('GET', '/api/schools', [\SchoolLive\Modules\Schools\Controllers\SchoolsController::class, 'list'], ['super_admin']);
        $router->addRoute('POST', '/api/schools', [\SchoolLive\Modules\Schools\Controllers\SchoolsController::class, 'create'], ['super_admin']);
        $router->addRoute('PUT', '/api/schools/{id}', [\SchoolLive\Modules\Schools\Controllers\SchoolsController::class, 'update'], ['super_admin']);
        $router->addRoute('POST', '/api/schools/{id}/admins/{userId}/reset-password', [\SchoolLive\Modules\Schools\Controllers\SchoolsController::class, 'resetAdministrator'], ['super_admin']);
        $router->addRoute('GET', '/api/schools/{id}', [\SchoolLive\Modules\Schools\Controllers\SchoolsController::class, 'get'], true);
        $router->addRoute('GET', '/api/schools/by-user/{userId}', [\SchoolLive\Modules\Schools\Controllers\SchoolsController::class, 'getByUser'], true);
    }
}
