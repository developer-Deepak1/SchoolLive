<?php
namespace SchoolLive\Controllers;

use SchoolLive\Models\UserModel;
use SchoolLive\Middleware\AuthMiddleware;
use SchoolLive\Models\AcademicModel;
use SchoolLive\Models\EmployeeModel;
use SchoolLive\Models\StudentModel;
use SchoolLive\Core\BaseController;
use SchoolLive\Modules\Authentication\SessionSecurity;

class LoginController extends BaseController {
    private $userModel;

    public function __construct() {
    parent::__construct();
    $this->userModel = new UserModel();
    }

    public function login($params = []) {
        if (!$this->requireMethod('POST')) return;
        $input = $this->input();

        // Validate input
        if ((!isset($input['email']) && !isset($input['username'])) || !isset($input['password'])) {
            $this->fail('Email/Username and password are required', 400);
            return;
        }

        if (!is_string($input['password']) || !is_string($input['email'] ?? $input['username'] ?? null)) {
            $this->fail('Invalid credentials', 400); return;
        }
        $identifier = trim($input['email'] ?? $input['username']);
        if ($identifier === '' || strlen($identifier)>100 || strlen($input['password'])>72) { $this->fail('Invalid credentials',400); return; }
        $security = new SessionSecurity($this->userModel->getPdo());
        if (!$security->allowAttempt($identifier, $_SERVER['REMOTE_ADDR'] ?? 'unknown', time())) {
            header('Retry-After: 900'); $this->fail('Too many login attempts. Try again later.',429); return;
        }
        // Resolve user and validate credentials
        $user = $this->findUserByCredentials($input);
        $validPassword = password_verify($input['password'], $user['PasswordHash'] ?? '$2y$12$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy');
        if (!$user || !$validPassword) { $this->fail('Invalid credentials',401); return; }
        if ($user['IsActive'] != 1) { $this->fail('Account is not active',403); return; }

        $user = $this->userModel->findAuthById($user['UserID']);
        if (!$user || (int)$user['IsActive'] !== 1 ||
            !in_array($user['RoleName'], ['super_admin','client_admin','teacher','student'], true) ||
            ($user['RoleName'] !== 'super_admin' && (int)($user['SchoolActive'] ?? 0) !== 1)) {
            $this->fail('Account is not active', 403); return;
        }

        if (!password_verify($input['password'], $user['PasswordHash']) || $security->temporaryExpired((int)$user['UserID'], time())) {
            $this->fail('Invalid or expired credentials. Contact your administrator.',401); return;
        }
        // Build payload and attach normalized fields
        $userData = $this->buildUserPayload($user);
        $userData = $this->attachAcademicYear($userData, $user['SchoolID']);
        $userData = $this->attachCanonicalIds($userData, $user);

        // Build minimal token claims (don't embed full user object)
        $claims = [
            'id' => $userData['id'],
            'resourceType' => $userData['resourceType'] ?? null,
            'resourceId' => $userData['resourceId'] ?? null,
            'role' => $userData['role'] ?? null,
            'school_id' => $userData['school_id'] ?? null,
            'AcademicYearID' => $userData['AcademicYearID'] ?? null,
            'username' => $userData['username'] ?? null,
            'account_version' => AuthMiddleware::accountVersion($user),
            'session_id' => bin2hex(random_bytes(32)),
            'first_login' => (int)$user['IsFirstLogin'] === 1
        ];

        $accessToken = AuthMiddleware::generateToken($claims);
        $refreshToken = AuthMiddleware::generateRefreshToken($claims);
        $security->create((int)$user['UserID'],$claims['session_id'],$refreshToken,time());
        header('Cache-Control: no-store');

        $this->ok('Login successful', data: [
            'user' => $userData,
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type' => 'Bearer'
        ]);
    }

    // Helper: find user by email or username
    private function findUserByCredentials(array $input) {
        if (isset($input['email'])) return $this->userModel->findUniqueEmailForLogin($input['email']);
        if (isset($input['username'])) return $this->userModel->findByUsername($input['username']);
        return null;
    }

    // Helper: build base user payload
    private function buildUserPayload(array $user): array {
        return [
            'id' => $user['UserID'],
            'username' => $user['Username'],
            'email' => $user['EmailID'],
            'role' => $user['RoleName'],
            'role_id' => $user['RoleID'],
            'school_id' => $user['SchoolID'],
            'school_name' => $user['SchoolName'],
            'first_name' => $user['FirstName'],
            'middle_name' => $user['MiddleName'],
            'last_name' => $user['LastName'],
            'is_first_login' => $user['IsFirstLogin']
        ];
    }

