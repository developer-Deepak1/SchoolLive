<?php
namespace SchoolLive\Modules\Authentication;

use PDO;

final class SessionSecurity {
    public const TEMP_TTL = 86400;
    public const SESSION_TTL = 7 * 86400;
    public const WINDOW = 900;

    public function __construct(private PDO $db) {}

    public function create(int $uid, string $sid, string $refresh, int $now): void {
        $q = $this->db->prepare('INSERT INTO Tx_AuthSessions (SessionID,UserID,RefreshHash,ExpiresAt,CreatedAt) VALUES (?,?,?,?,?)');
        $q->execute([$sid,$uid,hash('sha256',$refresh),$now+self::SESSION_TTL,$now]);
    }
    public function valid(int $uid, string $sid, int $now): bool {
        $q = $this->db->prepare('SELECT 1 FROM Tx_AuthSessions WHERE UserID=? AND SessionID=? AND RevokedAt IS NULL AND ExpiresAt>?');
        $q->execute([$uid,$sid,$now]); return (bool)$q->fetchColumn();
    }
    public function rotate(int $uid, string $sid, string $old, string $next, int $now): bool {
        $q = $this->db->prepare('UPDATE Tx_AuthSessions SET RefreshHash=? WHERE UserID=? AND SessionID=? AND RefreshHash=? AND RevokedAt IS NULL AND ExpiresAt>?');
        $q->execute([hash('sha256',$next),$uid,$sid,hash('sha256',$old),$now]);
        if ($q->rowCount() === 1) return true;
        // Reuse of a previously signed token revokes the session family.
        $this->revoke($uid,$sid,$now);
        return false;
    }
    public function revoke(int $uid, string $sid, int $now): void {
        $q = $this->db->prepare('UPDATE Tx_AuthSessions SET RevokedAt=? WHERE UserID=? AND SessionID=? AND RevokedAt IS NULL');
        $q->execute([$now,$uid,$sid]);
    }
    public function revokeAll(int $uid, int $now): void {
        $q = $this->db->prepare('UPDATE Tx_AuthSessions SET RevokedAt=? WHERE UserID=? AND RevokedAt IS NULL');
        $q->execute([$now,$uid]);
    }
    public function markTemporary(int $uid, int $now): void {
        $this->clearTemporary($uid);
        $q = $this->db->prepare('INSERT INTO Tx_TemporaryCredentials (UserID,ExpiresAt) VALUES (?,?)');
        $q->execute([$uid,$now+self::TEMP_TTL]);
    }
    public function clearTemporary(int $uid): void {
        $q = $this->db->prepare('DELETE FROM Tx_TemporaryCredentials WHERE UserID=?'); $q->execute([$uid]);
    }
    public function temporaryExpired(int $uid, int $now): bool {
        $q = $this->db->prepare('SELECT ExpiresAt FROM Tx_TemporaryCredentials WHERE UserID=?'); $q->execute([$uid]);
        $expires = $q->fetchColumn(); return $expires !== false && (int)$expires <= $now;
    }
    public function allowAttempt(string $identifier, string $ip, int $now): bool {
        $window = intdiv($now,self::WINDOW)*self::WINDOW;
        // Reserve attempts atomically, never trust client-supplied forwarding headers.
        $driver = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
        $upsert = $driver === 'sqlite' ? ' ON CONFLICT(Bucket,WindowStart) DO UPDATE SET Attempts=Attempts+1' : ' ON DUPLICATE KEY UPDATE Attempts=Attempts+1';
        $allowed = true;
        foreach (['ip:'.$ip=>100,'id:'.strtolower(trim($identifier))=>10] as $key=>$limit) {
            $bucket = hash('sha256',$key);
            $q = $this->db->prepare('INSERT INTO Tx_LoginAttempts (Bucket,WindowStart,Attempts) VALUES (?,?,1)'.$upsert);
            $q->execute([$bucket,$window]);
            $q = $this->db->prepare('SELECT Attempts FROM Tx_LoginAttempts WHERE Bucket=? AND WindowStart=?');
            $q->execute([$bucket,$window]);
            if ((int)$q->fetchColumn() > $limit) $allowed=false;
        }
        $q = $this->db->prepare('DELETE FROM Tx_LoginAttempts WHERE WindowStart<?'); $q->execute([$window-self::WINDOW]);
        return $allowed;
    }
}
