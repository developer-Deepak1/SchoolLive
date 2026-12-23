<?php
namespace SchoolLive\Modules\Users;

use SchoolLive\Core\Router;

final class Routes {
    public static function register(Router $router): void {
        $router->addRoute('GET', '/api/getUserId', [\SchoolLive\Controllers\UsersController::class, 'getUserId'], true);
        $router->addRoute('GET', '/api/roles', function ($params = []) {
            $pdo = (new \SchoolLive\Models\UserModel())->getPdo();
            $stmt = $pdo->prepare("SELECT RoleID, RoleName, RoleDisplayName FROM Tm_Roles ORDER BY RoleDisplayName");
            $stmt->execute();
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll(\PDO::FETCH_ASSOC)]);
        }, true);
        $router->addRoute('GET', '/api/users', [\SchoolLive\Controllers\UsersController::class, 'list'], true);
        $router->addRoute('GET', '/api/users/{id}', [\SchoolLive\Controllers\UsersController::class, 'get'], true);
        $router->addRoute('POST', '/api/users', [\SchoolLive\Controllers\UsersController::class, 'create'], ['super_admin','client_admin']);
        $router->addRoute('PUT', '/api/users/{id}', [\SchoolLive\Controllers\UsersController::class, 'update'], true);
        $router->addRoute('DELETE', '/api/users/{id}', [\SchoolLive\Controllers\UsersController::class, 'delete'], true);
        $router->addRoute('GET', '/api/profile', [\SchoolLive\Controllers\UsersController::class, 'profile'], true);
    }
}
