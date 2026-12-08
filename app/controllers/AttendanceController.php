<?php
// app/controllers/AttendanceController.php — staff (doctor/nurse) attendance
// Check-in is automatic at login (see AuthController); staff check out here; admin reviews and can correct records.
require_once __DIR__ . '/ModuleController.php';
require_once __DIR__ . '/../models/AttendanceModel.php';

class AttendanceController extends ModuleController {
    protected const ROLES = ['admin', 'doctor', 'nurse'];
    protected const VIEWS = 'attendance';
    private AttendanceModel $att;

    public function __construct(string $role) {
        parent::__construct($role);
        $this->att = new AttendanceModel();
    }

    private function validDate(string $d): bool {
        $x = DateTime::createFromFormat('Y-m-d', $d);
        return $x && $x->format('Y-m-d') === $d;
    }
    private function month(): string {
        $m = (string)($_GET['month'] ?? '');
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m) ? $m : date('Y-m');
    }

    public function index(): void {
        $month = $this->month();
        $common = ['month' => $month, 'success' => getFlash('success'), 'error' => getFlash('error')];
        if ($this->role === 'admin') {
            $date = $this->validDate((string)($_GET['date'] ?? '')) ? $_GET['date'] : date('Y-m-d');
            $this->layout('Staff Attendance', 'admin.php', $common + [
                'date' => $date, 'rows' => $this->att->forDate($date), 'summary' => $this->att->monthSummary($month),
            ]);
            return;
        }
        $this->layout('My Attendance', 'mine.php', $common + [
            'today' => $this->att->today($this->userId), 'records' => $this->att->mine($this->userId, $month),
        ]);
    }

    public function checkout(): void {
        if (!$this->isClinical()) $this->deny();
        $this->postOnly();
        $this->att->checkOut($this->userId)
            ? $this->back('attendance.php', 'success', 'Checked out at ' . date('H:i') . '.')
            : $this->back('attendance.php', 'error', 'No check-in found for today.');
    }

    /** Admin: create or correct a record */
    public function mark(): void {
        if ($this->role !== 'admin') $this->deny();
        $this->postOnly();
        $uid  = (int)($_POST['user_id'] ?? 0);
        $date = (string)($_POST['attendance_date'] ?? '');
        $st   = (string)($_POST['status'] ?? '');
        $in   = trim((string)($_POST['check_in'] ?? ''));
        $out  = trim((string)($_POST['check_out'] ?? ''));
        $back = 'attendance.php?date=' . urlencode($this->validDate($date) ? $date : date('Y-m-d'));
        if (!$this->att->isStaff($uid)) $this->back($back, 'error', 'Choose a doctor or nurse.');
        if (!$this->validDate($date) || $date > date('Y-m-d')) $this->back($back, 'error', 'Enter a valid date that is not in the future.');
        if (!in_array($st, ['Present', 'Late', 'Absent', 'Leave'], true)) $this->back($back, 'error', 'Choose a status.');
        foreach ([$in, $out] as $t)
            if ($t !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t)) $this->back($back, 'error', 'Times must look like 09:15.');
        if ($in !== '' && $out !== '' && $out < $in) $this->back($back, 'error', 'Check-out cannot be before check-in.');
        $this->att->manualMark($uid, $date, $st, $in ? $in . ':00' : null, $out ? $out . ':00' : null,
                               $this->txt('note', 250), $this->userId);
        auditLog('MARK_ATTENDANCE', 'attendance', null, null, ['user_id' => $uid, 'date' => $date, 'status' => $st]);
        $this->back($back, 'success', 'Attendance saved.');
    }

    public function exportCsv(): never {
        $month = $this->month();
        $rows = [];
        foreach ($this->att->records($month, $this->role === 'admin' ? null : $this->userId) as $r)
            $rows[] = [$r['attendance_date'], $r['full_name'], $r['employee_id'], ucfirst($r['staff_role']),
                       $r['status'], $r['check_in'] ?? '', $r['check_out'] ?? '', $r['source'], $r['note'] ?? ''];
        sendCsv("attendance_$month.csv",
            ['Date','Name','Employee ID','Role','Status','Check In','Check Out','Source','Note'], $rows);
    }
}
