<?php
// app/models/AttendanceModel.php — staff (doctor/nurse) attendance
require_once __DIR__ . '/../../config/db.php';

class AttendanceModel {
    private PDO $db;
    public function __construct() { $this->db = getDB(); }

    /** Automated check-in: called when a doctor/nurse logs in. First login of the day only. */
    public function recordLogin(int $userId): void {
        $now = date('H:i:s');
        $status = $now > ATTENDANCE_LATE_AFTER ? 'Late' : 'Present';
        $this->db->prepare(
            'INSERT IGNORE INTO `attendance` (user_id, attendance_date, check_in, status, source)
             VALUES (?, ?, ?, ?, \'auto\')')
        ->execute([$userId, date('Y-m-d'), $now, $status]);
    }

    /** @return bool true if a check-out time was recorded */
    public function checkOut(int $userId): bool {
        $st = $this->db->prepare(
            'UPDATE `attendance` SET check_out = ?
             WHERE user_id = ? AND attendance_date = ? AND check_in IS NOT NULL');
        $st->execute([date('H:i:s'), $userId, date('Y-m-d')]);
        return $st->rowCount() > 0;
    }

    public function manualMark(int $userId, string $date, string $status, ?string $in, ?string $out,
                               ?string $note, int $markedBy): void {
        $this->db->prepare(
            'INSERT INTO `attendance` (user_id, attendance_date, check_in, check_out, status, source, note, marked_by)
             VALUES (?,?,?,?,?,\'manual\',?,?)
             ON DUPLICATE KEY UPDATE check_in = VALUES(check_in), check_out = VALUES(check_out),
                 status = VALUES(status), source = \'manual\', note = VALUES(note), marked_by = VALUES(marked_by)')
        ->execute([$userId, $date, $in ?: null, $out ?: null, $status, $note ?: null, $markedBy]);
    }

    /** Doctors and nurses (user ids + names) */
    public function staff(): array {
        return $this->db->query(
            "SELECT user_id, full_name, employee_id, department, 'doctor' AS staff_role FROM `doctors`
             UNION ALL
             SELECT user_id, full_name, employee_id, department, 'nurse' AS staff_role FROM `nurses`
             ORDER BY staff_role, full_name")->fetchAll();
    }

    public function isStaff(int $userId): bool {
        foreach ($this->staff() as $s) if ((int)$s['user_id'] === $userId) return true;
        return false;
    }

    /** Every staff member with their record for $date (NULL fields = not marked). */
    public function forDate(string $date): array {
        $st = $this->db->prepare(
            "SELECT s.user_id, s.full_name, s.employee_id, s.department, s.staff_role,
                    a.status, a.check_in, a.check_out, a.source, a.note
             FROM (SELECT user_id, full_name, employee_id, department, 'doctor' AS staff_role FROM `doctors`
                   UNION ALL
                   SELECT user_id, full_name, employee_id, department, 'nurse' FROM `nurses`) s
             LEFT JOIN `attendance` a ON a.user_id = s.user_id AND a.attendance_date = ?
             ORDER BY s.staff_role, s.full_name");
        $st->execute([$date]);
        return $st->fetchAll();
    }

    /** Per-staff counts for a month (YYYY-MM). */
    public function monthSummary(string $month): array {
        $st = $this->db->prepare(
            "SELECT s.user_id, s.full_name, s.employee_id, s.staff_role,
                    SUM(a.status = 'Present') AS present, SUM(a.status = 'Late') AS late,
                    SUM(a.status = 'Absent')  AS absent,  SUM(a.status = 'Leave') AS on_leave,
                    COUNT(a.attendance_id) AS days_recorded
             FROM (SELECT user_id, full_name, employee_id, 'doctor' AS staff_role FROM `doctors`
                   UNION ALL
                   SELECT user_id, full_name, employee_id, 'nurse' FROM `nurses`) s
             LEFT JOIN `attendance` a ON a.user_id = s.user_id AND DATE_FORMAT(a.attendance_date,'%Y-%m') = ?
             GROUP BY s.user_id, s.full_name, s.employee_id, s.staff_role
             ORDER BY s.staff_role, s.full_name");
        $st->execute([$month]);
        return $st->fetchAll();
    }

    public function mine(int $userId, string $month): array {
        $st = $this->db->prepare(
            "SELECT * FROM `attendance` WHERE user_id = ? AND DATE_FORMAT(attendance_date,'%Y-%m') = ?
             ORDER BY attendance_date DESC");
        $st->execute([$userId, $month]);
        return $st->fetchAll();
    }

    public function today(int $userId): ?array {
        $st = $this->db->prepare('SELECT * FROM `attendance` WHERE user_id = ? AND attendance_date = ?');
        $st->execute([$userId, date('Y-m-d')]);
        return $st->fetch() ?: null;
    }

    /** Detailed rows for CSV export. $userId null = everyone. */
    public function records(string $month, ?int $userId = null): array {
        $sql = "SELECT a.attendance_date, s.full_name, s.employee_id, s.staff_role,
                       a.status, a.check_in, a.check_out, a.source, a.note
                FROM `attendance` a
                JOIN (SELECT user_id, full_name, employee_id, 'doctor' AS staff_role FROM `doctors`
                      UNION ALL SELECT user_id, full_name, employee_id, 'nurse' FROM `nurses`) s
                  ON s.user_id = a.user_id
                WHERE DATE_FORMAT(a.attendance_date,'%Y-%m') = ?" . ($userId ? ' AND a.user_id = ?' : '')
             . ' ORDER BY a.attendance_date, s.full_name';
        $st = $this->db->prepare($sql);
        $st->execute($userId ? [$month, $userId] : [$month]);
        return $st->fetchAll();
    }

    public function presentToday(): int {
        $st = $this->db->prepare("SELECT COUNT(*) FROM `attendance` WHERE attendance_date = ? AND status IN ('Present','Late')");
        $st->execute([date('Y-m-d')]);
        return (int)$st->fetchColumn();
    }
}
