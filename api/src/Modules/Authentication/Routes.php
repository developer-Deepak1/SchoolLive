<?php
namespace SchoolLive\Modules\Authentication;

use SchoolLive\Core\Router;

final class Routes {
    public static function register(Router $router): void {
        $router->addRoute('POST', '/api/auth/login', [\SchoolLive\Controllers\LoginController::class, 'login'], null);
        $router->addRoute('POST', '/api/auth/refresh', [\SchoolLive\Controllers\LoginController::class, 'refresh'], null);
        $router->addRoute('POST', '/api/auth/logout', [\SchoolLive\Controllers\LoginController::class, 'logout'], null);
        $router->addRoute('POST', '/api/users/changepassword', [\SchoolLive\Controllers\LoginController::class, 'changePassword'], true);
    }
}
