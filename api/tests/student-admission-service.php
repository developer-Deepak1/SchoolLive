<?php
use SchoolLive\Modules\Students\Repositories\AdmissionRepository;
use SchoolLive\Modules\Students\Services\StudentAdmissionService;
use SchoolLive\Modules\Students\Services\AdmissionException;

// Isolated database fixture: never reads application DB configuration.
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec("CREATE TABLE Tm_Schools (SchoolID INTEGER PRIMARY KEY, SchoolName TEXT);
CREATE TABLE Tm_Roles (RoleID INTEGER PRIMARY KEY, RoleName TEXT);
CREATE TABLE Tm_AcademicYears (AcademicYearID INTEGER PRIMARY KEY, SchoolID INTEGER, IsActive INTEGER);
CREATE TABLE Tx_Classes (ClassID INTEGER PRIMARY KEY, SchoolID INTEGER, AcademicYearID INTEGER, IsActive INTEGER, ClassName TEXT);
CREATE TABLE Tx_Sections (SectionID INTEGER PRIMARY KEY, SchoolID INTEGER, AcademicYearID INTEGER, ClassID INTEGER, IsActive INTEGER, SectionName TEXT);
CREATE TABLE Tx_Users (UserID INTEGER PRIMARY KEY AUTOINCREMENT, FirstName TEXT NOT NULL, MiddleName TEXT, LastName TEXT, RoleID INTEGER, SchoolID INTEGER, Username TEXT UNIQUE, PasswordHash TEXT NOT NULL, EmailID TEXT, ContactNumber TEXT, CreatedAt TEXT, CreatedBy TEXT, IsFirstLogin INTEGER);
CREATE TABLE Tx_Students (StudentID INTEGER PRIMARY KEY AUTOINCREMENT, StudentName TEXT, FirstName TEXT, MiddleName TEXT, LastName TEXT, ContactNumber TEXT, EmailID TEXT, Gender TEXT CHECK (Gender IN ('M','F','O')), DOB TEXT, SchoolID INTEGER, SectionID INTEGER, ClassID INTEGER, UserID INTEGER NOT NULL REFERENCES Tx_Users(UserID), AcademicYearID INTEGER, FatherName TEXT, FatherContactNumber TEXT, MotherName TEXT, MotherContactNumber TEXT, AdmissionDate TEXT, Status TEXT, CreatedAt TEXT, CreatedBy TEXT, IsActive INTEGER DEFAULT 1);
CREATE TABLE Tx_TemporaryCredentials (UserID INTEGER PRIMARY KEY, ExpiresAt INTEGER NOT NULL);
INSERT INTO Tm_Schools VALUES (100,'A'),(200,'B');
INSERT INTO Tm_Roles VALUES (1,'student');
INSERT INTO Tm_AcademicYears VALUES (10,100,1),(20,200,1);
INSERT INTO Tx_Classes VALUES (101,100,10,1,'Class A'),(201,200,20,1,'Class B');
INSERT INTO Tx_Sections VALUES (1001,100,10,101,1,'Section A'),(2001,200,20,201,1,'Section B');");
$admissions = new StudentAdmissionService(new AdmissionRepository($db));
$admin = ['id'=>1,'role'=>'client_admin','school_id'=>100,'username'=>'fixture-admin','AcademicYearID'=>10];
$input = ['FirstName'=>'Test','LastName'=>'Student','Gender'=>'M','DOB'=>'2015-05-01','SectionID'=>1001,'ClassID'=>101,'AcademicYearID'=>10];
$result = $admissions->admit($admin,$input);
$user = $db->query('SELECT * FROM Tx_Users')->fetch();
check($result['student']['UserID'] == $user['UserID'] && $result['student']['SchoolID'] == 100, 'admission creates linked user and student');
check($user['Username'] === $result['credentials']['username'] && password_verify($result['credentials']['password'], $user['PasswordHash']), 'issued random password verifies against stored hash');
check(strlen($result['credentials']['password']) === 32 && $result['credentials']['username'] !== $result['credentials']['password'], 'admission password not derived from username');
function expectAdmissionError(callable $action, int $status, string $name): void {
    try { $action(); check(false, $name); }
    catch (AdmissionException $e) { check($e->getCode() === $status, $name); }
}
expectAdmissionError(fn() => $admissions->admit($admin,array_replace($input,['SchoolID'=>200])), 403, 'foreign tenant request rejected');
expectAdmissionError(fn() => $admissions->admit($admin,array_replace($input,['SectionID'=>2001])), 400, 'foreign section rejected');
expectAdmissionError(fn() => $admissions->admit($admin,array_replace($input,['AcademicYearID'=>20])), 400, 'foreign academic year rejected');
expectAdmissionError(fn() => $admissions->admit($admin,array_replace($input,['ClassID'=>201])), 400, 'mismatched class rejected');
expectAdmissionError(fn() => $admissions->admit(array_replace($admin,['role'=>'student']),$input), 403, 'student cannot admit another student');
try {
    $admissions->admit($admin,array_replace($input,['Gender'=>'invalid']));
    check(false,'student insert deliberately fails');
} catch (PDOException $e) {
    check(!$db->inTransaction(), 'failed insert leaves no open transaction');
}
check((int)$db->query('SELECT COUNT(*) FROM Tx_Users')->fetchColumn() === 1 && (int)$db->query('SELECT COUNT(*) FROM Tx_Students')->fetchColumn() === 1, 'failed student insert rolls back user and student together');
$second = $admissions->admit($admin,$input);
check($second['credentials']['password'] !== $result['credentials']['password'], 'admissions receive independent random passwords');
