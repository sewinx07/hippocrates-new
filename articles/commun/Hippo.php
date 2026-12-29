<?php
declare(strict_types=1);

/**
 * HIPPOCRATES : socle commun (dossier « commun/ »).
 *
 * Ce dossier est STRICTEMENT IDENTIQUE dans tous les modules. Il ne contient aucune règle métier :
 * seulement la session, l'accès à la configuration de la base, et l'en-tête, le menu et le pied de page.
 * Chaque module en possède sa propre copie : il fonctionne donc seul, sans les autres.
 *
 * Quand plusieurs modules sont rangés côte à côte dans « modules/ », ils se détectent
 * automatiquement : la barre des modules apparaît et la connexion devient commune.
 *
 * Ne pas modifier ce fichier dans un seul module : voir le README à la racine du projet.
 */
final class Hippo
{
    /** Durée d'inactivité avant déconnexion (secondes). */
    public const DUREE_SESSION = 1800;

    /** Modules connus : dossier => [titre, icône, description, action visiteur/patient, action professionnel, action admin]. */
    public const MODULES = [
        'utilisateurs'      => ['Utilisateurs', 'user', 'Compte, connexion et gestion des utilisateurs.', 'mod1_account', 'mod1_account', 'mod1_admin_users'],
        'profil-sante'      => ['Profil santé', 'heart', 'Health care profile : profil santé, consultations et prescriptions.', 'mod1_profile', 'mod1_pro_consultations', 'mod1_admin_consultations'],
        'rendez-vous'       => ['Rendez-vous', 'calendar', 'Trouver un médecin, réserver et programmer des rappels.', 'home', 'grv_doctor_dashboard', 'grv_admin_dashboard'],
        'nutrition'         => ['Nutrition', 'food', 'Profil nutritionnel, journal des repas et hydratation.', 'nutrition', 'nutrition', 'admin.nutrition'],
        'activite-sportive' => ['Activité sportive', 'activity', 'Sports, événements et suivi de vos séances.', 'home', 'mod6_admin_events', 'mod6_admin_sports'],
        'sante-mentale'     => ['Santé mentale', 'mind', 'Journal d\'humeur, exercices et respiration guidée.', 'mh_front', 'mh_front', 'mh_admin'],
        'articles'          => ['Articles', 'book', 'Conseils et prévention rédigés par des professionnels.', 'articles', 'my_articles', 'admin_dashboard'],
    ];

    private static string $module = '';

    /** À appeler une fois au début de index.php avec le nom du dossier du module. */
    public static function init(string $module): void
    {
        self::$module = $module;
        date_default_timezone_set('Africa/Tunis');
        self::demarrerSession();
    }

