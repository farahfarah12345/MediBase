<?php
// app/models/PatientModel.php
require_once __DIR__ . '/../../config/db.php';

class PatientModel {
    private PDO $db;
    public function __construct() { $this->db = getDB(); }

    public function create(array $d): int {
        $uid = $this->generateUid();
        $st = $this->db->prepare(
            'INSERT INTO `patients`
               (user_id, patient_uid, full_name, email, role, illness,
                course, year_level, contact_number)
             VALUES (?,?,?,?,?,?,?,?,?)');
        $role = in_array($d['role'] ?? '', PATIENT_ROLES, true) ? $d['role'] : 'student';
        $st->execute([
            $d['user_id'], $uid, $d['full_name'], $d['email'],
            $role, ($d['illness'] ?? '') !== '' ? $d['illness'] : null,
            $d['course'], $d['year_level'], $d['contact_number'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    private function generateUid(): string {
        $year = date('Y');
        $st = $this->db->prepare(
            "SELECT COUNT(*) FROM `patients` WHERE patient_uid LIKE ?");
        $st->execute(["PAT-$year-%"]);
        $n = (int)$st->fetchColumn() + 1;
        return sprintf('PAT-%s-%03d', $year, $n);
    }

    public function findByUserId(int $userId): ?array {
        $st = $this->db->prepare(
            'SELECT s.*, u.email AS user_email, u.is_first_login,
                    u.address AS user_address, u.gender, u.date_of_birth
             FROM `patients` s
             JOIN `user` u ON u.user_id = s.user_id
             WHERE s.user_id = ? LIMIT 1');
        $st->execute([$userId]);
        return $st->fetch() ?: null;
    }

    public function findById(int $patientId): ?array {
        $st = $this->db->prepare(
            'SELECT s.*, u.email AS user_email, u.gender, u.date_of_birth,
                    u.address AS user_address, u.department
             FROM `patients` s
             JOIN `user` u ON u.user_id = s.user_id
             WHERE s.patient_id = ? LIMIT 1');
        $st->execute([$patientId]);
        return $st->fetch() ?: null;
    }

    public function updateProfile(int $userId, array $d): void {
        $this->db->prepare(
            'UPDATE `patients`
             SET full_name=?, course=?, year_level=?, contact_number=?,
                 blood_group=?, emergency_contact_name=?, emergency_contact_phone=?,
                 medical_history=?
             WHERE user_id=?')
        ->execute([
            $d['full_name'],  $d['course'],       $d['year_level'],
            $d['contact_number'], $d['blood_group'] ?? null,
            $d['emergency_contact_name'] ?? null,
            $d['emergency_contact_phone'] ?? null,
            $d['medical_history'] ?? null,
            $userId,
        ]);
    }

    /** Patients may update their own known-illness field from their profile. */
    public function updateIllness(int $userId, string $illness): void {
        $this->db->prepare('UPDATE `patients` SET illness=? WHERE user_id=?')
                 ->execute([$illness !== '' ? $illness : null, $userId]);
    }

    /* ── Allergies ─────────────────────────────────────── */
    public function getAllergies(int $patientId): array {
        $st = $this->db->prepare(
            'SELECT a.allergy_id, a.name, pai.level
             FROM `patient_allergy_info` pai
             JOIN `allergy` a ON a.allergy_id = pai.allergy_id
             WHERE pai.patient_id = ?');
        $st->execute([$patientId]);
        return $st->fetchAll();
    }

    public function getAllAllergyOptions(): array {
        return $this->db->query(
            'SELECT * FROM `allergy` ORDER BY name')->fetchAll();
    }

    public function saveAllergies(int $patientId, array $allergyIds, array $levels): void {
        $this->db->prepare('DELETE FROM `patient_allergy_info` WHERE patient_id = ?')
                 ->execute([$patientId]);
        if (empty($allergyIds)) return;
        $st = $this->db->prepare(
            'INSERT INTO `patient_allergy_info` (patient_id, allergy_id, level) VALUES (?,?,?)');
        foreach ($allergyIds as $i => $aid) {
            $level = $levels[$i] ?? 'Mild';
            $st->execute([$patientId, (int)$aid, $level]);
        }
    }

    public function getAll(): array {
        return $this->db->query(
            'SELECT s.patient_id, s.user_id, s.patient_uid, s.full_name, s.email, s.role,
                    s.illness, s.course, s.year_level, s.contact_number, s.blood_group,
                    s.created_at, u.is_first_login, u.gender, u.date_of_birth,
                    u.department
             FROM `patients` s
             JOIN `user` u ON u.user_id = s.user_id
             ORDER BY s.full_name')->fetchAll();
    }

    public function searchByUid(string $uid): ?array {
        $st = $this->db->prepare(
            'SELECT s.*, u.email AS user_email
             FROM `patients` s
             JOIN `user` u ON u.user_id = s.user_id
             WHERE s.patient_uid = ? LIMIT 1');
        $st->execute([$uid]);
        return $st->fetch() ?: null;
    }

    public function isEmailTaken(string $email): bool {
        $st = $this->db->prepare('SELECT COUNT(*) FROM `patients` WHERE email = ?');
        $st->execute([$email]);
        return (int)$st->fetchColumn() > 0;
    }

    /* ── v2: admin edit / delete / counts ───────────────── */
    public function updateByAdmin(int $patientId, array $d): void {
        $role = in_array($d['role'] ?? '', PATIENT_ROLES, true) ? $d['role'] : 'student';
        $this->db->prepare(
            'UPDATE `patients`
             SET full_name=?, role=?, illness=?, course=?, year_level=?,
                 contact_number=?, blood_group=?, medical_history=?
             WHERE patient_id=?')
        ->execute([
            $d['full_name'], $role,
            ($d['illness'] ?? '') !== '' ? $d['illness'] : null,
            $d['course'] ?: null, $d['year_level'] ?: null,
            $d['contact_number'] ?: null, $d['blood_group'] ?: null,
            $d['medical_history'] ?: null,
            $patientId,
        ]);
        // keep the login-account name in step
        $this->db->prepare(
            'UPDATE `user` u JOIN `patients` p ON p.user_id = u.user_id
             SET u.full_name = ? WHERE p.patient_id = ?')
        ->execute([$d['full_name'], $patientId]);
    }

    /** Deleting the user row cascades to patients and all their records. */
    public function deleteWithAccount(int $patientId): bool {
        $p = $this->findById($patientId);
        if (!$p) return false;
        $this->db->prepare('DELETE FROM `user` WHERE user_id = ?')->execute([$p['user_id']]);
        return true;
    }

    public function countAll(): int {
        return (int)$this->db->query('SELECT COUNT(*) FROM `patients`')->fetchColumn();
    }

    /** [role => count] for the doughnut chart */
    public function countByPatientRole(): array {
        $out = [];
        foreach ($this->db->query(
            'SELECT role, COUNT(*) AS n FROM `patients` GROUP BY role')->fetchAll() as $r)
            $out[$r['role']] = (int)$r['n'];
        return $out;
    }

    /** New patient registrations per month, last 6 months (area chart) */
    public function registrationsByMonth(): array {
        return $this->db->query(
            "SELECT DATE_FORMAT(created_at,'%b %Y') AS month, COUNT(*) AS total
             FROM `patients`
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
             GROUP BY DATE_FORMAT(created_at,'%Y-%m'), DATE_FORMAT(created_at,'%b %Y')
             ORDER BY DATE_FORMAT(created_at,'%Y-%m')")->fetchAll();
    }
}