    // Helper: attach AcademicYearID when available
    private function attachAcademicYear(array $userData, $schoolId): array {
        try {
            $academicModel = new AcademicModel();
            $currentAcademic = $academicModel->getCurrentAcademicYear($schoolId);
            $userData['AcademicYearID'] = ($currentAcademic && isset($currentAcademic['AcademicYearID'])) ? $currentAcademic['AcademicYearID'] : null;
        } catch (\Throwable $_) {
            $userData['AcademicYearID'] = null;
        }
        return $userData;
    }

    // Helper: attach normalized canonical identifiers (tx_user_id, employee_id, student_id, resourceType, resourceId)
    private function attachCanonicalIds(array $userData, array $user): array {
        $txUserId = $user['UserID'] ?? $user['tx_user_id'] ?? $user['id'] ?? null;
        $employeeId = $user['EmployeeID'] ?? $user['tx_employee'] ?? $user['employee_id'] ?? null;
        $studentId = $user['StudentID'] ?? $user['tx_student'] ?? $user['student_id'] ?? null;

        // Resolve missing ids from related tables if possible
        if (empty($employeeId) && !empty($txUserId) && !empty($user['SchoolID'])) {
            try {
                $empModel = new EmployeeModel();
                $foundEmp = $empModel->getEmployeeId((int)$txUserId, (int)$user['SchoolID']);
                if ($foundEmp) $employeeId = $foundEmp;
            } catch (\Throwable $_) { }
        }
        if (empty($studentId) && !empty($txUserId) && !empty($user['SchoolID'])) {
            try {
                $stuModel = new StudentModel();
                $foundStu = $stuModel->getStudentByUserId((int)$txUserId, (int)$user['SchoolID']);
                if ($foundStu && isset($foundStu['StudentID'])) $studentId = $foundStu['StudentID'];
            } catch (\Throwable $_) { }
        }

        $resourceType = null;
        $resourceId = null;
        if (!empty($employeeId)) { $resourceType = 'employee'; $resourceId = $employeeId; }
        elseif (!empty($studentId)) { $resourceType = 'student'; $resourceId = $studentId; }
        else { $resourceType = 'user'; $resourceId = $txUserId; }

        $userData['tx_user_id'] = $txUserId;
        $userData['employee_id'] = $employeeId;
        $userData['student_id'] = $studentId;
        $userData['resourceType'] = $resourceType;
        $userData['resourceId'] = $resourceId;

        return $userData;
    }

    public function register($params = []) {
        if (!$this->requireMethod('POST')) return;
        $input = $this->input();

        // Validate required fields
        $requiredFields = ['first_name', 'last_name', 'username', 'password', 'role_id'];
    foreach ($requiredFields as $field) { if (!isset($input[$field]) || empty($input[$field])) { $this->fail(ucfirst($field).' is required',400); return; } }

        // Validate email format if provided
    if (isset($input['email']) && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) { $this->fail('Invalid email format',400); return; }

        // Check if user already exists
    if ($this->userModel->findByUsername($input['username'])) { $this->fail('User already exists with this username',409); return; }

    if (isset($input['email']) && $this->userModel->findByEmail($input['email'])) { $this->fail('User already exists with this email',409); return; }

        // Validate role_id (should be valid role ID from Tm_Roles)
        $allowedRoleIds = [1, 2, 3, 4]; // super_admin, client_admin, teacher, student
    if (!in_array($input['role_id'], $allowedRoleIds)) { $this->fail('Invalid role ID',400); return; }

        // Set default values
        $input['created_by'] = 'System';

        $result = $this->userModel->createUser($input);

        if ($result) {
            $user = $this->userModel->findByUsername($input['username']);
            unset($user['PasswordHash']);
            $this->ok('User registered successfully', ['user'=>$user]);
        } else { $this->fail('Failed to register user',500); }
    }

