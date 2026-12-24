<?php
namespace SchoolLive\Modules\Employees\Repositories;

interface EmployeeProvisioningRepositoryInterface {
    public function transaction(callable $operation): array;
    public function hasActiveYear(int $school, int $year): bool;
    public function isTeacherRole(int $role): bool;
    public function createAccount(array $data, string $password): int;
    public function createEmployee(array $data): int;
    public function finalizeAccount(int $id, int $school, string $username, string $actor): void;
    public function findEmployee(int $id, int $school): ?array;
}
