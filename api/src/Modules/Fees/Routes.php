<?php
namespace SchoolLive\Modules\Fees;

use SchoolLive\Core\Router;

final class Routes {
    public static function register(Router $router): void {
        $router->addRoute('GET', '/api/fee-management/fees', [\SchoolLive\Controllers\FeeManagementController::class, 'listFees'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/fee-management/fees/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'getFee'], ['super_admin','client_admin']);
        $router->addRoute('POST', '/api/fee-management/fees', [\SchoolLive\Controllers\FeeManagementController::class, 'createFee'], ['super_admin','client_admin']);
        $router->addRoute('PUT', '/api/fee-management/fees/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'updateFee'], ['super_admin','client_admin']);
        $router->addRoute('PATCH', '/api/fee-management/fees/{id}/status', [\SchoolLive\Controllers\FeeManagementController::class, 'toggleFeeStatus'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/fee-management/fines', [\SchoolLive\Controllers\FeeManagementController::class, 'listFinePolicies'], ['super_admin','client_admin']);
        $router->addRoute('POST', '/api/fee-management/fines', [\SchoolLive\Controllers\FeeManagementController::class, 'createFinePolicy'], ['super_admin','client_admin']);
        $router->addRoute('PUT', '/api/fee-management/fines/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'updateFinePolicy'], ['super_admin','client_admin']);
        $router->addRoute('DELETE', '/api/fee-management/fines/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'deleteFinePolicy'], ['super_admin','client_admin']);
        $router->addRoute('POST', '/api/fee-management/payments', [\SchoolLive\Controllers\FeeManagementController::class, 'recordPayments'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/fee-management/students/{id}/ledger', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentLedger'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/fee-management/students/{id}/dues', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentDues'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/fee-management/students/{id}/monthly', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentMonthlyPlan'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/fee-management/students/{id}/plan', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentFeePlan'], ['super_admin','client_admin']);
        $router->addRoute('POST', '/api/fee-management/students/{id}/monthly/ensure', [\SchoolLive\Controllers\FeeManagementController::class, 'ensureStudentMonthly'], ['super_admin','client_admin']);
        $router->addRoute('POST', '/api/fee-management/students/{id}/assign', [\SchoolLive\Controllers\FeeManagementController::class, 'assignStudentFee'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/fees/list', [\SchoolLive\Controllers\FeeManagementController::class, 'listFees'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/fees/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'getFee'], ['super_admin','client_admin']);
        $router->addRoute('POST', '/api/fees/create', [\SchoolLive\Controllers\FeeManagementController::class, 'createFee'], ['super_admin','client_admin']);
        $router->addRoute('PUT', '/api/fees/update/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'updateFee'], ['super_admin','client_admin']);
        $router->addRoute('PATCH', '/api/fees/{id}/status', [\SchoolLive\Controllers\FeeManagementController::class, 'toggleFeeStatus'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/fines', [\SchoolLive\Controllers\FeeManagementController::class, 'listFinePolicies'], ['super_admin','client_admin']);
        $router->addRoute('POST', '/api/fines', [\SchoolLive\Controllers\FeeManagementController::class, 'createFinePolicy'], ['super_admin','client_admin']);
        $router->addRoute('PUT', '/api/fines/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'updateFinePolicy'], ['super_admin','client_admin']);
        $router->addRoute('DELETE', '/api/fines/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'deleteFinePolicy'], ['super_admin','client_admin']);
        $router->addRoute('POST', '/api/fees/payments', [\SchoolLive\Controllers\FeeManagementController::class, 'recordPayments'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/fees/student/{id}/ledger', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentLedger'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/fees/student/{id}/dues', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentDues'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/fees/student/{id}/monthly', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentMonthlyPlan'], ['super_admin','client_admin']);
        $router->addRoute('GET', '/api/fees/student/{id}/plan', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentFeePlan'], ['super_admin','client_admin']);
        $router->addRoute('POST', '/api/fees/student/{id}/monthly/ensure', [\SchoolLive\Controllers\FeeManagementController::class, 'ensureStudentMonthly'], ['super_admin','client_admin']);
        $router->addRoute('POST', '/api/fees/student/{id}/assign', [\SchoolLive\Controllers\FeeManagementController::class, 'assignStudentFee'], ['super_admin','client_admin']);
    }
}
