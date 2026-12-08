<?php
// app/models/AdmissionModel.php — admissions, emergency admissions, recovery tracking
require_once __DIR__ . '/../../config/db.php';

class AdmissionModel {
    private PDO $db;
    public function __construct() { $this->db = getDB(); }

    public function getAll(array $f = []): array {
        $where = []; $p = [];
        if (!empty($f['status']))     { $where[] = 'a.status = ?';         $p[] = $f['status']; }
        if (!empty($f['type']))       { $where[] = 'a.admission_type = ?'; $p[] = $f['type']; }
        if (!empty($f['patient_id'])) { $where[] = 'a.patient_id = ?';     $p[] = (int)$f['patient_id']; }
        if (!empty($f['q'])) {
            $where[] = '(pt.full_name LIKE ? OR pt.patient_uid LIKE ? OR a.room_number LIKE ?)';
            $like = '%' . $f['q'] . '%'; array_push($p, $like, $like, $like);
        }
        $st = $this->db->prepare(
            'SELECT a.*, pt.full_name AS patient_name, pt.patient_uid,
                    COALESCE(u.full_name, \'(deleted account)\') AS admitted_by_name
             FROM `admissions` a
             JOIN `patients` pt ON pt.patient_id = a.patient_id
             LEFT JOIN `user` u ON u.user_id = a.admitted_by'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY (a.status = \'Admitted\') DESC, a.admission_date DESC');
        $st->execute($p);
        return $st->fetchAll();
    }

    public function findById(int $id): ?array {
        $st = $this->db->prepare(
            'SELECT a.*, pt.full_name AS patient_name, pt.patient_uid, pt.user_id AS patient_user_id,
                    pt.blood_group, pt.illness,
                    COALESCE(u.full_name, \'(deleted account)\') AS admitted_by_name
             FROM `admissions` a
             JOIN `patients` pt ON pt.patient_id = a.patient_id
             LEFT JOIN `user` u ON u.user_id = a.admitted_by
             WHERE a.admission_id = ? LIMIT 1');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function activeForPatient(int $patientId): ?array {
        $st = $this->db->prepare(
            'SELECT * FROM `admissions` WHERE patient_id = ? AND status = \'Admitted\' LIMIT 1');
        $st->execute([$patientId]);
        return $st->fetch() ?: null;
    }

    public function create(array $d): int {
        $this->db->prepare(
            'INSERT INTO `admissions`
               (patient_id, consultation_id, admitted_by, admission_date, admission_reason,
                admission_type, emergency_level, room_number)
             VALUES (?,?,?,NOW(),?,?,?,?)')
        ->execute([
            $d['patient_id'], $d['consultation_id'] ?: null, $d['admitted_by'],
            $d['admission_reason'], $d['admission_type'],
            $d['admission_type'] === 'Emergency' ? $d['emergency_level'] : null,
            $d['room_number'] ?: null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function consultationsFor(int $patientId): array {
        $st = $this->db->prepare(
            'SELECT consultation_id, consultation_date, diagnosis FROM `consultations`
             WHERE patient_id = ? ORDER BY consultation_date DESC LIMIT 20');
        $st->execute([$patientId]);
        return $st->fetchAll();
    }

    public function consultationBelongsTo(int $consultationId, int $patientId): bool {
        $st = $this->db->prepare('SELECT 1 FROM `consultations` WHERE consultation_id = ? AND patient_id = ?');
        $st->execute([$consultationId, $patientId]);
        return (bool)$st->fetchColumn();
    }

    public function updates(int $admissionId): array {
        $st = $this->db->prepare(
            'SELECT au.*, COALESCE(u.full_name, \'(deleted account)\') AS by_name
             FROM `admission_updates` au LEFT JOIN `user` u ON u.user_id = au.recorded_by
             WHERE au.admission_id = ? ORDER BY au.created_at DESC, au.update_id DESC');
        $st->execute([$admissionId]);
        return $st->fetchAll();
    }

    public function addUpdate(int $admissionId, string $note, ?string $condition, int $userId): void {
        $this->db->prepare(
            'INSERT INTO `admission_updates` (admission_id, note, condition_status, recorded_by)
             VALUES (?,?,?,?)')
        ->execute([$admissionId, $note, $condition, $userId]);
    }

    /** @return bool true if the patient was actually discharged (was still admitted) */
    public function discharge(int $id, ?string $notes): bool {
        $st = $this->db->prepare(
            'UPDATE `admissions` SET status = \'Discharged\', discharge_date = NOW(), discharge_notes = ?
             WHERE admission_id = ? AND status = \'Admitted\'');
        $st->execute([$notes ?: null, $id]);
        return $st->rowCount() > 0;
    }

    public function countActive(): int {
        return (int)$this->db->query("SELECT COUNT(*) FROM `admissions` WHERE status = 'Admitted'")->fetchColumn();
    }

    /** Quick patient lookup for the emergency-access page */
    public function searchPatients(string $q): array {
        $like = '%' . $q . '%';
        $st = $this->db->prepare(
            'SELECT patient_id, patient_uid, full_name, role, blood_group, contact_number
             FROM `patients`
             WHERE full_name LIKE ? OR patient_uid LIKE ? OR contact_number LIKE ? OR email LIKE ?
             ORDER BY full_name LIMIT 20');
        $st->execute([$like, $like, $like, $like]);
        return $st->fetchAll();
    }
}
