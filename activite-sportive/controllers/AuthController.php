<?php
declare(strict_types=1);

/**
 * Connexion, inscription et déconnexion propres au module.
 * Quand le module Utilisateurs est installé, c'est sa page de connexion qui est utilisée.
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

    private static function failWith(array $errors, array $old = []): void
    {
        $_SESSION['hippocrates_errors'] = $errors;
        $_SESSION['hippocrates_old']    = $old;
        self::redirect('mod6_login');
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

        $destination = 'home';
        $_SESSION['hippocrates_success'] = 'Connexion réussie.';
        self::redirect($destination);
    }

    public static function register(): void
    {
        self::requireCsrf();
        $v = [];
        foreach (['full_name', 'username', 'email'] as $key) { $v[$key] = trim((string)($_POST[$key] ?? '')); }
        $password = (string)($_POST['password'] ?? '');
        $errors = [];
        if (mb_strlen($v['full_name']) < 3 || mb_strlen($v['full_name']) > 150) { $errors[] = 'Le nom complet doit contenir entre 3 et 150 caractères.'; }
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $v['username'])) { $errors[] = 'Le nom d\'utilisateur doit contenir 3 à 50 lettres sans accent, chiffres, points ou tirets.'; }
        if (filter_var($v['email'], FILTER_VALIDATE_EMAIL) === false || mb_strlen($v['email']) > 150) { $errors[] = 'L\'adresse e-mail est invalide.'; }
        if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password)) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre.';
        }
        if ($password !== (string)($_POST['password_confirm'] ?? '')) { $errors[] = 'Les deux mots de passe sont différents.'; }
        if ($errors === []) {
            try {
                // Le rôle est toujours « user » : il ne vient jamais du formulaire.
                Database::getConnexion()->prepare("INSERT INTO users (username, email, full_name, password, role) VALUES (:u, :e, :n, :p, 'user')")
                    ->execute([':u' => $v['username'], ':e' => $v['email'], ':n' => $v['full_name'], ':p' => password_hash($password, PASSWORD_DEFAULT)]);
                $_SESSION['hippocrates_success'] = 'Votre compte est créé, vous pouvez vous connecter.';
                self::redirect('mod6_login');
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') { throw $e; }
                $errors[] = 'Cet e-mail ou ce nom d\'utilisateur est déjà utilisé.';
            }
        }
        $_SESSION['hippocrates_errors'] = $errors;
        $_SESSION['hippocrates_old'] = $v;
        self::redirect('mod6_register');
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

        header('Location: ' . Hippo::urlConnexion('mod6_login'));
        exit;
    }
}
