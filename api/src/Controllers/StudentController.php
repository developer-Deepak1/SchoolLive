<?php
namespace SchoolLive\Controllers;

use SchoolLive\Models\StudentModel;
use SchoolLive\Modules\Students\Repositories\AdmissionRepository;
use SchoolLive\Modules\Students\Services\StudentAdmissionService;
use SchoolLive\Modules\Students\Services\AdmissionException;
use SchoolLive\Core\BaseController;

class StudentController extends BaseController {
    private StudentModel $students;
    
    public function __construct() {
    parent::__construct();
    $this->students = new StudentModel();
    }

    public function list($params = []) {
    $current = $this->currentUser(); if(!$current) return;
        $filters = [
            'class_id' => $_GET['class_id'] ?? null,
            'section_id' => $_GET['section_id'] ?? null,
            'gender' => $_GET['gender'] ?? null,
            'status' => $_GET['status'] ?? null,
            'is_active' => isset($_GET['is_active']) ? $_GET['is_active'] : 1,
            'search' => $_GET['search'] ?? null
        ];
        $data = $this->students->listStudents($current['school_id'], $current['AcademicYearID'] ?? null, $filters);
    $this->ok('Students retrieved', $data);
    }

    public function get($params = []) {
    $id = $this->requireKey($params,'id','Student ID'); if($id===null) return;
        $current = $this->currentUser(); if(!$current) return;
        $stu = $this->students->getStudent($id, $current['school_id']);
    if (!$stu) { $this->fail('Student not found',404); return; }
    $this->ok('Student retrieved', $stu);
    }

    public function create($params = []) {
    if (!$this->requireMethod('POST')) return;
    $current = $this->currentUser(); if(!$current) return;
    $input = $this->input();
    $required = ['StudentName','Gender','DOB','SectionID'];
        foreach ($required as $f) {
            if (empty($input[$f])) { $this->fail("$f is required",400); return; }
        }
        
        // If ClassID is provided, validate that it matches the section's ClassID
        if (!empty($input['ClassID'])) {
            $pdo = $this->students->getPdo();
            $stmt = $pdo->prepare("SELECT ClassID FROM Tx_Sections WHERE SectionID = ? AND SchoolID = ?");
            $stmt->execute([$input['SectionID'], $current['school_id']]);
            $sectionData = $stmt->fetch();
            
            if (!$sectionData) {
                $this->fail("Invalid SectionID for the given school", 400);
                return;
            }
            
            if ($sectionData['ClassID'] != $input['ClassID']) {
                $this->fail("ClassID does not match the selected section", 400);
                return;
            }
        }
        // If name parts missing, attempt to split StudentName into First/Middle/Last
        if (empty($input['FirstName']) && !empty($input['StudentName'])) {
            $parts = preg_split('/\s+/', trim($input['StudentName']));
            if ($parts) {
                $input['FirstName'] = $parts[0];
                if (count($parts) > 2) {
                    $input['MiddleName'] = implode(' ', array_slice($parts,1,-1));
                    $input['LastName'] = end($parts);
                } elseif (count($parts) === 2) {
                    $input['LastName'] = $parts[1];
                }
            }
        }
        $input['SchoolID'] = $current['school_id'];
        $input['AcademicYearID'] = $current['AcademicYearID'] ?? 1;
        $input['UserID'] = $input['UserID'] ?? 0; // Could be created separately
        $input['AdmissionDate'] = $input['AdmissionDate'] ?? date('Y-m-d H:i:s');
        $input['Status'] = $input['Status'] ?? 'Active';
        $input['CreatedBy'] = $current['username'] ?? 'System';
        $id = $this->students->createStudent($input);
        if ($id) {
            $stu = $this->students->getStudent($id, $current['school_id']);
            $this->ok('Student created', $stu);
        } else {
            $this->fail('Failed to create student',500);
        }
    }

    public function update($params = []) {
        if (!$this->requireMethod('PUT')) return;
        $id = $this->requireKey($params,'id','Student ID'); if($id===null) return;
        $current = $this->currentUser(); if(!$current) return;
        $input = $this->input();
        $input['UpdatedBy'] = $current['username'] ?? 'System';
        $exists = $this->students->getStudent($id, $current['school_id']);
        if (!$exists) { $this->fail('Student not found',404); return; }
        if ($this->students->updateStudent($id, $current['school_id'], $input)) {
            $stu = $this->students->getStudent($id, $current['school_id']);
            $this->ok('Student updated', $stu);
        } else {
            $this->fail('Failed to update student',500);
        }
    }

    public function delete($params = []) {
        if (!$this->requireMethod('DELETE')) return;
        $id = $this->requireKey($params,'id','Student ID'); if($id===null) return;
        $current = $this->currentUser(); if(!$current) return;
        $exists = $this->students->getStudent($id, $current['school_id']);
        if (!$exists) { $this->fail('Student not found',404); return; }
        if ($this->students->deleteStudent($id, $current['school_id'])) {
            $this->ok('Student deleted');
    } else { $this->fail('Failed to delete student',500); }
    }

    // Admission use case owns the transaction and validates school-linked records.
    public function admission($params = []) {
        if (!$this->requireMethod('POST')) return;
        $current = $this->currentUser(); if (!$current) return;
        try {
            $service = new StudentAdmissionService(new AdmissionRepository($this->students->getPdo()));
            $this->ok('Admission successful', $service->admit($current, $this->input()));
        } catch (AdmissionException $e) {
            $this->fail($e->getMessage(), $e->getCode());
        }
    }
    public function resetPassword($params = []) {
        $actor=$this->currentUser(); if (!$actor) return;
        $student=$this->students->getStudent((int)($params['id']??0),$actor['school_id']);
        if (!$student || empty($student['UserID'])) { $this->fail('Student not found',404); return; }
        try {
            $result=(new \SchoolLive\Modules\Authentication\PasswordReset($this->students->getPdo()))->reset($actor,(int)$student['UserID'],(int)$student['SchoolID'],'student');
            header('Cache-Control: no-store'); $this->ok('Password reset',$result);
        } catch (\DomainException $e) { $this->fail($e->getMessage(),$e->getCode()); }
    }

    public function getStudentId(){
        if (!$this->requireMethod('GET')) return;
        $current = $this->currentUser(); if(!$current) return;
        $userId = $current['id'];
        $student = $this->students->getStudentByUserId($userId, $current['school_id']);
        if (!$student) { $this->fail('Student not found',404); return; }
        $this->ok('Student ID retrieved', ['student_id' => $student['StudentID']]);
        return;
    }
}
