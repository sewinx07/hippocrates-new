<?php
declare(strict_types=1);

if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/GrvController.php';
require_once __DIR__ . '/../views/layouts/helpers.php';

switch ($action) {
    /* ---------------- Front Office public (visiteurs et patients) ---------------- */
    case 'home':
        Security::redirectAdmin('grv_admin_dashboard');
        if (Security::hasRole('professionnel')) {
            header('Location: index.php?action=grv_doctor_dashboard');
            exit;
        }
        // Visiteur qui voulait réserver avant de se connecter : retour au médecin choisi.
        if (Security::hasRole('user') && ($wanted = (int)($_SESSION['book_after_login'] ?? 0)) > 0) {
            unset($_SESSION['book_after_login']);
            header('Location: index.php?action=grv_book&doctor_id=' . $wanted);
            exit;
        }
        $pageTitle = 'Hippocrates - Prenez rendez-vous avec un médecin';
        $directory = GrvController::doctorDirectory();
        $specialties = GrvController::doctorSpecialties();
        $governorates = array_keys(GrvController::governorates());
        require __DIR__ . '/../views/front/front_home.php';
        $routeHandled = true;
        break;

    case 'grv_doctors':
        Security::redirectAdmin('grv_admin_doctors');
        $pageTitle = 'Trouver un médecin - Hippocrates';
        $q = Validator::query('q');
        $specialty = Validator::query('specialty');
        $governorate = Validator::query('governorate', 50);
        $directory = GrvController::doctorDirectory($q, $specialty, $governorate);
        $specialties = GrvController::doctorSpecialties();
        $governorates = array_keys(GrvController::governorates());
        require __DIR__ . '/../views/front/front_doctors.php';
        $routeHandled = true;
        break;

    case 'grv_doctor':
        Security::redirectAdmin('grv_admin_doctors');
        $doctor = GrvController::findDoctor(Validator::id($_GET['id'] ?? null));
        if ($doctor === null) {
            Security::addToast('error', 'Médecin introuvable', 'Le médecin demandé n\'existe pas.');
            header('Location: index.php?action=grv_doctors');
            exit;
        }
        $location = GrvController::findDoctorLocationByDoctor((int)$doctor->getId());
        $pageTitle = $doctor->getName() . ' - Hippocrates';
        require __DIR__ . '/../views/front/front_doctor.php';
        $routeHandled = true;
        break;

    case 'grv_book':
        $doctorId = Validator::id($_GET['doctor_id'] ?? null);
        if (!Security::isAuthenticated()) {
            if ($doctorId > 0) { $_SESSION['book_after_login'] = $doctorId; }
            Security::addToast('error', 'Connexion requise', 'Connectez-vous ou créez un compte pour réserver.');
        }
        Security::requirePatient();
        $pageTitle = 'Prendre rendez-vous - Hippocrates';
        $directory = GrvController::doctorDirectory();
        require __DIR__ . '/../views/front/front_book.php';
        $routeHandled = true;
        break;

    case 'grv_notifications':
        Security::requirePatient();
        $pageTitle = 'Notifications - Hippocrates';
        $upcomingReminders = GrvController::upcomingRemindersForUser(Security::currentUserId(), 20);
        $activity = GrvController::activityForUser(Security::currentUserId());
        require __DIR__ . '/../views/front/front_notifications.php';
        $routeHandled = true;
        break;

    /* ---------------- Pages personnelles du patient ---------------- */
    case 'grv_dashboard':
        Security::requirePatient();
        $pageTitle = 'Tableau de bord - Hippocrates';
        $appointments = GrvController::myAppointments(Security::currentUserId());
        $upcomingAppointments = GrvController::upcomingAppointmentsForUser(Security::currentUserId(), 5);
        $upcomingReminders = GrvController::upcomingRemindersForUser(Security::currentUserId(), 5);
        $stats = [
            'upcoming' => GrvController::countAppointmentsForUser(Security::currentUserId(), 'pending') + GrvController::countAppointmentsForUser(Security::currentUserId(), 'confirmed'),
            'completed' => GrvController::countAppointmentsForUser(Security::currentUserId(), 'completed'),
            'pending' => GrvController::countAppointmentsForUser(Security::currentUserId(), 'pending'),
        ];
        require __DIR__ . '/../views/front/front_dashboard.php';
        $routeHandled = true;
        break;

    case 'grv_chart':
        Security::requirePatient();
        $pageTitle = 'Graphique - Hippocrates';
        $period = Validator::query('period', 10);
        if (!in_array($period, ['week', 'month', 'year'], true)) { $period = 'week'; }
        $chartData = GrvController::appointmentsByPeriod(Security::currentUserId(), $period);
        require __DIR__ . '/../views/front/front_chart.php';
        $routeHandled = true;
        break;

    case 'grv_calendar':
        Security::requirePatient();
        $pageTitle = 'Calendrier - Hippocrates';
        $month = Validator::query('month', 7) ?: date('Y-m');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) { $month = date('Y-m'); }
        $selectedDate = Validator::queryDate('date') ?: date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) { $selectedDate = date('Y-m-d'); }
        $appointments = GrvController::myAppointments(Security::currentUserId());
        require __DIR__ . '/../views/front/front_calendar.php';
        $routeHandled = true;
        break;

    case 'grv_front':
        Security::requirePatient();
        // Ancien lien « réserver avec ce médecin » : page de réservation dédiée.
        if (($wanted = Validator::id($_GET['doctor_id'] ?? null)) > 0) {
            header('Location: index.php?action=grv_book&doctor_id=' . $wanted);
            exit;
        }
        $pageTitle = 'Mes rendez-vous - Hippocrates';
        $appointments = GrvController::myAppointments(Security::currentUserId());
        $doctors = GrvController::allDoctors();
        require __DIR__ . '/../views/front/front_appointments.php';
        $routeHandled = true;
        break;

    case 'grv_reminders':
        Security::requirePatient();
        $pageTitle = 'Mes rappels - Hippocrates';
        $reminders = GrvController::myReminders(Security::currentUserId());
        $appointments = GrvController::appointmentsForUser(Security::currentUserId());
        require __DIR__ . '/../views/front/front_reminders.php';
        $routeHandled = true;
        break;

    case 'grv_profile':
        Security::requireAuth();
        Security::redirectAdmin('grv_admin_settings');
        $pageTitle = 'Mon profil - Hippocrates';
        $user = GrvController::findUser(Security::currentUserId());
        require __DIR__ . '/../views/front/front_profile.php';
        $routeHandled = true;
        break;

    case 'grv_profile_update':
        GrvController::updateProfile();
        $routeHandled = true;
        break;

    /* ---------------- Espace médecin ---------------- */
    case 'grv_doctor_dashboard':
        Security::requireRole('professionnel');
        $pageTitle = 'Espace médecin - Hippocrates';
        $appointments = GrvController::doctorAppointments(Security::currentUserId());
        $upcomingAppointments = GrvController::upcomingDoctorAppointments(Security::currentUserId(), 5);
        $stats = [
            'upcoming' => GrvController::countDoctorAppointments(Security::currentUserId(), 'pending') + GrvController::countDoctorAppointments(Security::currentUserId(), 'confirmed'),
            'completed' => GrvController::countDoctorAppointments(Security::currentUserId(), 'completed'),
            'pending' => GrvController::countDoctorAppointments(Security::currentUserId(), 'pending'),
        ];
        $doctor = GrvController::currentDoctor();
        require __DIR__ . '/../views/back/doctor_dashboard.php';
        $routeHandled = true;
        break;

    case 'grv_doctor_appointments':
        Security::requireRole('professionnel');
        $pageTitle = 'Mes rendez-vous - Espace médecin';
        $appointments = GrvController::doctorAppointments(Security::currentUserId());
        $doctor = GrvController::currentDoctor();
        $viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
        $viewing = $viewId > 0 ? GrvController::findDoctorAppointment($viewId, Security::currentUserId()) : null;
        require __DIR__ . '/../views/back/doctor_appointments.php';
        $routeHandled = true;
        break;

    case 'grv_locations_search':
        $g = static fn(string $k): string => Validator::query($k);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(GrvController::searchLocations($g('governorate'), $g('specialty'), $g('q')), JSON_UNESCAPED_UNICODE);
        exit;

    case 'grv_map':
        Security::redirectAdmin('grv_admin_locations');
        $pageTitle = 'Carte des médecins - Hippocrates';
        $locations = GrvController::allDoctorLocations();
        $doctors = GrvController::allDoctors();
        $specialties = GrvController::doctorSpecialties();
        require __DIR__ . '/../views/front/front_map.php';
        $routeHandled = true;
        break;

    case 'locate_doctor':
        Security::redirectAdmin('grv_admin_locations');
        $located = GrvController::locateDoctor();
        $g = static fn(string $k): string => Validator::query($k);
        $filters = ['q' => $g('q'), 'governorate' => $g('governorate'), 'specialty' => $g('specialty')];
        $pageTitle = 'Localiser un médecin - Hippocrates';
        $locations = GrvController::allDoctorLocations();
        $doctors = GrvController::allDoctors();
        $specialties = GrvController::doctorSpecialties();
        require __DIR__ . '/../views/front/front_map.php';
        $routeHandled = true;
        break;

    /* ---------------- Créneaux libres (JSON), agenda .ics, export CSV, statut par le médecin ---------------- */
    case 'grv_slots':
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(GrvController::freeSlots(Validator::id($_GET['doctor_id'] ?? null), Validator::queryDate('date')));
        exit;

    case 'grv_ics':
        GrvController::downloadIcs();
        exit;

    case 'grv_admin_export':
        GrvController::exportCsv();
        exit;

    case 'grv_doctor_status':
        GrvController::updateStatusByDoctor();
        $routeHandled = true;
        break;

    case 'grv_cancel_appointment':
        GrvController::cancelAppointment();
        $routeHandled = true;
        break;

    case 'grv_create':
        GrvController::createAppointment(false);
        $routeHandled = true;
        break;
    case 'grv_update':
        GrvController::updateAppointment(false);
        $routeHandled = true;
        break;
    case 'grv_delete':
        http_response_code(403);
        die('Accès refusé : la suppression est désactivée.');
    case 'grv_reminder_create':
        GrvController::createReminder(false);
        $routeHandled = true;
        break;
    case 'grv_reminder_update':
        GrvController::updateReminder(false);
        $routeHandled = true;
        break;
    case 'grv_reminder_delete':
        http_response_code(403);
        die('Accès refusé : la suppression est désactivée.');

    /* ---------------- Admin pages ---------------- */
    case 'grv_admin_dashboard':
        Security::requireRole('admin');
        $pageTitle = 'Tableau de bord - Administration';
        $appointments = GrvController::allAppointments();
        $doctors = GrvController::allDoctors();
        $users = GrvController::allUsers();
        $recentAppointments = GrvController::recentAppointments(6);
        require __DIR__ . '/../views/back/admin_dashboard.php';
        $routeHandled = true;
        break;

    case 'grv_admin':
        Security::requireRole('admin');
        $pageTitle = 'Rendez-vous - Administration';
        $appointments = GrvController::allAppointments();
        $users = GrvController::allPatients();
        $doctors = GrvController::allDoctors();
        require __DIR__ . '/../views/back/admin_appointments.php';
        $routeHandled = true;
        break;

    case 'grv_admin_doctors':
        Security::requireRole('admin');
        $pageTitle = 'Médecins - Administration';
        $doctors = GrvController::allDoctors();
        require __DIR__ . '/../views/back/admin_doctors.php';
        $routeHandled = true;
        break;

    case 'grv_admin_patients':
        Security::requireRole('admin');
        $pageTitle = 'Patients - Administration';
        $users = GrvController::allUsers();
        require __DIR__ . '/../views/back/admin_patients.php';
        $routeHandled = true;
        break;

    case 'grv_admin_reminders':
        Security::requireRole('admin');
        $pageTitle = 'Rappels - Administration';
        $reminders = GrvController::allReminders();
        $appointments = GrvController::allAppointments();
        $users = GrvController::allUsers();
        require __DIR__ . '/../views/back/admin_reminders.php';
        $routeHandled = true;
        break;

    case 'grv_admin_locations':
        Security::requireRole('admin');
        $pageTitle = 'Localisations des cabinets - Administration';
        $locations = GrvController::allDoctorLocations();
        $doctors = GrvController::allDoctors();
        require __DIR__ . '/../views/back/admin_locations.php';
        $routeHandled = true;
        break;

    case 'grv_admin_stats':
        Security::requireRole('admin');
        $pageTitle = 'Statistiques - Administration';
        $appointments = GrvController::allAppointments();
        $doctors = GrvController::allDoctors();
        $users = GrvController::allUsers();
        require __DIR__ . '/../views/back/admin_stats.php';
        $routeHandled = true;
        break;

    case 'grv_admin_settings':
        Security::requireRole('admin');
        $pageTitle = 'Paramètres - Administration';
        $user = GrvController::findUser(Security::currentUserId());
        require __DIR__ . '/../views/back/admin_settings.php';
        $routeHandled = true;
        break;

    case 'grv_admin_create':
        GrvController::createAppointment(true);
        $routeHandled = true;
        break;
    case 'grv_admin_update':
        GrvController::updateAppointment(true);
        $routeHandled = true;
        break;
    case 'grv_admin_delete':
        GrvController::deleteAppointment();
        $routeHandled = true;
        break;
    case 'grv_admin_status':
        GrvController::updateAppointmentStatus();
        $routeHandled = true;
        break;
    case 'grv_admin_reminder_create':
        GrvController::createReminder(true);
        $routeHandled = true;
        break;
    case 'grv_admin_reminder_update':
        GrvController::updateReminder(true);
        $routeHandled = true;
        break;
    case 'grv_admin_reminder_delete':
        http_response_code(403);
        die('Accès refusé : la suppression est désactivée.');
    case 'grv_admin_reminder_status':
        GrvController::setReminderStatus();
        $routeHandled = true;
        break;
    case 'grv_admin_doctor_save':
        GrvController::saveDoctor();
        $routeHandled = true;
        break;
    case 'grv_admin_doctor_delete':
        GrvController::deleteDoctor();
        $routeHandled = true;
        break;
    case 'grv_admin_location_save':
        GrvController::saveDoctorLocation();
        $routeHandled = true;
        break;
    case 'grv_admin_location_delete':
        http_response_code(403);
        die('Accès refusé : la suppression est désactivée.');
    case 'grv_admin_patient_status':
        GrvController::updatePatientStatus();
        $routeHandled = true;
        break;
}
