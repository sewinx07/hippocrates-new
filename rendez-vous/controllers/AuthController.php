<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/Validator.php';

final class AuthController
{
    private static function redirect(string $action): void
    {
        header('Location: index.php?action=' . $action);
        exit;
    }

    private static function requireCsrf(): void
    {
        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Jeton CSRF invalide ou expiré.');
        }
    }

    /** Hash factice : permet de dépenser le même temps de calcul quand le compte n'existe pas. */
    private const DUMMY_HASH = '$2y$10$YXMA2DnmqGMDe67SKSnNC.cAWnPBFUOyfAqOPKgAhOBDQBr/saWua';

    /** Erreurs affichées sous les champs du formulaire (relues par views/auth/login.php). */
    private static function failFields(array $fieldErrors, array $old): void
    {
        $_SESSION['login_errors'] = $fieldErrors;
        $_SESSION['hippocrates_old'] = $old;
        self::redirect('grv_login');
    }

    private static function failCredentials(array $old, string $message = 'Identifiant ou mot de passe incorrect.'): void
    {
        Security::addToast('error', 'Erreur', $message);
        $_SESSION['hippocrates_old'] = $old;
        self::redirect('grv_login');
    }

    public static function login(): void
    {
        self::requireCsrf();

        $login = Validator::str($_POST['login'] ?? null);
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $old = ['login' => $login];

        // Validation 100 % serveur : ni HTML ni JavaScript.
        $fieldErrors = [];
        if ($login === '') {
            $fieldErrors['login'] = 'Veuillez saisir votre email ou nom d\'utilisateur.';
        } elseif (mb_strlen($login) > 150) {
            $fieldErrors['login'] = 'Identifiant trop long.';
        } elseif (str_contains($login, '@')) {
            // Un identifiant contenant @ est un email : il doit être valide.
            $emailError = Validator::email($login);
            if ($emailError !== null) { $fieldErrors['login'] = $emailError; }
        }
        if ($password === '') {
            $fieldErrors['password'] = 'Veuillez saisir votre mot de passe.';
        }
        if ($fieldErrors !== []) {
            self::failFields($fieldErrors, $old);
        }

        try {
            $pdo = Database::getConnexion();
            $stmt = $pdo->prepare('SELECT id, username, full_name, password, role, status FROM `users` WHERE email = :login_email OR username = :login_username LIMIT 1');
            $stmt->execute([':login_email' => $login, ':login_username' => $login]);
            $row = $stmt->fetch();
        } catch (PDOException $e) {
            error_log('Hippocrates login: ' . $e->getMessage());
            self::failCredentials($old, 'Service momentanément indisponible. Veuillez réessayer plus tard.');
        }

        // Toujours un password_verify() (même compte inconnu) : pas de fuite par le temps de réponse.
        $hash = $row === false ? self::DUMMY_HASH : (string)$row['password'];
        $passwordOk = password_verify($password, $hash);

        // Message générique : ne révèle pas si le compte existe.
        if ($row === false || !$passwordOk) {
            self::failCredentials($old);
        }
        // Le rôle vient uniquement de la base de données, jamais du formulaire.
        $role = (string)$row['role'];
        if (!in_array($role, ['user', 'professionnel', 'admin'], true)) {
            self::failCredentials($old);
        }
        if (($row['status'] ?? '') !== 'active') {
            self::failCredentials($old, 'Ce compte est bloqué. Contactez l\'administrateur.');
        }

        session_regenerate_id(true);
        unset($_SESSION['csrf_token'], $_SESSION['login_errors']);
        $_SESSION['user_id'] = (int)$row['id'];
        $_SESSION['username'] = (string)$row['username'];
        $_SESSION['full_name'] = (string)($row['full_name'] ?? $row['username'] ?? '');
        $_SESSION['role'] = $role;
        $_SESSION['last_activity'] = time();

        Security::addToast('success', 'Connexion réussie', 'Bienvenue sur Hippocrates.');
        if ($role === 'admin') {
            $destination = 'grv_admin_dashboard';
        } elseif ($role === 'professionnel') {
            $destination = 'grv_doctor_dashboard';
        } else {
            $destination = 'grv_dashboard';
        }
        // Visiteur qui voulait réserver avant de se connecter : retour au médecin choisi.
        $wanted = (int)($_SESSION['book_after_login'] ?? 0);
        unset($_SESSION['book_after_login']);
        if ($role === 'user' && $wanted > 0) {
            self::redirect('grv_book&doctor_id=' . $wanted);
        }
        self::redirect($destination);
    }

    /** Mêmes règles pour les patients et les administrateurs. @return array<string,string> */
    private static function validateAccount(array $v, string $password, string $confirm): array
    {
        return Validator::collect([
            'full_name'        => Validator::fullName($v['full_name']),
            'username'         => Validator::username($v['username']),
            'email'            => Validator::email($v['email']),
            'phone'            => Validator::phone($v['phone'], false),
            'password'         => Validator::password($password),
            'password_confirm' => Validator::passwordConfirm($password, $confirm),
        ]);
    }

    /** Le rôle est fixé par la route appelante, jamais par le formulaire. */
    private static function createAccount(string $role, string $back, string $next): void
    {
        self::requireCsrf();
        $v = [];
        foreach (['full_name', 'username', 'email', 'phone'] as $k) { $v[$k] = Validator::str($_POST[$k] ?? null); }
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
        $errors = self::validateAccount($v, $password, $confirm);
        $pdo = Database::getConnexion();
        foreach (['email' => 'Cet email est déjà utilisé.', 'username' => 'Ce nom d\'utilisateur est déjà pris.'] as $col => $msg) {
            $stmt = $pdo->prepare("SELECT 1 FROM `users` WHERE $col = :v");
            $stmt->execute([':v' => $v[$col]]);
            if (!isset($errors[$col]) && $stmt->fetch()) { $errors[$col] = $msg; }
        }
        if ($errors === []) {
            try {
                $pdo->prepare('INSERT INTO `users` (username, email, full_name, phone, password, role, status) VALUES (:u, :e, :n, :p, :h, :r, \'active\')')
                    ->execute([':u' => $v['username'], ':e' => $v['email'], ':n' => $v['full_name'], ':p' => $v['phone'] ?: null,
                        ':h' => password_hash($password, PASSWORD_DEFAULT), ':r' => $role]);
                Security::addToast('success', 'Compte créé', $role === 'admin' ? 'Le compte administrateur a été créé.' : 'Vous pouvez maintenant vous connecter.');
                self::redirect($next);
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') { throw $ex; }
                $errors['email'] = 'Cet email ou ce nom d\'utilisateur vient d\'être utilisé.';
            }
        }
        $_SESSION['reg_errors'] = $errors;
        $_SESSION['reg_old'] = $v;
        self::redirect($back);
    }

    public static function register(): void
    {
        self::createAccount('user', 'grv_register', 'grv_login');
    }

    public static function createAdmin(): void
    {
        Security::requireRole('admin');
        self::createAccount('admin', 'grv_admin_accounts', 'grv_admin_accounts');
    }

    public static function admins(): array
    {
        return Database::getConnexion()->query("SELECT id, full_name, username, email, status FROM `users` WHERE role = 'admin' ORDER BY id")->fetchAll();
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
        header('Location: ' . Hippo::urlConnexion('grv_login'));
        exit;
    }
}
