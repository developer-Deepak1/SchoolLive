<?php
namespace SchoolLive\Middleware;

final class TenantPolicy {
    public static function sameSchool(array $actor, $schoolId): bool {
        return (int)($actor['school_id'] ?? 0) > 0
            && (int)$schoolId > 0
            && (int)$actor['school_id'] === (int)$schoolId;
    }

    public static function isAdmin(array $actor): bool {
        return in_array($actor['role'] ?? null, ['super_admin', 'client_admin'], true);
    }

    public static function mayReadUser(array $actor, array $target): bool {
        return (int)$actor['id'] === (int)$target['UserID']
            || ($actor['role'] === 'super_admin')
            || ($actor['role'] === 'client_admin' && self::sameSchool($actor, $target['SchoolID'] ?? null)
                && ($target['RoleName'] ?? null) !== 'super_admin');
    }

    public static function mayManageUser(array $actor, array $target): bool {
        return $actor['role'] === 'super_admin'
            || ($actor['role'] === 'client_admin' && self::sameSchool($actor, $target['SchoolID'] ?? null)
                && in_array($target['RoleName'] ?? null, ['teacher', 'student'], true));
    }

    public static function mayAssignRole(array $actor, $role): bool {
        return ($actor['role'] === 'super_admin' && in_array($role, ['super_admin','client_admin','teacher','student'], true))
            || ($actor['role'] === 'client_admin' && in_array($role, ['teacher','student'], true));
    }
}
