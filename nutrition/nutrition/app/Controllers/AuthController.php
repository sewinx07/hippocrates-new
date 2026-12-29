<?php
/**
 * app/Controllers/AuthController.php - Authentification (Module Utilisateurs).
 * Inscription (password_hash), connexion (password_verify, session_regenerate_id,
 * verrouillage après 5 échecs) et déconnexion. Tout le SQL (requêtes préparées) est ici.
 * Si le module « utilisateurs » est installé à côté, la connexion se fait chez lui.
 */
class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_MINUTES = 15;

    // ==============================================================
    // REGISTER
    // ==============================================================
    public function register(): void
    {
        if (Hippo::estInstalle('utilisateurs')) {
            header('Location: ' . Hippo::urlInscription('register'));
            exit;
        }
        $errors = [];
        $old    = [];

        if ($this->isPost()) {
            $old = ['full_name' => trim((string) ($_POST['full_name'] ?? '')), 'username' => trim($_POST['username'] ?? ''), 'email' => trim($_POST['email'] ?? '')];

            $v = new Validator($_POST);
            $v->field('full_name', 'Nom complet')->required()->min(3)->max(150);
            $v->field('username', "Nom d'utilisateur")->required()
              ->regex('/^[a-zA-Z0-9_\-]{3,50}$/', "Le nom d'utilisateur contient 3 à 50 caractères (lettres, chiffres, _ ou -).");
            $v->field('email', 'Adresse e-mail')->required()->email()->max(150);
            $v->field('password', 'Mot de passe')->required()->password();
            $v->field('password_confirm', 'Confirmation')->required()->matches('password', 'Les mots de passe ne correspondent pas.');

            if (!$v->fails() && $this->existsByEmailOrUsername($old['email'], $old['username'])) {
                $v->addError('email', 'Cet e-mail ou ce nom d\'utilisateur est déjà utilisé.');
            }

            if (!$v->fails()) {
                $user = new UserModel();
                $user->setFullName($old['full_name']);
                $user->setUsername($old['username']);
                $user->setEmail($old['email']);
                $user->setPassword(password_hash($_POST['password'], PASSWORD_DEFAULT)); // jamais en clair
                $user->setRole(ROLE_USER); // pas d'auto-promotion : professionnels/admins créés par un admin
                $this->insertUser($user);

                flash('success', 'Compte créé avec succès : vous pouvez maintenant vous connecter.');
                $this->redirect('login');
            }
            $errors = $v->errors();
        }

        $this->render('auth/register', [
            'title' => 'Inscription', 'currentPage' => 'register', 'errors' => $errors, 'old' => $old,
        ]);
    }

    // ==============================================================
    // LOGIN
    // ==============================================================
    public function login(): void
    {
        if (Hippo::estInstalle('utilisateurs')) {
            header('Location: ' . Hippo::urlConnexion('login'));
            exit;
        }
        $errors = [];
        $old    = [];

        if ($this->isPost()) {
            $old = ['login' => trim((string) ($_POST['login'] ?? ''))];
            $password = (string) ($_POST['password'] ?? '');

            $v = new Validator($_POST);
            $v->field('login', "E-mail ou nom d'utilisateur")->required()->max(150);
            $v->field('password', 'Mot de passe')->required();

            if (!$v->fails()) {
                $user = $this->findByLogin($old['login']);

                if ($user && $user->getLockedUntil() && strtotime($user->getLockedUntil()) > time()) {
                    $errors['global'] = 'Trop de tentatives échouées. Réessayez dans quelques minutes.';
                } elseif (!$user || !password_verify($password, $user->getPassword())) {
                    if ($user) {
                        $this->registerFailure($user);
                    }
                    // Message volontairement générique : ne révèle jamais si le compte existe.
                    $errors['global'] = 'Identifiants incorrects.';
                } elseif ($user->getStatus() !== 'active') {
                    $errors['global'] = "Votre compte est bloqué. Contactez l'administrateur.";
                } else {
                    if (password_needs_rehash($user->getPassword(), PASSWORD_DEFAULT)) {
                        $this->query('UPDATE users SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user->getId()]);
                    }
                    $this->query('DELETE FROM nutrition_login_locks WHERE user_id = ?', [$user->getId()]);
                    Auth::startSession($user->getId(), $user->getUsername(), $user->getFullName(), $user->getRole());
                    $this->redirect(Auth::homeAction());
                }
            } else {
                $errors = $v->errors();
            }
        }

        $this->render('auth/login', [
            'title' => 'Connexion', 'currentPage' => 'login', 'errors' => $errors, 'old' => $old,
        ]);
    }

    // ==============================================================
    // LOGOUT (POST + CSRF)
    // ==============================================================
    public function logout(): void
    {
        Auth::logout();
        header('Location: ' . Hippo::urlConnexion('login'));
        exit;
    }

    // ==============================================================
    // DATA ACCESS (requêtes préparées : protection contre l'injection SQL)
    // ==============================================================
    private function findByLogin(string $login): ?UserModel
    {
        $row = $this->fetchRow(
            'SELECT u.*, l.failed_attempts, l.locked_until FROM users u
               LEFT JOIN nutrition_login_locks l ON l.user_id = u.id
              WHERE u.email = ? OR u.username = ? LIMIT 1',
            [$login, $login]
        );
        return $row ? UserModel::fromArray($row) : null;
    }

    private function existsByEmailOrUsername(string $email, string $username): bool
    {
        return (bool) $this->fetchRow('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1', [$email, $username]);
    }

    private function insertUser(UserModel $user): int
    {
        $this->query(
            'INSERT INTO users (full_name, username, email, password, role) VALUES (?, ?, ?, ?, ?)',
            [$user->getFullName(), $user->getUsername(), $user->getEmail(), $user->getPassword(), $user->getRole()]
        );
        return $this->lastInsertId();
    }

    /** Compte les échecs et verrouille le compte après MAX_ATTEMPTS erreurs. */
    private function registerFailure(UserModel $user): void
    {
        $attempts = $user->getFailedAttempts() + 1;
        $lockedUntil = null;
        if ($attempts >= self::MAX_ATTEMPTS) {
            $lockedUntil = date('Y-m-d H:i:s', time() + self::LOCK_MINUTES * 60);
            $attempts = 0;
        }
        $this->query(
            'INSERT INTO nutrition_login_locks (user_id, failed_attempts, locked_until) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE failed_attempts = VALUES(failed_attempts), locked_until = VALUES(locked_until)',
            [$user->getId(), $attempts, $lockedUntil]
        );
    }
}
