<?php
namespace SchoolLive\Modules\Students\Repositories;

interface AdmissionRepositoryInterface {
    public function transaction(callable $operation): array;
    public function findEnrollment(int $school, int $year, int $section): ?array;
    public function createAccount(array $input, int $school, string $password, string $actor): array;
    public function createStudent(array $data): array;
}
