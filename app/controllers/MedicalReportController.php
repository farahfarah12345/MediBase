<?php
// app/controllers/MedicalReportController.php
// One controller for admin / doctor / nurse (manage) and patient (read-only, own, non-private).
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/export.php';
require_once __DIR__ . '/../models/MedicalReportModel.php';
require_once __DIR__ . '/../models/PatientModel.php';
require_once __DIR__ . '/../models/NotificationModel.php';

class MedicalReportController {
    private MedicalReportModel $reports;
    private PatientModel $patients;
    private string $role;
    private int $userId;
    private string $base;

    /** @param string $role  the role whose pages these are: admin|doctor|nurse|patient */
    public function __construct(string $role) {
        requireRole($role);
        requireProfileComplete();
        $this->role     = $role;
        $this->userId   = (int)$_SESSION['user_id'];
        $this->base     = BASE_URL . '/public/' . $role;
        $this->reports  = new MedicalReportModel();
        $this->patients = new PatientModel();
    }

    /* ── permissions ───────────────────────────────────── */
    private function isStaff(): bool { return $this->role !== 'patient'; }
    private function seesPrivate(): bool { return in_array($this->role, ['admin','doctor'], true); }

    private function ownPatient(): ?array {
        return $this->role === 'patient' ? $this->patients->findByUserId($this->userId) : null;
    }

    private function canView(array $r): bool {
        if ($r['is_private'] && !$this->seesPrivate()) return false;
        if ($this->role === 'patient') return (int)$r['patient_user_id'] === $this->userId;
        return true;
    }

    private function canEdit(array $r): bool {
        return $this->role === 'admin'
            || ($this->isStaff() && (int)$r['added_by'] === $this->userId);
    }

    private function layout(string $title, string $view, array $vars = []): void {
        $vars += ['role' => $this->role, 'base' => $this->base];
        $pageTitle = $title;
        extract($vars, EXTR_SKIP);
        include __DIR__ . '/../views/shared/header.php';
        include __DIR__ . '/../views/reports/' . $view;
        include __DIR__ . '/../views/shared/footer.php';
    }

    private function deny(): never {
        http_response_code(403);
        include __DIR__ . '/../views/shared/403.php';
        exit;
    }

    private function notFound(string $msg = 'Report not found.'): never {
        flash('error', $msg);
        redirect($this->base . '/medical-reports.php');
    }

    private function loadViewable(): array {
        $r = $this->reports->findById((int)($_GET['id'] ?? 0));
        if (!$r) $this->notFound();
        if (!$this->canView($r)) $this->deny();
        return $r;
    }

    /* ── list ──────────────────────────────────────────── */
    private function filters(): array {
        $f = [
            'report_type' => in_array($_GET['report_type'] ?? '', REPORT_TYPES, true) ? $_GET['report_type'] : '',
            'added_role'  => in_array($_GET['added_role'] ?? '', ['doctor','nurse','admin'], true) ? $_GET['added_role'] : '',
            'patient_id'  => (int)($_GET['patient_id'] ?? 0),
            'q'           => trim((string)($_GET['q'] ?? '')),
            'include_private' => $this->seesPrivate(),
        ];
        if ($this->role === 'patient') {
            $own = $this->ownPatient();
            $f['patient_id'] = $own ? (int)$own['patient_id'] : -1;
            $f['include_private'] = false;
        }
        return $f;
    }

    public function index(): void {
        $f       = $this->filters();
        $reports = $f['patient_id'] === -1 ? [] : $this->reports->getAll($f);
        $this->layout($this->role === 'patient' ? 'My Reports' : 'Medical Reports', 'list.php', [
            'reports'  => $reports, 'filters' => $f,
            'patients' => $this->isStaff() ? $this->patients->getAll() : [],
            'success'  => getFlash('success'), 'error' => getFlash('error'),
        ]);
    }

    /* ── add / edit ────────────────────────────────────── */
    public function form(): void {
        if (!$this->isStaff()) $this->deny();
        $report = null;
        if (!empty($_GET['id'])) {
            $report = $this->reports->findById((int)$_GET['id']);
            if (!$report) $this->notFound();
            if (!$this->canView($report) || !$this->canEdit($report)) $this->deny();
        }
        $this->layout($report ? 'Edit Medical Report' : 'Add Medical Report', 'form.php', [
            'report'   => $report,
            'patients' => $this->patients->getAll(),
            'preselect'=> (int)($_GET['patient_id'] ?? 0),
            'success'  => getFlash('success'), 'error' => getFlash('error'),
        ]);
    }

