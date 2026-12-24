<?php
namespace SchoolLive\Modules\Schools\Controllers;

use SchoolLive\Core\BaseController;
use SchoolLive\Core\Database;
use SchoolLive\Modules\Schools\Services\SchoolRegistrationRequests;
use SchoolLive\Modules\Schools\Services\SchoolLookupException;

final class SchoolRegistrationController extends BaseController {
    private function service(): SchoolRegistrationRequests {
        return new SchoolRegistrationRequests((new Database())->getConnection());
    }
    public function submit($params = []) {
        try {
            $this->service()->submit($this->input(),$_SERVER['REMOTE_ADDR']??'unknown',time());
            $this->ok('Registration request received',null,201);
        } catch (SchoolLookupException $e) { $this->fail($e->getMessage(),$e->getCode()); }
    }
    public function pending($params = []) {
        $actor=$this->currentUser(); if (!$actor) return;
        header('Cache-Control: no-store');
        try { $this->ok('Pending registration requests',$this->service()->pending($actor)); }
        catch (SchoolLookupException $e) { $this->fail($e->getMessage(),$e->getCode()); }
    }
    public function review($params = []) {
        $actor=$this->currentUser(); if (!$actor) return;
        try { $this->service()->review($actor,(int)$params['id'],time()); $this->ok('Request reviewed'); }
        catch (SchoolLookupException $e) { $this->fail($e->getMessage(),$e->getCode()); }
    }
}
