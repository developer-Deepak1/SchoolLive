#!/usr/bin/env php
<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__.'/vendor/autoload.php';
$db=(new \SchoolLive\Core\Database())->getConnection();
$username=getenv('SCHOOLLIVE_ADMIN_USERNAME'); $password=getenv('SCHOOLLIVE_ADMIN_PASSWORD');
if (!$username || !preg_match('/^[a-zA-Z0-9_.-]{3,50}$/D',$username) || !$password || strlen($password)<12 || strlen($password)>72) {
    fwrite(STDERR,"Supply SCHOOLLIVE_ADMIN_USERNAME and SCHOOLLIVE_ADMIN_PASSWORD (12–72 bytes) securely.\n"); exit(1);
}
$db->beginTransaction();
try {
    $q=$db->query("SELECT RoleID FROM Tm_Roles WHERE RoleName='super_admin' AND IsActive=1 FOR UPDATE"); $role=$q->fetchColumn();
    if (!$role) throw new RuntimeException('Apply migrations first');
    $q=$db->prepare('SELECT 1 FROM Tx_Users WHERE RoleID=?'); $q->execute([$role]);
    if ($q->fetchColumn()) throw new RuntimeException('Super admin already exists');
    $q=$db->prepare("INSERT INTO Tx_Users (Username,PasswordHash,FirstName,RoleID,IsActive,IsFirstLogin,CreatedBy) VALUES (?,?,'Platform Admin',?,1,1,'bootstrap')");
    $q->execute([$username,password_hash($password,PASSWORD_DEFAULT),$role]);
    (new \SchoolLive\Modules\Authentication\SessionSecurity($db))->markTemporary((int)$db->lastInsertId(),time());
    $db->commit(); echo "Platform administrator created. Change password on first login.\n";
} catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); fwrite(STDERR,"Bootstrap rejected; use existing administrator or inspect protected logs.\n"); exit(1); }
