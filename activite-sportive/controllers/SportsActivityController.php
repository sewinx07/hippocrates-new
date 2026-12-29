<?php
declare(strict_types=1);

/**
 * Suivi des activités personnelles (sportives).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/SportsActivityModel.php';

final class SportsActivityController extends Security
{
    private static function redirect(string $action, string $extra = ''): void
    {
        header('Location: index.php?action=' . $action . $extra);
        exit;
    }

    private static function failWith(string $action, array $errors, array $old = []): void
    {
        $_SESSION['hippocrates_errors'] = $errors;
        $_SESSION['hippocrates_old'] = $old;
        self::redirect($action);
    }

    private static function succeed(string $action, string $message): void
    {
        $_SESSION['hippocrates_success'] = $message;
        self::redirect($action);
    }

    private static function requireCsrf(): void
    {
        if (!self::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Jeton CSRF invalide ou expiré.');
        }
    }

    /** Objectif de l'OMS pour un adulte : au moins 150 minutes d'activité modérée par semaine. */
    public const OBJECTIF_HEBDO = 150;

    /** Estimation : MET du sport x poids x durée, ajustée selon l'intensité (70 kg si le poids est inconnu). */
    private const CALORIES = "a.duration_minutes / 60 * s.met * COALESCE(p.weight_kg, 70) * CASE a.intensity WHEN 'low' THEN 0.8 WHEN 'high' THEN 1.2 ELSE 1 END";

    /**
     * Minutes des 8 dernières semaines (lundi à dimanche). Une minute intense compte double, comme dans les repères de l'OMS.
     * @return array{semaines:array<int,array{debut:string,minutes:int}>, minutes:int, objectif:int, calories:int, poids:?float}
     */
    public static function weeklyProgress(int $userId): array
    {
        $monday = new DateTimeImmutable('monday this week');
        $weeks = [];
        for ($i = 7; $i >= 0; $i--) {
            $start = $monday->modify("-$i weeks")->format('Y-m-d');
            $weeks[$start] = ['debut' => $start, 'minutes' => 0];
        }
        $calories = 0;
        foreach (self::forUser($userId) as $activity) {
            $start = (new DateTimeImmutable($activity->getActivityDate()))->modify('monday this week')->format('Y-m-d');
            if (isset($weeks[$start])) {
                $weeks[$start]['minutes'] += $activity->getDurationMinutes() * ($activity->getIntensity() === 'high' ? 2 : 1);
            }
            if ($start === $monday->format('Y-m-d')) { $calories += $activity->getCalories(); }
        }
        $stmt = Database::getConnexion()->prepare('SELECT weight_kg FROM health_profiles WHERE userid = :uid');
        $stmt->execute([':uid' => $userId]);
        $weight = $stmt->fetchColumn();

        return [
            'semaines' => array_values($weeks),
            'minutes'  => $weeks[$monday->format('Y-m-d')]['minutes'],
            'objectif' => self::OBJECTIF_HEBDO,
            'calories' => $calories,
            'poids'    => $weight === false || $weight === null ? null : (float)$weight,
        ];
    }

    /** Export des séances, ouvrable dans Excel. */
    public static function exportCsv(): void
    {
        self::requireAuth();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="mes-seances-' . date('Y-m-d') . '.csv"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Date', 'Sport', 'Durée (min)', 'Distance (km)', 'Intensité', 'Calories estimées', 'Notes'], ';', '"', '');
        $intensities = ['low' => 'Faible', 'medium' => 'Moyenne', 'high' => 'Élevée'];
        foreach (self::forUser(self::currentUserId()) as $a) {
            $notes = (string)$a->getPersonalNotes();
            // Une cellule qui commence par = + - @ serait lue comme une formule par Excel.
            if (preg_match('/^[=+\-@]/', $notes)) { $notes = "'" . $notes; }
            fputcsv($out, [date('d/m/Y', strtotime($a->getActivityDate())), $a->getSportName(), $a->getDurationMinutes(),
                $a->getDistanceKm() === null ? '' : number_format($a->getDistanceKm(), 2, ',', ''), $intensities[$a->getIntensity()] ?? '', $a->getCalories(), $notes], ';', '"', '');
        }
    }

    /** @return array<int, SportsActivityModel> */
    public static function forUser(int $userId): array
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT a.*, s.name AS sport_name, ' . self::CALORIES . ' AS calories
             FROM sports_activities a
             INNER JOIN sports s ON s.id = a.sport_id
             LEFT JOIN health_profiles p ON p.userid = a.user_id
             WHERE a.user_id = :uid
             ORDER BY a.activity_date DESC, a.id DESC'
        );
        $stmt->execute([':uid' => $userId]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = SportsActivityModel::fromArray($row);
        }
        return $out;
    }

    public static function findForUser(int $id, int $userId): ?SportsActivityModel
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT a.*, s.name AS sport_name, ' . self::CALORIES . ' AS calories
             FROM sports_activities a
             INNER JOIN sports s ON s.id = a.sport_id
             LEFT JOIN health_profiles p ON p.userid = a.user_id
             WHERE a.id = :id AND a.user_id = :uid LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':uid' => $userId]);
        $row = $stmt->fetch();
        return $row === false ? null : SportsActivityModel::fromArray($row);
    }

    /** @return array{total_sessions:int,total_minutes:int,most_practiced:string,by_sport:array<int,array{name:string,total:int,minutes:int}>} */
    public static function statsForUser(int $userId): array
    {
        $pdo = Database::getConnexion();
        $totals = $pdo->prepare(
            'SELECT COUNT(*) AS total_sessions, COALESCE(SUM(duration_minutes), 0) AS total_minutes
             FROM sports_activities WHERE user_id = :uid'
        );
        $totals->execute([':uid' => $userId]);
        $t = $totals->fetch() ?: [];

        $bySportStmt = $pdo->prepare(
            'SELECT s.name, COUNT(*) AS total, COALESCE(SUM(a.duration_minutes), 0) AS minutes
             FROM sports_activities a
             INNER JOIN sports s ON s.id = a.sport_id
             WHERE a.user_id = :uid
             GROUP BY a.sport_id, s.name
             ORDER BY total DESC, minutes DESC'
        );
        $bySportStmt->execute([':uid' => $userId]);
        $bySport = $bySportStmt->fetchAll();

        $mostPracticed = 'Aucun';
        if (!empty($bySport)) {
            $mostPracticed = (string)$bySport[0]['name'];
        }

        $normalized = [];
        foreach ($bySport as $row) {
            $normalized[] = [
                'name' => (string)$row['name'],
                'total' => (int)$row['total'],
                'minutes' => (int)$row['minutes'],
            ];
        }

        return [
            'total_sessions' => (int)($t['total_sessions'] ?? 0),
            'total_minutes' => (int)($t['total_minutes'] ?? 0),
            'most_practiced' => $mostPracticed,
            'by_sport' => $normalized,
        ];
    }

    /** @return array{ok:bool,errors:array<string>,data:array<string,mixed>} */
    private static function validate(array $input): array
    {
        $sportId = (int)($input['sport_id'] ?? 0);
        $activityDate = trim((string)($input['activity_date'] ?? ''));
        $duration = (int)($input['duration_minutes'] ?? 0);
        $distanceRaw = trim((string)($input['distance_km'] ?? ''));
        $intensity = (string)($input['intensity'] ?? '');
        $notes = trim((string)($input['personal_notes'] ?? ''));
        $errors = [];

        if ($sportId <= 0) {
            $errors[] = 'Veuillez sélectionner un sport valide.';
        }
        if ($activityDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $activityDate)) {
            $errors[] = 'La date de l’activité est invalide.';
        } else {
            $d = DateTime::createFromFormat('Y-m-d', $activityDate);
            if ($d === false || $d->format('Y-m-d') !== $activityDate) {
                $errors[] = 'La date de l’activité est invalide.';
            } elseif ($activityDate > date('Y-m-d')) {
                $errors[] = 'La date de l’activité ne peut pas être dans le futur.';
            }
        }
        if ($duration < 1 || $duration > 1440) {
            $errors[] = 'La durée doit être comprise entre 1 et 1440 minutes.';
        }
        $distance = null;
        if ($distanceRaw !== '') {
            if (!is_numeric($distanceRaw) || (float)$distanceRaw < 0 || (float)$distanceRaw > 1000) {
                $errors[] = 'La distance doit être un nombre entre 0 et 1000 km.';
            } else {
                $distance = round((float)$distanceRaw, 2);
            }
        }
        if (!in_array($intensity, ['low', 'medium', 'high'], true)) {
            $errors[] = 'Intensité invalide.';
        }
        if (mb_strlen($notes) > 1000) {
            $errors[] = 'Les notes ne doivent pas dépasser 1000 caractères.';
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'data' => [
                'sport_id' => $sportId,
                'activity_date' => $activityDate,
                'duration_minutes' => $duration,
                'distance_km' => $distance,
                'intensity' => $intensity,
                'personal_notes' => $notes !== '' ? $notes : null,
            ],
        ];
    }

    private static function assertSportExists(int $sportId): bool
    {
        $stmt = Database::getConnexion()->prepare('SELECT id FROM sports WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $sportId]);
        return $stmt->fetch() !== false;
    }

    public static function create(): void
    {
        self::requireAuth();
        self::requireCsrf();
        $v = self::validate($_POST);
        if (!$v['ok']) {
            self::failWith('mod6_my_activities', $v['errors'], $_POST);
        }
        if (!self::assertSportExists((int)$v['data']['sport_id'])) {
            self::failWith('mod6_my_activities', ['Le sport sélectionné est introuvable.'], $_POST);
        }
        $stmt = Database::getConnexion()->prepare(
            'INSERT INTO sports_activities (user_id, sport_id, activity_date, duration_minutes, distance_km, intensity, personal_notes)
             VALUES (:user_id, :sport_id, :activity_date, :duration_minutes, :distance_km, :intensity, :personal_notes)'
        );
        $stmt->execute([
            ':user_id' => self::currentUserId(),
            ':sport_id' => $v['data']['sport_id'],
            ':activity_date' => $v['data']['activity_date'],
            ':duration_minutes' => $v['data']['duration_minutes'],
            ':distance_km' => $v['data']['distance_km'],
            ':intensity' => $v['data']['intensity'],
            ':personal_notes' => $v['data']['personal_notes'],
        ]);
        self::succeed('mod6_my_activities', 'Séance sportive enregistrée avec succès.');
    }

    public static function update(): void
    {
        self::requireAuth();
        self::requireCsrf();
        $id = (int)($_POST['id'] ?? 0);
        $userId = self::currentUserId();
        if ($id <= 0 || self::findForUser($id, $userId) === null) {
            self::failWith('mod6_my_activities', ['Séance introuvable ou accès refusé.']);
        }
        $v = self::validate($_POST);
        if (!$v['ok']) {
            $_SESSION['hippocrates_old'] = array_merge($_POST, ['edit_id' => $id]);
            $_SESSION['hippocrates_errors'] = $v['errors'];
            self::redirect('mod6_my_activities', '&edit=' . $id);
        }
        if (!self::assertSportExists((int)$v['data']['sport_id'])) {
            self::failWith('mod6_my_activities', ['Le sport sélectionné est introuvable.'], $_POST);
        }
        $stmt = Database::getConnexion()->prepare(
            'UPDATE sports_activities
             SET sport_id = :sport_id, activity_date = :activity_date, duration_minutes = :duration_minutes,
                 distance_km = :distance_km, intensity = :intensity, personal_notes = :personal_notes
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            ':sport_id' => $v['data']['sport_id'],
            ':activity_date' => $v['data']['activity_date'],
            ':duration_minutes' => $v['data']['duration_minutes'],
            ':distance_km' => $v['data']['distance_km'],
            ':intensity' => $v['data']['intensity'],
            ':personal_notes' => $v['data']['personal_notes'],
            ':id' => $id,
            ':user_id' => $userId,
        ]);
        self::succeed('mod6_my_activities', 'Séance sportive mise à jour.');
    }

    public static function delete(): void
    {
        self::requireAuth();
        self::requireCsrf();
        $id = (int)($_POST['id'] ?? 0);
        $userId = self::currentUserId();
        $stmt = Database::getConnexion()->prepare('DELETE FROM sports_activities WHERE id = :id AND user_id = :user_id');
        $stmt->execute([':id' => $id, ':user_id' => $userId]);
        if ($stmt->rowCount() < 1) {
            self::failWith('mod6_my_activities', ['Suppression impossible: séance introuvable ou accès refusé.']);
        }
        self::succeed('mod6_my_activities', 'Séance sportive supprimée.');
    }
}
