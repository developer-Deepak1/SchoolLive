<?php
namespace SchoolLive\Modules\Schools\Services;

use SchoolLive\Middleware\TenantPolicy;
use SchoolLive\Modules\Schools\Repositories\SchoolRepositoryInterface;

final class SchoolService {
    private SchoolRepositoryInterface $repository;

    public function __construct(SchoolRepositoryInterface $repository) {
        $this->repository = $repository;
    }

    private function forbid(): void {
        throw new SchoolLookupException('Forbidden', SchoolLookupException::FORBIDDEN);
    }

    public function getById(array $actor, int $schoolId): array {
        if (($actor['role'] ?? null) !== 'super_admin' && !TenantPolicy::sameSchool($actor, $schoolId)) {
            $this->forbid();
        }
        $row = $this->repository->findById($schoolId);
        if (!$row) {
            throw new SchoolLookupException('School not found', SchoolLookupException::NOT_FOUND);
        }
        return $row;
    }

    public function getByUser(array $actor, int $userId): array {
        $role = $actor['role'] ?? null;
        if ($role !== 'super_admin' && (int)($actor['id'] ?? 0) !== $userId && $role !== 'client_admin') {
            $this->forbid();
        }
        $row = $this->repository->findByUserId($userId);
        if ($row && $role !== 'super_admin' && !TenantPolicy::sameSchool($actor, $row['SchoolID'] ?? null)) {
            $this->forbid();
        }
        if (!$row) {
            throw new SchoolLookupException('School not found for user', SchoolLookupException::NOT_FOUND);
        }
        return $row;
    }
}
