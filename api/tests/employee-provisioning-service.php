<?php
use SchoolLive\Modules\Employees\Repositories\EmployeeProvisioningRepository;
use SchoolLive\Modules\Employees\Services\EmployeeProvisioningService;
use SchoolLive\Modules\Employees\Services\ProvisioningException;

// SQLite fixture runs real repository/model inserts and reads. No configured database.
$employeeDb = new PDO('sqlite::memory:');
$employeeDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$employeeDb->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$employeeDb->exec('PRAGMA foreign_keys = ON');
$employeeDb->sqliteCreateFunction('CONCAT_WS', fn($separator, ...$values) => implode($separator, array_filter($values, fn($v)=>$v !== null)), -1);
$employeeDb->exec("CREATE TABLE Tm_Roles (RoleID INTEGER PRIMARY KEY, RoleName TEXT);
CREATE TABLE Tm_AcademicYears (AcademicYearID INTEGER PRIMARY KEY, SchoolID INTEGER, IsActive INTEGER);
CREATE TABLE Tx_Users (UserID INTEGER PRIMARY KEY AUTOINCREMENT, FirstName TEXT NOT NULL, MiddleName TEXT, LastName TEXT, RoleID INTEGER, SchoolID INTEGER, Username TEXT UNIQUE, PasswordHash TEXT NOT NULL, EmailID TEXT, ContactNumber TEXT, CreatedAt TEXT, CreatedBy TEXT, IsFirstLogin INTEGER, UpdatedAt TEXT, UpdatedBy TEXT);
CREATE TABLE Tx_Employees (EmployeeID INTEGER PRIMARY KEY AUTOINCREMENT, FirstName TEXT NOT NULL, MiddleName TEXT, LastName TEXT, ContactNumber TEXT, EmailID TEXT, Gender TEXT, DOB TEXT, SchoolID INTEGER, RoleID INTEGER, UserID INTEGER NOT NULL REFERENCES Tx_Users(UserID), AcademicYearID INTEGER, JoiningDate TEXT, FatherName TEXT, FatherContactNumber TEXT, MotherName TEXT, MotherContactNumber TEXT, BloodGroup TEXT, Salary NUMERIC, Subjects TEXT, Status TEXT, CreatedAt TEXT, CreatedBy TEXT, IsActive INTEGER DEFAULT 1);
CREATE TABLE Tx_TemporaryCredentials (UserID INTEGER PRIMARY KEY, ExpiresAt INTEGER NOT NULL);
INSERT INTO Tm_Roles VALUES (1,'teacher'),(2,'client_admin');
INSERT INTO Tm_AcademicYears VALUES (10,100,1),(20,200,1),(30,100,0);");
$provisioning = new EmployeeProvisioningService(new EmployeeProvisioningRepository($employeeDb));
$employeeAdmin = ['id'=>1,'role'=>'client_admin','school_id'=>100,'AcademicYearID'=>10,'username'=>'fixture-admin'];
$employeeInput = ['FirstName'=>'Fixture','LastName'=>'Teacher','Gender'=>'F','DOB'=>'1990-01-01','JoiningDate'=>'2026-01-01','RoleID'=>1,'Salary'=>'50000','ContactNumber'=>'1234567890','FatherContactNumber'=>'9876543210'];
$createdEmployee = $provisioning->provision($employeeAdmin,$employeeInput);
$createdAccount = $employeeDb->query('SELECT * FROM Tx_Users')->fetch();
check($createdEmployee['UserID'] == $createdAccount['UserID'] && $createdAccount['SchoolID'] == 100 && $createdEmployee['AcademicYearID'] == 10, 'employee and user linked to actor tenant and active year');
check($createdAccount['Username'] === $createdEmployee['generated_username'] && $createdAccount['Username'] === 's100_e1', 'legacy employee username and response shape preserved');
check(password_verify($createdEmployee['generated_password'], $createdAccount['PasswordHash']) && $createdAccount['IsFirstLogin'] == 1, 'employee random password hashed and first login flagged');
check(strlen($createdEmployee['generated_password']) === 32 && $createdEmployee['generated_password'] !== $createdAccount['Username'], 'employee password independent of username');
function expectProvisioningError(callable $operation, int $status, string $name): void {
    try { $operation(); check(false, $name); }
    catch (ProvisioningException $e) { check($e->getCode() === $status, $name); }
}
expectProvisioningError(fn()=>$provisioning->provision(array_replace($employeeAdmin,['role'=>'teacher']),$employeeInput),403,'teacher cannot provision another employee');
expectProvisioningError(fn()=>$provisioning->provision($employeeAdmin,array_replace($employeeInput,['SchoolID'=>200])),403,'employee provisioning rejects foreign school payload');
expectProvisioningError(fn()=>$provisioning->provision($employeeAdmin,array_replace($employeeInput,['RoleID'=>2])),403,'employee provisioning rejects privileged role');
expectProvisioningError(fn()=>$provisioning->provision(array_replace($employeeAdmin,['AcademicYearID'=>20]),$employeeInput),400,'employee provisioning rejects foreign academic year');
expectProvisioningError(fn()=>$provisioning->provision(array_replace($employeeAdmin,['AcademicYearID'=>30]),$employeeInput),400,'employee provisioning rejects inactive academic year');
expectProvisioningError(fn()=>$provisioning->provision(array_replace($employeeAdmin,['AcademicYearID'=>null]),$employeeInput),400,'employee provisioning has no global year fallback');
expectProvisioningError(fn()=>$provisioning->provision($employeeAdmin,array_replace($employeeInput,['DOB'=>'2026-02-30'])),400,'invalid employee DOB rejected');
check((int)$employeeDb->query('SELECT COUNT(*) FROM Tx_Users')->fetchColumn()===1, 'rejected employee requests create no account');
$employeeDb->exec("CREATE TRIGGER fail_employee BEFORE INSERT ON Tx_Employees BEGIN SELECT RAISE(ABORT, 'fixture employee insert failure'); END");
try {
    $provisioning->provision($employeeAdmin,$employeeInput);
    check(false,'employee insert fixture must fail');
} catch (PDOException $e) {
    check(!$employeeDb->inTransaction(), 'failed employee insert closes transaction');
}
$employeeDb->exec('DROP TRIGGER fail_employee');
check((int)$employeeDb->query('SELECT COUNT(*) FROM Tx_Users')->fetchColumn()===1 && (int)$employeeDb->query('SELECT COUNT(*) FROM Tx_Employees')->fetchColumn()===1, 'employee insert failure rolls back both records');
$employeeDb->exec("CREATE TRIGGER fail_employee_finalize BEFORE UPDATE OF Username ON Tx_Users BEGIN SELECT RAISE(ABORT, 'fixture account finalize failure'); END");
try {
    $provisioning->provision($employeeAdmin,$employeeInput);
    check(false,'employee username finalize fixture must fail');
} catch (PDOException $e) {
    check(!$employeeDb->inTransaction(), 'failed employee username finalize closes transaction');
}
$employeeDb->exec('DROP TRIGGER fail_employee_finalize');
check((int)$employeeDb->query('SELECT COUNT(*) FROM Tx_Users')->fetchColumn()===1 && (int)$employeeDb->query('SELECT COUNT(*) FROM Tx_Employees')->fetchColumn()===1, 'username finalization failure rolls back both records');
$secondEmployee = $provisioning->provision($employeeAdmin,$employeeInput);
check($createdEmployee['generated_password'] !== $secondEmployee['generated_password'], 'employee accounts have independently random passwords');
