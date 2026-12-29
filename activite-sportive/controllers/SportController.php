<?php
declare(strict_types=1);

/**
 * Gestion des activités sportives (catalogue).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/SportModel.php';

final class SportController extends Security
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

    /** @return array<int, SportModel> */
    public static function allSports(?string $search = null, ?string $category = null, ?string $difficulty = null): array
    {
        $sql = 'SELECT * FROM sports WHERE 1=1';
        $params = [];
        if ($search !== null && $search !== '') {
            $sql .= ' AND name LIKE :search';
            $params[':search'] = '%' . $search . '%';
        }
        if ($category !== null && in_array($category, ['indoor', 'outdoor'], true)) {
            $sql .= ' AND category = :category';
            $params[':category'] = $category;
        }
        if ($difficulty !== null && in_array($difficulty, ['beginner', 'intermediate', 'advanced'], true)) {
            $sql .= ' AND difficulty_level = :difficulty';
            $params[':difficulty'] = $difficulty;
        }
        $sql .= ' ORDER BY name ASC';
        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = SportModel::fromArray($row);
        }
        return $out;
    }

    public static function find(int $id): ?SportModel
    {
        $stmt = Database::getConnexion()->prepare('SELECT * FROM sports WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : SportModel::fromArray($row);
    }

    public static function countSports(): int
    {
        $stmt = Database::getConnexion()->query('SELECT COUNT(*) AS c FROM sports');
        $row = $stmt->fetch();
        return (int)($row['c'] ?? 0);
    }

    /** @return array{ok:bool,errors:array<string>,data:array<string,mixed>} */
    private static function validate(array $input): array
    {
        $name = trim((string)($input['name'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        $category = (string)($input['category'] ?? '');
        $difficulty = (string)($input['difficulty_level'] ?? '');
        $equipment = trim((string)($input['required_equipment'] ?? ''));
        $image = trim((string)($input['image'] ?? ''));
        $errors = [];

        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors[] = 'Le nom du sport est obligatoire (2 à 120 caractères).';
        }
        if ($description === '' || mb_strlen($description) < 10) {
            $errors[] = 'La description est obligatoire (minimum 10 caractères).';
        }
        if (!in_array($category, ['indoor', 'outdoor'], true)) {
            $errors[] = 'Catégorie invalide.';
        }
        if (!in_array($difficulty, ['beginner', 'intermediate', 'advanced'], true)) {
            $errors[] = 'Niveau de difficulté invalide.';
        }
        if (mb_strlen($equipment) > 255) {
            $errors[] = 'L’équipement ne doit pas dépasser 255 caractères.';
        }
        if ($image !== '' && !preg_match('#^(https://\S+|assets/images/[\w-]+\.(jpg|png|webp))$#', $image)) {
            $errors[] = 'L’URL de l’image est invalide.';
        }
        $met = (float)str_replace(',', '.', (string)($input['met'] ?? '5'));
        if ($met < 1 || $met > 20) {
            $errors[] = 'Le coût énergétique (MET) doit être compris entre 1 et 20.';
        }
        if (mb_strlen($image) > 500) {
            $errors[] = 'L’URL de l’image est trop longue.';
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'data' => [
                'name' => $name,
                'description' => $description,
                'category' => $category,
                'difficulty_level' => $difficulty,
                'required_equipment' => $equipment,
                'image' => $image !== '' ? $image : null,
                'met' => $met,
            ],
        ];
    }

    public static function create(): void
    {
        self::requireAnyRole('admin', 'professionnel');
        self::requireCsrf();
        $v = self::validate($_POST);
        $old = $_POST;
        if (!$v['ok']) {
            self::failWith('mod6_admin_sports', $v['errors'], $old);
        }
        $pdo = Database::getConnexion();
        $check = $pdo->prepare('SELECT id FROM sports WHERE name = :name LIMIT 1');
        $check->execute([':name' => $v['data']['name']]);
        if ($check->fetch() !== false) {
            self::failWith('mod6_admin_sports', ['Ce sport existe déjà.'], $old);
        }
        $stmt = $pdo->prepare(
            'INSERT INTO sports (name, description, category, difficulty_level, required_equipment, image, met)
             VALUES (:name, :description, :category, :difficulty_level, :required_equipment, :image, :met)'
        );
        $stmt->execute([
            ':name' => $v['data']['name'],
            ':description' => $v['data']['description'],
            ':category' => $v['data']['category'],
            ':difficulty_level' => $v['data']['difficulty_level'],
            ':required_equipment' => $v['data']['required_equipment'],
            ':image' => $v['data']['image'],
            ':met' => $v['data']['met'],
        ]);
        self::succeed('mod6_admin_sports', 'Activité sportive ajoutée avec succès.');
    }

    public static function update(): void
    {
        self::requireAnyRole('admin', 'professionnel');
        self::requireCsrf();
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            self::failWith('mod6_admin_sports', ['Identifiant de sport invalide.']);
        }
        $v = self::validate($_POST);
        if (!$v['ok']) {
            self::failWith('mod6_admin_sports', $v['errors'], $_POST, '&edit=' . $id);
        }
        $pdo = Database::getConnexion();
        $check = $pdo->prepare('SELECT id FROM sports WHERE name = :name AND id <> :id LIMIT 1');
        $check->execute([':name' => $v['data']['name'], ':id' => $id]);
        if ($check->fetch() !== false) {
            self::failWith('mod6_admin_sports', ['Un autre sport porte déjà ce nom.'], $_POST, '&edit=' . $id);
        }
        $stmt = $pdo->prepare(
            'UPDATE sports SET name = :name, description = :description, category = :category,
             difficulty_level = :difficulty_level, required_equipment = :required_equipment, image = :image, met = :met
             WHERE id = :id'
        );
        $stmt->execute([
            ':name' => $v['data']['name'],
            ':description' => $v['data']['description'],
            ':category' => $v['data']['category'],
            ':difficulty_level' => $v['data']['difficulty_level'],
            ':required_equipment' => $v['data']['required_equipment'],
            ':image' => $v['data']['image'],
            ':met' => $v['data']['met'],
            ':id' => $id,
        ]);
        self::succeed('mod6_admin_sports', 'Activité sportive mise à jour.');
    }

    public static function delete(): void
    {
        self::requireAnyRole('admin', 'professionnel');
        self::requireCsrf();
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            self::failWith('mod6_admin_sports', ['Identifiant de sport invalide.']);
        }
        try {
            $stmt = Database::getConnexion()->prepare('DELETE FROM sports WHERE id = :id');
            $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            self::failWith('mod6_admin_sports', ['Suppression impossible: ce sport est utilise par des séances personnelles. Supprimez d’abord les séances associées.']);
        }
        self::succeed('mod6_admin_sports', 'Activité sportive supprimée.');
    }
}
