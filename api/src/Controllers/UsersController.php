<?php
namespace SchoolLive\Controllers;

use SchoolLive\Models\UserModel;
use SchoolLive\Middleware\TenantPolicy;
use SchoolLive\Core\BaseController;

class UsersController extends BaseController {
    private UserModel $users;

    public function __construct() {
        parent::__construct();
        $this->users = new UserModel();
    }

    public function list($params = []) {
        $current = $this->currentUser(); if (!$current) return;
        if (!TenantPolicy::isAdmin($current)) { $this->fail('Forbidden',403); return; }
        $schoolId = isset($_GET['school_id']) ? (int)$_GET['school_id'] : null;
        if ($current['role'] !== 'super_admin') {
            if ($schoolId !== null && !TenantPolicy::sameSchool($current, $schoolId)) {
                $this->fail('Forbidden',403); return;
            }
            $schoolId = (int)$current['school_id'];
        }
        $roleId = isset($_GET['role_id']) ? (int)$_GET['role_id'] : null;
        $isActive = isset($_GET['is_active']) ? (int)$_GET['is_active'] : null;
        $data = $this->users->listScoped($schoolId, $roleId, $isActive);
        if ($current['role'] !== 'super_admin') {
            $data = array_values(array_filter($data, static function ($row) { return $row['RoleName'] !== 'super_admin'; }));
        }
        $this->ok('Users retrieved', $data);
    }

    public function get($params = []) {
        $id = $this->requireKey($params,'id','User ID'); if($id===null) return;
        $current = $this->currentUser(); if(!$current) return;
        $user = $this->users->findById($id);
        if (!$user) { $this->fail('User not found',404); return; }

        if (!TenantPolicy::mayReadUser($current, $user)) { $this->fail('Forbidden',403); return; }

        $this->ok('User retrieved', $user);
    }

    public function profile($params = []) {
        $current = $this->currentUser(); if(!$current) return;
        $id = $current['id'] ?? $current['user_id'] ?? $current['UserID'] ?? null;
        if (!$id) { $this->fail('User id missing',400); return; }
        $user = $this->users->findById($id);
        if (!$user) { $this->fail('User not found',404); return; }
        $this->ok('Profile retrieved', $user);
    }

    // Return only the current user's id (helper endpoint)
    public function getUserId($params = []) {
        $current = $this->currentUser(); if(!$current) return;
        $id = $current['id'] ?? $current['user_id'] ?? $current['UserID'] ?? null;
        if ($id === null) { $this->fail('User id missing', 400); return; }
        $this->ok('User id retrieved', ['id' => $id]);
    }

    public function create($params = []) {
        if (!$this->requireMethod('POST')) return;
        $current = $this->currentUser(); if(!$current) return;
        $input = $this->input();
        if (!TenantPolicy::isAdmin($current)) { $this->fail('Forbidden',403); return; }
        if (!$this->ensure($input, ['first_name','last_name','username','password','role_id'])) return;
        if (!is_string($input['password']) || strlen($input['password']) < 12 || strlen($input['password']) > 72) {
            $this->fail('Password must contain 12–72 bytes',400); return;
        }
        if (!TenantPolicy::mayAssignRole($current, $this->users->roleName($input['role_id']))) {
            $this->fail('Forbidden',403); return;
        }
        if ($current['role'] !== 'super_admin') {
            if (isset($input['school_id']) && !TenantPolicy::sameSchool($current, $input['school_id'])) {
                $this->fail('Forbidden',403); return;
            }
            $input['school_id'] = $current['school_id'];
        }
        if ((int)($input['school_id'] ?? 0) <= 0) { $this->fail('School required',400); return; }
        $input = array_intersect_key($input, array_flip(['first_name','middle_name','last_name','email','contact','username','password','role_id','school_id']));
        $input['created_by'] = $current['username'] ?? $current['user_name'] ?? 'System';
        $id = $this->users->createUser($input);
        if ($id) { $user = $this->users->findById($id); $this->ok('User created', $user, 201); } else { $this->fail('Failed to create user',500); }
    }

    public function update($params = []) {
        if (!$this->requireMethod('PUT')) return;
        $id = $this->requireKey($params,'id','User ID'); if($id===null) return;
        $current = $this->currentUser(); if(!$current) return;
        $input = $this->input();
        $input['updated_by'] = $current['username'] ?? $current['user_name'] ?? 'System';
        $exists = $this->users->findById($id);
        if (!$exists) { $this->fail('User not found',404); return; }
        $self = (int)$current['id'] === (int)$id;
        if (!$self && !TenantPolicy::mayManageUser($current, $exists)) { $this->fail('Forbidden',403); return; }
        // Profile updates can never modify credentials, school, role or account status.
        $allowed = ['first_name','middle_name','last_name','email','contact','updated_by'];
        if (!$self && TenantPolicy::mayManageUser($current, $exists)) $allowed[] = 'is_active';
        if (array_diff(array_keys($input), $allowed)) { $this->fail('Unsupported or protected user field',400); return; }
        if (!$input || count($input) === 1) { $this->fail('No fields to update',400); return; }
        $ok = $this->users->updateUser($id, $input);
        if ($ok) { $user = $this->users->findById($id); $this->ok('User updated', $user); } else { $this->fail('Failed to update user',500); }
    }

    public function delete($params = []) {
        if (!$this->requireMethod('DELETE')) return;
        $id = $this->requireKey($params,'id','User ID'); if($id===null) return;
        $current = $this->currentUser(); if(!$current) return;
        $target = $this->users->findById($id);
        if (!$target) { $this->fail('User not found',404); return; }
        if ((int)$current['id'] === (int)$id || !TenantPolicy::mayManageUser($current, $target)) {
            $this->fail('Forbidden',403); return;
        }
        // Soft-delete: mark inactive
        $ok = $this->users->updateUser($id, ['is_active' => 0, 'updated_by' => $current['username'] ?? 'System']);
        if ($ok) { $this->ok('User deleted'); } else { $this->fail('Failed to delete user',500); }
    }
}
