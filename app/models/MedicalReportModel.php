<?php
// app/models/MedicalReportModel.php
require_once __DIR__ . '/../../config/db.php';

class MedicalReportModel {
    private PDO $db;
    public function __construct() { $this->db = getDB(); }

    /**
     * $filters: patient_id, report_type, added_role, q (title/patient search),
     *           include_private (bool, default false)
     */
    public function getAll(array $filters = []): array {
        $where = []; $params = [];
        if (!empty($filters['patient_id']))  { $where[] = 'mr.patient_id = ?';  $params[] = (int)$filters['patient_id']; }
        if (!empty($filters['report_type'])) { $where[] = 'mr.report_type = ?'; $params[] = $filters['report_type']; }
        if (!empty($filters['added_role']))  { $where[] = 'mr.added_role = ?';  $params[] = $filters['added_role']; }
        if (!empty($filters['q'])) {
            $where[] = '(mr.title LIKE ? OR p.full_name LIKE ? OR p.patient_uid LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        if (empty($filters['include_private'])) $where[] = 'mr.is_private = 0';
        $sql = 'SELECT mr.*, p.full_name AS patient_name, p.patient_uid,
                       COALESCE(u.full_name, \'(deleted account)\') AS added_by_name
                FROM `medical_reports` mr
                JOIN `patients` p ON p.patient_id = mr.patient_id
                LEFT JOIN `user` u ON u.user_id   = mr.added_by'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY mr.visit_date DESC, mr.report_id DESC';
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function findById(int $id): ?array {
        $st = $this->db->prepare(
            'SELECT mr.*, p.full_name AS patient_name, p.patient_uid, p.user_id AS patient_user_id,
                    p.blood_group, p.role AS patient_role, p.illness,
                    COALESCE(u.full_name, \'(deleted account)\') AS added_by_name
             FROM `medical_reports` mr
             JOIN `patients` p ON p.patient_id = mr.patient_id
             LEFT JOIN `user` u ON u.user_id   = mr.added_by
             WHERE mr.report_id = ? LIMIT 1');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function create(array $d): int {
        $this->db->prepare(
            'INSERT INTO `medical_reports`
               (patient_id, report_type, title, description, symptoms, doctor_notes,
                nurse_notes, file_upload, file_type, added_by, added_role, visit_date, is_private)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $d['patient_id'], $d['report_type'], $d['title'],
            $d['description'] ?: null, $d['symptoms'] ?: null,
            $d['doctor_notes'] ?: null, $d['nurse_notes'] ?: null,
            $d['file_upload'] ?? null, $d['file_type'] ?? null,
            $d['added_by'], $d['added_role'], $d['visit_date'],
            !empty($d['is_private']) ? 1 : 0,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /** Updates text fields; the file is only replaced when $d['file_upload'] is set. */
    public function update(int $id, array $d): void {
        $sql = 'UPDATE `medical_reports` SET
                  report_type=?, title=?, description=?, symptoms=?, doctor_notes=?,
                  nurse_notes=?, visit_date=?, is_private=?';
        $p = [
            $d['report_type'], $d['title'], $d['description'] ?: null,
            $d['symptoms'] ?: null, $d['doctor_notes'] ?: null, $d['nurse_notes'] ?: null,
            $d['visit_date'], !empty($d['is_private']) ? 1 : 0,
        ];
        if (!empty($d['file_upload'])) {
            $sql .= ', file_upload=?, file_type=?';
            array_push($p, $d['file_upload'], $d['file_type']);
        }
        $sql .= ' WHERE report_id=?';
        $p[] = $id;
        $this->db->prepare($sql)->execute($p);
    }

    public function delete(int $id): void {
        $this->db->prepare('DELETE FROM `medical_reports` WHERE report_id=?')->execute([$id]);
    }

    public function countAll(): int {
        return (int)$this->db->query('SELECT COUNT(*) FROM `medical_reports`')->fetchColumn();
    }

    /** Reports per type (dashboard bar chart) */
    public function countByType(): array {
        $out = [];
        foreach ($this->db->query(
            'SELECT report_type, COUNT(*) AS n FROM `medical_reports`
             GROUP BY report_type ORDER BY n DESC')->fetchAll() as $r)
            $out[$r['report_type']] = (int)$r['n'];
        return $out;
    }

    /**
     * FULL patient history as one timeline: reports + consultations (with
     * prescriptions) + lab tests + follow-ups, newest first.
     * Each item: date, kind, title, body[], by, report_id|null
     */
    public function getTimeline(int $patientId, bool $includePrivate): array {
        $items = [];

        foreach ($this->getAll(['patient_id' => $patientId, 'include_private' => $includePrivate]) as $r) {
            $body = [];
            foreach (['description'=>'Description','symptoms'=>'Symptoms',
                      'doctor_notes'=>'Doctor notes','nurse_notes'=>'Nurse notes'] as $k => $label)
                if (!empty($r[$k])) $body[$label] = $r[$k];
            $items[] = ['date'=>$r['visit_date'], 'kind'=>'Report', 'sub'=>$r['report_type'],
                        'title'=>$r['title'], 'body'=>$body, 'by'=>$r['added_by_name'],
                        'report_id'=>(int)$r['report_id'], 'has_file'=>!empty($r['file_upload']),
                        'private'=>(bool)$r['is_private']];
        }

        $st = $this->db->prepare(
            'SELECT c.*, d.full_name AS doctor_name FROM `consultations` c
             JOIN `doctors` d ON d.doctor_id = c.doctor_id
             WHERE c.patient_id = ?');
        $st->execute([$patientId]);
        $rx = $this->db->prepare(
            'SELECT m.medicine_name, pr.dosage_amount, pr.dosage_unit, pr.frequency, pr.duration
             FROM `prescriptions` pr JOIN `medicines` m ON m.medicine_id = pr.medicine_id
             WHERE pr.consultation_id = ?');
        foreach ($st->fetchAll() as $c) {
            $body = [];
            if (!empty($c['diagnosis']))          $body['Diagnosis'] = $c['diagnosis'];
            if (!empty($c['consultation_notes'])) $body['Notes']     = $c['consultation_notes'];
            $rx->execute([$c['consultation_id']]);
            $lines = [];
            foreach ($rx->fetchAll() as $p)
                $lines[] = trim($p['medicine_name'].' '.rtrim(rtrim((string)$p['dosage_amount'],'0'),'.')
                          .' '.$p['dosage_unit'].' — '.$p['frequency'].' for '.$p['duration']);
            if ($lines) $body['Prescription'] = implode("\n", $lines);
            $items[] = ['date'=>$c['consultation_date'], 'kind'=>'Consultation', 'sub'=>'',
                        'title'=>'Consultation with '.$c['doctor_name'], 'body'=>$body,
                        'by'=>$c['doctor_name'], 'report_id'=>null, 'has_file'=>false, 'private'=>false];
        }

        $st = $this->db->prepare(
            'SELECT lt.*, d.full_name AS doctor_name FROM `lab_tests` lt
             JOIN `doctors` d ON d.doctor_id = lt.doctor_id WHERE lt.patient_id = ?');
        $st->execute([$patientId]);
        foreach ($st->fetchAll() as $t) {
            $body = ['Status' => $t['status']];
            if (!empty($t['result'])) $body['Result'] = $t['result'];
            $items[] = ['date'=>$t['result_date'] ?: $t['request_date'], 'kind'=>'Lab Test', 'sub'=>'',
                        'title'=>$t['test_name'], 'body'=>$body, 'by'=>$t['doctor_name'],
                        'report_id'=>null, 'has_file'=>false, 'private'=>false];
        }

        $st = $this->db->prepare(
            'SELECT f.*, d.full_name AS doctor_name FROM `follow_ups` f
             JOIN `doctors` d ON d.doctor_id = f.doctor_id WHERE f.patient_id = ?');
        $st->execute([$patientId]);
        foreach ($st->fetchAll() as $f) {
            $body = ['Status' => $f['status']];
            if (!empty($f['notes'])) $body['Notes'] = $f['notes'];
            $items[] = ['date'=>$f['followup_date'], 'kind'=>'Follow-up', 'sub'=>'',
                        'title'=>'Follow-up with '.$f['doctor_name'], 'body'=>$body,
                        'by'=>$f['doctor_name'], 'report_id'=>null, 'has_file'=>false, 'private'=>false];
        }

        usort($items, fn($a, $b) => strcmp((string)$b['date'], (string)$a['date']));
        return $items;
    }
}
