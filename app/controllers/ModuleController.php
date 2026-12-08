<?php
// app/controllers/ModuleController.php — shared plumbing for the role-aware v2.1 modules
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/export.php';
require_once __DIR__ . '/../models/NotificationModel.php';
require_once __DIR__ . '/../models/PatientModel.php';

abstract class ModuleController {
    /** Roles allowed to use this module at all */
    protected const ROLES = ['admin', 'doctor', 'nurse', 'patient'];
    /** View folder under app/views/ */
    protected const VIEWS = '';

    protected string $role;
    protected int $userId;
    protected string $base;
    protected PatientModel $patients;

    public function __construct(string $role) {
        requireRole($role);
        if (!in_array($role, static::ROLES, true)) $this->deny();
        requireProfileComplete();
        $this->role     = $role;
        $this->userId   = (int)$_SESSION['user_id'];
        $this->base     = BASE_URL . '/public/' . $role;
        $this->patients = new PatientModel();
    }

    protected function isStaff(): bool { return $this->role !== 'patient'; }
    protected function isClinical(): bool { return in_array($this->role, ['doctor', 'nurse'], true); }
    protected function seesPrivate(): bool { return in_array($this->role, ['admin', 'doctor'], true); }

    protected function ownPatient(): ?array {
        return $this->role === 'patient' ? $this->patients->findByUserId($this->userId) : null;
    }

    protected function layout(string $title, string $view, array $vars = []): void {
        $vars += ['role' => $this->role, 'base' => $this->base];
        $pageTitle = $title;
        extract($vars, EXTR_SKIP);
        include __DIR__ . '/../views/shared/header.php';
        include __DIR__ . '/../views/' . static::VIEWS . '/' . $view;
        include __DIR__ . '/../views/shared/footer.php';
    }

    protected function deny(): never {
        http_response_code(403);
        include __DIR__ . '/../views/shared/403.php';
        exit;
    }

    protected function back(string $page, string $key, string $msg): never {
        flash($key, $msg);
        redirect($this->base . '/' . $page);
    }

    protected function postOnly(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->deny();
        verifyCsrf();
    }

    protected function txt(string $key, int $max): string {
        return mb_substr(trim((string)($_POST[$key] ?? '')), 0, $max);
    }
}
