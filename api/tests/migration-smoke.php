<?php
require __DIR__.'/../vendor/autoload.php';
$db=(new \SchoolLive\Core\Database())->getConnection();
function ensure($value,$name) { if (!$value) throw new RuntimeException($name); echo "PASS $name\n"; }
ensure((int)$db->query('SELECT COUNT(*) FROM SchemaMigrations')->fetchColumn()===3,'versioned migrations recorded');
ensure((int)$db->query('SELECT COUNT(*) FROM Tx_Users')->fetchColumn()===0,'no demo users seeded');
$svc=new \SchoolLive\Modules\Schools\Services\SchoolAdministration($db);
$result=$svc->create(['role'=>'super_admin','username'=>'fixture'],['SchoolName'=>'CI School','SchoolCode'=>'CI-001','AdminFirstName'=>'Admin','AdminUsername'=>'ci-school-admin','AdminEmail'=>'fixture@example.invalid','AcademicYearName'=>'2026-27','StartDate'=>'2026-04-01','EndDate'=>'2027-03-31']);
ensure($result['SchoolID']>0,'MySQL atomic school onboarding');
$security=new \SchoolLive\Modules\Authentication\SessionSecurity($db);
$security->create($result['AdminUserID'],str_repeat('a',64),'fixture-refresh',time());
ensure($security->valid($result['AdminUserID'],str_repeat('a',64),time()),'MySQL session persistence');
ensure($security->allowAttempt('fixture','127.0.0.1',time()),'MySQL login throttle upsert');

$requests=new \SchoolLive\Modules\Schools\Services\SchoolRegistrationRequests($db);
$actor=['role'=>'super_admin'];
$payload=['schoolName'=>'Example School','contactName'=>'Contact','email'=>'school@example.invalid','phone'=>'1234567890','city'=>'Siwan','consent'=>true];
$requests->submit($payload,'127.0.0.1',time());
$pending=$requests->pending($actor);
ensure(count($pending)===1 && $pending[0]['SchoolName']==='Example School','Public registration persisted');
try { $requests->pending(['role'=>'client_admin']); throw new RuntimeException('Expected forbidden'); }
catch (\SchoolLive\Modules\Schools\Services\SchoolLookupException $e) { ensure($e->getCode()===403,'Registration requests restricted to super admin'); }
try { $requests->submit(array_merge($payload,['consent'=>false]),'127.0.0.1',time()); throw new RuntimeException('Expected validation failure'); }
catch (\SchoolLive\Modules\Schools\Services\SchoolLookupException $e) { ensure($e->getCode()===400,'Registration consent required'); }
$requests->review($actor,(int)$pending[0]['RequestID'],time());
ensure(count($requests->pending($actor))===0,'Request marked reviewed');
