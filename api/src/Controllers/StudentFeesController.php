<?php
namespace SchoolLive\Controllers;

/** Compatibility adapter. All fee access uses the canonical secured controller. */
class StudentFeesController extends FeeManagementController
{
    public function monthly($params): void { $this->getStudentMonthlyPlan($params); }
    public function ensureMonthly($params): void { $this->ensureStudentMonthly($params); }
    public function ledger($params): void { $this->getStudentLedger($params); }
    public function dues($params): void { $this->getStudentDues($params); }
    public function createPayment(): void { $this->recordPayments(); }
    public function assign($params): void { $this->assignStudentFee($params); }
}
