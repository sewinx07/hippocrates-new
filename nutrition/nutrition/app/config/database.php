<?php
declare(strict_types=1);

require_once __DIR__ . '/../../commun/Hippo.php';

/**
 * Connexion PDO unique du module (patron singleton).
 * Les paramètres viennent de Hippo::configBase() : voir config.local.exemple.php pour les changer.
 */
final class Database
{
    private static ?PDO $pdo = null;

    private function __construct()
    {
    }

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            $c = Hippo::configBase();
            try {
                self::$pdo = new PDO(
                    "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
                    $c['user'],
                    $c['pass'],
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
                // MySQL et PHP doivent utiliser la même heure (NOW(), CURDATE()).
                self::$pdo->exec("SET time_zone = '" . date('P') . "'");
            } catch (PDOException $e) {
                Hippo::erreurBase($e);
            }
        }
        return self::$pdo;
    }
}
