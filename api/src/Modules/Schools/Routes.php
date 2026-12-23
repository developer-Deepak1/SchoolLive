<?php
namespace SchoolLive\Modules\Schools;

use SchoolLive\Core\Router;

final class Routes {
    public static function register(Router $router): void {
        $router->addRoute('GET', '/api/schools/{id}', [\SchoolLive\Modules\Schools\Controllers\SchoolsController::class, 'get'], true);
        $router->addRoute('GET', '/api/schools/by-user/{userId}', [\SchoolLive\Modules\Schools\Controllers\SchoolsController::class, 'getByUser'], true);
    }
}
