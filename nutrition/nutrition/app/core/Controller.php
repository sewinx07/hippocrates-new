<?php
/**
 * app/core/Controller.php
 * Contrôleur de base :
 * il capture le contenu de la page dans $content puis inclut le layout de la zone
 * (front = Front Office, back = Back Office). Les vues restent du HTML pur.
 *
 * Architecture MVC : TOUTE la logique (SQL préparé, validation, sessions…) est dans
 * les contrôleurs ; les modèles ne contiennent que des attributs + getters/setters.
 */
abstract class Controller
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ------------------------------------------------------------------
    // Rendu des vues
    // ------------------------------------------------------------------

    /**
     * @param string $view  chemin relatif dans app/Views/{area}/pages/ (ex. 'users/index')
     * @param array  $data  variables transmises à la vue
     * @param string $area  'front' (Front Office) ou 'back' (Back Office)
     */
    protected function render(string $view, array $data = [], string $area = 'front'): void
    {
        self::renderView('pages/' . $view, $data, $area);
    }

    /** Rendu statique (utilisé aussi par le routeur pour les pages d'erreur). */
    public static function renderView(string $view, array $data, string $area): void
    {
        $viewsDir = __DIR__ . '/../Views/';
        $file = $view === 'errors/error' ? $viewsDir . 'errors/error.php' : $viewsDir . $area . '/' . $view . '.php';

        $data['title']       = $data['title'] ?? config('app_name');
        $data['currentPage'] = $data['currentPage'] ?? ($_GET['action'] ?? 'home');
        extract($data, EXTR_SKIP);

        ob_start();
        require $file;
        $content = ob_get_clean();

        require $viewsDir . $area . '/layout.php';
    }

    // ------------------------------------------------------------------
    // Navigation et entrées
    // ------------------------------------------------------------------

    protected function redirect(string $action, array $params = []): never
    {
        header('Location: ' . url($action, $params));
        exit;
    }

    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    /** Entier positif depuis $_GET (ex. ?id=3) ; 0 si absent ou invalide. */
    protected function id(string $key = 'id'): int
    {
        $v = filter_var($_GET[$key] ?? $_POST[$key] ?? 0, FILTER_VALIDATE_INT);
        return ($v !== false && $v > 0) ? $v : 0;
    }

    protected function notFound(): never
    {
        Router::error(404);
    }

    protected function forbidden(): never
    {
        Router::error(403);
    }

    // ------------------------------------------------------------------
    // Accès base de données (requêtes TOUJOURS préparées)
    // ------------------------------------------------------------------

    /**
     * Prépare et exécute une requête. Les entiers sont liés en PARAM_INT
     * (indispensable pour LIMIT/OFFSET avec les vraies requêtes préparées).
     */
    protected function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $name = is_int($key) ? $key + 1 : ':' . ltrim((string) $key, ':');
            $type = match (true) {
                is_int($value)  => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default         => PDO::PARAM_STR,
            };
            $stmt->bindValue($name, $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    /** Une ligne (tableau associatif) ou null. */
    protected function fetchRow(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** Toutes les lignes. */
    protected function fetchRows(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /** Première colonne de la première ligne (COUNT(*), SUM(...)). */
    protected function fetchValue(string $sql, array $params = [])
    {
        return $this->query($sql, $params)->fetchColumn();
    }

    protected function lastInsertId(): int
    {
        return (int) $this->db->lastInsertId();
    }

    /** Horodatage courant au format base de données (calculé en PHP : portable). */
    protected function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
