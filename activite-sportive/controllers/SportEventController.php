<?php
declare(strict_types=1);

/**
 * Gestion des événements sportifs et inscriptions.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/SportsEventModel.php';
require_once __DIR__ . '/../models/EventRegistrationModel.php';

final class SportEventController extends Security
{
    private static function redirect(string $action, string $extra = ''): void
    {
        header('Location: index.php?action=' . $action . $extra);
        exit;
    }

    private static function failWith(string $action, array $errors, array $old = [], string $extra = ''): void
    {
        $_SESSION['hippocrates_errors'] = $errors;
        $_SESSION['hippocrates_old'] = $old;
        self::redirect($action, $extra);
    }

    private static function succeed(string $action, string $message, string $extra = ''): void
    {
        $_SESSION['hippocrates_success'] = $message;
        self::redirect($action, $extra);
    }

    private static function requireCsrf(): void
    {
        if (!self::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Jeton CSRF invalide ou expiré.');
        }
    }

    /** @return array<int, SportsEventModel> */
    public static function upcomingEvents(?int $sportId = null): array
    {
        $sql = "SELECT e.*, s.name AS sport_name,
                       (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id) AS registered_count
                FROM sports_events e
                INNER JOIN sports s ON s.id = e.sport_id
                WHERE e.event_date >= NOW() AND e.event_status <> 'cancelled'";
        $params = [];
        if ($sportId !== null && $sportId > 0) {
            $sql .= ' AND e.sport_id = :sport_id';
            $params[':sport_id'] = $sportId;
        }
        $sql .= ' ORDER BY e.event_date ASC';
        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = SportsEventModel::fromArray($row);
        }
        return $out;
    }

    /** @return array<int, SportsEventModel> */
    public static function allEvents(): array
    {
        $stmt = Database::getConnexion()->query(
            "SELECT e.*, s.name AS sport_name,
                    (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id) AS registered_count
             FROM sports_events e
             INNER JOIN sports s ON s.id = e.sport_id
             ORDER BY e.event_date DESC"
        );
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = SportsEventModel::fromArray($row);
        }
        return $out;
    }

    public static function find(int $id): ?SportsEventModel
    {
        $stmt = Database::getConnexion()->prepare(
            "SELECT e.*, s.name AS sport_name,
                    (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id) AS registered_count
             FROM sports_events e
             INNER JOIN sports s ON s.id = e.sport_id
             WHERE e.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : SportsEventModel::fromArray($row);
    }

    public static function isRegistered(int $eventId, int $userId): bool
    {
        $stmt = Database::getConnexion()->prepare('SELECT id FROM event_registrations WHERE event_id = :eid AND user_id = :uid LIMIT 1');
        $stmt->execute([':eid' => $eventId, ':uid' => $userId]);
        return $stmt->fetch() !== false;
    }

    /** @return array<int, array<string,mixed>> */
    public static function myRegisteredEvents(int $userId): array
    {
        $stmt = Database::getConnexion()->prepare(
            "SELECT e.*, s.name AS sport_name,
                    (SELECT COUNT(*) FROM event_registrations r2 WHERE r2.event_id = e.id) AS registered_count,
                    r.registered_at
             FROM event_registrations r
             INNER JOIN sports_events e ON e.id = r.event_id
             INNER JOIN sports s ON s.id = e.sport_id
             WHERE r.user_id = :uid
             ORDER BY e.event_date ASC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, EventRegistrationModel> */
    public static function participants(int $eventId): array
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT r.*, COALESCE(NULLIF(u.full_name, \'\'), u.username) AS username, u.email
             FROM event_registrations r
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.event_id = :eid
             ORDER BY r.registered_at ASC'
        );
        $stmt->execute([':eid' => $eventId]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = EventRegistrationModel::fromArray($row);
        }
        return $out;
    }

    public static function countUpcomingForUser(int $userId): int
    {
        $stmt = Database::getConnexion()->prepare(
            "SELECT COUNT(*) AS c
             FROM event_registrations r
             INNER JOIN sports_events e ON e.id = r.event_id
             WHERE r.user_id = :uid AND e.event_date >= NOW() AND e.event_status = 'open'"
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();
        return (int)($row['c'] ?? 0);
    }

    /** @return array{ok:bool,errors:array<string>,data:array<string,mixed>} */
    private static function validate(array $input): array
    {
        $sportId = (int)($input['sport_id'] ?? 0);
        $title = trim((string)($input['title'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        $location = trim((string)($input['location'] ?? ''));
        $eventDateRaw = trim((string)($input['event_date'] ?? ''));
        $maxParticipants = (int)($input['max_participants'] ?? 0);
        $status = (string)($input['event_status'] ?? 'open');
        $errors = [];

        if ($sportId <= 0) {
            $errors[] = 'Veuillez sélectionner un sport valide.';
        }
        if ($title === '' || mb_strlen($title) < 3 || mb_strlen($title) > 150) {
            $errors[] = 'Le titre est obligatoire (3 à 150 caractères).';
        }
        if ($description === '' || mb_strlen($description) < 10) {
            $errors[] = 'La description est obligatoire (minimum 10 caractères).';
        }
        if ($location === '' || mb_strlen($location) < 3 || mb_strlen($location) > 180) {
            $errors[] = 'Le lieu est obligatoire (3 à 180 caractères).';
        }
        $eventDate = '';
        if ($eventDateRaw === '') {
            $errors[] = 'La date de l’événement est obligatoire.';
        } else {
            $ts = strtotime($eventDateRaw);
            if ($ts === false) {
                $errors[] = 'La date de l’événement est invalide.';
            } else {
                $eventDate = date('Y-m-d H:i:s', $ts);
            }
        }
        if ($maxParticipants < 1 || $maxParticipants > 500) {
            $errors[] = 'Le nombre maximum de participants doit être entre 1 et 500.';
        }
        if (!in_array($status, ['open', 'closed', 'cancelled'], true)) {
            $errors[] = 'Statut d’événement invalide.';
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'data' => [
                'sport_id' => $sportId,
                'title' => $title,
                'description' => $description,
                'location' => $location,
                'event_date' => $eventDate,
                'max_participants' => $maxParticipants,
                'event_status' => $status,
            ],
        ];
    }

    public static function create(): void
    {
        self::requireAnyRole('admin', 'professionnel');
        self::requireCsrf();
        $v = self::validate($_POST);
        if ($v['data']['event_date'] !== '' && $v['data']['event_date'] < date('Y-m-d H:i:s')) {
            $v['ok'] = false;
            $v['errors'][] = 'Un nouvel événement ne peut pas être dans le passé.';
        }
        if (!$v['ok']) {
            self::failWith('mod6_admin_events', $v['errors'], $_POST);
        }
        $pdo = Database::getConnexion();
        $sportCheck = $pdo->prepare('SELECT id FROM sports WHERE id = :id LIMIT 1');
        $sportCheck->execute([':id' => $v['data']['sport_id']]);
        if ($sportCheck->fetch() === false) {
            self::failWith('mod6_admin_events', ['Le sport sélectionné est introuvable.'], $_POST);
        }
        $stmt = $pdo->prepare(
            'INSERT INTO sports_events (sport_id, title, description, location, event_date, max_participants, event_status)
             VALUES (:sport_id, :title, :description, :location, :event_date, :max_participants, :event_status)'
        );
        $stmt->execute([
            ':sport_id' => $v['data']['sport_id'],
            ':title' => $v['data']['title'],
            ':description' => $v['data']['description'],
            ':location' => $v['data']['location'],
            ':event_date' => $v['data']['event_date'],
            ':max_participants' => $v['data']['max_participants'],
            ':event_status' => $v['data']['event_status'],
        ]);
        self::succeed('mod6_admin_events', 'Événement sportif créé avec succès.');
    }

    public static function update(): void
    {
        self::requireAnyRole('admin', 'professionnel');
        self::requireCsrf();
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            self::failWith('mod6_admin_events', ['Identifiant d’événement invalide.']);
        }
        $v = self::validate($_POST);
        if (!$v['ok']) {
            self::failWith('mod6_admin_events', $v['errors'], $_POST, '&edit=' . $id);
        }
        $current = self::find($id);
        if ($current === null) {
            self::failWith('mod6_admin_events', ['Événement introuvable.']);
        }
        if ($v['data']['max_participants'] < $current->getRegisteredCount()) {
            self::failWith('mod6_admin_events', ['Il y a déjà ' . $current->getRegisteredCount() . ' inscrits : le maximum ne peut pas être plus petit.'], $_POST, '&edit=' . $id);
        }
        $pdo = Database::getConnexion();
        $sportCheck = $pdo->prepare('SELECT id FROM sports WHERE id = :id LIMIT 1');
        $sportCheck->execute([':id' => $v['data']['sport_id']]);
        if ($sportCheck->fetch() === false) {
            self::failWith('mod6_admin_events', ['Le sport sélectionné est introuvable.'], $_POST, '&edit=' . $id);
        }
        $stmt = $pdo->prepare(
            'UPDATE sports_events SET sport_id = :sport_id, title = :title, description = :description,
             location = :location, event_date = :event_date, max_participants = :max_participants, event_status = :event_status
             WHERE id = :id'
        );
        $stmt->execute([
            ':sport_id' => $v['data']['sport_id'],
            ':title' => $v['data']['title'],
            ':description' => $v['data']['description'],
            ':location' => $v['data']['location'],
            ':event_date' => $v['data']['event_date'],
            ':max_participants' => $v['data']['max_participants'],
            ':event_status' => $v['data']['event_status'],
            ':id' => $id,
        ]);
        self::succeed('mod6_admin_events', 'Événement sportif mis à jour.');
    }

    public static function delete(): void
    {
        self::requireAnyRole('admin', 'professionnel');
        self::requireCsrf();
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            self::failWith('mod6_admin_events', ['Identifiant d’événement invalide.']);
        }
        $stmt = Database::getConnexion()->prepare('DELETE FROM sports_events WHERE id = :id');
        $stmt->execute([':id' => $id]);
        self::succeed('mod6_admin_events', 'Événement sportif supprimé.');
    }

    public static function register(): void
    {
        self::requireAuth();
        self::requireCsrf();
        $eventId = (int)($_POST['event_id'] ?? 0);
        $userId = self::currentUserId();
        if ($eventId <= 0) {
            self::failWith('mod6_events', ['Événement invalide.']);
        }

        $pdo = Database::getConnexion();
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT * FROM sports_events WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $eventId]);
            $event = $stmt->fetch();
            if ($event === false) {
                $pdo->rollBack();
                self::failWith('mod6_events', ['Événement introuvable.']);
            }

            $status = (string)$event['event_status'];
            $eventDate = (string)$event['event_date'];
            $max = (int)$event['max_participants'];

            if ($status !== 'open') {
                $pdo->rollBack();
                self::failWith('mod6_event_details', ['Impossible de s’inscrire à un événement annulé ou fermé.'], [], '&id=' . $eventId);
            }
            if (strtotime($eventDate) < time()) {
                $pdo->rollBack();
                self::failWith('mod6_event_details', ['Impossible de s’inscrire à un événement passé.'], [], '&id=' . $eventId);
            }

            $dup = $pdo->prepare('SELECT id FROM event_registrations WHERE event_id = :eid AND user_id = :uid LIMIT 1');
            $dup->execute([':eid' => $eventId, ':uid' => $userId]);
            if ($dup->fetch() !== false) {
                $pdo->rollBack();
                self::failWith('mod6_event_details', ['Vous êtes déjà inscrit à cet événement.'], [], '&id=' . $eventId);
            }

            $countStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM event_registrations WHERE event_id = :eid');
            $countStmt->execute([':eid' => $eventId]);
            $count = (int)(($countStmt->fetch()['c'] ?? 0));
            if ($count >= $max) {
                $pdo->rollBack();
                self::failWith('mod6_event_details', ['Cet événement est complet.'], [], '&id=' . $eventId);
            }

            $ins = $pdo->prepare('INSERT INTO event_registrations (event_id, user_id) VALUES (:eid, :uid)');
            $ins->execute([':eid' => $eventId, ':uid' => $userId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::failWith('mod6_event_details', ['Inscription impossible. Veuillez réessayer.'], [], '&id=' . $eventId);
        }

        self::succeed('mod6_event_details', 'Inscription confirmée avec succès.', '&id=' . $eventId);
    }

    public static function cancelRegistration(): void
    {
        self::requireAuth();
        self::requireCsrf();
        $eventId = (int)($_POST['event_id'] ?? 0);
        $userId = self::currentUserId();
        if ($eventId <= 0) {
            self::failWith('mod6_events', ['Événement invalide.']);
        }
        $stmt = Database::getConnexion()->prepare('DELETE FROM event_registrations WHERE event_id = :eid AND user_id = :uid');
        $stmt->execute([':eid' => $eventId, ':uid' => $userId]);
        $redirect = (string)($_POST['redirect'] ?? 'mod6_event_details');
        $extra = $redirect === 'mod6_my_activities' ? '' : '&id=' . $eventId;
        // allow redirect to events/my_activities
        $allowed = ['mod6_event_details', 'mod6_events', 'mod6_my_activities', 'mod6_dashboard'];
        if (!in_array($redirect, $allowed, true)) {
            $redirect = 'mod6_event_details';
            $extra = '&id=' . $eventId;
        }
        if ($redirect === 'mod6_event_details') {
            $extra = '&id=' . $eventId;
        }
        self::succeed($redirect, 'Inscription annulée.', $extra);
    }

    public static function adminCancelRegistration(): void
    {
        self::requireAnyRole('admin', 'professionnel');
        self::requireCsrf();
        $eventId = (int)($_POST['event_id'] ?? 0);
        $userId = (int)($_POST['user_id'] ?? 0);
        if ($eventId <= 0 || $userId <= 0) {
            self::failWith('mod6_admin_events', ['Données d’inscription invalides.']);
        }
        $stmt = Database::getConnexion()->prepare('DELETE FROM event_registrations WHERE event_id = :eid AND user_id = :uid');
        $stmt->execute([':eid' => $eventId, ':uid' => $userId]);
        self::succeed('mod6_admin_events', 'Inscription supprimée par l’administrateur.', '&participants=' . $eventId);
    }
}
