<?php
namespace SchoolLive\Modules\Schools\Controllers;

use SchoolLive\Core\BaseController;
use SchoolLive\Modules\Schools\Repositories\SchoolRepository;
use SchoolLive\Modules\Schools\Services\SchoolLookupException;
use SchoolLive\Modules\Schools\Services\SchoolService;

class SchoolsController extends BaseController {
    private ?SchoolService $service;

    public function __construct(?SchoolService $service = null) {
        parent::__construct();
        $this->service = $service;
    }

    private function service(): SchoolService {
        return $this->service ?? ($this->service = new SchoolService(new SchoolRepository()));
    }

    public function get($params = []) {
        $id = $params['id'] ?? null;
        if (!$id) return $this->fail('Missing school id', 400);
        $current = $this->currentUser(); if (!$current) return;
        try {
            $this->ok('School retrieved', $this->service()->getById($current, (int)$id));
        } catch (SchoolLookupException $e) {
            $this->fail($e->getMessage(), $e->getCode());
        }
    }

    public function getByUser($params = []) {
        $userId = $params['userId'] ?? null;
        if (!$userId) return $this->fail('Missing user id', 400);
        $current = $this->currentUser(); if (!$current) return;
        try {
            $this->ok('School retrieved', $this->service()->getByUser($current, (int)$userId));
        } catch (SchoolLookupException $e) {
            $this->fail($e->getMessage(), $e->getCode());
        }
    }

    private function administration(): \SchoolLive\Modules\Schools\Services\SchoolAdministration {
        return new \SchoolLive\Modules\Schools\Services\SchoolAdministration((new \SchoolLive\Core\Database())->getConnection());
    }
    public function create($params = []) {
        $actor=$this->currentUser(); if (!$actor) return;
        try { header('Cache-Control: no-store'); $this->ok('School created',$this->administration()->create($actor,$this->input()),201); }
        catch (SchoolLookupException $e) { $this->fail($e->getMessage(),$e->getCode()); }
    }
    public function list($params = []) {
        $actor=$this->currentUser(); if (!$actor) return;
        try { $this->ok('Schools retrieved',$this->administration()->list($actor,$_GET)); }
        catch (SchoolLookupException $e) { $this->fail($e->getMessage(),$e->getCode()); }
    }
    public function update($params = []) {
        $actor=$this->currentUser(); if (!$actor) return;
        try { $this->ok('School updated',$this->administration()->update($actor,(int)$params['id'],$this->input())); }
        catch (SchoolLookupException $e) { $this->fail($e->getMessage(),$e->getCode()); }
    }
    public function resetAdministrator($params = []) {
        $actor=$this->currentUser(); if (!$actor) return;
        try { header('Cache-Control: no-store'); $this->ok('Password reset',$this->administration()->resetAdministrator($actor,(int)$params['id'],(int)$params['userId'])); }
        catch (\DomainException | SchoolLookupException $e) { $this->fail($e->getMessage(),$e->getCode()); }
    }
}
