<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/Validator.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/AppointmentModel.php';
require_once __DIR__ . '/../models/ReminderModel.php';
require_once __DIR__ . '/../models/DoctorModel.php';
require_once __DIR__ . '/../models/DoctorLocationModel.php';

final class GrvController
{
    public const FREQUENCIES = [
        'Ponctuel'     => 'Ponctuel',
        'Quotidien'    => 'Quotidien',
        'Hebdomadaire' => 'Hebdomadaire',
    ];

    public const STATUSES = [
        'Active'    => 'Active',
        'Désactivée' => 'Désactivée',
    ];

    public const APPOINTMENT_STATUSES = [
        'pending'   => 'En attente',
        'confirmed' => 'Confirmé',
        'completed' => 'Terminé',
        'cancelled' => 'Annulé',
    ];

    private static function redirect(string $action, array $query = []): void
    {
        $url = 'index.php?action=' . rawurlencode($action);
        foreach ($query as $key => $value) {
            $url .= '&' . rawurlencode((string)$key) . '=' . rawurlencode((string)$value);
        }
        header('Location: ' . $url);
        exit;
    }

    private static function failWith(string $action, array $errors, array $old = [], array $query = []): void
    {
        $_SESSION['hippocrates_errors'] = $errors;
        $_SESSION['hippocrates_old'] = $old;
        self::redirect($action, $query);
    }

    private static function failToast(string $action, string $title, string $message, array $old = [], array $query = []): void
    {
        Security::addToast('error', $title, $message);
        $_SESSION['hippocrates_old'] = $old;
        self::redirect($action, $query);
    }

    /** Validation échouée : erreurs par champ + valeurs saisies, puis retour au formulaire. */
    private static function failValidation(string $action, array $fieldErrors, array $old = [], array $query = []): void
    {
        $_SESSION['hippocrates_field_errors'] = $fieldErrors;
        self::failToast($action, 'Erreur', 'Veuillez corriger les champs signalés en rouge.', $old, $query);
    }

    private static function succeed(string $action, string $title, string $message, array $query = []): void
    {
        Security::addToast('success', $title, $message);
        self::redirect($action, $query);
    }

