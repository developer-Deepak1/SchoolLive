<?php
// Included by security-regression.php; all fixtures are database-free.
use SchoolLive\Core\Router;
use SchoolLive\Modules\Schools\Repositories\SchoolRepositoryInterface;
use SchoolLive\Modules\Schools\Services\SchoolService;
use SchoolLive\Modules\Schools\Services\SchoolLookupException;

$router = new Router();
$reflection = new ReflectionProperty(Router::class, 'routes');
$reflection->setAccessible(true);
$actual = [];
foreach ($reflection->getValue($router) as $verb => $paths) {
    foreach ($paths as $path => $route) {
        $actual[$verb . ' ' . $path] = [
            'handler' => is_array($route['handler']) ? $route['handler'] : 'callable',
            'roles' => $route['roles'],
        ];
    }
}
ksort($actual);
$expected = json_decode(file_get_contents(__DIR__ . '/fixtures/route-contract.json'), true, 512, JSON_THROW_ON_ERROR);
check(count($actual) === 103, 'all 103 pre-refactor routes registered');
check($actual === $expected, 'all registered HTTP methods, paths, roles and controller mappings match the reviewed route contract');

$repository = new class implements SchoolRepositoryInterface {
    public int $reads = 0;
    public function findById(int $id): ?array {
        $this->reads++;
        return in_array($id, [100, 200], true) ? ['SchoolID' => $id, 'SchoolName' => 'Fixture school'] : null;
    }
    public function findByUserId(int $userId): ?array {
        $this->reads++;
        $school = [7 => 100, 8 => 100, 9 => 200][$userId] ?? null;
        return $school ? ['SchoolID' => $school] : null;
    }
};
$schools = new SchoolService($repository);
$a = ['id'=>7, 'role'=>'client_admin', 'school_id'=>100];
$t = ['id'=>8, 'role'=>'teacher', 'school_id'=>100];
$super = ['id'=>1, 'role'=>'super_admin', 'school_id'=>null];
function expectSchoolError(callable $action, int $status, string $name): void {
    try {
        $action();
        check(false, $name);
    } catch (SchoolLookupException $e) {
        check($e->getCode() === $status, $name);
    }
}
check($schools->getById($a, 100)['SchoolID'] === 100, 'school service allows own tenant');
$before = $repository->reads;
expectSchoolError(fn() => $schools->getById($a, 200), 403, 'school service rejects foreign school');
check($repository->reads === $before, 'foreign school ID denied before repository lookup');
check($schools->getById($super, 200)['SchoolID'] === 200, 'platform admin school lookup preserved');
expectSchoolError(fn() => $schools->getById($super, 999), 404, 'missing school result preserved');
check($schools->getByUser($t, 8)['SchoolID'] === 100, 'teacher own school lookup');
$before = $repository->reads;
expectSchoolError(fn() => $schools->getByUser($t, 7), 403, 'teacher cannot inspect another user');
check($repository->reads === $before, 'foreign user denied before repository lookup');
check($schools->getByUser($a, 8)['SchoolID'] === 100, 'admin own-tenant user lookup');
expectSchoolError(fn() => $schools->getByUser($a, 9), 403, 'admin cannot read another tenant via user');
expectSchoolError(fn() => $schools->getByUser($a, 999), 404, 'missing user school result preserved');
check(class_exists(\SchoolLive\Controllers\SchoolsController::class), 'legacy school controller class still autoloads');
check(class_exists(\SchoolLive\Models\SchoolModel::class), 'legacy school model class still autoloads');
