<?php
namespace SchoolLive\Models;

use SchoolLive\Modules\Schools\Repositories\SchoolRepository;

/** @deprecated New code uses SchoolRepository via SchoolService. */
class SchoolModel extends Model {
    protected $table = 'Tm_Schools';

    public function getSchoolById($id) {
        return (new SchoolRepository($this->conn))->findById((int)$id) ?? false;
    }

    public function getSchoolByUserId($userId) {
        return (new SchoolRepository($this->conn))->findByUserId((int)$userId) ?? false;
    }
}