    /** Session commune à tous les modules : même nom, mêmes clés (user_id, username, full_name, role, csrf_token). */
    private static function demarrerSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            session_name('HIPPOCRATES');
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
        if (isset($_SESSION['last_activity']) && time() - (int)$_SESSION['last_activity'] > self::DUREE_SESSION) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['last_activity'] = time();
    }

    /** Relit le compte à chaque page : un compte bloqué ou supprimé perd aussitôt son accès. */
    public static function verifierCompte(PDO $pdo): void
    {
        if (empty($_SESSION['user_id'])) {
            return;
        }
        $stmt = $pdo->prepare('SELECT username, full_name, role, status FROM users WHERE id = :id');
        $stmt->execute([':id' => (int)$_SESSION['user_id']]);
        $compte = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($compte === false || $compte['status'] !== 'active') {
            $_SESSION = ['last_activity' => time()];
            session_regenerate_id(true);
            return;
        }
        $_SESSION['username']  = (string)$compte['username'];
        $_SESSION['full_name'] = (string)($compte['full_name'] ?? '');
        $_SESSION['role']      = (string)$compte['role'];
    }

    /**
     * Paramètres MySQL. Ordre de priorité : variables d'environnement, config.local.php du module,
     * config.local.php à la racine du projet, puis les valeurs par défaut de XAMPP.
     * @return array{host:string,port:string,name:string,user:string,pass:string}
     */
    public static function configBase(): array
    {
        $config = ['host' => '127.0.0.1', 'port' => '3306', 'name' => 'hippocrates_app', 'user' => 'root', 'pass' => ''];
        foreach ([dirname(__DIR__, 3) . '/config.local.php', dirname(__DIR__) . '/config.local.php'] as $fichier) {
            if (is_file($fichier)) {
                $local = require $fichier;
                if (is_array($local)) { $config = array_merge($config, $local); }
            }
        }
        foreach ($config as $cle => $valeur) {
            $env = getenv('DB_' . strtoupper($cle));
            if ($env !== false) { $config[$cle] = $env; }
        }
        return $config;
    }

    /** Page claire quand MySQL est arrêté ou que la base n'a pas été importée. */
    public static function erreurBase(PDOException $e): never
    {
        error_log('[Hippocrates] base de données : ' . $e->getMessage());
        http_response_code(500);
        self::message('Base de données indisponible',
            'Vérifiez que MySQL est démarré, puis importez le fichier database.sql du module dans phpMyAdmin (base « ' . self::configBase()['name'] . ' »). '
            . 'Si MySQL a un mot de passe, indiquez-le dans config.local.php.');
        exit;
    }

    /** Page simple (404, 403, base absente). */
    public static function message(string $titre, string $texte): void
    {
        echo '<!DOCTYPE html><html lang="fr"><head>' . self::head($titre, []) . '</head><body class="front"><main class="shell front-main">'
            . '<section class="card message-page"><h1>' . self::e($titre) . '</h1><p class="muted">' . self::e($texte) . '</p>'
            . '<a class="btn btn-primary" href="index.php">Retour à l\'accueil</a></section></main></body></html>';
    }

    /* ---------------- Modules voisins ---------------- */

    /** Chemin web vers la racine des modules depuis la page courante. */
    private static function prefixe(): string
    {
        return self::$module === 'portail' ? 'modules/' : '../';
    }

    /** Modules réellement installés à côté de celui-ci. @return array<int, string> */
    public static function modulesInstalles(): array
    {
        $dossier = self::$module === 'portail' ? dirname(__DIR__) . '/modules' : dirname(__DIR__, 2);
        if (!self::accessibleParLeWeb($dossier)) { return [self::$module]; }
        return array_values(array_filter(array_keys(self::MODULES),
            static fn(string $m): bool => $m === self::$module || is_file($dossier . '/' . $m . '/commun/Hippo.php')));
    }

    /** Faux si le serveur web a été lancé dans le module lui-même (« php -S » dans son dossier) : les voisins ne sont alors pas servis. */
    private static function accessibleParLeWeb(string $dossier): bool
    {
        $racine = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $moi    = (string)realpath(dirname(__DIR__));
        $cible  = (string)realpath($dossier);
        $dans   = static fn(string $d): bool => str_starts_with($d . DIRECTORY_SEPARATOR, rtrim((string)$racine, '/\\') . DIRECTORY_SEPARATOR);
        return $racine === false || $racine === '' || !$dans($moi) || $dans($cible);
    }

    public static function estInstalle(string $module): bool
    {
        return in_array($module, self::modulesInstalles(), true);
    }

    /** Lien vers un module, adapté au rôle connecté. */
    public static function urlModule(string $module): string
    {
        $role = (string)($_SESSION['role'] ?? '');
        $colonne = match ($role) { 'admin' => 5, 'professionnel' => 4, default => 3 };
        $base = $module === self::$module ? '' : self::prefixe() . $module . '/';
        return $base . 'index.php?action=' . self::MODULES[$module][$colonne];
    }

    /** Page d'accueil générale, si le portail est présent. */
    public static function urlPortail(): ?string
    {
        if (self::$module === 'portail') { return 'index.php'; }
        $racine = dirname(__DIR__, 3);
        return is_file($racine . '/commun/Hippo.php') && self::accessibleParLeWeb($racine) ? '../../index.php' : null;
    }

    /** Connexion commune du module « utilisateurs » s'il est installé, sinon connexion du module lui-même. */
    public static function urlConnexion(string $actionLocale): string
    {
        if (self::$module !== 'utilisateurs' && self::estInstalle('utilisateurs')) {
            return self::prefixe() . 'utilisateurs/index.php?action=mod1_login&retour=' . self::$module;
        }
        return 'index.php?action=' . $actionLocale;
    }

    /** Même principe pour l'inscription. */
    public static function urlInscription(string $actionLocale): string
    {
        if (self::$module !== 'utilisateurs' && self::estInstalle('utilisateurs')) {
            return self::prefixe() . 'utilisateurs/index.php?action=mod1_register&retour=' . self::$module;
        }
        return 'index.php?action=' . $actionLocale;
    }

    /* ---------------- Affichage ---------------- */

    public static function e(mixed $v): string
    {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }

    /** Icônes SVG au trait, identiques dans tous les modules. */
    public static function icone(string $nom, int $taille = 18): string
    {
        static $traces = [
        'home'     => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'bell'     => '<path d="M6 9a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 21h4"/>',
        'pin'      => '<path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.3c2.1.8 3.5 2.8 3.5 5.7"/>',
        'stetho'   => '<path d="M5 3v6a5 5 0 0 0 10 0V3"/><path d="M10 14v2a5 5 0 0 0 10 0v-2"/><circle cx="20" cy="12" r="2"/>',
        'heart'    => '<path d="M12 20s-8-4.8-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 9c0 6.2-8 11-8 11z"/>',
        'child'    => '<circle cx="12" cy="7" r="4"/><path d="M8 21l1-7h6l1 7M10 6h.01M14 6h.01"/>',
        'skin'     => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.500 6-11 6-11z"/>',
        'female'   => '<circle cx="12" cy="8" r="5"/><path d="M12 13v8M9 18h6"/>',
        'grid'     => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'chart'    => '<path d="M4 4v16h16"/><path d="M8 16v-4M12 16V8M16 16v-6"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9L7 7M17 17l2.1 2.1M4.9 19.1L7 17M17 7l2.1-2.1"/>',
        'logout'   => '<path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4"/><path d="M10 8l-4 4 4 4M6 12h10"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.500 6.500l4 4"/>',
        'trash'    => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
        'eye'      => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.500 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'phone'    => '<path d="M5 3h4l2 5-2.500 1.500a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2C10.700 21 3 13.300 3 5a2 2 0 0 1 2-2z"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'check'    => '<path d="M5 12l5 5 9-10"/>',
        'x'        => '<path d="M6 6l12 12M18 6L6 18"/>',
        'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'left'     => '<path d="M15 6l-6 6 6 6"/>',
        'right'    => '<path d="M9 6l6 6-6 6"/>',
        'activity' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
        'food'     => '<path d="M12 7c-2-2-7-2-7 4 0 5 3 10 5 10 1 0 1-.6 2-.6s1 .6 2 .6c2 0 5-5 5-10 0-6-5-6-7-4z"/><path d="M12 7c0-2 1-4 3-4"/>',
        'mind'     => '<path d="M12 4a4 4 0 0 0-7 3 4 4 0 0 0-1 6 4 4 0 0 0 3 6 3 3 0 0 0 5 0V4z"/><path d="M12 4a4 4 0 0 1 7 3 4 4 0 0 1 1 6 4 4 0 0 1-3 6 3 3 0 0 1-5 0"/>',
        'book'     => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19a2 2 0 0 0 2 2h13"/>',
        'message'  => '<path d="M4 5h16v11H9l-5 4z"/>',
        'star'     => '<path d="M12 3l2.7 5.700 6.300.8-4.600 4.300 1.200 6.200L12 17l-5.600 3 1.200-6.200L3 9.500l6.300-.8z"/>',
        'tag'      => '<path d="M3 12V4h8l10 10-8 7z"/><circle cx="7.500" cy="8" r="1.200"/>',
        'download' => '<path d="M12 4v11M7 11l5 5 5-5M4 20h16"/>',
        ];
        return '<svg class="ic" width="' . $taille . '" height="' . $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . ($traces[$nom] ?? '') . '</svg>';
    }

    public static function logo(): string
    {
        return '<svg class="brand-logo" width="36" height="36" viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="12" fill="currentColor"/>'
            . '<path d="M16 9h8v7h7v8h-7v7h-8v-7H9v-8h7z" fill="#fff"/></svg>';
    }

    public static function initiales(string $nom): string
    {
        $nom = trim((string)preg_replace('/^(dr|pr)[\s._]+/iu', '', trim($nom)));
        $mots = preg_split('/[\s_.-]+/u', $nom, -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
        return mb_strtoupper(mb_substr($mots[0], 0, 1) . (count($mots) > 1 ? mb_substr($mots[count($mots) - 1], 0, 1) : ''));
    }

    public static function nomAffiche(): string
    {
        return (string)($_SESSION['full_name'] ?? '') ?: (string)($_SESSION['username'] ?? '');
    }

    public static function csrf(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /** Page du FRONT OFFICE. Les clés de $p sont décrites dans layout_front.php. */
    public static function front(array $p): void
    {
        require __DIR__ . '/layout_front.php';
    }

    /** Page du BACK OFFICE (administrateur ou professionnel). Voir layout_back.php. */
    public static function back(array $p): void
    {
        require __DIR__ . '/layout_back.php';
    }

    /** Contenu de <head>. @param array<int,string> $css feuilles propres au module (chargées AVANT le style commun). */
    private static function head(string $titre, array $css): string
    {
        $html = '<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>' . self::e($titre) . '</title><link rel="icon" type="image/svg+xml" href="commun/favicon.svg">';
        foreach ($css as $feuille) { $html .= '<link rel="stylesheet" href="' . self::e($feuille) . '">'; }
        return $html . '<link rel="stylesheet" href="commun/css/hippocrates.css">';
    }

    /** Barre horizontale des modules : affichée seulement si au moins deux modules sont installés. */
    private static function barreModules(): string
    {
        $modules = self::modulesInstalles();
        if (count($modules) < 2) { return ''; }
        $html = '<nav class="module-bar" aria-label="Modules Hippocrates"><div class="shell">';
        if (($portail = self::urlPortail()) !== null) {
            $html .= '<a href="' . $portail . '"' . (self::$module === 'portail' ? ' aria-current="page"' : '') . '>' . self::icone('home', 16) . ' Accueil</a>';
        }
        foreach ($modules as $m) {
            $html .= '<a href="' . self::e(self::urlModule($m)) . '"' . ($m === self::$module ? ' aria-current="page"' : '') . '>'
                . self::icone(self::MODULES[$m][1], 16) . ' ' . self::e(self::MODULES[$m][0]) . '</a>';
        }
        return $html . '</div></nav>';
    }

    /** aria-current si l'action affichée est l'une de celles données. @param array<int,string> $actions */
    private static function actif(array $actions): string
    {
        return in_array((string)($_GET['action'] ?? ''), $actions, true) ? ' aria-current="page"' : '';
    }

    private static function formDeconnexion(string $action, string $classe = ''): string
    {
        return '<form method="post" action="' . self::e($action) . '"' . ($classe !== '' ? ' class="' . $classe . '"' : '') . '>'
            . '<input type="hidden" name="csrf_token" value="' . self::e(self::csrf()) . '">'
            . '<button type="submit">' . self::icone('logout') . ' Déconnexion</button></form>';
    }
}
