<?php
// app/models/ReportModel.php — the four dashboard outputs shown in the paper (Fig. 6)
require_once __DIR__ . '/../../config/db.php';

class ReportModel {
    private PDO $db;
    public function __construct() { $this->db = getDB(); }

    /** Fig. 6a: appointments grouped by the patient's academic department (a university
     *  health center has no clinical specialty departments, so we group by who is being served) */
    public function appointmentsByDepartment(): array {
        return $this->db->query(
            "SELECT COALESCE(NULLIF(TRIM(u.department),''), NULLIF(TRIM(p.course),''), 'Unassigned') AS department, COUNT(*) AS total
             FROM `appointments` a
             JOIN `patients` p ON p.patient_id = a.patient_id
             JOIN `user` u     ON u.user_id    = p.user_id
             GROUP BY 1 ORDER BY total DESC, department")->fetchAll();
    }

    /** Last $months month starts, oldest first: [['ym'=>'2026-07','label'=>'Jul 2026','start'=>..,'end'=>..], ...] */
    private function months(int $months): array {
        $out = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $first = strtotime("first day of -$i month 00:00:00");
            $out[] = ['ym' => date('Y-m', $first), 'label' => date('M Y', $first),
                      'start' => date('Y-m-d', $first), 'next' => date('Y-m-d', strtotime('+1 month', $first))];
        }
        return $out;
    }

    private function count(string $sql, array $p): int {
        $st = $this->db->prepare($sql); $st->execute($p); return (int)$st->fetchColumn();
    }

    /** Fig. 6b: total patients (cumulative) and new registrations per month */
    public function patientGrowth(int $months = 6): array {
        $rows = [];
        foreach ($this->months($months) as $m) {
            $rows[] = [
                'label' => $m['label'],
                'total' => $this->count('SELECT COUNT(*) FROM `patients` WHERE created_at < ?', [$m['next']]),
                'new'   => $this->count('SELECT COUNT(*) FROM `patients` WHERE created_at >= ? AND created_at < ?', [$m['start'], $m['next']]),
            ];
        }
        return $rows;
    }

    /** Fig. 6c: report types, top $top by count with the rest grouped as "Other" */
    public function reportTypeDistribution(int $top = 6): array {
        $rows = $this->db->query(
            'SELECT report_type, COUNT(*) AS n FROM `medical_reports` GROUP BY report_type ORDER BY n DESC, report_type')->fetchAll();
        $out = []; $other = 0;
        foreach ($rows as $i => $r) {
            if ($i < $top) $out[$r['report_type']] = (int)$r['n'];
            else $other += (int)$r['n'];
        }
        if ($other) $out['Other'] = ($out['Other'] ?? 0) + $other;
        return $out;
    }

    /** Fig. 6d: monthly summary table, newest first */
    public function monthlySummary(int $months = 6): array {
        $rows = [];
        foreach ($this->months($months) as $m) {
            $rows[] = [
                'month'        => date('F Y', strtotime($m['start'])),
                'patients'     => $this->count('SELECT COUNT(*) FROM `patients` WHERE created_at < ?', [$m['next']]),
                'appointments' => $this->count('SELECT COUNT(*) FROM `appointments` WHERE appointment_date >= ? AND appointment_date < ?', [$m['start'], $m['next']]),
                'reports'      => $this->count('SELECT COUNT(*) FROM `medical_reports` WHERE visit_date >= ? AND visit_date < ?', [$m['start'], $m['next']]),
                'lab_tests'    => $this->count('SELECT COUNT(*) FROM `lab_tests` WHERE request_date >= ? AND request_date < ?', [$m['start'], $m['next']]),
            ];
        }
        return array_reverse($rows);
    }
}