    private static function requireCsrf(): void
    {
        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Jeton CSRF invalide ou expiré.');
        }
    }

    private static function parseDateTime(string $value): ?DateTime
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        foreach (['Y-m-d\TH:i', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            $date = DateTime::createFromFormat($format, $value);
            $last = DateTime::getLastErrors();
            if ($date instanceof DateTime && (!is_array($last) || ($last['warning_count'] === 0 && $last['error_count'] === 0))) {
                $date->setTime((int)$date->format('H'), (int)$date->format('i'), 0);
                return $date;
            }
        }
        return null;
    }

    private static function nowToMinute(): DateTime
    {
        $now = new DateTime();
        $now->setTime((int)$now->format('H'), (int)$now->format('i'), 0);
        return $now;
    }

    private static function formatDateTimeFr(string $sqlDateTime): string
    {
        $date = self::parseDateTime($sqlDateTime);
        if ($date === null) {
            return $sqlDateTime;
        }
        return $date->format('d/m/Y à H:i');
    }

    /* ---------------- Users ---------------- */
    /** @return array<int, UserModel> */
    public static function allUsers(): array
    {
        $stmt = Database::getConnexion()->query('SELECT * FROM `users` ORDER BY username ASC');
        $users = [];
        foreach ($stmt->fetchAll() as $row) {
            $users[] = UserModel::fromArray($row);
        }
        return $users;
    }

    /** @return array<int, UserModel> Comptes patients uniquement (exclut admin et medecins). */
    public static function allPatients(): array
    {
        $stmt = Database::getConnexion()->query("SELECT * FROM `users` WHERE role = 'user' ORDER BY username ASC");
        $patients = [];
        foreach ($stmt->fetchAll() as $row) {
            $patients[] = UserModel::fromArray($row);
        }
        return $patients;
    }

    public static function findUser(int $id): ?UserModel
    {
        $stmt = Database::getConnexion()->prepare('SELECT * FROM `users` WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : UserModel::fromArray($row);
    }

    public static function countPatients(): int
    {
        $stmt = Database::getConnexion()->query("SELECT COUNT(*) FROM `users` WHERE role = 'user'");
        return (int)$stmt->fetchColumn();
    }

    /* ---------------- Doctors ---------------- */
    /** @return array<int, DoctorModel> */
    public static function allDoctors(): array
    {
        $stmt = Database::getConnexion()->query('SELECT * FROM doctors ORDER BY name ASC');
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = DoctorModel::fromArray($row);
        }
        return $items;
    }

    public static function findDoctor(int $id): ?DoctorModel
    {
        $stmt = Database::getConnexion()->prepare('SELECT * FROM doctors WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : DoctorModel::fromArray($row);
    }

    /** Fiche medecin associee a un compte utilisateur (rôle professionnel). */
    public static function findDoctorByUserId(int $userId): ?DoctorModel
    {
        if ($userId <= 0) {
            return null;
        }
        $stmt = Database::getConnexion()->prepare('SELECT * FROM doctors WHERE user_id = :uid LIMIT 1');
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();
        return $row === false ? null : DoctorModel::fromArray($row);
    }

    /** Fiche medecin du compte connecte (null si le compte n'est pas lie a un medecin). */
    public static function currentDoctor(): ?DoctorModel
    {
        return self::findDoctorByUserId(Security::currentUserId());
    }

    public static function countDoctors(): int
    {
        $stmt = Database::getConnexion()->query('SELECT COUNT(*) FROM doctors');
        return (int)$stmt->fetchColumn();
    }

    public static function doctorSpecialties(): array
    {
        $stmt = Database::getConnexion()->query('SELECT DISTINCT specialty FROM doctors ORDER BY specialty ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /* ---------------- Doctor locations ---------------- */
    /** @return array<int, DoctorLocationModel> */
    public static function allDoctorLocations(): array
    {
        $sql = 'SELECT dl.*, d.name AS doctor_name, d.specialty, d.phone AS doctor_phone, d.photo AS doctor_photo
                FROM doctor_locations dl
                JOIN doctors d ON d.id = dl.doctor_id
                ORDER BY d.name ASC';
        $stmt = Database::getConnexion()->query($sql);
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = DoctorLocationModel::fromArray($row);
        }
        return $items;
    }

    public static function findDoctorLocation(int $id): ?DoctorLocationModel
    {
        $sql = 'SELECT dl.*, d.name AS doctor_name, d.specialty, d.phone AS doctor_phone, d.photo AS doctor_photo
                FROM doctor_locations dl
                JOIN doctors d ON d.id = dl.doctor_id
                WHERE dl.id = :id LIMIT 1';
        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : DoctorLocationModel::fromArray($row);
    }

    public static function findDoctorLocationByDoctor(int $doctorId): ?DoctorLocationModel
    {
        $sql = 'SELECT dl.*, d.name AS doctor_name, d.specialty, d.phone AS doctor_phone, d.photo AS doctor_photo
                FROM doctor_locations dl
                JOIN doctors d ON d.id = dl.doctor_id
                WHERE dl.doctor_id = :id LIMIT 1';
        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute([':id' => $doctorId]);
        $row = $stmt->fetch();
        return $row === false ? null : DoctorLocationModel::fromArray($row);
    }

    /* ---------------- Appointments ---------------- */
    private static function appointmentSelectSql(string $where = '', string $order = 'ORDER BY a.date_heure_debut DESC, a.id DESC'): string
    {
        $sql = 'SELECT a.*, COALESCE(NULLIF(u.full_name, \'\'), u.username) AS user_name, d.name AS doctor_name, d.specialty AS doctor_specialty,
                       (SELECT COUNT(*) FROM `rappel` r WHERE r.rv_id = a.id) AS reminder_count
                FROM `rv` a
                JOIN `users` u ON u.id = a.user_id
                LEFT JOIN doctors d ON d.id = a.doctor_id';
        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }
        $sql .= ' ' . $order;
        return $sql;
    }

    /** @return array<int, AppointmentModel> */
    public static function myAppointments(int $userId): array
    {
        $stmt = Database::getConnexion()->prepare(self::appointmentSelectSql('a.user_id = :uid'));
        $stmt->execute([':uid' => $userId]);
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = AppointmentModel::fromArray($row);
        }
        return $items;
    }

    /** @return array<int, AppointmentModel> */
    public static function allAppointments(): array
    {
        $stmt = Database::getConnexion()->query(self::appointmentSelectSql());
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = AppointmentModel::fromArray($row);
        }
        return $items;
    }

    public static function findAppointment(int $id, ?int $userId = null): ?AppointmentModel
    {
        $where = 'a.id = :id';
        $params = [':id' => $id];
        if ($userId !== null) {
            $where .= ' AND a.user_id = :uid';
            $params[':uid'] = $userId;
        }
        $stmt = Database::getConnexion()->prepare(self::appointmentSelectSql($where, 'LIMIT 1'));
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : AppointmentModel::fromArray($row);
    }

    public static function appointmentsForUser(int $userId): array
    {
        return self::myAppointments($userId);
    }

    /** @return array<int, AppointmentModel> Rendez-vous associes au medecin (compte connecte). */
    public static function doctorAppointments(int $userId): array
    {
        $doctor = self::findDoctorByUserId($userId);
        if ($doctor === null || $doctor->getId() === null) {
            return [];
        }
        $stmt = Database::getConnexion()->prepare(self::appointmentSelectSql('a.doctor_id = :did'));
        $stmt->execute([':did' => $doctor->getId()]);
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = AppointmentModel::fromArray($row);
        }
        return $items;
    }

    /** Rendez-vous du medecin, verifie cote serveur (aucun acces aux R.V d'un autre medecin). */
    public static function findDoctorAppointment(int $id, int $userId): ?AppointmentModel
    {
        $doctor = self::findDoctorByUserId($userId);
        if ($doctor === null || $doctor->getId() === null) {
            return null;
        }
        $stmt = Database::getConnexion()->prepare(
            self::appointmentSelectSql('a.id = :id AND a.doctor_id = :did', 'LIMIT 1')
        );
        $stmt->execute([':id' => $id, ':did' => $doctor->getId()]);
        $row = $stmt->fetch();
        return $row === false ? null : AppointmentModel::fromArray($row);
    }

    public static function countDoctorAppointments(int $userId, ?string $status = null): int
    {
        $doctor = self::findDoctorByUserId($userId);
        if ($doctor === null || $doctor->getId() === null) {
            return 0;
        }
        $sql = 'SELECT COUNT(*) FROM `rv` WHERE doctor_id = :did';
        $params = [':did' => $doctor->getId()];
        if ($status !== null) {
            $sql .= ' AND status = :s';
            $params[':s'] = $status;
        }
        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /** @return array<int, AppointmentModel> */
    public static function upcomingDoctorAppointments(int $userId, int $limit = 5): array
    {
        $doctor = self::findDoctorByUserId($userId);
        if ($doctor === null || $doctor->getId() === null) {
            return [];
        }
        $sql = self::appointmentSelectSql(
            'a.doctor_id = :did AND a.date_heure_debut >= :now AND a.status <> "cancelled"',
            'ORDER BY a.date_heure_debut ASC LIMIT ' . (int)$limit
        );
        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute([':did' => $doctor->getId(), ':now' => date('Y-m-d H:i:s')]);
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = AppointmentModel::fromArray($row);
        }
        return $items;
    }

    public static function countAppointments(): int
    {
        $stmt = Database::getConnexion()->query('SELECT COUNT(*) FROM `rv`');
        return (int)$stmt->fetchColumn();
    }

    public static function countAppointmentsByStatus(string $status): int
    {
        $stmt = Database::getConnexion()->prepare('SELECT COUNT(*) FROM `rv` WHERE status = :s');
        $stmt->execute([':s' => $status]);
        return (int)$stmt->fetchColumn();
    }

    public static function countAppointmentsForUser(int $userId, ?string $status = null): int
    {
        $sql = 'SELECT COUNT(*) FROM `rv` WHERE user_id = :uid';
        $params = [':uid' => $userId];
        if ($status !== null) {
            $sql .= ' AND status = :s';
            $params[':s'] = $status;
        }
        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public static function upcomingAppointmentsForUser(int $userId, int $limit = 5): array
    {
        $sql = self::appointmentSelectSql('a.user_id = :uid AND a.date_heure_debut >= :now AND a.status <> "cancelled"', 'ORDER BY a.date_heure_debut ASC LIMIT ' . (int)$limit);
        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute([':uid' => $userId, ':now' => date('Y-m-d H:i:s')]);
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = AppointmentModel::fromArray($row);
        }
        return $items;
    }

    public static function recentAppointments(int $limit = 6): array
    {
        $sql = self::appointmentSelectSql('', 'ORDER BY a.created_at DESC, a.id DESC LIMIT ' . (int)$limit);
        $stmt = Database::getConnexion()->query($sql);
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = AppointmentModel::fromArray($row);
        }
        return $items;
    }

    public static function appointmentsByPeriod(int $userId, string $period): array
    {
        $labels = [];
        $counts = [];
        $now = new DateTime();

        if ($period === 'year') {
            for ($i = 11; $i >= 0; $i--) {
                $d = (clone $now)->modify('first day of this month')->modify('-' . $i . ' months');
                $key = $d->format('Y-m');
                $labels[$key] = $d->format('m/Y');
                $counts[$key] = 0;
            }
            $stmt = Database::getConnexion()->prepare(
                "SELECT DATE_FORMAT(date_heure_debut, '%Y-%m') AS k, COUNT(*) AS c
                 FROM `rv` WHERE user_id = :uid AND date_heure_debut >= :from
                 GROUP BY k"
            );
            $stmt->execute([':uid' => $userId, ':from' => (clone $now)->modify('first day of this month')->modify('-11 months')->format('Y-m-01 00:00:00')]);
            foreach ($stmt->fetchAll() as $row) {
                $k = (string)$row['k'];
                if (isset($counts[$k])) { $counts[$k] = (int)$row['c']; }
            }
        } elseif ($period === 'month') {
            $start = (clone $now)->modify('monday this week')->modify('-21 days');
            for ($i = 0; $i < 4; $i++) {
                $wStart = (clone $start)->modify('+' . ($i * 7) . ' days');
                $wEnd = (clone $wStart)->modify('+6 days');
                $key = 'w' . $i;
                $labels[$key] = 'Sem. ' . $wStart->format('d/m');
                $counts[$key] = 0;
                $stmt = Database::getConnexion()->prepare(
                    "SELECT COUNT(*) FROM `rv` WHERE user_id = :uid AND DATE(date_heure_debut) BETWEEN :from AND :to"
                );
                $stmt->execute([':uid' => $userId, ':from' => $wStart->format('Y-m-d'), ':to' => $wEnd->format('Y-m-d')]);
                $counts[$key] = (int)$stmt->fetchColumn();
            }
        } else { // week
            $period = 'week';
            $start = (clone $now)->modify('monday this week');
            $days = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
            for ($i = 0; $i < 7; $i++) {
                $d = (clone $start)->modify('+' . $i . ' days');
                $key = $d->format('Y-m-d');
                $labels[$key] = $days[$i];
                $counts[$key] = 0;
            }
            $stmt = Database::getConnexion()->prepare(
                "SELECT DATE(date_heure_debut) AS k, COUNT(*) AS c
                 FROM `rv` WHERE user_id = :uid AND DATE(date_heure_debut) BETWEEN :from AND :to
                 GROUP BY k"
            );
            $stmt->execute([':uid' => $userId, ':from' => $start->format('Y-m-d'), ':to' => (clone $start)->modify('+6 days')->format('Y-m-d')]);
            foreach ($stmt->fetchAll() as $row) {
                $k = (string)$row['k'];
                if (isset($counts[$k])) { $counts[$k] = (int)$row['c']; }
            }
        }

        return ['period' => $period, 'labels' => array_values($labels), 'values' => array_values($counts)];
    }

    /* ---------------- Reminders ---------------- */
    private static function reminderSelectSql(string $where = '', string $order = 'ORDER BY r.date_heure_rappel DESC, r.id DESC'): string
    {
        $sql = 'SELECT r.*, COALESCE(NULLIF(u.full_name, \'\'), u.username) AS user_name, a.date_heure_debut AS rv_start, a.raison AS rv_reason
                FROM `rappel` r
                JOIN `users` u ON u.id = r.user_id
                JOIN `rv` a ON a.id = r.rv_id';
        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }
        $sql .= ' ' . $order;
        return $sql;
    }

    /** @return array<int, ReminderModel> */
    public static function myReminders(int $userId): array
    {
        $stmt = Database::getConnexion()->prepare(self::reminderSelectSql('r.user_id = :uid'));
        $stmt->execute([':uid' => $userId]);
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = ReminderModel::fromArray($row);
        }
        return $items;
    }

    /** @return array<int, ReminderModel> */
    public static function allReminders(): array
    {
        $stmt = Database::getConnexion()->query(self::reminderSelectSql());
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = ReminderModel::fromArray($row);
        }
        return $items;
    }

    public static function findReminder(int $id, ?int $userId = null): ?ReminderModel
    {
        $where = 'r.id = :id';
        $params = [':id' => $id];
        if ($userId !== null) {
            $where .= ' AND r.user_id = :uid';
            $params[':uid'] = $userId;
        }
        $stmt = Database::getConnexion()->prepare(self::reminderSelectSql($where, 'LIMIT 1'));
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : ReminderModel::fromArray($row);
    }

    public static function upcomingRemindersForUser(int $userId, int $limit = 5): array
    {
        $sql = self::reminderSelectSql("r.user_id = :uid AND r.statut = 'Active' AND r.date_heure_rappel >= :now", 'ORDER BY r.date_heure_rappel ASC LIMIT ' . (int)$limit);
        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute([':uid' => $userId, ':now' => date('Y-m-d H:i:s')]);
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = ReminderModel::fromArray($row);
        }
        return $items;
    }

    public static function countRemindersForUser(int $userId): int
    {
        $stmt = Database::getConnexion()->prepare('SELECT COUNT(*) FROM `rappel` WHERE user_id = :uid');
        $stmt->execute([':uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    /* ---------------- Appointment validation / CRUD ---------------- */
    private static function appointmentOld(array $post, bool $isAdmin): array
    {
        $old = [
            'user_id' => Validator::str($post['user_id'] ?? ''),
            'doctor_id' => Validator::str($post['doctor_id'] ?? ''),
            'filtre' => Validator::str($post['filtre'] ?? ''),
            'plats' => Validator::str($post['plats'] ?? ''),
            'reason' => Validator::str($post['reason'] ?? ''),
            'notes' => Validator::str($post['notes'] ?? ''),
            'start_datetime' => Validator::str($post['start_datetime'] ?? ''),
            'location' => Validator::str($post['location'] ?? ''),
            'status' => Validator::str($post['status'] ?? 'pending'),
        ];
        return $old;
    }

    private static function validateAppointmentInput(array $post, bool $isAdmin, int $sessionUserId, ?AppointmentModel $existing): array
    {
        $e = [];
        $userId = $sessionUserId;
        if ($isAdmin) {
            $userId = Validator::id($post['user_id'] ?? null);
            $selectedUser = $userId > 0 ? self::findUser($userId) : null;
            if ($selectedUser === null || $selectedUser->getRole() !== 'user') {
                $e['user_id'] = 'Veuillez sélectionner un patient valide.';
            }
        }

        $doctorId = Validator::id($post['doctor_id'] ?? null);
        $doctor = $doctorId > 0 ? self::findDoctor($doctorId) : null;
        if ($doctor === null) {
            $e['doctor_id'] = 'Veuillez sélectionner un médecin existant.';
        }

        $filtre = Validator::str($post['filtre'] ?? null);
        if (($m = Validator::length($filtre, 1, 100, 'Le type')) !== null) { $e['filtre'] = $m; }

        $plats = Validator::str($post['plats'] ?? null);
        if (($m = Validator::length($plats, 0, 255, 'Le champ plats', false)) !== null) { $e['plats'] = $m; }

        $reason = Validator::str($post['reason'] ?? null);
        if (($m = Validator::length($reason, 3, 255, 'Le motif')) !== null) { $e['reason'] = $m; }

        $notes = Validator::str($post['notes'] ?? null);
        if (($m = Validator::length($notes, 0, 2000, 'Les notes', false)) !== null) { $e['notes'] = $m; }

        $rawStart = Validator::str($post['start_datetime'] ?? null);
        $start = self::parseDateTime($rawStart);
        $startSql = '';
        if ($rawStart === '') {
            $e['start_datetime'] = 'La date et l\'heure sont obligatoires.';
        } elseif ($start === null) {
            $e['start_datetime'] = 'Date invalide : format attendu AAAA-MM-JJ HH:MM et date réelle.';
        } else {
            $startSql = $start->format('Y-m-d H:i:s');
            $startChanged = $existing === null || $existing->getStartDatetime() !== $startSql;
            if ($startChanged && $start < self::nowToMinute()) {
                $e['start_datetime'] = 'La date du rendez-vous ne peut pas être dans le passé.';
            }
        }

        $location = Validator::str($post['location'] ?? null);
        if (($m = Validator::length($location, 2, 255, 'Le lieu')) !== null) { $e['location'] = $m; }

        $status = Validator::str($post['status'] ?? 'pending');
        if ($isAdmin) {
            if (!array_key_exists($status, self::APPOINTMENT_STATUSES)) {
                $e['status'] = 'Statut invalide.';
            }
        } else {
            $status = $existing !== null ? $existing->getStatus() : 'pending';
        }

        if (!isset($e['start_datetime']) && $startSql !== '' && $userId > 0 && self::appointmentClash($userId, $startSql, $existing?->getId())) {
            $e['start_datetime'] = 'Cet utilisateur a déjà un rendez-vous à cette date et heure.';
        }

        // Un médecin ne reçoit pas deux patients sur le même créneau.
        if (!isset($e['start_datetime']) && !isset($e['doctor_id']) && $startSql !== '' && $status !== 'cancelled'
            && ($existing === null || $startChanged || $existing->getDoctorId() !== $doctorId)
            && self::doctorBusy($doctorId, $startSql, $existing?->getId())) {
            $e['start_datetime'] = 'Ce médecin a déjà un rendez-vous à moins de ' . self::SLOT_MINUTES . ' minutes de cette heure. Choisissez un autre créneau.';
        }

        return [
            'errors' => $e,
            'user_id' => $userId,
            'doctor_id' => $doctorId,
            'doctor_name' => $doctor !== null ? $doctor->getName() : '',
            'filtre' => $filtre,
            'plats' => $plats,
            'reason' => $reason,
            'notes' => $notes,
            'start_datetime' => $startSql,
            'location' => $location,
            'status' => $status,
        ];
    }

    /** Durée minimale entre deux rendez-vous d'un même médecin. */
    public const SLOT_MINUTES = 30;

    private static function doctorBusy(int $doctorId, string $startSql, ?int $excludeId = null): bool
    {
        $stmt = Database::getConnexion()->prepare(
            "SELECT 1 FROM `rv` WHERE doctor_id = :d AND status <> 'cancelled' AND id <> :x
             AND ABS(TIMESTAMPDIFF(MINUTE, date_heure_debut, :dt)) < " . self::SLOT_MINUTES . ' LIMIT 1');
        $stmt->execute([':d' => $doctorId, ':x' => $excludeId ?? 0, ':dt' => $startSql]);
        return $stmt->fetchColumn() !== false;
    }

    /** Créneaux proposés (8 h 30 à 17 h, sauf dimanche) encore libres. @return array<int,string> */
    public static function freeSlots(int $doctorId, string $date): array
    {
        $day = DateTime::createFromFormat('!Y-m-d', $date);
        if ($doctorId <= 0 || $day === false || $day->format('Y-m-d') !== $date || $day->format('N') === '7') {
            return [];
        }
        $free = [];
        for ($t = $day->getTimestamp() + 510 * 60, $end = $day->getTimestamp() + 1020 * 60; $t <= $end; $t += self::SLOT_MINUTES * 60) {
            if ($t > time() && !self::doctorBusy($doctorId, date('Y-m-d H:i:s', $t))) { $free[] = date('H:i', $t); }
        }
        return $free;
    }

    /** Fichier d'agenda (.ics) lisible par Google Agenda, Outlook et les téléphones. */
    public static function downloadIcs(): void
    {
        Security::requireAuth();
        $id = Validator::id($_GET['id'] ?? null);
        $a = Security::hasRole('professionnel') ? self::findDoctorAppointment($id, Security::currentUserId())
            : self::findAppointment($id, Security::hasRole('admin') ? null : Security::currentUserId());
        if ($a === null) {
            http_response_code(404);
            Hippo::message('Rendez-vous introuvable', 'Ce rendez-vous n\'existe pas ou ne vous appartient pas.');
            return;
        }
        $esc = static fn(string $s): string => str_replace(["\r\n", "\n", "\r"], '\\n', addcslashes($s, '\\,;'));
        $utc = static fn(int $t): string => gmdate('Ymd\THis\Z', $t);
        $start = (int)strtotime($a->getStartDatetime());
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="rendez-vous-' . $a->getId() . '.ics"');
        echo implode("\r\n", ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Hippocrates//Rendez-vous//FR', 'BEGIN:VEVENT',
            'UID:rv-' . $a->getId() . '@hippocrates', 'DTSTAMP:' . $utc(time()), 'DTSTART:' . $utc($start), 'DTEND:' . $utc($start + self::SLOT_MINUTES * 60),
            'SUMMARY:' . $esc('Rendez-vous ' . (Security::hasRole('professionnel') ? $a->getUserName() : $a->getDoctorName())),
            'LOCATION:' . $esc($a->getLocation()), 'DESCRIPTION:' . $esc($a->getReason()),
            'STATUS:' . (['pending' => 'TENTATIVE', 'cancelled' => 'CANCELLED'][$a->getStatus()] ?? 'CONFIRMED'), 'END:VEVENT', 'END:VCALENDAR', '']);
    }

    /** Export de tous les rendez-vous (administrateur), ouvrable dans Excel. */
    public static function exportCsv(): void
    {
        Security::requireRole('admin');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="rendez-vous-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['N°', 'Date', 'Patient', 'Médecin', 'Spécialité', 'Motif', 'Lieu', 'Statut'], ';', '"', '');
        foreach (self::allAppointments() as $a) {
            // Une cellule qui commence par = + - @ serait lue comme une formule par Excel.
            fputcsv($out, array_map(static fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : (string)$v, [
                $a->getId(), self::formatDateTimeFr($a->getStartDatetime()), $a->getUserName(), $a->getDoctorName(), $a->getDoctorSpecialty(),
                $a->getReason(), $a->getLocation(), self::statusLabel($a->getStatus())]), ';', '"', '');
        }
    }

    /** Statuts que le médecin peut donner à un de ses rendez-vous. @return array<int,string> */
    public static function doctorTransitions(AppointmentModel $a): array
    {
        $past = strtotime($a->getStartDatetime()) <= time();
        return match ($a->getStatus()) {
            'pending'   => $past ? ['completed', 'cancelled'] : ['confirmed', 'cancelled'],
            'confirmed' => $past ? ['completed', 'cancelled'] : ['cancelled'],
            default     => [],
        };
    }

    public static function updateStatusByDoctor(): void
    {
        Security::requireRole('professionnel');
        self::requireCsrf();
        $status = Validator::str($_POST['status'] ?? null);
        $a = self::findDoctorAppointment(Validator::id($_POST['id'] ?? null), Security::currentUserId());
        if ($a === null || !in_array($status, self::doctorTransitions($a), true)) {
            self::failToast('grv_doctor_appointments', 'Erreur', 'Ce changement de statut n\'est pas possible.');
        }
        Database::getConnexion()->prepare('UPDATE `rv` SET status = :s WHERE id = :id')->execute([':s' => $status, ':id' => $a->getId()]);
        self::succeed('grv_doctor_appointments', 'Statut mis à jour', 'Le rendez-vous est maintenant : ' . self::statusLabel($status) . '.');
    }

    /** Comptes professionnels pouvant être reliés à une fiche médecin. */
    public static function professionalAccounts(): array
    {
        return Database::getConnexion()->query("SELECT id, COALESCE(NULLIF(full_name, ''), username) AS name FROM `users` WHERE role = 'professionnel' ORDER BY name")->fetchAll();
    }

    private static function appointmentClash(int $userId, string $startSql, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM `rv` WHERE user_id = :uid AND date_heure_debut = :dt';
        $params = [':uid' => $userId, ':dt' => $startSql];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() !== false;
    }

    public static function createAppointment(bool $isAdmin = false): void
    {
        Security::requireRole($isAdmin ? 'admin' : 'user');
        self::requireCsrf();

        $data = self::validateAppointmentInput($_POST, $isAdmin, Security::currentUserId(), null);
        $old = self::appointmentOld($_POST, $isAdmin);
        $view = $isAdmin ? 'grv_admin' : 'grv_front';
        $form = $isAdmin ? 'grv_admin' : 'grv_book';
        $back = $isAdmin ? ['nouveau' => 1] : ($data['doctor_id'] > 0 ? ['doctor_id' => $data['doctor_id']] : []);

        if ($data['errors'] !== []) {
            self::failValidation($form, $data['errors'], $old, $back);
        }

        try {
            $stmt = Database::getConnexion()->prepare(
                'INSERT INTO `rv` (user_id, doctor_id, filtre, plats, raison, notes, date_heure_debut, lieu, status)
                 VALUES (:uid, :doctor, :filtre, :plats, :reason, :notes, :start, :location, :status)'
            );
            $stmt->execute([
                ':uid' => $data['user_id'],
                ':doctor' => $data['doctor_id'],
                ':filtre' => $data['filtre'],
                ':plats' => $data['plats'] === '' ? null : $data['plats'],
                ':reason' => $data['reason'],
                ':notes' => $data['notes'] === '' ? null : $data['notes'],
                ':start' => $data['start_datetime'],
                ':location' => $data['location'],
                ':status' => $data['status'],
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                self::failValidation($form, ['start_datetime' => 'Cet utilisateur a déjà un rendez-vous à cette date et heure.'], $old, $back);
            }
            throw $exception;
        }

        $msg = ($isAdmin ? 'Le' : 'Votre') . ' rendez-vous a été enregistré avec succès. Médecin : ' . $data['doctor_name'] . ', date : ' . self::formatDateTimeFr($data['start_datetime']) . '.';
        self::succeed($view, 'Rendez-vous ajouté avec succès !', $msg);
    }

    public static function updateAppointment(bool $isAdmin = false): void
    {
        Security::requireRole($isAdmin ? 'admin' : 'user');
        self::requireCsrf();

        $id = Validator::id($_POST['id'] ?? null);
        $userId = Security::currentUserId();
        $view = $isAdmin ? 'grv_admin' : 'grv_front';
        $existing = $id > 0 ? self::findAppointment($id, $isAdmin ? null : $userId) : null;
        if ($existing === null) {
            self::failToast($view, 'Erreur', 'Rendez-vous introuvable.');
        }
        if (!$isAdmin && !self::isEditableByPatient($existing)) {
            self::failToast($view, 'Erreur', 'Ce rendez-vous ne peut plus être modifié.');
        }

        $data = self::validateAppointmentInput($_POST, $isAdmin, $userId, $existing);
        $old = self::appointmentOld($_POST, $isAdmin);
        $old['id'] = $id;
        if ($data['errors'] !== []) {
            self::failValidation($view, $data['errors'], $old, ['edit' => $id]);
        }

        try {
            $sql = 'UPDATE `rv`
                    SET user_id = :uid, doctor_id = :doctor, filtre = :filtre, plats = :plats,
                        raison = :reason, notes = :notes, date_heure_debut = :start, lieu = :location, status = :status
                    WHERE id = :id';
            $params = [
                ':uid' => $data['user_id'],
                ':doctor' => $data['doctor_id'],
                ':filtre' => $data['filtre'],
                ':plats' => $data['plats'] === '' ? null : $data['plats'],
                ':reason' => $data['reason'],
                ':notes' => $data['notes'] === '' ? null : $data['notes'],
                ':start' => $data['start_datetime'],
                ':location' => $data['location'],
                ':status' => $data['status'],
                ':id' => $id,
            ];
            if (!$isAdmin) {
                $sql .= ' AND user_id = :owner';
                $params[':owner'] = $userId;
            }
            $stmt = Database::getConnexion()->prepare($sql);
            $stmt->execute($params);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                self::failValidation($view, ['start_datetime' => 'Cet utilisateur a déjà un rendez-vous à cette date et heure.'], $old, ['edit' => $id]);
            }
            throw $exception;
        }

        $msg = ($isAdmin ? 'Le' : 'Votre') . ' rendez-vous a été enregistré avec succès. Médecin : ' . $data['doctor_name'] . ', date : ' . self::formatDateTimeFr($data['start_datetime']) . '.';
        self::succeed($view, 'Rendez-vous mis à jour', $msg);
    }

    public static function cancelAppointment(): void
    {
        Security::requireRole('user');
        self::requireCsrf();
        $id = Validator::id($_POST['id'] ?? null);
        $appointment = $id > 0 ? self::findAppointment($id, Security::currentUserId()) : null;
        if ($appointment === null) {
            self::failToast('grv_front', 'Erreur', 'Rendez-vous introuvable.');
        }
        if (!self::isCancellableByPatient($appointment)) {
            self::failToast('grv_front', 'Erreur', 'Ce rendez-vous ne peut plus être annulé.');
        }
        $stmt = Database::getConnexion()->prepare("UPDATE `rv` SET status = 'cancelled' WHERE id = :id AND user_id = :uid");
        $stmt->execute([':id' => $id, ':uid' => Security::currentUserId()]);
        self::succeed('grv_front', 'Rendez-vous annulé', 'Votre rendez-vous a été annulé.');
    }

    public static function updateAppointmentStatus(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();
        $id = Validator::id($_POST['id'] ?? null);
        $status = Validator::str($_POST['status'] ?? null);
        if ($id <= 0 || !array_key_exists($status, self::APPOINTMENT_STATUSES)) {
            self::failToast('grv_admin', 'Erreur', 'Statut invalide.');
        }
        $appointment = self::findAppointment($id);
        if ($appointment === null) {
            self::failToast('grv_admin', 'Erreur', 'Rendez-vous introuvable.');
        }
        $stmt = Database::getConnexion()->prepare('UPDATE `rv` SET status = :status WHERE id = :id');
        $stmt->execute([':status' => $status, ':id' => $id]);
        self::succeed('grv_admin', 'Statut mis à jour', 'Le statut du rendez-vous a été mis à jour.');
    }

    /* ---------------- Reminder validation / CRUD ---------------- */
    private static function reminderOld(array $post): array
    {
        return [
            'rv_id' => Validator::str($post['rv_id'] ?? ''),
            'title' => Validator::str($post['title'] ?? ''),
            'description' => Validator::str($post['description'] ?? ''),
            'filtre' => Validator::str($post['filtre'] ?? ''),
            'remind_at' => Validator::str($post['remind_at'] ?? ''),
            'frequency' => Validator::str($post['frequency'] ?? 'Ponctuel'),
            'status' => Validator::str($post['status'] ?? 'Active'),
        ];
    }

    private static function validateReminderInput(array $post, bool $isAdmin, int $sessionUserId): array
    {
        $e = [];
        $rvId = Validator::id($post['rv_id'] ?? null);
        $rv = $rvId > 0 ? self::findAppointment($rvId, $isAdmin ? null : $sessionUserId) : null;
        if ($rv === null) {
            $e['rv_id'] = 'Veuillez sélectionner un rendez-vous existant.';
        }

        $title = Validator::str($post['title'] ?? null);
        if ($title === '') {
            // compat with old field name
            $title = Validator::str($post['filtre'] ?? null);
        }
        if (($m = Validator::length($title, 1, 150, 'Le titre')) !== null) { $e['title'] = $m; }

        $description = Validator::str($post['description'] ?? null);
        if (($m = Validator::length($description, 0, 2000, 'La description', false)) !== null) { $e['description'] = $m; }

        $rawRemind = Validator::str($post['remind_at'] ?? null);
        $remindAt = self::parseDateTime($rawRemind);
        $remindSql = '';
        if ($rawRemind === '') {
            $e['remind_at'] = 'La date et l\'heure du rappel sont obligatoires.';
        } elseif ($remindAt === null) {
            $e['remind_at'] = 'Date invalide : format attendu AAAA-MM-JJ HH:MM et date réelle.';
        } else {
            $remindSql = $remindAt->format('Y-m-d H:i:s');
            if ($rv !== null) {
                $rvStart = self::parseDateTime($rv->getStartDatetime());
                if ($rvStart instanceof DateTime && $remindAt >= $rvStart) {
                    $e['remind_at'] = 'Le rappel doit être programmé avant le début du rendez-vous.';
                }
            }
        }

        $frequency = Validator::str($post['frequency'] ?? 'Ponctuel');
        if (!array_key_exists($frequency, self::FREQUENCIES)) {
            $e['frequency'] = 'Fréquence invalide (Ponctuel, Quotidien ou Hebdomadaire).';
        }
        $status = Validator::str($post['status'] ?? 'Active');
        if (!array_key_exists($status, self::STATUSES)) {
            $e['status'] = 'Statut invalide (Active ou Désactivée).';
        }

        return [
            'errors' => $e,
            'rv_id' => $rvId,
            'user_id' => $rv !== null ? $rv->getUserId() : 0,
            'title' => $title,
            'description' => $description,
            // Le filtre du rappel reprend la categorie du R.V associe (voir donnees existantes).
            'filtre' => $rv !== null ? $rv->getFiltre() : '',
            'remind_at' => $remindSql,
            'frequency' => $frequency,
            'status' => $status,
        ];
    }

    public static function createReminder(bool $isAdmin = false): void
    {
        Security::requireRole($isAdmin ? 'admin' : 'user');
        self::requireCsrf();

        $data = self::validateReminderInput($_POST, $isAdmin, Security::currentUserId());
        $old = self::reminderOld($_POST);
        $view = $isAdmin ? 'grv_admin_reminders' : 'grv_reminders';

        if ($data['errors'] !== []) {
            self::failValidation($view, $data['errors'], $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'INSERT INTO `rappel` (user_id, rv_id, filtre, title, description, date_heure_rappel, frequence, statut)
             VALUES (:uid, :rv, :filtre, :title, :description, :remind, :frequency, :status)'
        );
        $stmt->execute([
            ':uid' => $data['user_id'],
            ':rv' => $data['rv_id'],
            ':filtre' => $data['filtre'],
            ':title' => $data['title'],
            ':description' => $data['description'],
            ':remind' => $data['remind_at'],
            ':frequency' => $data['frequency'],
            ':status' => $data['status'],
        ]);

        $msg = 'Votre rappel a été enregistré avec succès. Titre : ' . $data['title'] . ', date : ' . self::formatDateTimeFr($data['remind_at']) . '.';
        self::succeed($view, 'Rappel ajouté avec succès !', $msg);
    }

    public static function updateReminder(bool $isAdmin = false): void
    {
        Security::requireRole($isAdmin ? 'admin' : 'user');
        self::requireCsrf();

        $id = Validator::id($_POST['id'] ?? null);
        $userId = Security::currentUserId();
        $view = $isAdmin ? 'grv_admin_reminders' : 'grv_reminders';
        $entry = $id > 0 ? self::findReminder($id, $isAdmin ? null : $userId) : null;
        if ($entry === null) {
            self::failToast($view, 'Erreur', 'Rappel introuvable.');
        }

        $data = self::validateReminderInput($_POST, $isAdmin, $userId);
        $old = self::reminderOld($_POST);
        $old['id'] = $id;
        if ($data['errors'] !== []) {
            self::failValidation($view, $data['errors'], $old, ['edit' => $id]);
        }

        $sql = 'UPDATE `rappel` SET user_id = :uid, rv_id = :rv, filtre = :filtre, title = :title, description = :description,
                    date_heure_rappel = :remind, frequence = :frequency, statut = :status WHERE id = :id';
        $params = [
            ':uid' => $data['user_id'],
            ':rv' => $data['rv_id'],
            ':filtre' => $data['filtre'],
            ':title' => $data['title'],
            ':description' => $data['description'],
            ':remind' => $data['remind_at'],
            ':frequency' => $data['frequency'],
            ':status' => $data['status'],
            ':id' => $id,
        ];
        if (!$isAdmin) {
            $sql .= ' AND user_id = :owner';
            $params[':owner'] = $userId;
        }
        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);

        $msg = 'Votre rappel a été enregistré avec succès. Titre : ' . $data['title'] . ', date : ' . self::formatDateTimeFr($data['remind_at']) . '.';
        self::succeed($view, 'Rappel mis à jour', $msg);
    }

    /* ---------------- Doctors CRUD (admin) ---------------- */
    public static function saveDoctor(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();
        $id = Validator::id($_POST['id'] ?? null);
        $name = Validator::str($_POST['name'] ?? null);
        $specialty = Validator::str($_POST['specialty'] ?? null);
        $phone = Validator::str($_POST['phone'] ?? null);
        $old = ['id' => $id, 'name' => $name, 'specialty' => $specialty, 'phone' => $phone];
        $query = $id > 0 ? ['edit' => $id] : [];

        $accountId = Validator::id($_POST['user_id'] ?? null);
        $old['user_id'] = $accountId;

        $errors = Validator::collect([
            'name'      => Validator::fullName($name, 'Le nom du médecin'),
            'specialty' => Validator::label($specialty, 'La spécialité'),
            'phone'     => Validator::phone($phone, false),
        ]);
        if ($id > 0 && self::findDoctor($id) === null) {
            self::failToast('grv_admin_doctors', 'Erreur', 'Médecin introuvable.');
        }
        if ($accountId > 0) {
            $linked = self::findDoctorByUserId($accountId);
            if (self::findUser($accountId)?->getRole() !== 'professionnel') {
                $errors['user_id'] = 'Choisissez un compte professionnel.';
            } elseif ($linked !== null && $linked->getId() !== $id) {
                $errors['user_id'] = 'Ce compte est déjà relié à ' . $linked->getName() . '.';
            }
        }
        [$upload, $photoError] = self::checkPhotoUpload($_FILES['photo'] ?? null);
        if ($photoError !== null) { $errors['photo'] = $photoError; }
        if ($errors !== []) {
            self::failValidation('grv_admin_doctors', $errors, $old, $query ?: ['add' => 1]);
        }

        $previous = $id > 0 ? self::findDoctor($id)?->getPhoto() : null;
        $photo = null;
        if ($upload !== null) {
            $photo = 'assets/uploads/doctors/' . bin2hex(random_bytes(12)) . '.' . $upload['ext'];
            if (!move_uploaded_file($upload['tmp'], __DIR__ . '/../' . $photo)) {
                self::failToast('grv_admin_doctors', 'Erreur', 'La photo n\'a pas pu être enregistrée.', $old, $query);
            }
        }

        if ($id > 0) {
            if ($photo !== null) {
                Database::getConnexion()->prepare('UPDATE doctors SET photo = :photo WHERE id = :id')->execute([':photo' => $photo, ':id' => $id]);
                self::deletePhotoFile($previous);
            }
            $stmt = Database::getConnexion()->prepare('UPDATE doctors SET name = :name, specialty = :specialty, phone = :phone, user_id = :account WHERE id = :id');
            $stmt->execute([':name' => $name, ':specialty' => $specialty, ':phone' => ($phone === '' ? null : $phone), ':account' => $accountId ?: null, ':id' => $id]);
            self::succeed('grv_admin_doctors', 'Médecin mis à jour', 'Les informations du médecin ont été enregistrées.');
        } else {
            $stmt = Database::getConnexion()->prepare('INSERT INTO doctors (name, specialty, phone, photo, user_id) VALUES (:name, :specialty, :phone, :photo, :account)');
            $stmt->execute([':name' => $name, ':specialty' => $specialty, ':phone' => ($phone === '' ? null : $phone), ':photo' => $photo, ':account' => $accountId ?: null]);
            self::succeed('grv_admin_doctors', 'Médecin ajouté', 'Le médecin a été ajouté avec succès.');
        }
    }

    /* ---------------- Doctor locations CRUD (admin) ---------------- */
    public static function governorates(): array
    {
        return json_decode((string)file_get_contents(__DIR__ . '/../assets/data/tn_governorates.json'), true);
    }

    /** Normalise un nom (casse, accents) pour comparer gouvernorat saisi / frontières. */
    private static function normalizeName(string $s): string
    {
        $s = mb_strtolower(trim($s), 'UTF-8');
        return strtr($s, ['à'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','-'=>' ']);
    }

    /** Retourne le nom exact du gouvernorat présent dans tn_governorates.json, ou null. */
    public static function resolveGovernorate(string $name): ?string
    {
        if (trim($name) === '') { return null; }
        $wanted = self::normalizeName($name);
        foreach (array_keys(self::governorates()) as $known) {
            if (self::normalizeName((string)$known) === $wanted) { return (string)$known; }
        }
        return null;
    }

    /**
     * Route locate_doctor : valide l'ID reçu, charge le médecin (DoctorModel) et son cabinet
     * (DoctorLocationModel), identifie le gouvernorat sur la carte existante.
     * Redirige vers la carte avec un message si l'ID est invalide ou le médecin inexistant.
     */
    public static function locateDoctor(): array
    {
        $raw = $_GET['id'] ?? null;
        $id = is_string($raw) && ctype_digit($raw) ? (int)$raw : 0;
        $doctor = $id > 0 ? self::findDoctor($id) : null;
        if ($doctor === null) {
            self::failToast('grv_map', 'Médecin introuvable', 'Le médecin demandé n\'existe pas.');
        }
        $location = self::findDoctorLocationByDoctor($id);
        $stored = $location !== null ? $location->getGovernorate() : '';
        $governorate = self::resolveGovernorate($stored);
        $inferred = false;
        // Ancien cabinet sans gouvernorat : on utilise la ville enregistrée si elle porte exactement le nom d'un gouvernorat.
        if ($governorate === null && $stored === '' && $location !== null) {
            $governorate = self::resolveGovernorate($location->getCity());
            $inferred = $governorate !== null;
        }
        $address = $location === null ? '' : implode(', ', array_filter([
            $location->getAddress(), $location->getDelegation(), $location->getPostalCode(), $location->getCity(),
        ], static fn(string $v): bool => $v !== ''));
        return [
            'doctor_id'   => $id,
            'name'        => $doctor->getName(),
            'specialty'   => $doctor->getSpecialty(),
            'clinic'      => $location !== null ? $location->getClinicName() : '',
            'address'     => $address,
            'governorate' => $governorate,          // nom exact de la frontière, ou null
            'stored_governorate' => $stored,        // valeur en base (pour message d'information)
            'has_location' => $location !== null,
            'inferred'    => $inferred,            // gouvernorat déduit de la ville (champ gouvernorat vide)
        ];
    }

    public static function searchLocations(string $gov, string $specialty, string $q): array
    {
        $where = []; $p = [];
        if ($gov !== '') { $where[] = 'dl.governorate = :g'; $p[':g'] = $gov; }
        if ($specialty !== '') { $where[] = 'd.specialty = :s'; $p[':s'] = $specialty; }
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(d.name LIKE :q1 OR dl.clinic_name LIKE :q2 OR dl.governorate LIKE :q3 OR dl.city LIKE :q4 OR d.specialty LIKE :q5)';
            $p += [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like, ':q5' => $like];
        }
        $stmt = Database::getConnexion()->prepare('SELECT dl.*, d.name AS doctor_name, d.specialty, d.phone AS doctor_phone
            FROM doctor_locations dl JOIN doctors d ON d.id = dl.doctor_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY d.name');
        $stmt->execute($p);
        return array_map(static fn(array $r) => DoctorLocationModel::fromArray($r)->toArray(), $stmt->fetchAll());
    }

    private static function inGovernorate(string $gov, float $lat, float $lng): bool
    {
        foreach (self::governorates()[$gov] ?? [] as $ring) {
            $in = false;
            for ($i = 0, $j = count($ring) - 1; $i < count($ring); $j = $i++) {
                [$xi, $yi] = $ring[$i]; [$xj, $yj] = $ring[$j];
                $dx = $xj - $xi; $dy = $yj - $yi; $len = $dx * $dx + $dy * $dy;
                $t = $len > 0 ? max(0, min(1, (($lng - $xi) * $dx + ($lat - $yi) * $dy) / $len)) : 0;
                if (hypot($lng - $xi - $t * $dx, $lat - $yi - $t * $dy) < 0.01) { return true; }
                if (($yi > $lat) !== ($yj > $lat) && $lng < ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi) { $in = !$in; }
            }
            if ($in) { return true; }
        }
        return false;
    }

    public static function saveDoctorLocation(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();
        $id = Validator::id($_POST['id'] ?? null);
        $keys = ['doctor_id', 'clinic_name', 'governorate', 'city', 'delegation', 'address', 'postal_code', 'phone', 'latitude', 'longitude'];
        $v = [];
        foreach ($keys as $k) { $v[$k] = Validator::str($_POST[$k] ?? null); }
        $query = $id > 0 ? ['edit' => $id] : [];

        $doctorId = Validator::id($v['doctor_id']);
        $errors = Validator::collect([
            'doctor_id'   => self::findDoctor($doctorId) === null ? 'Sélectionnez un médecin existant.' : null,
            'clinic_name' => Validator::length($v['clinic_name'], 2, 150, 'Le nom du cabinet'),
            'governorate' => Validator::inList($v['governorate'], array_map('strval', array_keys(self::governorates())), 'Choisissez un gouvernorat de la liste.'),
            'city'        => Validator::label($v['city'], 'La ville'),
            'delegation'  => Validator::label($v['delegation'], 'La délégation'),
            'address'     => Validator::length($v['address'], 2, 255, 'L\'adresse'),
            'postal_code' => preg_match('/^\d{4}$/', $v['postal_code']) ? null : 'Code postal : exactement 4 chiffres.',
            'phone'       => Validator::phone($v['phone'], false),
        ]);

        // GPS facultatif : les deux coordonnées ensemble, numériques, dans le gouvernorat choisi.
        if ($v['latitude'] !== '' || $v['longitude'] !== '') {
            $latError = Validator::decimal($v['latitude'], -90, 90, 'La latitude');
            $lngError = Validator::decimal($v['longitude'], -180, 180, 'La longitude');
            if ($latError !== null) { $errors['latitude'] = $latError; }
            if ($lngError !== null) { $errors['longitude'] = $lngError; }
            if ($latError === null && $lngError === null && !isset($errors['governorate'])
                && !self::inGovernorate($v['governorate'], (float)$v['latitude'], (float)$v['longitude'])) {
                $errors['latitude'] = 'La position doit être située dans le gouvernorat choisi.';
            }
        }

        if ($id > 0 && self::findDoctorLocation($id) === null) {
            self::failToast('grv_admin_locations', 'Erreur', 'Cabinet introuvable.');
        }
        $other = $doctorId > 0 ? self::findDoctorLocationByDoctor($doctorId) : null;
        if ($other !== null && $other->getId() !== $id) { $errors['doctor_id'] = 'Ce médecin a déjà un cabinet : modifiez-le.'; }
        if ($errors !== []) {
            self::failValidation('grv_admin_locations', $errors, $v + ['id' => $id], $query);
        }

        $cols = $keys;
        $p = [];
        foreach ($cols as $k) { $p[":$k"] = $v[$k]; }
        $p[':doctor_id'] = $doctorId;
        foreach ([':latitude', ':longitude'] as $k) { if ($p[$k] === '') { $p[$k] = null; } }
        if ($id > 0) {
            $sql = 'UPDATE doctor_locations SET ' . implode(',', array_map(static fn($k) => "$k=:$k", $cols)) . ' WHERE id=:id';
            $p[':id'] = $id;
        } else {
            $sql = 'INSERT INTO doctor_locations (' . implode(',', $cols) . ') VALUES (:' . implode(',:', $cols) . ')';
        }
        Database::getConnexion()->prepare($sql)->execute($p);
        self::succeed('grv_admin_locations', 'Cabinet enregistré', 'Les informations ont été enregistrées.');
    }

    /* ---------------- Profile ---------------- */
    public static function updateProfile(): void
    {
        Security::requireAuth();
        self::requireCsrf();
        $userId = Security::currentUserId();
        $fullName = Validator::str($_POST['full_name'] ?? null);
        $phone = Validator::str($_POST['phone'] ?? null);
        $email = Validator::str($_POST['email'] ?? null);
        $old = ['full_name' => $fullName, 'phone' => $phone, 'email' => $email];
        $view = Security::hasRole('admin') ? 'grv_admin_settings' : 'grv_profile';

        $errors = Validator::collect([
            'full_name' => Validator::fullName($fullName),
            'email'     => Validator::email($email),
            'phone'     => Validator::phone($phone, false),
        ]);

        if (!isset($errors['email'])) {
            $stmt = Database::getConnexion()->prepare('SELECT id FROM `users` WHERE email = :email AND id <> :id LIMIT 1');
            $stmt->execute([':email' => $email, ':id' => $userId]);
            if ($stmt->fetch()) {
                $errors['email'] = 'Cet email est déjà utilisé.';
            }
        }

        if ($errors !== []) {
            self::failValidation($view, $errors, $old);
        }

        $stmt = Database::getConnexion()->prepare('UPDATE `users` SET full_name = :name, phone = :phone, email = :email WHERE id = :id');
        $stmt->execute([
            ':name' => $fullName,
            ':phone' => ($phone === '' ? null : $phone),
            ':email' => $email,
            ':id' => $userId,
        ]);
        $_SESSION['full_name'] = $fullName;
        self::succeed($view, 'Profil mis à jour', 'Vos informations ont été enregistrées.');
    }

    /* ---------------- Helpers for views ---------------- */
    public static function toLocalInput(string $sqlDateTime): string
    {
        return str_replace(' ', 'T', substr($sqlDateTime, 0, 16));
    }

    public static function formatDate(string $sqlDateTime): string
    {
        $d = self::parseDateTime($sqlDateTime);
        return $d ? $d->format('d/m/Y') : $sqlDateTime;
    }

    public static function formatTime(string $sqlDateTime): string
    {
        $d = self::parseDateTime($sqlDateTime);
        return $d ? $d->format('H:i') : $sqlDateTime;
    }

    public static function formatDateTime(string $sqlDateTime): string
    {
        return self::formatDateTimeFr($sqlDateTime);
    }

    public static function statusLabel(string $status): string
    {
        return self::APPOINTMENT_STATUSES[$status] ?? $status;
    }

    public static function frequencies(): array
    {
        return self::FREQUENCIES;
    }

    public static function statuses(): array
    {
        return self::STATUSES;
    }

    public static function updatePatientStatus(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();
        $id = Validator::id($_POST['id'] ?? null);
        $status = Validator::str($_POST['status'] ?? null);
        if ($id <= 0 || !in_array($status, ['active', 'blocked'], true)) {
            self::failToast('grv_admin_patients', 'Erreur', 'Statut invalide.');
        }
        $user = self::findUser($id);
        if ($user === null) {
            self::failToast('grv_admin_patients', 'Erreur', 'Patient introuvable.');
        }
        if ($user->getRole() === 'admin') {
            self::failToast('grv_admin_patients', 'Erreur', 'Impossible de modifier ce compte.');
        }
        $stmt = Database::getConnexion()->prepare('UPDATE `users` SET status = :status WHERE id = :id');
        $stmt->execute([':status' => $status, ':id' => $id]);
        self::succeed('grv_admin_patients', 'Patient mis a jour', 'Le statut du patient a ete mis a jour.');
    }

    /* ---------------- Règles patient ---------------- */
    public static function isEditableByPatient(AppointmentModel $a): bool
    {
        return !in_array($a->getStatus(), ['completed', 'cancelled'], true);
    }

    /** Un rendez-vous passé, terminé ou déjà annulé ne peut plus être annulé. */
    public static function isCancellableByPatient(AppointmentModel $a): bool
    {
        return self::isEditableByPatient($a) && strtotime($a->getStartDatetime()) >= time();
    }

    /* ---------------- Annuaire public ---------------- */
    /** @return array<int, array{doctor:DoctorModel, location:?DoctorLocationModel}> */
    public static function doctorDirectory(string $q = '', string $specialty = '', string $governorate = ''): array
    {
        $where = [];
        $p = [];
        if ($specialty !== '') { $where[] = 'd.specialty = :s'; $p[':s'] = $specialty; }
        if ($governorate !== '') { $where[] = 'dl.governorate = :g'; $p[':g'] = $governorate; }
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(d.name LIKE :q1 OR d.specialty LIKE :q2 OR dl.clinic_name LIKE :q3 OR dl.city LIKE :q4 OR dl.governorate LIKE :q5 OR dl.address LIKE :q6)';
            $p += [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like, ':q5' => $like, ':q6' => $like];
        }
        $stmt = Database::getConnexion()->prepare('SELECT d.id FROM doctors d LEFT JOIN doctor_locations dl ON dl.doctor_id = d.id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY d.name');
        $stmt->execute($p);
        $items = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $items[] = ['doctor' => self::findDoctor((int)$id), 'location' => self::findDoctorLocationByDoctor((int)$id)];
        }
        return $items;
    }

    /* ---------------- Notifications (calculées à partir des données réelles) ---------------- */
    /** Rappels actifs prévus dans les 7 prochains jours. */
    public static function countSoonReminders(int $userId): int
    {
        $stmt = Database::getConnexion()->prepare("SELECT COUNT(*) FROM `rappel` r JOIN `rv` a ON a.id = r.rv_id
            WHERE r.user_id = :uid AND r.statut = 'Active' AND a.status <> 'cancelled' AND r.date_heure_rappel BETWEEN :from AND :to");
        $stmt->execute([':uid' => $userId, ':from' => date('Y-m-d H:i:s'), ':to' => date('Y-m-d H:i:s', strtotime('+7 days'))]);
        return (int)$stmt->fetchColumn();
    }

    /** @return array<int, array{type:string, at:string, title:string, text:string}> Derniers enregistrements. */
    public static function activityForUser(int $userId, int $limit = 12): array
    {
        $items = [];
        foreach (self::myAppointments($userId) as $a) {
            $items[] = ['type' => 'calendar', 'at' => (string)$a->getCreatedAt(), 'title' => 'Rendez-vous enregistré',
                'text' => ($a->getDoctorName() !== '' ? $a->getDoctorName() . ', ' : '') . self::formatDateTimeFr($a->getStartDatetime()) . ' — ' . $a->getReason()];
        }
        foreach (self::myReminders($userId) as $r) {
            $items[] = ['type' => 'clock', 'at' => (string)$r->getCreatedAt(), 'title' => 'Rappel enregistré',
                'text' => $r->getTitle() . ', prévu le ' . self::formatDateTimeFr($r->getRemindAt())];
        }
        usort($items, static fn(array $x, array $y): int => strcmp($y['at'], $x['at']));
        return array_slice($items, 0, $limit);
    }

    /* ---------------- Administration ---------------- */
    public static function countActiveReminders(): int
    {
        return (int)Database::getConnexion()->query("SELECT COUNT(*) FROM `rappel` WHERE statut = 'Active'")->fetchColumn();
    }

    public static function deleteAppointment(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();
        $id = Validator::id($_POST['id'] ?? null);
        if ($id <= 0 || self::findAppointment($id) === null) {
            self::failToast('grv_admin', 'Erreur', 'Rendez-vous introuvable.');
        }
        // Les rappels liés sont supprimés en cascade par la clé étrangère ; le patient est conservé.
        Database::getConnexion()->prepare('DELETE FROM `rv` WHERE id = :id')->execute([':id' => $id]);
        self::succeed('grv_admin', 'Rendez-vous supprimé', 'Le rendez-vous et ses rappels ont été supprimés.');
    }

    /** Le patient efface de son historique un rendez-vous qu'il a déjà annulé. */
    public static function deleteCancelledByPatient(): void
    {
        Security::requireRole('user');
        self::requireCsrf();
        $stmt = Database::getConnexion()->prepare("DELETE FROM `rv` WHERE id = :id AND user_id = :uid AND status = 'cancelled'");
        $stmt->execute([':id' => Validator::id($_POST['id'] ?? null), ':uid' => Security::currentUserId()]);
        if ($stmt->rowCount() === 0) {
            self::failToast('grv_front', 'Erreur', 'Seul un rendez-vous annulé peut être supprimé.');
        }
        self::succeed('grv_front', 'Rendez-vous supprimé', 'Le rendez-vous annulé a été supprimé.', ['tab' => 'cancelled']);
    }

    /** Le patient ne supprime que ses propres rappels ; l'administrateur, tous. */
    public static function deleteReminder(bool $isAdmin = false): void
    {
        Security::requireRole($isAdmin ? 'admin' : 'user');
        self::requireCsrf();
        $view = $isAdmin ? 'grv_admin_reminders' : 'grv_reminders';
        $id = Validator::id($_POST['id'] ?? null);
        if ($id <= 0 || self::findReminder($id, $isAdmin ? null : Security::currentUserId()) === null) {
            self::failToast($view, 'Erreur', 'Rappel introuvable.');
        }
        Database::getConnexion()->prepare('DELETE FROM `rappel` WHERE id = :id')->execute([':id' => $id]);
        self::succeed($view, 'Rappel supprimé', 'Le rappel a été supprimé.');
    }

    public static function deleteLocation(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();
        $id = Validator::id($_POST['id'] ?? null);
        if ($id <= 0 || self::findDoctorLocation($id) === null) {
            self::failToast('grv_admin_locations', 'Erreur', 'Cabinet introuvable.');
        }
        Database::getConnexion()->prepare('DELETE FROM doctor_locations WHERE id = :id')->execute([':id' => $id]);
        self::succeed('grv_admin_locations', 'Cabinet supprimé', 'Le cabinet a été supprimé. La fiche du médecin est conservée.');
    }

    public static function deleteDoctor(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();
        $id = Validator::id($_POST['id'] ?? null);
        $doctor = $id > 0 ? self::findDoctor($id) : null;
        if ($doctor === null) {
            self::failToast('grv_admin_doctors', 'Erreur', 'Médecin introuvable.');
        }
        // Base : cabinet supprimé en cascade, rendez-vous conservés (doctor_id = NULL).
        Database::getConnexion()->prepare('DELETE FROM doctors WHERE id = :id')->execute([':id' => $id]);
        self::deletePhotoFile($doctor->getPhoto());
        self::succeed('grv_admin_doctors', 'Médecin supprimé', $doctor->getName() . ' a été supprimé.');
    }

    public static function setReminderStatus(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();
        $id = Validator::id($_POST['id'] ?? null);
        $status = Validator::str($_POST['status'] ?? null);
        if ($id <= 0 || !array_key_exists($status, self::STATUSES) || self::findReminder($id) === null) {
            self::failToast('grv_admin_reminders', 'Erreur', 'Rappel ou statut invalide.');
        }
        Database::getConnexion()->prepare('UPDATE `rappel` SET statut = :s WHERE id = :id')->execute([':s' => $status, ':id' => $id]);
        self::succeed('grv_admin_reminders', 'Statut mis à jour', $status === 'Active' ? 'Le rappel est activé.' : 'Le rappel est désactivé.');
    }

    /** @return array{0:?array{tmp:string,ext:string},1:?string} Photo facultative : contenu image vérifié, 2 Mo maximum. */
    private static function checkPhotoUpload(mixed $file): array
    {
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if (!is_int($file['error']) || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)$file['tmp_name']) || (int)$file['size'] > 2 * 1024 * 1024) {
            return [null, 'Envoi impossible : image de 2 Mo maximum.'];
        }
        $info = @getimagesize((string)$file['tmp_name']);
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
        return $ext === null ? [null, 'Formats acceptés : JPG, PNG ou WEBP.'] : [['tmp' => (string)$file['tmp_name'], 'ext' => $ext], null];
    }

    private static function deletePhotoFile(?string $photo): void
    {
        if ($photo !== null && preg_match('#^assets/uploads/doctors/[A-Za-z0-9_-]+\.(jpg|png|webp)$#', $photo) && is_file(__DIR__ . '/../' . $photo)) {
            unlink(__DIR__ . '/../' . $photo);
        }
    }
}
