<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/commun/Hippo.php';

/** Connexion au serveur MySQL avec les réglages du projet. Sans nom de base si $avecBase vaut faux. */
function connexion(bool $avecBase = true): PDO
{
    $c = Hippo::configBase();
    return new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4" . ($avecBase ? ";dbname={$c['name']}" : ''), $c['user'], $c['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => true]);
}

/** Une table propre à chaque module : sa présence montre que database.sql a été importé. */
const TABLE_TEMOIN = [
    'utilisateurs' => 'users', 'profil-sante' => 'consultations', 'rendez-vous' => 'doctors', 'nutrition' => 'meal_logs',
    'activite-sportive' => 'sports', 'sante-mentale' => 'mood_entries', 'articles' => 'articles',
];

/** @return array<string, bool> module => tables présentes */
function modulesImportes(PDO $pdo): array
{
    $tables = array_map('strtolower', $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
    return array_map(static fn(string $t): bool => in_array($t, $tables, true), TABLE_TEMOIN);
}

/** Importe un fichier SQL complet. Une erreur, même au milieu du fichier, lève une exception. */
function importerSql(PDO $pdo, string $fichier): void
{
    $sql = (string)file_get_contents($fichier);
    $nom = Hippo::configBase()['name'];
    if (!preg_match('/^\w+$/', $nom)) { throw new RuntimeException('Nom de base invalide dans config.local.php.'); }
    $stmt = $pdo->query(str_replace('hippocrates_app', $nom, $sql));
    while ($stmt->nextRowset()) { /* chaque instruction est vérifiée */ }
    $stmt->closeCursor();
}
