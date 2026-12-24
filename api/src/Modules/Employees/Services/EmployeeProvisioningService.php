<?php
namespace SchoolLive\Modules\Employees\Services;

use SchoolLive\Middleware\TenantPolicy;
use SchoolLive\Modules\Employees\Repositories\EmployeeProvisioningRepositoryInterface;

final class EmployeeProvisioningService {
    public function __construct(private EmployeeProvisioningRepositoryInterface $repository) {}

    public function provision(array $actor, array $input): array {
        $school = (int)($actor['school_id'] ?? 0);
        if (!TenantPolicy::isAdmin($actor) || $school <= 0 ||
            (isset($input['SchoolID']) && !TenantPolicy::sameSchool($actor, $input['SchoolID']))) {
            throw new ProvisioningException('Forbidden', 403);
        }
        $year = (int)($actor['AcademicYearID'] ?? 0);
        if ($year <= 0 || (isset($input['AcademicYearID']) && (int)$input['AcademicYearID'] !== $year)) {
            throw new ProvisioningException('Valid academic year required', 400);
        }
        foreach (['FirstName','Gender','DOB','JoiningDate','RoleID','Salary'] as $field) {
            if (!isset($input[$field]) || !is_scalar($input[$field]) || trim((string)$input[$field]) === '') {
                throw new ProvisioningException("$field is required", 400);
            }
        }
        $role = filter_var($input['RoleID'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if ($role === false) throw new ProvisioningException('Employee role must be teacher', 403);
        if (!in_array($input['Gender'], ['M','F','O'], true)) throw new ProvisioningException('Invalid gender', 400);
        foreach (['DOB','JoiningDate'] as $field) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)$input[$field]);
            if (!$date || $date->format('Y-m-d') !== $input[$field]) throw new ProvisioningException("Invalid $field", 400);
        }
        if (!is_numeric($input['Salary']) || (float)$input['Salary'] < 0 || (float)$input['Salary'] > 99999999.99) {
            throw new ProvisioningException('Invalid salary', 400);
        }
        $data = array_intersect_key($input, array_flip(['FirstName','MiddleName','LastName','ContactNumber','EmailID','Gender','DOB','JoiningDate','FatherName','FatherContactNumber','MotherName','MotherContactNumber','BloodGroup','Salary','Subjects','Status']));
        foreach (['ContactNumber','FatherContactNumber','MotherContactNumber'] as $field) {
            $raw = $data[$field] ?? null;
            if ($raw !== null && !is_scalar($raw)) throw new ProvisioningException("Invalid $field", 400);
            $digits = preg_replace('/\D+/', '', (string)$raw);
            if (($field !== 'MotherContactNumber' || $digits !== '') && (strlen($digits) < 10 || strlen($digits) > 15)) {
                throw new ProvisioningException("$field must have 10 to 15 digits", 400);
            }
            $data[$field] = $digits === '' ? null : $digits;
        }
        $data['FirstName'] = trim((string)$input['FirstName']);
        $data['SchoolID'] = $school;
        $data['AcademicYearID'] = $year;
        $data['RoleID'] = $role;
        $data['CreatedBy'] = (string)($actor['username'] ?? 'System');
        $data['Status'] = $data['Status'] ?? 'Active';

        return $this->repository->transaction(function () use ($data, $school, $year, $role) {
            if (!$this->repository->isTeacherRole($role)) throw new ProvisioningException('Employee role must be teacher', 403);
            if (!$this->repository->hasActiveYear($school, $year)) throw new ProvisioningException('Invalid academic year for school', 400);
            $password = bin2hex(random_bytes(16));
            $data['UserID'] = $this->repository->createAccount($data, $password);
            $id = $this->repository->createEmployee($data);
            $username = 's' . $school . '_e' . $id;
            $this->repository->finalizeAccount($data['UserID'], $school, $username, $data['CreatedBy']);
            $employee = $this->repository->findEmployee($id, $school);
            if (!$employee) throw new \RuntimeException('Unable to retrieve created employee');
            $employee['generated_username'] = $username;
            $employee['generated_password'] = $password;
            return $employee;
        });
    }
}
