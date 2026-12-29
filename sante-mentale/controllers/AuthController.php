<?php
declare(strict_types=1);

/**
 * Connexion, inscription et déconnexion, utilisées quand le module est installé seul.
 * Si le module « utilisateurs » est présent, ce sont ses pages qui servent.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';

final class AuthController
{
    private static function redirect(string $action): void
    {
        header('Location: index.php?action=' . $action);
        exit;
    }

    private static function failWith(array $errors, array $old = [], string $page = 'mh_login'): void
    {
        $_SESSION['hippocrates_errors'] = $errors;
        $_SESSION['hippocrates_old']    = $old;
        self::redirect($page);
    }

    private static function requireCsrf(): void
    {
        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Jeton CSRF invalide ou expiré.');
        }
    }

    public static function login(): void
    {
        self::requireCsrf();

        $login    = trim((string)($_POST['login'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($login === '' || $password === '') {
            self::failWith(['Veuillez saisir votre identifiant et votre mot de passe.'], ['login' => $login]);
        }

        $pdo  = Database::getConnexion();
        // Deux marqueurs distincts : PDO en mode natif interdit leur réutilisation.
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :login_email OR username = :login_username LIMIT 1');
        $stmt->execute([':login_email' => $login, ':login_username' => $login]);
        $row = $stmt->fetch();

        if ($row === false || !password_verify($password, (string)$row['password'])) {
            self::failWith(['Identifiant ou mot de passe incorrect.'], ['login' => $login]);
        }
        if (($row['status'] ?? '') !== 'active') {
            self::failWith(['Ce compte est bloqué. Contactez l\'administrateur.'], ['login' => $login]);
        }

        session_regenerate_id(true);
        $_SESSION['user_id']       = (int)$row['id'];
        $_SESSION['username']      = (string)$row['username'];
        $_SESSION['full_name']     = (string)($row['full_name'] ?? '');
        $_SESSION['role']          = (string)$row['role'];
        $_SESSION['last_activity'] = time();

        $destination = ($row['role'] ?? '') === 'admin' ? 'mh_admin' : 'mh_front';
        $_SESSION['hippocrates_success'] = 'Connexion réussie.';
        self::redirect($destination);
    }

    public static function register(): void
    {
        self::requireCsrf();

        $username = trim((string)($_POST['username'] ?? ''));
        $email    = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $errors   = [];

        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
            $errors[] = "Le nom d'utilisateur doit contenir 3 à 30 lettres, chiffres ou tirets bas.";
        }
        if (mb_strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Adresse e-mail invalide.';
        }
        if (mb_strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre.';
        }
        if ($password !== (string)($_POST['confirm_password'] ?? '')) {
            $errors[] = 'La confirmation du mot de passe ne correspond pas.';
        }
        $pdo = Database::getConnexion();
        if ($errors === []) {
            $check = $pdo->prepare('SELECT 1 FROM users WHERE username = :u OR email = :e');
            $check->execute([':u' => $username, ':e' => $email]);
            if ($check->fetch() !== false) {
                $errors[] = "Ce nom d'utilisateur ou cette adresse e-mail est déjà utilisé.";
            }
        }
        if ($errors !== []) {
            self::failWith($errors, ['username' => $username, 'email' => $email], 'mh_register');
        }
        $pdo->prepare("INSERT INTO users (username, email, password, role, status) VALUES (:u, :e, :p, 'user', 'active')")
            ->execute([':u' => $username, ':e' => $email, ':p' => password_hash($password, PASSWORD_DEFAULT)]);

        $id = (int)$pdo->lastInsertId();
        session_regenerate_id(true);
        $_SESSION['user_id']       = $id;
        $_SESSION['username']      = $username;
        $_SESSION['full_name']     = '';
        $_SESSION['role']          = 'user';
        $_SESSION['last_activity'] = time();
        $_SESSION['hippocrates_success'] = 'Bienvenue ! Votre compte est créé.';
        self::redirect('mh_front');
    }

    public static function logout(): void
    {
        self::requireCsrf();

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();

        header('Location: ' . Hippo::urlConnexion('mh_login'));
        exit;
    }
}
