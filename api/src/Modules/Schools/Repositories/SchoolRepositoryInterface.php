<?php
namespace SchoolLive\Modules\Schools\Repositories;

interface SchoolRepositoryInterface {
    public function findById(int $id): ?array;
    public function findByUserId(int $userId): ?array;
}
