<?php
declare(strict_types=1);

/**
 * Téléversement sécurisé de l'image d'un article : taille limitée, type vérifié sur le CONTENU du fichier
 * (pas sur l'extension envoyée par le navigateur), nom aléatoire, stockage dans uploads/.
 */
class ImageUploader
{
    private const MAX_SIZE = 2097152; // 2 Mo
    private const ALLOWED = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public static function uploadDir(): string
    {
        return __DIR__ . '/../uploads/';
    }

    /** Un fichier a-t-il été choisi dans le champ ? */
    public static function hasFile(?array $file): bool
    {
        return $file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    /** @return string|null message d'erreur, ou null si le fichier est valide */
    public static function validate(array $file): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'L\'image dépasse la taille maximale (2 Mo).'
                : 'Le téléversement de l\'image a échoué.';
        }
        if (!is_uploaded_file((string) $file['tmp_name'])) {
            return 'Fichier invalide.';
        }
        if ((int) $file['size'] > self::MAX_SIZE) {
            return 'L\'image dépasse la taille maximale (2 Mo).';
        }
        $info = @getimagesize((string) $file['tmp_name']);
        if ($info === false || !isset(self::ALLOWED[$info['mime']])) {
            return 'L\'image doit être au format JPG, PNG ou WebP.';
        }
        return null;
    }

    /** Enregistre un fichier déjà validé. @return string|null le nom du fichier stocké */
    public static function store(array $file): ?string
    {
        $info = getimagesize((string) $file['tmp_name']);
        if ($info === false || !isset(self::ALLOWED[$info['mime']])) {
            return null;
        }
        $name = bin2hex(random_bytes(16)) . '.' . self::ALLOWED[$info['mime']];
        return move_uploaded_file((string) $file['tmp_name'], self::uploadDir() . $name) ? $name : null;
    }

    /** Supprime un fichier du dossier uploads (le nom est nettoyé : pas de chemin). */
    public static function delete(?string $name): void
    {
        if ($name === null || $name === '') {
            return;
        }
        $path = self::uploadDir() . basename($name);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
