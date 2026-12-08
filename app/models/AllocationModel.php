<?php
// app/models/AllocationModel.php — distribution of hygiene items (e.g. sanitary pads) with a monthly limit
require_once __DIR__ . '/../../config/db.php';

class AllocationModel {
    private PDO $db;
    public function __construct() { $this->db = getDB(); }

    /** Inventory items that can be issued through Allocation. */
    public function items(): array {
        $st = $this->db->prepare('SELECT * FROM `medicines` WHERE category = ? ORDER BY medicine_name');
        $st->execute([ALLOCATION_ITEM_CATEGORY]);
        return $st->fetchAll();
    }

    public function item(int $id): ?array {
        $st = $this->db->prepare('SELECT * FROM `medicines` WHERE medicine_id = ? AND category = ?');
        $st->execute([$id, ALLOCATION_ITEM_CATEGORY]);
        return $st->fetch() ?: null;
    }

    public function usedThisMonth(int $patientId): int {
        $st = $this->db->prepare(
            "SELECT COALESCE(SUM(quantity_issued),0) FROM `allocations`
             WHERE patient_id = ? AND DATE_FORMAT(distribution_date,'%Y-%m') = ?");
        $st->execute([$patientId, date('Y-m')]);
        return (int)$st->fetchColumn();
    }

    public function remaining(int $patientId): int {
        return max(0, ALLOCATION_MONTHLY_LIMIT - $this->usedThisMonth($patientId));
    }

    /**
     * Issue stock to a patient. Enforces the monthly limit and available stock atomically.
     * @return array{0:bool,1:string,2:?int} [ok, message, distribution_id]
     */
    public function issue(int $patientId, int $medicineId, int $qty, int $issuedBy, ?string $notes): array {
        if ($qty < 1) return [false, 'Quantity must be at least 1.', null];
        $this->db->beginTransaction();
        try {
            // serialise concurrent issues for the same patient so the limit cannot be exceeded
            $this->db->prepare('SELECT patient_id FROM `patients` WHERE patient_id = ? FOR UPDATE')->execute([$patientId]);
            $used = $this->usedThisMonth($patientId);
            if ($used + $qty > ALLOCATION_MONTHLY_LIMIT) {
                $this->db->rollBack();
                return [false, sprintf('Monthly limit reached: this patient has already received %d of %d this month (%d left).',
                        $used, ALLOCATION_MONTHLY_LIMIT, max(0, ALLOCATION_MONTHLY_LIMIT - $used)), null];
            }
            $st = $this->db->prepare(
                'UPDATE `medicines` SET quantity = quantity - ? WHERE medicine_id = ? AND quantity >= ?');
            $st->execute([$qty, $medicineId, $qty]);
            if ($st->rowCount() < 1) {
                $this->db->rollBack();
                return [false, 'Not enough stock to issue that quantity.', null];
            }
            $this->db->prepare(
                'INSERT INTO `allocations` (patient_id, medicine_id, quantity_issued, distribution_date, issued_by, notes)
                 VALUES (?,?,?,?,?,?)')
            ->execute([$patientId, $medicineId, $qty, date('Y-m-d'), $issuedBy, $notes ?: null]);
            $id = (int)$this->db->lastInsertId();
            $this->db->commit();
            return [true, 'Issued.', $id];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function getAll(array $f = []): array {
        $where = []; $p = [];
        if (!empty($f['patient_id'])) { $where[] = 'al.patient_id = ?'; $p[] = (int)$f['patient_id']; }
        if (!empty($f['from']))       { $where[] = 'al.distribution_date >= ?'; $p[] = $f['from']; }
        if (!empty($f['to']))         { $where[] = 'al.distribution_date <= ?'; $p[] = $f['to']; }
        if (!empty($f['q'])) {
            $where[] = '(pt.full_name LIKE ? OR pt.patient_uid LIKE ?)';
            $like = '%' . $f['q'] . '%'; array_push($p, $like, $like);
        }
        $st = $this->db->prepare(
            'SELECT al.*, pt.full_name AS patient_name, pt.patient_uid, m.medicine_name, m.unit,
                    COALESCE(u.full_name, \'(deleted account)\') AS issued_by_name
             FROM `allocations` al
             JOIN `patients`  pt ON pt.patient_id  = al.patient_id
             JOIN `medicines` m  ON m.medicine_id  = al.medicine_id
             LEFT JOIN `user` u  ON u.user_id      = al.issued_by'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY al.distribution_date DESC, al.distribution_id DESC LIMIT 1000');
        $st->execute($p);
        return $st->fetchAll();
    }

    /** Reporting dashboard: totals for the current month */
    public function thisMonthSummary(): array {
        $st = $this->db->prepare(
            "SELECT COALESCE(SUM(quantity_issued),0) AS issued, COUNT(DISTINCT patient_id) AS patients,
                    COUNT(*) AS transactions
             FROM `allocations` WHERE DATE_FORMAT(distribution_date,'%Y-%m') = ?");
        $st->execute([date('Y-m')]);
        $row = $st->fetch();
        $stock = $this->db->prepare('SELECT COALESCE(SUM(quantity),0) FROM `medicines` WHERE category = ?');
        $stock->execute([ALLOCATION_ITEM_CATEGORY]);
        $row['stock'] = (int)$stock->fetchColumn();
        return $row;
    }

    /** Last 6 months: month, patients served, units issued */
    public function monthlyReport(): array {
        $out = [];
        for ($i = 0; $i < 6; $i++) {
            $ym = date('Y-m', strtotime("first day of -$i month"));
            $st = $this->db->prepare(
                "SELECT COUNT(DISTINCT patient_id) AS patients, COALESCE(SUM(quantity_issued),0) AS issued
                 FROM `allocations` WHERE DATE_FORMAT(distribution_date,'%Y-%m') = ?");
            $st->execute([$ym]);
            $r = $st->fetch();
            $out[] = ['month' => date('F Y', strtotime($ym . '-01')), 'patients' => (int)$r['patients'], 'issued' => (int)$r['issued']];
        }
        return $out;
    }
}
