<?php
namespace SchoolLive\Modules\Schools\Services;

use PDO;
use SchoolLive\Modules\Authentication\SessionSecurity;

final class SchoolRegistrationRequests {
    public function __construct(private PDO $db) {}

    public function submit(array $input, string $ip, int $now): void {
        $values = [];
        foreach (['schoolName'=>150,'contactName'=>100,'email'=>254,'phone'=>25,'city'=>100] as $key=>$max) {
            $value = $input[$key] ?? '';
            if (!is_string($value)) throw new SchoolLookupException('Invalid registration details', 400);
            $value = trim($value);
            if (strlen($value)>$max || ($key !== 'city' && $value === '')) throw new SchoolLookupException('Invalid registration details', 400);
            $values[$key] = $value;
        }
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || !preg_match('/^[+0-9 ()-]{7,25}$/D', $values['phone']) || strlen(preg_replace('/\D/','',$values['phone']))<7 || ($input['consent'] ?? false)!==true) {
            throw new SchoolLookupException('Invalid contact details or missing consent', 400);
        }
        if (!(new SessionSecurity($this->db))->allowAttempt('registration:'.$values['email'],'registration:'.$ip,$now)) {
            throw new SchoolLookupException('Too many requests. Try again later.', 429);
        }
        $q = $this->db->prepare('INSERT INTO Tx_SchoolRegistrationRequests (SchoolName,ContactName,Email,Phone,City,CreatedAt) VALUES (?,?,?,?,?,?)');
        $q->execute([$values['schoolName'],$values['contactName'],$values['email'],$values['phone'],$values['city'],$now]);
    }
    private function authorize(array $actor): void {
        if (($actor['role'] ?? null)!=='super_admin') throw new SchoolLookupException('Forbidden',403);
    }
    public function pending(array $actor): array {
        $this->authorize($actor);
        return $this->db->query('SELECT RequestID,SchoolName,ContactName,Email,Phone,City,CreatedAt FROM Tx_SchoolRegistrationRequests WHERE ReviewedAt IS NULL ORDER BY RequestID ASC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);
    }
    public function review(array $actor, int $id, int $now): void {
        $this->authorize($actor);
        $q = $this->db->prepare('UPDATE Tx_SchoolRegistrationRequests SET ReviewedAt=? WHERE RequestID=? AND ReviewedAt IS NULL');
        $q->execute([$now,$id]);
        if ($q->rowCount()!==1) throw new SchoolLookupException('Pending request not found',404);
    }
}
