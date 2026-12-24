<?php
namespace SchoolLive\Modules\Students\Repositories;

use PDO;
use SchoolLive\Models\StudentModel;
use SchoolLive\Models\UserModel;

final class AdmissionRepository implements AdmissionRepositoryInterface {
    private PDO $connection;
    private StudentModel $students;
    private UserModel $users;

    public function __construct(PDO $connection) {
        $this->connection = $connection;
        $this->students = new StudentModel($connection);
        $this->users = new UserModel($connection);
    }

    public function transaction(callable $operation): array {
        if (!$this->connection->beginTransaction()) throw new \RuntimeException('Unable to begin admission transaction');
        try {
            $result = $operation();
            if (!$this->connection->commit()) throw new \RuntimeException('Unable to commit admission');
            return $result;
        } catch (\Throwable $e) {
            if ($this->connection->inTransaction()) $this->connection->rollBack();
            throw $e;
        }
    }

    public function findEnrollment(int $school, int $year, int $section): ?array {
        $sql = 'SELECT sec.ClassID, sec.SectionID FROM Tx_Sections sec
            JOIN Tx_Classes c ON c.ClassID = sec.ClassID AND c.SchoolID = sec.SchoolID AND c.AcademicYearID = sec.AcademicYearID
            JOIN Tm_AcademicYears ay ON ay.AcademicYearID = sec.AcademicYearID AND ay.SchoolID = sec.SchoolID
            WHERE sec.SchoolID = :school AND sec.AcademicYearID = :year AND sec.SectionID = :section
              AND sec.IsActive = 1 AND c.IsActive = 1 AND ay.IsActive = 1';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([':school'=>$school, ':year'=>$year, ':section'=>$section]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function createAccount(array $input, int $school, string $password, string $actor): array {
        $roleStmt = $this->connection->prepare("SELECT RoleID FROM Tm_Roles WHERE RoleName = 'student' LIMIT 1");
        $roleStmt->execute();
        $role = $roleStmt->fetchColumn();
        if (!$role) throw new \RuntimeException('Student role not configured');
        $id = $this->users->createUser([
            'first_name' => trim($input['FirstName']),
            'middle_name' => $input['MiddleName'] ?? null,
            'last_name' => $input['LastName'] ?? null,
            'username' => 'stu_' . bin2hex(random_bytes(12)),
            'password' => $password,
            'role_id' => (int)$role,
            'school_id' => $school,
            'created_by' => $actor,
        ]);
        if (!$id) throw new \RuntimeException('Failed to create account');
        $username = (string)$school . (string)$id;
        $stmt = $this->connection->prepare('UPDATE Tx_Users SET Username = :u, IsFirstLogin = 1 WHERE UserID = :id AND SchoolID = :school');
        if (!$stmt->execute([':u'=>$username, ':id'=>$id, ':school'=>$school])) throw new \RuntimeException('Failed to finalize account');
        (new \SchoolLive\Modules\Authentication\SessionSecurity($this->connection))->markTemporary((int)$id,time());
        return ['id'=>$id, 'username'=>$username];
    }

    public function createStudent(array $data): array {
        $id = $this->students->createStudent($data);
        if (!$id) throw new \RuntimeException('Failed to create student');
        $student = $this->students->getStudent($id, $data['SchoolID']);
        if (!$student) throw new \RuntimeException('Unable to retrieve created student');
        return $student;
    }
}
