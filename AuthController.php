<?php
declare(strict_types=1);

/**
 * Connexion et inscription, utilisées quand le module est installé seul.
 * Si le module « utilisateurs » est présent, c'est sa page de connexion qui sert.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/ControllerHelpers.php';

final class AuthController extends Security
{
    use ControllerHelpers;

    private static function isStrongPassword(string $password): bool
    {
        return mb_strlen($password) >= 8
            && preg_match('/[A-Z]/', $password) === 1
            && preg_match('/[a-z]/', $password) === 1
            && preg_match('/[0-9]/', $password) === 1;
    }

    /* ================================================================
       Authentification
       ================================================================ */

    public static function register(): void
    {
        self::requireCsrf();

        $username = trim((string)($_POST['username'] ?? ''));
        $email    = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['confirm_password'] ?? '');
        $errors   = [];

        if (mb_strlen($username) < 3 || mb_strlen($username) > 30 || !preg_match('/^[A-Za-z0-9_]+$/', $username)) {
            $errors[] = "Le nom d'utilisateur doit contenir 3 à 30 caractères alphanumériques ou tirets bas.";
        }
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Adresse e-mail invalide.';
        }
        if (!self::isStrongPassword($password)) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre.';
        }
        if ($password !== $confirm) {
            $errors[] = 'La confirmation du mot de passe ne correspond pas.';
        }

        $pdo = Database::getConnexion();

        if ($errors === []) {
            $check = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
            $check->execute([':u' => $username, ':e' => $email]);
            if ($check->fetch() !== false) {
                $errors[] = "Ce nom d'utilisateur ou cette adresse e-mail est déjà utilisé.";
            }
        }

        if ($errors !== []) {
            self::failWith('mod1_register', $errors, ['username' => $username, 'email' => $email]);
        }

        $stmt = $pdo->prepare('INSERT INTO users (username, email, password, role, status) VALUES (:u, :e, :p, :r, :s)');
        $stmt->execute([
            ':u' => $username,
            ':e' => $email,
            ':p' => password_hash($password, PASSWORD_DEFAULT),
            ':r' => 'user',
            ':s' => 'active',
        ]);
        $id = (int)$pdo->lastInsertId();

        session_regenerate_id(true);
        $_SESSION['user_id']       = $id;
        $_SESSION['username']      = $username;
        $_SESSION['full_name']     = '';
        $_SESSION['role']          = 'user';
        $_SESSION['last_activity'] = time();

        self::succeed('mod1_profile', 'Bienvenue sur Hippocrates, ' . $username . ' ! Créez votre profil santé pour pouvoir planifier des consultations.');
    }

    public static function login(): void
    {
        self::requireCsrf();

        $login    = trim((string)($_POST['login'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($login === '' || $password === '') {
            self::failWith('mod1_login', ['Veuillez saisir votre identifiant et votre mot de passe.'], ['login' => $login]);
        }

        $stmt = Database::getConnexion()->prepare('SELECT * FROM users WHERE email = :login_email OR username = :login_username LIMIT 1');
        $stmt->execute([':login_email' => $login, ':login_username' => $login]);
        $row = $stmt->fetch();

        if ($row === false || !password_verify($password, (string)$row['password'])) {
            self::failWith('mod1_login', ['Identifiant ou mot de passe incorrect.'], ['login' => $login]);
        }
        if (($row['status'] ?? '') !== 'active') {
            self::failWith('mod1_login', ["Ce compte est bloqué. Contactez l'administrateur."]);
        }

        session_regenerate_id(true);
        $_SESSION['user_id']       = (int)$row['id'];
        $_SESSION['username']      = (string)$row['username'];
        $_SESSION['full_name']     = (string)($row['full_name'] ?? '');
        $_SESSION['role']          = (string)$row['role'];
        $_SESSION['last_activity'] = time();

        self::succeed(match ((string)$row['role']) {
            'admin'         => 'mod1_admin_consultations',
            'professionnel' => 'mod1_pro_consultations',
            default         => 'mod1_profile',
        }, 'Connexion réussie.');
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

        header('Location: ' . Hippo::urlConnexion('mod1_login'));
        exit;
    }
}