    public function save(): void {
        if (!$this->isStaff()) $this->deny();
        verifyCsrf();
        $id       = (int)($_POST['report_id'] ?? 0);
        $existing = null;
        if ($id) {
            $existing = $this->reports->findById($id);
            if (!$existing) $this->notFound();
            if (!$this->canView($existing) || !$this->canEdit($existing)) $this->deny();
        }
        $back = $this->base . '/medical-report-form.php' . ($id ? "?id=$id" : '');

        $txt = fn(string $k, int $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
        $d = [
            'report_type'  => in_array($_POST['report_type'] ?? '', REPORT_TYPES, true) ? $_POST['report_type'] : '',
            'title'        => $txt('title', 250),
            'description'  => $txt('description', 20000),
            'symptoms'     => $txt('symptoms', 20000),
            'doctor_notes' => $txt('doctor_notes', 20000),
            'nurse_notes'  => $txt('nurse_notes', 20000),
            'visit_date'   => (string)($_POST['visit_date'] ?? ''),
            // only admin/doctor may mark a report private (they are the ones who can see it)
            'is_private'   => $this->seesPrivate() && !empty($_POST['is_private']) ? 1 : 0,
        ];
        $errors = [];
        if ($d['report_type'] === '') $errors[] = 'Choose a report type.';
        if ($d['title'] === '')       $errors[] = 'Title is required.';
        $dt = DateTime::createFromFormat('Y-m-d', $d['visit_date']);
        if (!$dt || $dt->format('Y-m-d') !== $d['visit_date']) $errors[] = 'Enter a valid visit date.';
        elseif ($d['visit_date'] > date('Y-m-d', strtotime('+1 day'))) $errors[] = 'Visit date cannot be in the future.';

        $patientId = $existing ? (int)$existing['patient_id'] : (int)($_POST['patient_id'] ?? 0);
        $patient   = $patientId ? $this->patients->findById($patientId) : null;
        if (!$patient) $errors[] = 'Select a patient.';

        $file = null;
        if (!$errors) {
            [$file, $fileErr] = $this->handleUpload();
            if ($fileErr) $errors[] = $fileErr;
        }
        if ($errors) {
            if ($file) @unlink(UPLOAD_DIR . basename($file['path']));
            flash('error', implode('<br>', array_map('e', $errors)));
            redirect($back . (!$id && $patientId ? '?patient_id=' . $patientId : ''));
        }
        if ($file) { $d['file_upload'] = $file['path']; $d['file_type'] = $file['type']; }

        if ($existing) {
            $this->reports->update($id, $d);
            if ($file && !empty($existing['file_upload']))
                @unlink(UPLOAD_DIR . basename($existing['file_upload']));
            auditLog('UPDATE_MEDICAL_REPORT', 'medical_reports', $id);
            flash('success', 'Report updated.');
            redirect($this->base . '/medical-report-view.php?id=' . $id);
        }
        $d += ['patient_id' => $patientId, 'added_by' => $this->userId, 'added_role' => $this->role];
        $newId = $this->reports->create($d);
        auditLog('ADD_MEDICAL_REPORT', 'medical_reports', $newId, null,
                 ['patient_id' => $patientId, 'type' => $d['report_type']]);
        if (!$d['is_private'])
            (new NotificationModel())->create((int)$patient['user_id'], 'system', 'New medical report',
                'A new report "' . $d['title'] . '" was added to your record.', $newId);
        flash('success', 'Report added.');
        redirect($this->base . '/medical-report-view.php?id=' . $newId);
    }

    /** @return array{0:?array{path:string,type:string},1:?string} [file, error] */
    private function handleUpload(): array {
        $f = $_FILES['file_upload'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
        if ($f['error'] !== UPLOAD_ERR_OK)
            return [null, in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'File too large. Max 5 MB.' : 'File upload failed. Try again.'];
        if ($f['size'] > UPLOAD_MAX_BYTES) return [null, 'File too large. Max 5 MB.'];
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, UPLOAD_ALLOWED_EXT, true)) return [null, 'Invalid file type. Only PDF, JPG or PNG allowed.'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $okMime = ['pdf'=>['application/pdf'], 'jpg'=>['image/jpeg'], 'jpeg'=>['image/jpeg'], 'png'=>['image/png']];
        if (!in_array($mime, $okMime[$ext], true)) return [null, 'File content does not match its extension.'];
        if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) return [null, 'Upload folder is not writable.'];
        $name = 'report_' . bin2hex(random_bytes(12)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) return [null, 'Could not save the uploaded file.'];
        return [['path' => 'uploads/medical/' . $name, 'type' => $ext === 'jpeg' ? 'jpg' : $ext], null];
    }

