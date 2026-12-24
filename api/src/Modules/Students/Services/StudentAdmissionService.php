<?php
namespace SchoolLive\Modules\Students\Services;

use SchoolLive\Middleware\TenantPolicy;
use SchoolLive\Modules\Students\Repositories\AdmissionRepositoryInterface;

final class StudentAdmissionService {
    private AdmissionRepositoryInterface $repository;

    public function __construct(AdmissionRepositoryInterface $repository) {
        $this->repository = $repository;
    }

    public function admit(array $actor, array $input): array {
        $school = (int)($actor['school_id'] ?? 0);
        if (!TenantPolicy::isAdmin($actor) || $school <= 0 ||
            (isset($input['SchoolID']) && !TenantPolicy::sameSchool($actor, $input['SchoolID']))) {
            throw new AdmissionException('Forbidden', 403);
        }
        foreach (['FirstName','Gender','DOB','SectionID'] as $required) {
            if (empty($input[$required])) throw new AdmissionException("$required is required", 400);
        }
        if (!is_string($input['FirstName']) || trim($input['FirstName']) === '') throw new AdmissionException('Valid name required', 400);
        $year = (int)($input['AcademicYearID'] ?? $actor['AcademicYearID'] ?? 0);
        if ($year <= 0) throw new AdmissionException('AcademicYearID is required', 400);
        $section = (int)$input['SectionID'];
        return $this->repository->transaction(function () use ($actor, $input, $school, $year, $section) {
            $enrollment = $this->repository->findEnrollment($school, $year, $section);
            if (!$enrollment || (isset($input['ClassID']) && (int)$input['ClassID'] !== (int)$enrollment['ClassID'])) {
                throw new AdmissionException('Invalid class, section or academic year for school', 400);
            }
            // Retain the existing one-time credential response shape, but do not use the username as password.
            $password = bin2hex(random_bytes(16));
            $username = (string)($actor['username'] ?? 'System');
            $account = $this->repository->createAccount($input, $school, $password, $username);
            $data = array_intersect_key($input, array_flip(['FirstName','MiddleName','LastName','ContactNumber','EmailID','Gender','DOB','FatherName','FatherContactNumber','MotherName','MotherContactNumber','AdmissionDate']));
            $data['StudentName'] = trim(implode(' ', array_filter(array_map('trim', [$input['FirstName'], $input['MiddleName'] ?? '', $input['LastName'] ?? '']))));
            $data['AdmissionDate'] = $data['AdmissionDate'] ?? date('Y-m-d');
            $data['Status'] = 'Active';
            $data['SchoolID'] = $school;
            $data['AcademicYearID'] = $year;
            $data['SectionID'] = $enrollment['SectionID'];
            $data['ClassID'] = $enrollment['ClassID'];
            $data['UserID'] = $account['id'];
            $data['CreatedBy'] = $username;
            $student = $this->repository->createStudent($data);
            return ['student'=>$student, 'credentials'=>['username'=>$account['username'], 'password'=>$password]];
        });
    }
}
