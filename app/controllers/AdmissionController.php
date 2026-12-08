<?php
// app/controllers/AdmissionController.php
// Admissions + emergency admissions + recovery tracking + emergency access (quick patient history).
// doctor/nurse: admit, record recovery updates, discharge   admin: view/export   patient: own, read-only
require_once __DIR__ . '/ModuleController.php';
require_once __DIR__ . '/../models/AdmissionModel.php';
require_once __DIR__ . '/../models/MedicalReportModel.php';

class AdmissionController extends ModuleController {
    protected const VIEWS = 'admissions';
    private AdmissionModel $adm;

    public function __construct(string $role) {
        parent::__construct($role);
        $this->adm = new AdmissionModel();
    }

    private function canView(array $a): bool {
        return $this->role !== 'patient' || (int)$a['patient_user_id'] === $this->userId;
    }

    private function load(): array {
        $a = $this->adm->findById((int)($_GET['id'] ?? $_POST['admission_id'] ?? 0));
        if (!$a) $this->back('admissions.php', 'error', 'Admission not found.');
        if (!$this->canView($a)) $this->deny();
        return $a;
    }

    private function filters(): array {
        $f = [
            'status' => in_array($_GET['status'] ?? '', ['Admitted', 'Discharged'], true) ? $_GET['status'] : '',
            'type'   => in_array($_GET['type'] ?? '', ['Regular', 'Emergency'], true) ? $_GET['type'] : '',
            'q'      => trim((string)($_GET['q'] ?? '')),
            'patient_id' => (int)($_GET['patient_id'] ?? 0),
        ];
        if ($this->role === 'patient') {
            $own = $this->ownPatient();
            $f['patient_id'] = $own ? (int)$own['patient_id'] : -1;
        }
        return $f;
    }

    public function index(): void {
        $f = $this->filters();
        $this->layout($this->role === 'patient' ? 'My Admissions' : 'Admissions', 'list.php', [
            'admissions' => $f['patient_id'] === -1 ? [] : $this->adm->getAll($f),
            'filters' => $f, 'success' => getFlash('success'), 'error' => getFlash('error'),
        ]);
    }

    public function form(): void {
        if (!$this->isClinical()) $this->deny();
        $pid = (int)($_GET['patient_id'] ?? 0);
        $this->layout('Admit Patient', 'form.php', [
            'patients' => $this->patients->getAll(), 'preselect' => $pid,
            'consultations' => $pid ? $this->adm->consultationsFor($pid) : [],
            'type' => ($_GET['type'] ?? '') === 'Emergency' ? 'Emergency' : 'Regular',
            'error' => getFlash('error'),
        ]);
    }

    public function save(): void {
        if (!$this->isClinical()) $this->deny();
        $this->postOnly();
        $pid  = (int)($_POST['patient_id'] ?? 0);
        $type = ($_POST['admission_type'] ?? '') === 'Emergency' ? 'Emergency' : 'Regular';
        $lvl  = in_array($_POST['emergency_level'] ?? '', ADMISSION_LEVELS, true) ? $_POST['emergency_level'] : '';
        $d = [
            'patient_id' => $pid, 'admission_type' => $type, 'emergency_level' => $lvl,
            'admission_reason' => $this->txt('admission_reason', 5000),
            'room_number' => $this->txt('room_number', 20),
            'consultation_id' => (int)($_POST['consultation_id'] ?? 0), 'admitted_by' => $this->userId,
        ];
        $errors = [];
        $patient = $pid ? $this->patients->findById($pid) : null;
        if (!$patient) $errors[] = 'Select a patient.';
        if ($d['admission_reason'] === '') $errors[] = 'Reason for admission is required.';
        if ($type === 'Emergency' && $lvl === '') $errors[] = 'Choose an emergency level.';
        if ($patient && ($active = $this->adm->activeForPatient($pid)))
            $errors[] = 'This patient is already admitted (ADM-' . (int)$active['admission_id'] . '). Discharge them first.';
        if ($patient && $d['consultation_id'] && !$this->adm->consultationBelongsTo($d['consultation_id'], $pid))
            $errors[] = 'That consultation does not belong to this patient.';
        if ($errors) {
            flash('error', implode('<br>', array_map('e', $errors)));
            redirect($this->base . '/admission-form.php?' . http_build_query(array_filter(['patient_id' => $pid, 'type' => $type])));
        }
        $id = $this->adm->create($d);
        auditLog($type === 'Emergency' ? 'EMERGENCY_ADMISSION' : 'ADMIT_PATIENT', 'admissions', $id, null,
                 ['patient_id' => $pid, 'level' => $lvl ?: null]);
        (new NotificationModel())->create((int)$patient['user_id'], 'system', 'You were admitted',
            ($type === 'Emergency' ? 'Emergency admission' : 'Admission') . ' ADM-' . $id . ' was recorded.', $id);
        $this->back('admission-view.php?id=' . $id, 'success', ($type === 'Emergency' ? 'Emergency admission' : 'Admission') . ' recorded.');
    }

