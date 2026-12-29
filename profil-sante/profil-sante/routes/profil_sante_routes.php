<?php
declare(strict_types=1);

/**
 * MODULE PROFIL SANTÉ : profil et consultations du patient, espace professionnel, vue d'ensemble admin.
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/HealthProfileController.php';
require_once __DIR__ . '/../controllers/ConsultationController.php';

/** Redirige avec un message d'erreur. */
$flashRedirect = static function (string $target, string $message): void {
    $_SESSION['hippocrates_errors'] = [$message];
    header('Location: index.php?action=' . $target);
    exit;
};

/** Connexion et inscription locales : inutiles si l'on est déjà connecté ou si le module « utilisateurs » s'en charge. */
$versCompte = static function (string $url) use ($accueil): void {
    if (Security::currentUserId() > 0 || Hippo::estInstalle('utilisateurs')) {
        header('Location: ' . (Security::currentUserId() > 0 ? 'index.php?action=' . $accueil : $url));
        exit;
    }
};

switch ($action) {
    /* ------------------ Authentification ------------------ */
    case 'mod1_login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            AuthController::login();
        }
        $versCompte(Hippo::urlConnexion('mod1_login'));
        $pageTitle = 'Connexion — Hippocrates';
        $viewMode  = 'login';
        require __DIR__ . '/../views/front/auth.php';
        $routeHandled = true;
        break;

    case 'mod1_register':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            AuthController::register();
        }
        $versCompte(Hippo::urlInscription('mod1_register'));
        $pageTitle = 'Inscription — Hippocrates';
        $viewMode  = 'register';
        require __DIR__ . '/../views/front/auth.php';
        $routeHandled = true;
        break;

    case 'mod1_logout':
        AuthController::logout();
        break;

    /* ------------------ Ordonnance imprimable (patient ou médecin concerné) ------------------ */
    case 'mod1_prescription':
        Security::requireAuth();
        $consultation = ConsultationController::findPrescription((int)($_GET['id'] ?? 0), Security::currentUserId());
        if ($consultation === null) {
            $flashRedirect($accueil, 'Cette ordonnance est introuvable.');
        }
        $pageTitle = 'Ordonnance — Hippocrates';
        require __DIR__ . '/../views/front/prescription.php';
        $routeHandled = true;
        break;

    /* ------------------ FRONT OFFICE : profil santé & consultations du patient ------------------ */
    case 'mod1_profile':
    case 'mod1_consultation_edit':
        Security::requireAuth();
        if (Security::currentRole() === 'admin') {
            // L'administrateur n'a pas de profil santé : il voit la liste des consultations.
            header('Location: index.php?action=mod1_admin_consultations');
            exit;
        }
        $userId           = Security::currentUserId();
        $pageTitle        = 'Mon profil santé — Hippocrates';
        $profile          = HealthProfileController::findProfile($userId);
        $editConsultation = null;
        if ($action === 'mod1_consultation_edit') {
            $editConsultation = ConsultationController::findEditableForPatient((int)($_GET['id'] ?? 0), $userId);
            if ($editConsultation === null) {
                $flashRedirect('mod1_profile', 'Cette consultation est introuvable ou ne peut plus être modifiée.');
            }
        }
        // Un médecin ne peut pas se choisir lui-même comme médecin traitant.
        $doctors = array_values(array_filter(
            HealthProfileController::allDoctors(),
            static fn (UserModel $d): bool => $d->getId() !== $userId
        ));
        $consultations = ($profile !== null && $profile->getId() !== null)
            ? ConsultationController::forProfile($profile->getId())
            : [];
        require __DIR__ . '/../views/front/health_profile.php';
        $routeHandled = true;
        break;

    case 'mod1_profile_save':
        HealthProfileController::saveProfile();
        break;

    case 'mod1_profile_delete':
        HealthProfileController::deleteProfile();
        break;

    case 'mod1_consultation_create':
        ConsultationController::createForPatient();
        break;

    case 'mod1_consultation_update':
        ConsultationController::updateForPatient();
        break;

    case 'mod1_consultation_delete':
        ConsultationController::deleteForPatient();
        break;

    /* ------------------ BACK OFFICE PROFESSIONNEL : consultations + infos patients ------------------ */
    case 'mod1_pro_consultations':
    case 'mod1_pro_consultation_edit':
        Security::requireRole('professionnel');
        $doctorId         = Security::currentUserId();
        $pageTitle        = 'Mes consultations — Espace professionnel';
        $editConsultation = null;
        if ($action === 'mod1_pro_consultation_edit') {
            $editConsultation = ConsultationController::findOwnedByDoctor((int)($_GET['id'] ?? 0), $doctorId);
            if ($editConsultation === null) {
                $flashRedirect('mod1_pro_consultations', 'Consultation introuvable ou non autorisée.');
            }
        }
        $consultations = ConsultationController::forDoctor($doctorId);
        $stats         = ConsultationController::doctorStats($doctorId);
        $patients      = ConsultationController::patientsWithProfile($doctorId);
        require __DIR__ . '/../views/back/pro_consultations.php';
        $routeHandled = true;
        break;

    case 'mod1_pro_consultation_create':
        ConsultationController::createForDoctor();
        break;

    case 'mod1_pro_consultation_update':
        ConsultationController::updateForDoctor();
        break;

    case 'mod1_pro_consultation_delete':
        ConsultationController::deleteForDoctor();
        break;

    /* ------------------ BACK OFFICE ADMIN : vue d'ensemble des consultations ------------------ */
    case 'mod1_admin_consultations':
        Security::requireRole('admin');
        $pageTitle     = 'Consultations — Administration';
        $consultations = ConsultationController::all();
        require __DIR__ . '/../views/back/admin_consultations.php';
        $routeHandled = true;
        break;

    case 'mod1_admin_consultations_export':
        ConsultationController::export();
        break;
}
