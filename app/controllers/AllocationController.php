<?php
// app/controllers/AllocationController.php — hygiene-item (sanitary pad) distribution with usage limits
// nurse: issue + history   admin: reporting dashboard   patient: own history and remaining allowance
require_once __DIR__ . '/ModuleController.php';
require_once __DIR__ . '/../models/AllocationModel.php';

class AllocationController extends ModuleController {
    protected const ROLES = ['admin', 'nurse', 'patient'];
    protected const VIEWS = 'allocations';
    private AllocationModel $alloc;

    public function __construct(string $role) {
        parent::__construct($role);
        $this->alloc = new AllocationModel();
    }

    private function filters(): array {
        $f = ['q' => trim((string)($_GET['q'] ?? '')), 'patient_id' => (int)($_GET['patient_id'] ?? 0), 'from' => '', 'to' => ''];
        foreach (['from', 'to'] as $k) {
            $d = (string)($_GET[$k] ?? '');
            $x = DateTime::createFromFormat('Y-m-d', $d);
            if ($x && $x->format('Y-m-d') === $d) $f[$k] = $d;
        }
        if ($this->role === 'patient') {
            $own = $this->ownPatient();
            $f['patient_id'] = $own ? (int)$own['patient_id'] : -1;
        }
        return $f;
    }

    public function index(): void {
        $f = $this->filters();
        $vars = [
            'rows' => $f['patient_id'] === -1 ? [] : $this->alloc->getAll($f), 'filters' => $f,
            'limit' => ALLOCATION_MONTHLY_LIMIT, 'success' => getFlash('success'), 'error' => getFlash('error'),
        ];
        if ($this->role === 'patient') {
            $own = $this->ownPatient();
            $vars['remaining'] = $own ? $this->alloc->remaining((int)$own['patient_id']) : 0;
            $vars['used'] = $own ? $this->alloc->usedThisMonth((int)$own['patient_id']) : 0;
        } else {
            $vars['summary'] = $this->alloc->thisMonthSummary();
            $vars['monthly'] = $this->alloc->monthlyReport();
        }
        if ($this->role === 'nurse') {
            $pid = (int)($_GET['patient_id'] ?? 0);
            $vars['patients'] = $this->patients->getAll();
            $vars['items']    = $this->alloc->items();
            $vars['preselect'] = $pid;
            $vars['remainingFor'] = $pid ? $this->alloc->remaining($pid) : null;
        }
        $this->layout($this->role === 'patient' ? 'My Allocations' : 'Allocation', $this->role . '.php', $vars);
    }

    public function issue(): void {
        if ($this->role !== 'nurse') $this->deny();
        $this->postOnly();
        $pid  = (int)($_POST['patient_id'] ?? 0);
        $item = $this->alloc->item((int)($_POST['medicine_id'] ?? 0));
        $qty  = (int)($_POST['quantity_issued'] ?? 0);
        $back = 'allocations.php' . ($pid ? '?patient_id=' . $pid : '');
        $patient = $pid ? $this->patients->findById($pid) : null;
        if (!$patient) $this->back($back, 'error', 'Select a patient.');
        if (!$item)    $this->back($back, 'error', 'Choose an item to issue.');
        if ($item['expiry_date'] && $item['expiry_date'] < date('Y-m-d')) $this->back($back, 'error', 'That stock has expired and cannot be issued.');
        [$ok, $msg, $id] = $this->alloc->issue($pid, (int)$item['medicine_id'], $qty, $this->userId, $this->txt('notes', 250));
        if (!$ok) $this->back($back, 'error', $msg);
        auditLog('ISSUE_ALLOCATION', 'allocations', $id, null, ['patient_id' => $pid, 'item' => $item['medicine_name'], 'qty' => $qty]);
        $this->back($back, 'success', sprintf('Issued %d × %s to %s. %d left this month.', $qty, $item['medicine_name'],
            html_entity_decode($patient['full_name'], ENT_QUOTES), $this->alloc->remaining($pid)));
    }

    public function exportCsv(): never {
        if (!$this->isStaff()) $this->deny();
        $rows = [];
        foreach ($this->alloc->getAll($this->filters()) as $r)
            $rows[] = ['DST-' . $r['distribution_id'], $r['distribution_date'], $r['patient_uid'], html_entity_decode($r['patient_name'], ENT_QUOTES),
                       $r['medicine_name'], $r['quantity_issued'], $r['unit'], $r['issued_by_name'], $r['notes'] ?? ''];
        sendCsv('allocations_' . date('Y-m-d') . '.csv',
            ['Distribution ID','Date','Patient ID','Patient','Item','Quantity','Unit','Issued By','Notes'], $rows);
    }
}