    public function view(): void {
        $a = $this->load();
        $this->layout('Admission ADM-' . (int)$a['admission_id'], 'view.php', [
            'adm' => $a, 'updates' => $this->adm->updates((int)$a['admission_id']),
            'canManage' => $this->isClinical() && $a['status'] === 'Admitted',
            'success' => getFlash('success'), 'error' => getFlash('error'),
        ]);
    }

    public function addUpdate(): void {
        if (!$this->isClinical()) $this->deny();
        $this->postOnly();
        $a = $this->load();
        $page = 'admission-view.php?id=' . (int)$a['admission_id'];
        if ($a['status'] !== 'Admitted') $this->back($page, 'error', 'This patient has already been discharged.');
        $note = $this->txt('note', 5000);
        $cond = in_array($_POST['condition_status'] ?? '', ADMISSION_CONDITIONS, true) ? $_POST['condition_status'] : null;
        if ($note === '') $this->back($page, 'error', 'Write a note for the recovery update.');
        $this->adm->addUpdate((int)$a['admission_id'], $note, $cond, $this->userId);
        auditLog('ADMISSION_UPDATE', 'admissions', (int)$a['admission_id']);
        $this->back($page, 'success', 'Recovery update saved.');
    }

    public function discharge(): void {
        if (!$this->isClinical()) $this->deny();
        $this->postOnly();
        $a = $this->load();
        $page = 'admission-view.php?id=' . (int)$a['admission_id'];
        if (!$this->adm->discharge((int)$a['admission_id'], $this->txt('discharge_notes', 5000)))
            $this->back($page, 'error', 'This patient has already been discharged.');
        auditLog('DISCHARGE_PATIENT', 'admissions', (int)$a['admission_id']);
        (new NotificationModel())->create((int)$a['patient_user_id'], 'system', 'You were discharged',
            'Admission ADM-' . (int)$a['admission_id'] . ' was closed.', (int)$a['admission_id']);
        $this->back($page, 'success', 'Patient discharged.');
    }

    public function exportCsv(): never {
        if (!$this->isStaff()) $this->deny();
        $rows = [];
        foreach ($this->adm->getAll($this->filters()) as $a)
            $rows[] = ['ADM-' . $a['admission_id'], $a['patient_uid'], $a['patient_name'], $a['admission_type'],
                       $a['emergency_level'] ?? '', $a['admission_reason'], $a['room_number'] ?? '',
                       $a['admission_date'], $a['discharge_date'] ?? '', $a['status'], $a['admitted_by_name']];
        auditLog('EXPORT_ADMISSIONS', 'admissions', null, null, ['rows' => count($rows)]);
        sendCsv('admissions_' . date('Y-m-d') . '.csv',
            ['Admission ID','Patient ID','Patient','Type','Emergency Level','Reason','Room','Admitted','Discharged','Status','Admitted By'],
            $rows);
    }

    /** Emergency access: find a patient fast and see what a clinician needs, instantly. Every view is audited. */
    public function emergency(): void {
        if (!$this->isStaff()) $this->deny();
        $q = trim((string)($_GET['q'] ?? ''));
        $card = null;
        if (!empty($_GET['patient_id'])) {
            $p = $this->patients->findById((int)$_GET['patient_id']);
            if ($p) {
                $pid = (int)$p['patient_id'];
                auditLog('EMERGENCY_ACCESS', 'patients', $pid);
                $card = [
                    'patient'   => $p,
                    'allergies' => $this->patients->getAllergies($pid),
                    'active'    => $this->adm->activeForPatient($pid),
                    'recent'    => array_slice((new MedicalReportModel())->getTimeline($pid, $this->seesPrivate()), 0, 6),
                ];
            }
        }
        $this->layout('Emergency Access', 'emergency.php', [
            'q' => $q, 'results' => $q !== '' ? $this->adm->searchPatients($q) : [], 'card' => $card,
        ]);
    }
}
