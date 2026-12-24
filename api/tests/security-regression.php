<?php
// Database-free regression tests; use synthetic signing keys and account fixtures.
require __DIR__ . '/../vendor/autoload.php';
use Firebase\JWT\JWT;
use SchoolLive\Middleware\AuthMiddleware as Auth;
use SchoolLive\Middleware\TenantPolicy as Policy;
use SchoolLive\Core\Router;
use SchoolLive\Core\Response;

putenv('JWT_SECRET=' . str_repeat('test-only-', 8));
$count = 0;
function check($condition, $name) {
    global $count;
    if (!$condition) { fwrite(STDERR, "FAIL: $name\n"); exit(1); }
    $count++; echo "PASS: $name\n";
}

// Capture HTTP-style responses before the first test writes to stdout.
ob_start();
Response::error('Fixture SQL and internal path', 500, ['secret' => 'fixture-value']);
$serverError = json_decode(ob_get_clean(), true);
$serverStatus = http_response_code();
ob_start();
Response::serverError(503, new RuntimeException('Fixture exception details'));
$exceptionError = json_decode(ob_get_clean(), true);
$exceptionStatus = http_response_code();
ob_start();
Response::error('Invalid input', 400, ['missing' => ['name']]);
$validationError = json_decode(ob_get_clean(), true);
$validationStatus = http_response_code();
check($serverStatus === 500 && $serverError['message'] === 'Internal server error' && !isset($serverError['data']), 'controller 5xx details redacted');
check($exceptionStatus === 503 && $exceptionError['message'] === 'Internal server error', 'exception 5xx details redacted');
check(preg_match('/^[a-f0-9]{32}$/D', $serverError['correlationId']) === 1 && $serverError['correlationId'] !== $exceptionError['correlationId'], 'server error references unique and opaque');
check($validationStatus === 400 && $validationError['message'] === 'Invalid input' && $validationError['data']['missing'] === ['name'], 'client validation details preserved');

$actor = ['id'=>7, 'role'=>'client_admin', 'school_id'=>100];
$account = ['UserID'=>7,'RoleName'=>'client_admin','SchoolID'=>100,'SchoolActive'=>1,'IsActive'=>1,'PasswordHash'=>password_hash('fixture-password', PASSWORD_DEFAULT)];
$actor['account_version'] = Auth::accountVersion($account);
$access = Auth::generateToken($actor);
$refresh = Auth::generateRefreshToken($actor);
check(Auth::decode($access,'access')['id'] === 7, 'access token accepted');
check(Auth::decode($refresh,'refresh')['id'] === 7, 'refresh token accepted');
check(Auth::decode($refresh,'access') === false, 'refresh token rejected as bearer');
check(Auth::decode($access,'refresh') === false, 'access token rejected for refresh');
check(Auth::decode(Auth::generateToken($actor,time()-60),'access') === false, 'expired access rejected');
check(Auth::decode('invalid','access') === false, 'malformed token rejected');
$config = require __DIR__ . '/../config/jwt.php';
foreach ([
    ['iss'=>'wrong','iat'=>time(),'exp'=>time()+100,'type'=>'access','data'=>$actor],
    ['iss'=>'SchoolLive','iat'=>time(),'type'=>'access','data'=>$actor],
    ['iss'=>'SchoolLive','iat'=>time(),'exp'=>time()+100,'data'=>$actor],
    ['iss'=>'SchoolLive','iat'=>time(),'exp'=>time()+100,'type'=>'access','data'=>['id'=>7,'role'=>'teacher']]
] as $index=>$payload) {
    check(Auth::decode(JWT::encode($payload,$config['secret_key'],'HS256'),'access') === false, "reject invalid claims $index");
}
check(Auth::accountMatches($actor,$account), 'active account matches');
foreach (['IsActive'=>0,'SchoolActive'=>0,'SchoolID'=>200,'RoleName'=>'student','PasswordHash'=>password_hash('different',PASSWORD_DEFAULT)] as $key=>$bad) {
    check(!Auth::accountMatches($actor,array_replace($account,[$key=>$bad])), "session revoked after $key change");
}
$teacher = ['UserID'=>8,'SchoolID'=>100,'RoleName'=>'teacher'];
$outside = ['UserID'=>9,'SchoolID'=>200,'RoleName'=>'teacher'];
check(Policy::mayManageUser($actor,$teacher), 'school admin can manage own-school teacher');
check(!Policy::mayManageUser($actor,$outside), 'school admin cannot manage other-school teacher');
check(!Policy::mayReadUser($actor,$outside), 'school admin cannot read other-school user');
check(!Policy::mayManageUser($actor,array_replace($teacher,['RoleName'=>'super_admin'])), 'school admin cannot modify super admin');
check(!Policy::mayAssignRole($actor,'super_admin'), 'school admin cannot create super admin');
check(Policy::mayAssignRole($actor,'student'), 'school admin can create student');
check(!Policy::sameSchool($actor,null), 'null school fails closed');
check(!Policy::sameSchool(['school_id'=>null],null), 'missing school never matches');
$student = ['id'=>10,'role'=>'student','school_id'=>100];
check(!Policy::mayReadUser($student,$teacher), 'student cannot read other user');
check(Policy::mayReadUser($student,['UserID'=>10,'SchoolID'=>100,'RoleName'=>'student']), 'student can read self');
check(!Policy::mayManageUser($student,$teacher), 'student cannot manage user');
$router = new Router();
$property = new ReflectionProperty(Router::class,'routes');
$property->setAccessible(true);
$routes = $property->getValue($router);
check($routes['GET']['/api/academic/classes/{id}']['roles'] === true, 'class by ID authenticated');
check($routes['POST']['/api/academic/CreateClasses']['roles'] === ['super_admin','client_admin'], 'class create admin roles');
check($routes['POST']['/api/auth/login']['roles'] === null, 'login public');
foreach ([['POST','/api/students'], ['POST','/api/students/admission'], ['PUT','/api/students/{id}'], ['DELETE','/api/students/{id}'], ['POST','/api/students/{id}/reset-password'], ['POST','/api/employees'], ['PUT','/api/employees/{id}'], ['DELETE','/api/employees/{id}'], ['POST','/api/employees/{id}/reset-password']] as [$verb,$path]) {
    check($routes[$verb][$path]['roles'] === ['super_admin','client_admin'], "$verb $path requires administrator");
}

require __DIR__ . '/modular-architecture.php';
require __DIR__ . '/student-admission-service.php';
require __DIR__ . '/employee-provisioning-service.php';
require __DIR__ . '/fee-tenant-isolation.php';
require __DIR__ . '/auth-school-security.php';

putenv('JWT_SECRET');
try { require __DIR__ . '/../config/jwt.php'; check(false,'missing JWT secret'); }
catch (RuntimeException $e) { check(true,'missing JWT secret fails closed'); }
echo "$count security checks passed\n";
