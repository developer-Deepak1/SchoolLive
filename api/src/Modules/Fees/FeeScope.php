<?php
namespace SchoolLive\Modules\Fees;

use PDO;

/** Ownership checks for the fee administration module; no client-supplied tenant context. */
final class FeeScope
{
    public function __construct(private PDO $db) {}

    public static function context(array $actor): array
    {
        if (!in_array($actor['role'] ?? null, ['client_admin', 'super_admin'], true)) {
            throw new FeeScopeException('Forbidden', 403);
        }
        $school = (int)($actor['school_id'] ?? 0);
        $year = (int)($actor['AcademicYearID'] ?? 0);
        if ($school <= 0 || $year <= 0) {
            throw new FeeScopeException('School and academic year required', 403);
        }
        return [$school, $year];
    }

    private function row(string $sql, array $params): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new FeeScopeException('Record not found', 404);
        }
        return $row;
    }

    public function year(int $school, int $year): void
    {
        $this->row('SELECT AcademicYearID FROM Tm_AcademicYears WHERE SchoolID = ? AND AcademicYearID = ? AND IsActive = 1', [$school, $year]);
    }

    public function fee(int $school, int $year, int $id): array
    {
        return $this->row('SELECT * FROM Tx_fees WHERE SchoolID = ? AND AcademicYearID = ? AND FeeID = ?', [$school, $year, $id]);
    }

    public function policy(int $school, int $year, int $id): array
    {
        return $this->row('SELECT * FROM Tx_fine_policies WHERE SchoolID = ? AND AcademicYearID = ? AND FinePolicyID = ?', [$school, $year, $id]);
    }

    public function student(int $school, int $year, int $id): array
    {
        return $this->row('SELECT * FROM Tx_Students WHERE SchoolID = ? AND AcademicYearID = ? AND StudentID = ?', [$school, $year, $id]);
    }

    public function classSection(int $school, int $year, int $class, int $section): void
    {
        $this->row('SELECT ClassID FROM Tx_Classes WHERE SchoolID = ? AND AcademicYearID = ? AND ClassID = ?', [$school, $year, $class]);
        if ($section !== 0) {
            $this->row('SELECT SectionID FROM Tx_Sections WHERE SchoolID = ? AND AcademicYearID = ? AND ClassID = ? AND SectionID = ?', [$school, $year, $class, $section]);
        }
    }

    public function mapping(int $fee, int $id): array
    {
        return $this->row('SELECT * FROM Tx_fee_class_section_mapping WHERE FeeID = ? AND MappingID = ?', [$fee, $id]);
    }

    /** Validate and lock the ledger and its owning student and fee during a MySQL payment transaction. */
    public function ledger(int $school, int $year, int $id, bool $lock = false): array
    {
        $sql = 'SELECT sf.* FROM Tx_student_fees sf
            JOIN Tx_Students st ON st.StudentID = sf.StudentID AND st.SchoolID = sf.SchoolID
            JOIN Tx_fees f ON f.FeeID = sf.FeeID AND f.SchoolID = sf.SchoolID AND f.AcademicYearID = st.AcademicYearID
            WHERE sf.SchoolID = ? AND f.AcademicYearID = ? AND sf.StudentFeeID = ?';
        if ($lock && $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $sql .= ' FOR UPDATE';
        }
        return $this->row($sql, [$school, $year, $id]);
    }
}