    /* ── view / delete ─────────────────────────────────── */
    public function view(): void {
        $r = $this->loadViewable();
        $this->layout('Medical Report', 'view.php', [
            'report' => $r, 'canEdit' => $this->canEdit($r),
            'success' => getFlash('success'), 'error' => getFlash('error'),
        ]);
    }

    public function delete(): void {
        if (!$this->isStaff()) $this->deny();
        verifyCsrf();
        $r = $this->reports->findById((int)($_POST['report_id'] ?? 0));
        if (!$r) $this->notFound();
        if (!$this->canView($r) || !$this->canEdit($r)) $this->deny();
        $this->reports->delete((int)$r['report_id']);
        if (!empty($r['file_upload'])) @unlink(UPLOAD_DIR . basename($r['file_upload']));
        auditLog('DELETE_MEDICAL_REPORT', 'medical_reports', (int)$r['report_id'], ['title' => $r['title']]);
        flash('success', 'Report deleted.');
        redirect($this->base . '/medical-reports.php');
    }

    /* ── full patient history ──────────────────────────── */
    public function history(): void {
        if ($this->role === 'patient') {
            $p = $this->ownPatient();
            if (!$p) $this->notFound('No patient profile found.');
        } else {
            $p = $this->patients->findById((int)($_GET['patient_id'] ?? 0));
            if (!$p) $this->notFound('Patient not found.');
        }
        $this->layout('Medical History', 'history.php', [
            'patient'  => $p,
            'timeline' => $this->reports->getTimeline((int)$p['patient_id'], $this->seesPrivate()),
        ]);
    }

    /* ── CSV export (staff) ────────────────────────────── */
    public function exportCsv(): never {
        if (!$this->isStaff()) $this->deny();
        $rows = [];
        foreach ($this->reports->getAll($this->filters()) as $r)
            $rows[] = ['RPT-' . $r['report_id'], $r['patient_uid'], $r['patient_name'], $r['report_type'],
                       $r['title'], $r['added_by_name'], $r['added_role'], $r['visit_date'],
                       $r['file_upload'] ? 'Yes' : 'No', $r['is_private'] ? 'Yes' : 'No'];
        auditLog('EXPORT_MEDICAL_REPORTS', 'medical_reports', null, null, ['rows' => count($rows)]);
        sendCsv('medical_reports_' . date('Y-m-d') . '.csv',
            ['Report ID','Patient ID','Patient Name','Report Type','Title','Added By','Role','Visit Date','Has File','Private'],
            $rows);
    }

    /* ── file download (permission-checked) ────────────── */
    public function download(): never {
        $r = $this->loadViewable();
        $name = basename((string)$r['file_upload']);
        $path = UPLOAD_DIR . $name;
        if ($name === '' || !is_file($path)) { http_response_code(404); exit('File not found.'); }
        $types = ['pdf'=>'application/pdf', 'jpg'=>'image/jpeg', 'png'=>'image/png'];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="report-' . (int)$r['report_id'] . '.' . $ext . '"');
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'");
        readfile($path);
        exit;
    }

    /* ── printable page (single report or whole history) ── */
    public function printPage(): void {
        $user = currentUser();
        if (!empty($_GET['patient_id']) || ($this->role === 'patient' && isset($_GET['history']))) {
            $p = $this->role === 'patient' ? $this->ownPatient() : $this->patients->findById((int)$_GET['patient_id']);
            if (!$p) $this->notFound('Patient not found.');
            $title = 'Patient Medical History';
            $timeline = $this->reports->getTimeline((int)$p['patient_id'], $this->seesPrivate());
            $report = null;
        } else {
            $report = $this->loadViewable();
            $p = $this->patients->findById((int)$report['patient_id']);
            $title = 'Medical Report RPT-' . $report['report_id'];
            $timeline = [];
        }
        $roleName = $this->role;
        include __DIR__ . '/../views/reports/print.php';
    }
}
