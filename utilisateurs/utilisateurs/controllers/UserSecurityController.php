<?php
declare(strict_types=1);

/**
 * Authentification, compte personnel et gestion des utilisateurs (Back Office admin).
 * Le profil santé et les consultations sont dans le module « profil-sante ».
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/ControllerHelpers.php';
require_once __DIR__ . '/../models/UserModel.php';

final class UserSecurityController extends Security
{
    use ControllerHelpers;

    /** Rôles que l'administrateur peut créer / supprimer (il ne gère ni ne supprime les admins). */
    public const MANAGED_ROLES = ['user', 'professionnel'];

    /** Page d'accueil selon le rôle. */
    public static function dashboardFor(string $role): string
    {
        return $role === 'admin' ? 'mod1_admin_users' : 'mod1_account';
    }

    /**
     * Mémorise le module d'où vient le visiteur (paramètre « retour » de la page de connexion).
     * Seuls les noms de modules installés sont acceptés : aucune adresse libre, donc pas de redirection piégée.
     */
    public static function memoriserRetour(): void
    {
        $module = $_GET['retour'] ?? null;
        if (is_string($module) && $module !== 'utilisateurs' && Hippo::estInstalle($module)) {
            $_SESSION['retour_module'] = $module;
        }
    }

    /** Après connexion, renvoie vers le module d'origine s'il y en a un. */
    private static function retourVersModule(): void
    {
        $module = $_SESSION['retour_module'] ?? null;
        unset($_SESSION['retour_module']);
        if (is_string($module) && Hippo::estInstalle($module)) {
            header('Location: ' . Hippo::urlModule($module));
            exit;
        }
        // Connexion demandée depuis la page d'accueil générale : on y retourne.
        if (Hippo::urlPortail() !== null) {
            header('Location: ' . Hippo::urlPortail());
            exit;
        }
    }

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
        self::retourVersModule();

        self::succeed('mod1_account', 'Bienvenue sur Hippocrates, ' . $username . ' ! Votre compte est créé.');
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
        self::retourVersModule();

        self::succeed(self::dashboardFor((string)$row['role']), 'Connexion réussie.');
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

        header('Location: index.php?action=mod1_login');
        exit;
    }

    /* ================================================================
       Lecture
       ================================================================ */

    public static function findUser(int $id): ?UserModel
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = Database::getConnexion()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : UserModel::fromArray($row);
    }

    /** Patients et professionnels (les administrateurs ne sont pas listés). @return array<int, UserModel> */
    public static function managedUsers(): array
    {
        $stmt = Database::getConnexion()->query("SELECT * FROM users WHERE role IN ('user', 'professionnel') ORDER BY id ASC");
        $users = [];
        foreach ($stmt->fetchAll() as $row) {
            $users[] = UserModel::fromArray($row);
        }
        return $users;
    }

    /** @return array{total:int, patients:int, professionals:int} */
    public static function userStats(): array
    {
        $row = Database::getConnexion()->query(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) AS patients,
                    SUM(CASE WHEN role = 'professionnel' THEN 1 ELSE 0 END) AS professionals
             FROM users
             WHERE role IN ('user', 'professionnel')"
        )->fetch() ?: [];

        return [
            'total'         => (int)($row['total'] ?? 0),
            'patients'      => (int)($row['patients'] ?? 0),
            'professionals' => (int)($row['professionals'] ?? 0),
        ];
    }

    /* ================================================================
       Back Office ADMIN — gestion des utilisateurs : lister, créer, bloquer, supprimer, exporter
       (aucune modification de profil n'est possible côté admin)
       ================================================================ */

    public static function createUser(): void
    {
        self::requireRole('admin');
        self::requireCsrf();

        $username = trim((string)($_POST['username'] ?? ''));
        $email    = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role     = (string)($_POST['role'] ?? 'user');
        $old      = ['username' => $username, 'email' => $email, 'role' => $role];
        $errors   = [];

        if (mb_strlen($username) < 3 || mb_strlen($username) > 30 || !preg_match('/^[A-Za-z0-9_]+$/', $username)) {
            $errors[] = "Nom d'utilisateur invalide (3-30 caractères alphanumériques).";
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Adresse e-mail invalide.';
        }
        if (!self::isStrongPassword($password)) {
            $errors[] = 'Mot de passe trop faible (8 caractères, majuscule, minuscule, chiffre).';
        }
        if (!in_array($role, self::MANAGED_ROLES, true)) {
            $errors[] = 'Rôle invalide (patient ou professionnel uniquement).';
        }

        $pdo = Database::getConnexion();
        if ($errors === []) {
            $check = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
            $check->execute([':u' => $username, ':e' => $email]);
            if ($check->fetch() !== false) {
                $errors[] = "Nom d'utilisateur ou e-mail déjà existant.";
            }
        }
        if ($errors !== []) {
            self::failWith('mod1_admin_users', $errors, $old);
        }

        $stmt = $pdo->prepare('INSERT INTO users (username, email, password, role, status) VALUES (:u, :e, :p, :r, :s)');
        $stmt->execute([
            ':u' => $username,
            ':e' => $email,
            ':p' => password_hash($password, PASSWORD_DEFAULT),
            ':r' => $role,
            ':s' => 'active',
        ]);

        self::succeed('mod1_admin_users', 'Utilisateur créé avec succès.');
    }

    public static function deleteUser(): void
    {
        self::requireRole('admin');
        self::requireCsrf();

        $id     = (int)($_POST['id'] ?? 0);
        $target = self::findUser($id);
        if ($target === null) {
            self::failWith('mod1_admin_users', ['Utilisateur introuvable.']);
        }
        if (!in_array($target->getRole(), self::MANAGED_ROLES, true)) {
            self::failWith('mod1_admin_users', ['Suppression impossible : seuls les patients et les professionnels peuvent être supprimés.']);
        }

        // ON DELETE CASCADE : le profil santé et les consultations liés disparaissent avec le compte.
        // Un autre module (rendez-vous, santé mentale...) peut interdire la suppression tant qu'il garde des données.
        try {
            $stmt = Database::getConnexion()->prepare('DELETE FROM users WHERE id = :id');
            $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            self::failWith('mod1_admin_users', ['Suppression impossible : « ' . $target->getUsername() . ' » a encore des données dans un autre module. Bloquez plutôt le compte.']);
        }

        self::succeed('mod1_admin_users', 'Utilisateur « ' . $target->getUsername() . ' » supprimé.');
    }

    /** Bloque ou débloque un compte. Un compte bloqué est déconnecté dès la page suivante, dans tous les modules. */
    public static function toggleStatus(): void
    {
        self::requireRole('admin');
        self::requireCsrf();

        $target = self::findUser((int)($_POST['id'] ?? 0));
        if ($target === null || !in_array($target->getRole(), self::MANAGED_ROLES, true)) {
            self::failWith('mod1_admin_users', ['Compte introuvable ou non modifiable.']);
        }
        $status = $target->getStatus() === 'active' ? 'blocked' : 'active';
        $stmt = Database::getConnexion()->prepare('UPDATE users SET status = :s WHERE id = :id');
        $stmt->execute([':s' => $status, ':id' => $target->getId()]);

        self::succeed('mod1_admin_users', 'Compte « ' . $target->getUsername() . ' » ' . ($status === 'blocked' ? 'bloqué.' : 'débloqué.'));
    }

    /** Télécharge la liste des comptes au format CSV (lisible par Excel). */
    public static function exportUsers(): void
    {
        self::requireRole('admin');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="utilisateurs-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', 'Utilisateur', 'Nom complet', 'E-mail', 'Rôle', 'Statut', 'Créé le'], ';', '"', '');
        foreach (self::managedUsers() as $u) {
            $ligne = [$u->getId(), $u->getUsername(), $u->getFullName(), $u->getEmail(), $u->getRole(), $u->getStatus(), $u->getCreatedAt()];
            // Une cellule commençant par = + - @ serait exécutée comme une formule par Excel.
            fputcsv($out, array_map(static fn ($v): string => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : (string)$v, $ligne), ';', '"', '');
        }
        fclose($out);
        exit;
    }

    /* ================================================================
       MON COMPTE — coordonnées et mot de passe (tous les rôles)
       ================================================================ */

    public static function updateAccount(): void
    {
        self::requireAuth();
        self::requireCsrf();

        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email    = trim((string)($_POST['email'] ?? ''));
        $phone    = preg_replace('/[\s.\-]/', '', (string)($_POST['phone'] ?? '')) ?? '';
        $old      = ['full_name' => $fullName, 'email' => $email, 'phone' => $phone];
        $errors   = [];

        if ($fullName !== '' && (mb_strlen($fullName) > 150 || !preg_match("/^[\p{L}][\p{L}\s'’.\-]{1,}$/u", $fullName))) {
            $errors[] = 'Le nom complet ne peut contenir que des lettres, espaces, points, tirets et apostrophes.';
        }
        if (mb_strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Adresse e-mail invalide.';
        }
        if ($phone !== '' && !preg_match('/^(\+\d{8,15}|\d{8})$/', $phone)) {
            $errors[] = 'Téléphone invalide : 8 chiffres, ou format international (+216XXXXXXXX).';
        }
        $pdo = Database::getConnexion();
        $check = $pdo->prepare('SELECT 1 FROM users WHERE email = :e AND id <> :id');
        $check->execute([':e' => $email, ':id' => self::currentUserId()]);
        if ($check->fetch() !== false) {
            $errors[] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if ($errors !== []) {
            self::failWith('mod1_account', $errors, $old);
        }
        if ($phone !== '' && $phone[0] !== '+') {
            $phone = '+216' . $phone;
        }
        $pdo->prepare('UPDATE users SET full_name = :n, email = :e, phone = :p WHERE id = :id')
            ->execute([':n' => $fullName === '' ? null : $fullName, ':e' => $email, ':p' => $phone === '' ? null : $phone, ':id' => self::currentUserId()]);

        self::succeed('mod1_account', 'Vos coordonnées ont été enregistrées.');
    }

    public static function changePassword(): void
    {
        self::requireAuth();
        self::requireCsrf();

        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $errors  = [];

        $user = self::findUser(self::currentUserId());
        if ($user === null || !password_verify($current, $user->getPassword())) {
            $errors[] = 'Le mot de passe actuel est incorrect.';
        }
        if (!self::isStrongPassword($new)) {
            $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre.';
        }
        if ($new !== $confirm) {
            $errors[] = 'La confirmation du mot de passe ne correspond pas.';
        }
        if ($errors !== []) {
            self::failWith('mod1_account', $errors);
        }
        Database::getConnexion()->prepare('UPDATE users SET password = :p WHERE id = :id')
            ->execute([':p' => password_hash($new, PASSWORD_DEFAULT), ':id' => self::currentUserId()]);
        session_regenerate_id(true);

        self::succeed('mod1_account', 'Votre mot de passe a été changé.');
    }
}
