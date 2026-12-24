<?php
namespace SchoolLive\Controllers;

use SchoolLive\Models\EmployeeModel;
use SchoolLive\Models\UserModel;
use PDO;
use SchoolLive\Middleware\AuthMiddleware;
use SchoolLive\Middleware\TenantPolicy;
use SchoolLive\Core\BaseController;
use SchoolLive\Modules\Employees\Repositories\EmployeeProvisioningRepository;
use SchoolLive\Modules\Employees\Services\EmployeeProvisioningService;
use SchoolLive\Modules\Employees\Services\ProvisioningException;

class EmployeesController extends BaseController {
    private EmployeeModel $employees;
    private UserModel $users;

    public function __construct() {
        parent::__construct();
        $this->employees = new EmployeeModel();
        $this->users = new UserModel();
    }

    // The employee UI provisions teacher accounts only. Do not let a school
    // administrator create or reset higher-privilege users through employee APIs.
    private function mayManageEmployee(array $actor, array $employee): bool {
        if (!TenantPolicy::sameSchool($actor, $employee['SchoolID'] ?? null) || !TenantPolicy::isAdmin($actor)) {
            $this->fail('Forbidden', 403); return false;
        }
        if (!empty($employee['UserID'])) {
            $account = $this->users->findAuthById($employee['UserID']);
            if (!$account || !TenantPolicy::sameSchool($actor, $account['SchoolID'] ?? null) || !TenantPolicy::mayManageUser($actor, $account)) {
                $this->fail('Forbidden', 403); return false;
            }
        }
        return true;
    }

    public function list($params = []) {
        $current = $this->currentUser(); if(!$current) return;
        $filters = [
            'role_id' => $_GET['role_id'] ?? null,
            'status' => $_GET['status'] ?? null,
            // default to only active employees unless caller explicitly passes is_active
            'is_active' => isset($_GET['is_active']) ? (int)$_GET['is_active'] : 1,
            'search' => $_GET['search'] ?? null
        ];
        $data = $this->employees->listEmployees($current['school_id'], $current['AcademicYearID'] ?? null, $filters);
        $this->ok('Employees retrieved', $data);
    }

    public function get($params = []) {
        $id = $this->requireKey($params,'id','Employee ID'); if($id===null) return;
        $current = $this->currentUser(); if(!$current) return;
        $emp = $this->employees->getEmployee($id, $current['school_id']);
        if (!$emp) { $this->fail('Employee not found',404); return; }
        $this->ok('Employee retrieved', $emp);
    }

    public function create($params = []) {
        if (!$this->requireMethod('POST')) return;
        $current = $this->currentUser(); if (!$current) return;
        try {
            $service = new EmployeeProvisioningService(new EmployeeProvisioningRepository($this->employees->getPdo()));
            $this->ok('Employee created', $service->provision($current, $this->input()));
        } catch (ProvisioningException $e) {
            $this->fail($e->getMessage(), $e->getCode());
        }
    }

    public function update($params = []) {
        if (!$this->requireMethod('PUT')) return;
        $id = $this->requireKey($params,'id','Employee ID'); if($id===null) return;
        $current = $this->currentUser(); if(!$current) return;
        $input = $this->input();
        $input['UpdatedBy'] = $current['username'] ?? 'System';
        $exists = $this->employees->getEmployee($id, $current['school_id']);
        if (!$exists) { $this->fail('Employee not found',404); return; }
        if (!$this->mayManageEmployee($current, $exists)) return;
        if (isset($input['RoleID']) && (int)$input['RoleID'] !== (int)$exists['RoleID']) { $this->fail('Employee role cannot be changed here', 403); return; }
        if ($this->employees->updateEmployee($id, $current['school_id'], $input)) {
            $emp = $this->employees->getEmployee($id, $current['school_id']);
            $this->ok('Employee updated', $emp);
        } else {
            $this->fail('Failed to update employee',500);
        }
    }

    public function delete($params = []) {
        if (!$this->requireMethod('DELETE')) return;
        $id = $this->requireKey($params,'id','Employee ID'); if($id===null) return;
        $current = $this->currentUser(); if(!$current) return;
        $exists = $this->employees->getEmployee($id, $current['school_id']);
        if (!$exists) { $this->fail('Employee not found',404); return; }
        if (!$this->mayManageEmployee($current, $exists)) return;
    if ($this->employees->deleteEmployee($id, $current['school_id'], $current['username'])) {
            $this->ok('Employee deleted');
        } else { $this->fail('Failed to delete employee',500); }
    }

    /**
     * Reset an employee's credentials to the deterministic format: s{SchoolID}_e{EmployeeID}
     * POST /api/employees/{id}/reset-password
     * Requires authentication and admin/authorized role (router enforces login)
     */
    public function resetPassword($params = []) {
        if (!$this->requireMethod('POST')) return;
        $id = $this->requireKey($params,'id','Employee ID'); if($id===null) return;
        $current = $this->currentUser(); if(!$current) return;

        $emp = $this->employees->getEmployee($id, $current['school_id']);
        if (!$emp) { $this->fail('Employee not found',404); return; }

        if (!$this->mayManageEmployee($current, $emp)) return;
        if (empty($emp['UserID'])) { $this->fail('Employee account not found', 404); return; }

        // Derive final username and password
        $schoolId = $emp['SchoolID'] ?? $current['school_id'];
        $finalUsername = 's' . $schoolId . '_e' . $id;
        $finalPasswordPlain = $finalUsername;

        try {
            $hash = password_hash($finalPasswordPlain, PASSWORD_DEFAULT);
            $pdo = $this->users->getPdo();
            $stmt = $pdo->prepare("UPDATE Tx_Users SET Username = :u, PasswordHash = :p, UpdatedAt = :up, UpdatedBy = :ub WHERE UserID = :id");
            $stmt->execute([':u' => $finalUsername, ':p' => $hash, ':up' => date('Y-m-d H:i:s'), ':ub' => $current['username'] ?? 'System', ':id' => $emp['UserID'] ?? 0]);

            $this->ok('Password reset', ['username' => $finalUsername, 'password' => $finalPasswordPlain]);
            return;
        } catch (\Throwable $ex) {
            error_log('[EmployeesController::resetPassword] ' . $ex->getMessage());
            $this->fail('Failed to reset password: ' . $ex->getMessage(),500);
            return;
        }
    }
    public function getEmployeeId() {
        $current = $this->currentUser(); if(!$current) return;
        $emp = $this->employees->getEmployeeId(id: $current['id'], schoolId: $current['school_id']);
        if (!$emp) { $this->fail('Employee not found',404); return; }
        $this->ok('Employee found', ['EmployeeID' => $emp]);
    }
}
