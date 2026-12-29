<?php
/**
 * app/core/Router.php
 * Routeur modulaire : chaque module déclare SES routes et SES entrées de menu dans
 * app/routes/<module>.php. Le routeur :
 *   1. charge tous les fichiers de routes,
 *   2. contrôle l'accès (public | guest | auth | liste de rôles),
 *   3. vérifie le jeton CSRF de toute requête POST,
 *   4. appelle le contrôleur.
 *
 * Format d'une route :
 *   'login' => [
 *       'controller' => 'AuthController',
 *       'method'      => 'login',
 *       'verbs'       => ['GET', 'POST'],        // défaut : ['GET']
 *       'access'      => 'guest',                 // public | guest | auth | ['admin', 'professionnel']
 *   ]
 *
 * Format d'une entrée de menu (menu.front / menu.back) :
 *   ['label' => 'Journal', 'action' => 'nutrition.meals', 'icon' => 'book' (voir Hippo::icone),
 *    'roles' => null | 'guest' | 'auth' | ['admin'], 'order' => 30, 'group' => 'Gestion', 'also' => [autres actions actives]]
 */
final class Router
{
    private static array $routes  = [];
    private static array $menus   = ['front' => [], 'back' => []];
    private static array $modules = [];

    /** Charge tous les fichiers app/routes/*.php (un par module). */
    public static function boot(string $dir): void
    {
        $files = glob(rtrim($dir, '/') . '/*.php') ?: [];
        sort($files);
        foreach ($files as $file) {
            $def    = require $file;
            $module = $def['module'] ?? basename($file, '.php');
            self::$modules[] = $module;

            foreach (($def['routes'] ?? []) as $action => $route) {
                self::$routes[$action] = $route + [
                    'verbs'  => ['GET'],
                    'access' => 'auth',     // sécurisé par défaut
                    'module' => $module,
                ];
            }
            foreach (['front', 'back'] as $area) {
                foreach (($def['menu'][$area] ?? []) as $item) {
                    $item['module'] = $module;
                    self::$menus[$area][] = $item;
                }
            }
        }
        foreach (self::$menus as &$items) {
            usort($items, fn($a, $b) => ($a['order'] ?? 50) <=> ($b['order'] ?? 50));
        }
    }

    public static function modules(): array
    {
        return self::$modules;
    }

    public static function hasModule(string $module): bool
    {
        return in_array($module, self::$modules, true);
    }

    /** Entrées de menu visibles pour l'utilisateur courant. */
    public static function menu(string $area, ?string $zone = null): array
    {
        return array_values(array_filter(self::$menus[$area] ?? [], function (array $item) use ($zone) {
            if ($zone !== null && ($item['zone'] ?? 'main') !== $zone) {
                return false;
            }
            return self::visible($item['roles'] ?? null);
        }));
    }

    /** Groupes de la barre latérale (Back Office) : ['Gestion' => [items…]] */
    public static function menuGroups(string $area = 'back'): array
    {
        $groups = [];
        foreach (self::menu($area) as $item) {
            $groups[$item['group'] ?? 'Général'][] = $item;
        }
        return $groups;
    }

    private static function visible($roles): bool
    {
        if ($roles === null) {
            return true;
        }
        if ($roles === 'guest') {
            return !Auth::isAuthenticated();
        }
        if ($roles === 'auth') {
            return Auth::isAuthenticated();
        }
        return Auth::hasRole(...(array) $roles);
    }

    // ------------------------------------------------------------------

    public static function dispatch(string $action, string $verb): void
    {
        $route = self::$routes[$action] ?? null;
        if ($route === null) {
            self::error(404);
        }

        if (!in_array($verb, $route['verbs'], true)) {
            header('Allow: ' . implode(', ', $route['verbs']));
            self::error(405);
        }

        self::authorize($route['access']);

        if ($verb === 'POST' && !Csrf::verify($_POST['csrf_token'] ?? null)) {
            self::error(419);
        }

        $controller = new $route['controller']();
        $controller->{$route['method']}();
    }

    private static function authorize($access): void
    {
        if ($access === 'public') {
            return;
        }
        if ($access === 'guest') {
            if (Auth::isAuthenticated()) {
                header('Location: ' . url(Auth::homeAction()));
                exit;
            }
            return;
        }
        if ($access === 'auth') {
            Auth::requireAuth();
            return;
        }
        Auth::requireRole(...(array) $access);
    }

    /** Affiche une page d'erreur HTTP puis arrête l'exécution. */
    public static function error(int $code, string $message = ''): never
    {
        $texts = [
            403 => ['Accès refusé', "Vous n'avez pas les autorisations nécessaires pour accéder à cette page."],
            404 => ['Page introuvable', "La page demandée n'existe pas ou a été déplacée."],
            405 => ['Méthode non autorisée', "Cette action n'est pas autorisée avec cette méthode."],
            419 => ['Jeton de sécurité invalide', 'Votre formulaire a expiré ou a été falsifié. Rechargez la page et réessayez.'],
            500 => ['Erreur serveur', 'Une erreur est survenue. Réessayez plus tard.'],
        ];
        [$heading, $text] = $texts[$code] ?? ['Erreur', 'Une erreur est survenue.'];

        http_response_code($code);
        Controller::renderView('errors/error', [
            'title'       => $heading,
            'code'        => $code,
            'heading'     => $heading,
            'message'     => $message !== '' ? $message : $text,
            'currentPage' => '',
        ], 'front');
        exit;
    }
}
