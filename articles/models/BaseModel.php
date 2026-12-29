<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Parent des modèles : une seule méthode run() qui prépare, lie les paramètres avec le bon type
 * (entier / texte / NULL) et exécute. Les entiers sont indispensables pour LIMIT / OFFSET.
 */
abstract class BaseModel
{
    protected static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = Database::getConnexion()->prepare($sql);
        foreach ($params as $name => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : ($value === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue($name, $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }
}
