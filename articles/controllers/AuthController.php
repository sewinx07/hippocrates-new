<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../services/SmsService.php';

/**
 * Authentification du module (session, mot de passe haché, rôles, CSRF).
 * Si le module « utilisateurs » est installé à côté, la connexion se fait chez lui ; sinon ce fichier suffit.
 */
class AuthController
{
    // Règles du mot de passe à l'inscription (modifiables ici).
    private const PASSWORD_MIN = 8;
    private const PASSWORD_MAX = 72; // limite de bcrypt

    /** Redirige vers la page de connexion si personne n'est connecté. */
    public static function requireAuth(): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: ' . Hippo::urlConnexion('login'));
            exit;
        }
    }

    /** Exige un rôle précis (ex. « admin »). */
    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (($_SESSION['role'] ?? '') !== $role) {
            http_response_code(403);
            Hippo::message('Accès refusé', 'Votre compte ne permet pas d\'ouvrir cette page.');
            exit;
        }
    }

    /** Exige l'un des rôles listés (ex. professionnel ou admin). */
    public static function requireAnyRole(array $roles): void
    {
        self::requireAuth();
        if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
            http_response_code(403);
            Hippo::message('Accès refusé', 'Votre compte ne permet pas d\'ouvrir cette page.');
            exit;
        }
    }

    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    public function showLogin(array $errors = [], string $oldLogin = ''): void
    {
        if (empty($_SESSION['user_id']) && Hippo::estInstalle('utilisateurs')) {
            header('Location: ' . Hippo::urlConnexion('login'));
            exit;
        }
        if (!empty($_SESSION['user_id'])) {
            header('Location: index.php?action=' . (($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard' : 'articles'));
            exit;
        }
        $csrfToken = $this->getCsrfToken();
        $notice = null;
        if (($_GET['notice'] ?? '') === 'logged_out') {
            $notice = ['type' => 'success', 'text' => 'Vous êtes déconnecté.'];
        } elseif (($_GET['notice'] ?? '') === 'registered') {
            $notice = ['type' => 'success', 'text' => 'Compte créé ! Vous pouvez vous connecter.'];
        }
        require __DIR__ . '/../views/front/login.php';
    }

    public function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            Hippo::message('Action impossible', 'Cette adresse ne s\'ouvre pas directement : utilisez les boutons du site.');
            exit;
        }
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            Hippo::message('Formulaire expiré', 'Revenez à la page précédente, rechargez-la puis recommencez.');
            exit;
        }

        $login = trim((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $errors = [];
        if ($login === '' || mb_strlen($login) > 150) {
            $errors[] = 'Saisissez votre nom d\'utilisateur ou votre e-mail.';
        }
        if ($password === '') {
            $errors[] = 'Saisissez votre mot de passe.';
        }
        if ($errors) {
            $this->showLogin($errors, $login);
            return;
        }

        $user = UserModel::findByLogin($login);
        // Message volontairement identique dans les deux cas (pas d'énumération de comptes).
        if ($user === null || !password_verify($password, $user->getPasswordHash())) {
            $this->showLogin(['Identifiants incorrects.'], $login);
            return;
        }
        if (!$user->isActive()) {
            $this->showLogin(['Ce compte est bloqué. Contactez un administrateur.'], $login);
            return;
        }

        session_regenerate_id(true); // contre la fixation de session
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['username'] = $user->getUsername();
        $_SESSION['full_name'] = $user->getFullName();
        $_SESSION['role'] = $user->getRole();
        unset($_SESSION['csrf_token']);

        // Redirection selon le rôle : Back Office pour l'admin, Front Office sinon.
        header('Location: index.php?action=' . ($user->getRole() === 'admin' ? 'admin_dashboard' : 'articles'));
        exit;
    }


    /* ======================= INSCRIPTION ======================= */

    public function showRegister(array $errors = [], array $old = []): void
    {
        if (empty($_SESSION['user_id']) && Hippo::estInstalle('utilisateurs')) {
            header('Location: ' . Hippo::urlInscription('register'));
            exit;
        }
        if (!empty($_SESSION['user_id'])) {
            header('Location: index.php?action=articles');
            exit;
        }
        $csrfToken = $this->getCsrfToken();
        $old += ['full_name' => '', 'username' => '', 'email' => '', 'phone' => ''];
        require __DIR__ . '/../views/front/register.php';
    }

    public function register(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            Hippo::message('Action impossible', 'Cette adresse ne s\'ouvre pas directement : utilisez les boutons du site.');
            exit;
        }
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            Hippo::message('Formulaire expiré', 'Revenez à la page précédente, rechargez-la puis recommencez.');
            exit;
        }

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $phoneRaw = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        $old = ['full_name' => $fullName, 'username' => $username, 'email' => $email, 'phone' => $phoneRaw];

        $errors = [];
        if (mb_strlen($fullName) < 3 || mb_strlen($fullName) > 150) {
            $errors[] = 'Le nom complet doit contenir entre 3 et 150 caractères.';
        }
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
            $errors[] = 'Nom d\'utilisateur : 3 à 50 caractères (lettres, chiffres, _ . -).';
        }
        if ($email === '' || mb_strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Adresse e-mail invalide.';
        }
        $phone = null;
        if ($phoneRaw !== '') {
            $phone = SmsService::normalizePhone($phoneRaw);
            if ($phone === null) {
                $errors[] = 'Numéro de téléphone invalide (ex. 20 123 456 ou +216 20 123 456).';
            }
        }
        $len = mb_strlen($password);
        if ($len < self::PASSWORD_MIN || $len > self::PASSWORD_MAX) {
            $errors[] = 'Le mot de passe doit contenir entre ' . self::PASSWORD_MIN . ' et ' . self::PASSWORD_MAX . ' caractères.';
        } elseif (!preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/\d/', $password)) {
            $errors[] = 'Le mot de passe doit contenir au moins une majuscule, une minuscule et un chiffre.';
        } elseif ($password !== $confirm) {
            $errors[] = 'Les deux mots de passe ne correspondent pas.';
        }
        if (!$errors) {
            if (UserModel::usernameExists($username)) {
                $errors[] = 'Ce nom d\'utilisateur est déjà pris.';
            }
            if (UserModel::emailExists($email)) {
                $errors[] = 'Un compte existe déjà avec cet e-mail.';
            }
        }
        if ($errors) {
            $this->showRegister($errors, $old);
            return;
        }

        try {
            // Le rôle est TOUJOURS « user » : il n'est jamais lu dans le formulaire (sinon n'importe qui se ferait admin).
            UserModel::create($fullName, $username, $email, password_hash($password, PASSWORD_DEFAULT), 'user', $phone);
        } catch (PDOException $e) {
            // Course entre deux inscriptions identiques : la contrainte UNIQUE de la base protège.
            $this->showRegister(['Ce nom d\'utilisateur ou cet e-mail est déjà utilisé.'], $old);
            return;
        }
        header('Location: index.php?action=login&notice=registered');
        exit;
    }

    public function logout(): void
    {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
            header('Location: index.php?action=articles');
            exit;
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
        }
        session_destroy();
        header('Location: ' . (Hippo::estInstalle('utilisateurs') ? Hippo::urlConnexion('login') : 'index.php?action=login&notice=logged_out'));
        exit;
    }
}
