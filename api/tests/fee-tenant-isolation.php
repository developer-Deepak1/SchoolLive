<?php
use SchoolLive\Modules\Fees\FeeScope;
use SchoolLive\Modules\Fees\FeeScopeException;
use SchoolLive\Models\FeeManagementModel;
use SchoolLive\Models\StudentFeesModel;
use SchoolLive\DTO\FeeManagement\PaymentRequestDto;
use SchoolLive\DTO\FeeManagement\FeeRequestDto;
use SchoolLive\DTO\FeeManagement\FinePolicyRequestDto;

$feeDb = new PDO('sqlite::memory:');
$feeDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$feeDb->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$feeDb->exec("CREATE TABLE Tm_AcademicYears (AcademicYearID INTEGER PRIMARY KEY, SchoolID INTEGER, IsActive INTEGER);
CREATE TABLE Tx_fees (FeeID INTEGER PRIMARY KEY, SchoolID INTEGER, AcademicYearID INTEGER, FeeName TEXT);
CREATE TABLE Tx_fine_policies (FinePolicyID INTEGER PRIMARY KEY, SchoolID INTEGER, AcademicYearID INTEGER, FeeID INTEGER, IsActive INTEGER, ApplyType TEXT, Amount REAL, GraceDays INTEGER, MaxAmount REAL);
CREATE TABLE Tx_Students (StudentID INTEGER PRIMARY KEY, SchoolID INTEGER, AcademicYearID INTEGER, ClassID INTEGER, SectionID INTEGER);
CREATE TABLE Tx_Classes (ClassID INTEGER PRIMARY KEY, SchoolID INTEGER, AcademicYearID INTEGER);
CREATE TABLE Tx_Sections (SectionID INTEGER PRIMARY KEY, SchoolID INTEGER, AcademicYearID INTEGER, ClassID INTEGER);
CREATE TABLE Tx_fee_class_section_mapping (MappingID INTEGER PRIMARY KEY, FeeID INTEGER, ClassID INTEGER, SectionID INTEGER);
CREATE TABLE Tx_student_fees (StudentFeeID INTEGER PRIMARY KEY, SchoolID INTEGER, StudentID INTEGER, FeeID INTEGER, MappingID INTEGER, Amount REAL, FineAmount REAL DEFAULT 0, DiscountAmount REAL DEFAULT 0, AmountPaid REAL DEFAULT 0, DueDate TEXT, Status TEXT, UpdatedAt TEXT, UpdatedBy TEXT, InvoiceRef TEXT, Remarks TEXT, CreatedBy TEXT, CreatedAt TEXT);
CREATE TABLE Tx_student_fee_payments (PaymentID INTEGER PRIMARY KEY, StudentFeeID INTEGER, PaymentDate TEXT, PaidAmount REAL, Mode TEXT, TransactionRef TEXT, CreatedAt TEXT, CreatedBy TEXT);
INSERT INTO Tm_AcademicYears VALUES (10,100,1),(20,200,1),(11,100,1);
INSERT INTO Tx_fees VALUES (1,100,10,'Own'),(2,200,20,'Foreign'),(3,100,11,'Other year');
INSERT INTO Tx_Students VALUES (1,100,10,1001,10001),(2,200,20,2001,20001),(3,100,11,1002,10002);
INSERT INTO Tx_Classes VALUES (1001,100,10),(2001,200,20);
INSERT INTO Tx_Sections VALUES (10001,100,10,1001),(20001,200,20,2001);
INSERT INTO Tx_fee_class_section_mapping VALUES (1,1,1001,10001),(2,2,2001,20001);
INSERT INTO Tx_fine_policies VALUES (1,100,10,NULL,1,'Fixed',0,0,NULL),(2,200,20,NULL,1,'Fixed',0,0,NULL);
INSERT INTO Tx_student_fees (StudentFeeID,SchoolID,StudentID,FeeID,Amount,DueDate,Status) VALUES
(1,100,1,1,100,'2099-01-01','Pending'),(2,200,2,2,100,'2099-01-01','Pending'),(3,100,3,3,100,'2099-01-01','Pending'),(4,100,2,1,100,'2099-01-01','Pending');");
$scope = new FeeScope($feeDb);
$fm = new FeeManagementModel($feeDb);
$sf = new StudentFeesModel($feeDb);
function expectFeeDenied(callable $action, int $code, string $message): void {
    try { $action(); check(false, $message); }
    catch (FeeScopeException $e) { check($e->getCode() === $code, $message); }
}
$admin = ['role'=>'client_admin','school_id'=>100,'AcademicYearID'=>10];
check(FeeScope::context($admin) === [100,10], 'fee uses canonical academic year claim');
expectFeeDenied(fn()=>FeeScope::context(['role'=>'client_admin','school_id'=>100]),403,'missing academic year fails closed');
expectFeeDenied(fn()=>FeeScope::context(array_replace($admin,['role'=>'student'])),403,'student blocked from fee administration');
expectFeeDenied(fn()=>FeeScope::context(array_replace($admin,['role'=>'teacher'])),403,'teacher blocked from fee administration');
expectFeeDenied(fn()=>$fm->validateYear(100,20),404,'foreign academic year rejected');
check((int)$scope->fee(100,10,1)['FeeID']===1,'same-school fee scope succeeds');
expectFeeDenied(fn()=>$fm->getFee(2,100,10),404,'foreign fee read rejected');
expectFeeDenied(fn()=>$fm->getFee(3,100,10),404,'other year fee read rejected');
$request=FeeRequestDto::fromArray(['FeeName'=>'Changed']);
expectFeeDenied(fn()=>$fm->updateFee(2,100,10,$request,'test'),404,'foreign fee update rejected');
expectFeeDenied(fn()=>$fm->toggleFeeStatus(2,100,10,false,'test'),404,'foreign fee status rejected');
expectFeeDenied(fn()=>$fm->createFee(FeeRequestDto::fromArray(['FeeName'=>'Bad','ClassSectionMapping'=>[['ClassID'=>2001,'SectionID'=>20001]]]),100,10,'test'),404,'foreign class mapping rejected');
expectFeeDenied(fn()=>$fm->deleteFinePolicy(2,100,10),404,'foreign fine delete rejected');
$policyRequest=FinePolicyRequestDto::fromArray(['FeeID'=>2]);
expectFeeDenied(fn()=>$fm->createFinePolicy($policyRequest,100,10,'test'),404,'foreign fee fine link rejected');
expectFeeDenied(fn()=>$fm->updateFinePolicy(1,100,10,$policyRequest,'test'),404,'foreign fine link update rejected');
expectFeeDenied(fn()=>$sf->getStudentLedger(100,10,2),404,'foreign student ledger rejected');
expectFeeDenied(fn()=>$sf->getMonthlyPlan(100,10,2,2026,12),404,'foreign student plan rejected');
expectFeeDenied(fn()=>$sf->ensureMonthlyRow(100,10,1,2,2026,12,'test'),404,'foreign fee monthly ensure rejected');
expectFeeDenied(fn()=>$sf->assignFee(100,10,2,1,null,null,null,100,null,'test'),404,'foreign student assignment rejected');
expectFeeDenied(fn()=>$sf->assignFee(100,10,1,1,null,null,null,100,2,'test'),404,'foreign mapping assignment rejected');
$payment = fn($id)=>new PaymentRequestDto($id,25,'Cash',null,null,5);
expectFeeDenied(fn()=>$fm->recordPayments([$payment(1),$payment(2)],100,10,'test'),404,'mixed school payment batch denied atomically');
expectFeeDenied(fn()=>$fm->recordPayments([$payment(3)],100,10,'test'),404,'other academic year payment rejected');
expectFeeDenied(fn()=>$fm->recordPayments([$payment(4)],100,10,'test'),404,'inconsistent foreign student ledger rejected');
check(!$feeDb->inTransaction() && (int)$feeDb->query('SELECT COUNT(*) FROM Tx_student_fee_payments')->fetchColumn()===0 && (float)$feeDb->query('SELECT SUM(AmountPaid+DiscountAmount) FROM Tx_student_fees')->fetchColumn()===0.0,'rejected payments leave no mutations or transaction');
$fm->recordPayments([$payment(1)],100,10,'test');
check((float)$feeDb->query('SELECT AmountPaid FROM Tx_student_fees WHERE StudentFeeID=1')->fetchColumn()===25.0,'same-school payment persisted');
check((float)$feeDb->query('SELECT DiscountAmount FROM Tx_student_fees WHERE StudentFeeID=1')->fetchColumn()===5.0 && (int)$feeDb->query('SELECT COUNT(*) FROM Tx_student_fee_payments')->fetchColumn()===1,'same-school discount and payment recorded together');
