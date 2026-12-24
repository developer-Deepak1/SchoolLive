<?php
require __DIR__.'/../vendor/autoload.php';
$db=(new \SchoolLive\Core\Database())->getConnection();
function ensure($value,$name) { if (!$value) throw new RuntimeException($name); echo "PASS $name\n"; }
ensure((int)$db->query('SELECT COUNT(*) FROM SchemaMigrations')->fetchColumn()===2,'versioned migrations recorded');
ensure((int)$db->query('SELECT COUNT(*) FROM Tx_Users')->fetchColumn()===0,'no demo users seeded');
$svc=new \SchoolLive\Modules\Schools\Services\SchoolAdministration($db);
$result=$svc->create(['role'=>'super_admin','username'=>'fixture'],['SchoolName'=>'CI School','SchoolCode'=>'CI-001','AdminFirstName'=>'Admin','AdminUsername'=>'ci-school-admin','AdminEmail'=>'fixture@example.invalid','AcademicYearName'=>'2026-27','StartDate'=>'2026-04-01','EndDate'=>'2027-03-31']);
ensure($result['SchoolID']>0,'MySQL atomic school onboarding');
$security=new \SchoolLive\Modules\Authentication\SessionSecurity($db);
$security->create($result['AdminUserID'],str_repeat('a',64),'fixture-refresh',time());
ensure($security->valid($result['AdminUserID'],str_repeat('a',64),time()),'MySQL session persistence');
ensure($security->allowAttempt('fixture','127.0.0.1',time()),'MySQL login throttle upsert');
