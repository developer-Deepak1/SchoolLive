<?php
namespace SchoolLive\Modules\Fees;

use SchoolLive\Core\Router;

final class Routes {
    public static function register(Router $router): void {
        $router->addRoute('GET', '/api/fee-management/fees', [\SchoolLive\Controllers\FeeManagementController::class, 'listFees'], true);
        $router->addRoute('GET', '/api/fee-management/fees/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'getFee'], true);
        $router->addRoute('POST', '/api/fee-management/fees', [\SchoolLive\Controllers\FeeManagementController::class, 'createFee'], true);
        $router->addRoute('PUT', '/api/fee-management/fees/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'updateFee'], true);
        $router->addRoute('PATCH', '/api/fee-management/fees/{id}/status', [\SchoolLive\Controllers\FeeManagementController::class, 'toggleFeeStatus'], true);
        $router->addRoute('GET', '/api/fee-management/fines', [\SchoolLive\Controllers\FeeManagementController::class, 'listFinePolicies'], true);
        $router->addRoute('POST', '/api/fee-management/fines', [\SchoolLive\Controllers\FeeManagementController::class, 'createFinePolicy'], true);
        $router->addRoute('PUT', '/api/fee-management/fines/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'updateFinePolicy'], true);
        $router->addRoute('DELETE', '/api/fee-management/fines/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'deleteFinePolicy'], true);
        $router->addRoute('POST', '/api/fee-management/payments', [\SchoolLive\Controllers\FeeManagementController::class, 'recordPayments'], true);
        $router->addRoute('GET', '/api/fee-management/students/{id}/ledger', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentLedger'], true);
        $router->addRoute('GET', '/api/fee-management/students/{id}/dues', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentDues'], true);
        $router->addRoute('GET', '/api/fee-management/students/{id}/monthly', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentMonthlyPlan'], true);
        $router->addRoute('GET', '/api/fee-management/students/{id}/plan', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentFeePlan'], true);
        $router->addRoute('POST', '/api/fee-management/students/{id}/monthly/ensure', [\SchoolLive\Controllers\FeeManagementController::class, 'ensureStudentMonthly'], true);
        $router->addRoute('POST', '/api/fee-management/students/{id}/assign', [\SchoolLive\Controllers\FeeManagementController::class, 'assignStudentFee'], true);
        $router->addRoute('GET', '/api/fees/list', [\SchoolLive\Controllers\FeeManagementController::class, 'listFees'], true);
        $router->addRoute('GET', '/api/fees/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'getFee'], true);
        $router->addRoute('POST', '/api/fees/create', [\SchoolLive\Controllers\FeeManagementController::class, 'createFee'], true);
        $router->addRoute('PUT', '/api/fees/update/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'updateFee'], true);
        $router->addRoute('PATCH', '/api/fees/{id}/status', [\SchoolLive\Controllers\FeeManagementController::class, 'toggleFeeStatus'], true);
        $router->addRoute('GET', '/api/fines', [\SchoolLive\Controllers\FeeManagementController::class, 'listFinePolicies'], true);
        $router->addRoute('POST', '/api/fines', [\SchoolLive\Controllers\FeeManagementController::class, 'createFinePolicy'], true);
        $router->addRoute('PUT', '/api/fines/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'updateFinePolicy'], true);
        $router->addRoute('DELETE', '/api/fines/{id}', [\SchoolLive\Controllers\FeeManagementController::class, 'deleteFinePolicy'], true);
        $router->addRoute('POST', '/api/fees/payments', [\SchoolLive\Controllers\FeeManagementController::class, 'recordPayments'], true);
        $router->addRoute('GET', '/api/fees/student/{id}/ledger', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentLedger'], true);
        $router->addRoute('GET', '/api/fees/student/{id}/dues', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentDues'], true);
        $router->addRoute('GET', '/api/fees/student/{id}/monthly', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentMonthlyPlan'], true);
        $router->addRoute('GET', '/api/fees/student/{id}/plan', [\SchoolLive\Controllers\FeeManagementController::class, 'getStudentFeePlan'], true);
        $router->addRoute('POST', '/api/fees/student/{id}/monthly/ensure', [\SchoolLive\Controllers\FeeManagementController::class, 'ensureStudentMonthly'], true);
        $router->addRoute('POST', '/api/fees/student/{id}/assign', [\SchoolLive\Controllers\FeeManagementController::class, 'assignStudentFee'], true);
    }
}