    public function refresh($params = []) {
        if (!$this->requireMethod('POST')) return;
        $input = $this->input();
        if (!isset($input['refresh_token'])) { $this->fail('Refresh token is required',400); return; }

        $userData = AuthMiddleware::validateRefreshToken($input['refresh_token']);

    if (!$userData) { $this->fail('Invalid or expired refresh token',401); return; }

        $user = $this->userModel->findAuthById($userData['id']);
        $security = new SessionSecurity($this->userModel->getPdo());
        if (!$user || !AuthMiddleware::accountMatches($userData, $user) || empty($userData['session_id'])
            || $security->temporaryExpired((int)$userData['id'],time())) {
            $this->fail('User account is no longer valid', 401); return;
        }
        $fresh = $this->attachCanonicalIds($this->attachAcademicYear($this->buildUserPayload($user), $user['SchoolID']), $user);
        $claims = array_intersect_key($fresh, array_flip(['id','resourceType','resourceId','role','school_id','AcademicYearID','username']));
        $claims['account_version'] = AuthMiddleware::accountVersion($user);
        $claims['session_id'] = $userData['session_id'];
        $claims['first_login'] = (int)$user['IsFirstLogin'] === 1;

    $newAccessToken = AuthMiddleware::generateToken($claims);
    $newRefreshToken = AuthMiddleware::generateRefreshToken($claims);

    if (!$security->rotate((int)$user['UserID'],$claims['session_id'],$input['refresh_token'],$newRefreshToken,time())) {
        $this->fail('Session expired',401); return;
    }
    header('Cache-Control: no-store');
    $this->ok('Token refreshed successfully', [
        'user' => $fresh,
        'access_token' => $newAccessToken,
        'refresh_token' => $newRefreshToken,
        'token_type' => 'Bearer'
    ]);
    }

    public function logout() {
        $token = $this->input()['refresh_token'] ?? null;
        $claims = AuthMiddleware::validateRefreshToken($token);
        if ($claims && !empty($claims['session_id'])) {
            (new SessionSecurity($this->userModel->getPdo()))->revoke((int)$claims['id'],$claims['session_id'],time());
        }
        $this->ok('Logged out');
    }

    /**
     * Change password for a user.
     * PUT /api/users/{id}/password
     * Body: { oldPassword, newPassword }
     * If the requester is the same user, oldPassword is required. Admins may change without oldPassword.
     */
    public function changePassword() {
        if (!$this->requireMethod('POST')) return;

        $current = $this->currentUser(); if(!$current) return;

        $input = $this->input();
        $id = $current['id'];
        if (isset($input['userId']) && (string)$input['userId'] !== (string)$id) {
            $this->fail('Forbidden', 403); return;
        }
        $old = $input['oldPassword'] ?? null;
        $new = $input['newPassword'] ?? null;

        if (!is_string($new) || $new === '') { $this->fail('New password is required',status: 400); return; }
        if (strlen($new) < 12 || strlen($new) > 72) { $this->fail('New password must contain 12–72 bytes',400); return; }

        try {
            // Fetch target user record including password hash
            $target = $this->userModel->getPdo()->prepare("SELECT UserID, PasswordHash, RoleID FROM Tx_Users WHERE UserID = :id LIMIT 1");
            $target->execute([':id' => $id]);
            $userRow = $target->fetch();
            if (!$userRow) { $this->fail('User not found',404); return; }

            if (!is_string($old) || $old === '') { $this->fail('Old password is required',status: 400); return; }
            if (!$this->userModel->verifyPassword($old, $userRow['PasswordHash'])) { $this->fail('Old password is incorrect',status: 400); return; }
            // Update to new password
            if (password_verify($new,$userRow['PasswordHash'])) { $this->fail('Choose a different password',400); return; }
            $pdo=$this->userModel->getPdo(); $pdo->beginTransaction();
            $stmt=$pdo->prepare('UPDATE Tx_Users SET PasswordHash=?,IsFirstLogin=0,UpdatedAt=CURRENT_TIMESTAMP WHERE UserID=? AND PasswordHash=?');
            $stmt->execute([password_hash($new,PASSWORD_DEFAULT),$id,$userRow['PasswordHash']]);
            $updated=$stmt->rowCount()===1;
            if (!$updated) { $pdo->rollBack(); $this->fail('Credentials changed; sign in again',409); return; }
            $security=new SessionSecurity($pdo);
            $security->clearTemporary((int)$id); $security->revokeAll((int)$id,time());
            $pdo->commit();
            if ($updated) {
                $this->ok(message: 'Password changed');
            } else {
                $this->fail('Failed to update password',500);
            }
            return;
        } catch (\Throwable $ex) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            error_log('[LoginController::changePassword] ' . get_class($ex));
            $this->fail('Server error while changing password',status: 500);
            return;
        }
    }
}
