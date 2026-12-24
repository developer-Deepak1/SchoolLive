<?php
namespace SchoolLive\Modules\Authentication;

use PDO;

final class PasswordReset {
    public function __construct(private PDO $db) {}
    public function reset(array $actor, int $userId, int $schoolId, string $role): array {
        if (!in_array($role,['student','teacher','client_admin'],true)
            || !in_array($actor['role'] ?? '',['client_admin','super_admin'],true)
            || (($actor['role'] ?? '') !== 'super_admin' && ((int)($actor['school_id'] ?? 0)!==$schoolId || $role==='client_admin'))) {
            throw new \DomainException('Forbidden',403);
        }
        $this->db->beginTransaction();
        try {
            $sql='SELECT u.UserID,u.Username FROM Tx_Users u JOIN Tm_Roles r ON r.RoleID=u.RoleID WHERE u.UserID=? AND u.SchoolID=? AND r.RoleName=? AND u.IsActive=1';
            if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql') $sql.=' FOR UPDATE';
            $q=$this->db->prepare($sql); $q->execute([$userId,$schoolId,$role]); $user=$q->fetch(PDO::FETCH_ASSOC);
            if (!$user) throw new \DomainException('Account not found',404);
            $password=bin2hex(random_bytes(16));
            $q=$this->db->prepare('UPDATE Tx_Users SET PasswordHash=?,IsFirstLogin=1,UpdatedAt=CURRENT_TIMESTAMP,UpdatedBy=? WHERE UserID=? AND SchoolID=?');
            $q->execute([password_hash($password,PASSWORD_DEFAULT),$actor['username']??'System',$userId,$schoolId]);
            $security=new SessionSecurity($this->db); $security->markTemporary($userId,time()); $security->revokeAll($userId,time());
            $this->db->commit();
            return ['username'=>$user['Username'],'password'=>$password,'expiresIn'=>SessionSecurity::TEMP_TTL];
        } catch (\Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
}
