<?php
namespace SchoolLive\Modules\Employees\Repositories;

use PDO;
use SchoolLive\Models\EmployeeModel;
use SchoolLive\Models\UserModel;

final class EmployeeProvisioningRepository implements EmployeeProvisioningRepositoryInterface {
    private EmployeeModel $employees;
    private UserModel $users;

    public function __construct(private PDO $connection) {
        $this->employees = new EmployeeModel($connection);
        $this->users = new UserModel($connection);
    }

    public function transaction(callable $operation): array {
        if (!$this->connection->beginTransaction()) throw new \RuntimeException('Unable to begin employment transaction');
        try {
            $result = $operation();
            if (!$this->connection->commit()) throw new \RuntimeException('Unable to commit employment transaction');
            return $result;
        } catch (\Throwable $e) {
            if ($this->connection->inTransaction()) $this->connection->rollBack();
            throw $e;
        }
    }

    public function hasActiveYear(int $school, int $year): bool {
        $stmt = $this->connection->prepare('SELECT 1 FROM Tm_AcademicYears WHERE SchoolID = :school AND AcademicYearID = :year AND IsActive = 1');
        $stmt->execute([':school'=>$school, ':year'=>$year]);
        return (bool)$stmt->fetchColumn();
    }

    public function isTeacherRole(int $role): bool {
        return $this->users->roleName($role) === 'teacher';
    }

    public function createAccount(array $data, string $password): int {
        $id = $this->users->createUser([
            'first_name'=>$data['FirstName'], 'middle_name'=>$data['MiddleName'] ?? null,
            'last_name'=>$data['LastName'] ?? null, 'email'=>$data['EmailID'] ?? null,
            'contact'=>$data['ContactNumber'], 'role_id'=>$data['RoleID'],
            'school_id'=>$data['SchoolID'], 'created_by'=>$data['CreatedBy'],
            'username'=>'emp_' . bin2hex(random_bytes(12)), 'password'=>$password,
        ]);
        if (!$id) throw new \RuntimeException('Failed to create employee account');
        return (int)$id;
    }

    public function createEmployee(array $data): int {
        $id = $this->employees->createEmployee($data);
        if (!$id) throw new \RuntimeException('Failed to create employee');
        return (int)$id;
    }

    public function finalizeAccount(int $id, int $school, string $username, string $actor): void {
        $stmt = $this->connection->prepare('UPDATE Tx_Users SET Username = :username, IsFirstLogin = 1, UpdatedAt = :updated, UpdatedBy = :actor WHERE UserID = :id AND SchoolID = :school');
        $stmt->execute([':username'=>$username, ':updated'=>date('Y-m-d H:i:s'), ':actor'=>$actor, ':id'=>$id, ':school'=>$school]);
        if ($stmt->rowCount() !== 1) throw new \RuntimeException('Unable to finalize employee account');
        (new \SchoolLive\Modules\Authentication\SessionSecurity($this->connection))->markTemporary($id,time());
    }

    public function findEmployee(int $id, int $school): ?array {
        return $this->employees->getEmployee($id, $school) ?: null;
    }
}
