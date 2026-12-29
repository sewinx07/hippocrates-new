<?php
declare(strict_types=1);

/** Profil santé du patient : lecture, enregistrement et suppression. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/ControllerHelpers.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/HealthProfileModel.php';

final class HealthProfileController extends Security
{
    use ControllerHelpers;

    /** Valeurs autorisées pour le groupe sanguin et le genre (profil santé). */
    public const BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    public const GENRES      = ['female' => 'Femme', 'male' => 'Homme'];

    /* ================================================================
       Lecture
       ================================================================ */

    public static function findProfile(int $userid): ?HealthProfileModel
    {
        $stmt = Database::getConnexion()->prepare('SELECT * FROM health_profiles WHERE userid = :id LIMIT 1');
        $stmt->execute([':id' => $userid]);
        $row = $stmt->fetch();

        return $row === false ? null : HealthProfileModel::fromArray($row);
    }

    public static function findProfileById(int $id): ?HealthProfileModel
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = Database::getConnexion()->prepare('SELECT * FROM health_profiles WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : HealthProfileModel::fromArray($row);
    }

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

    /** Médecins actifs (pour la liste de choix du patient). @return array<int, UserModel> */
    public static function allDoctors(): array
    {
        $stmt = Database::getConnexion()->query("SELECT * FROM users WHERE role = 'professionnel' AND status = 'active' ORDER BY username ASC");
        $doctors = [];
        foreach ($stmt->fetchAll() as $row) {
            $doctors[] = UserModel::fromArray($row);
        }
        return $doctors;
    }

    /* ================================================================
       CRUD — Profil santé du patient
       ================================================================ */

    /** @return array{0: array<string, mixed>, 1: array<string, string>, 2: array<int, string>} */
    public static function validateHealthProfileInput(array $input): array
    {
        $height    = trim((string)($input['height_cm'] ?? ''));
        $weight    = str_replace(',', '.', trim((string)($input['weight_kg'] ?? '')));
        $birthdate = trim((string)($input['birthdate'] ?? ''));
        $genre     = trim((string)($input['genre'] ?? ''));
        $bloodtype = trim((string)($input['bloodtype'] ?? ''));
        $errors    = [];

        if ($birthdate === '') {
            $errors[] = 'La date de naissance est obligatoire.';
        } else {
            $dt = DateTimeImmutable::createFromFormat('Y-m-d', $birthdate);
            if ($dt === false || $dt->format('Y-m-d') !== $birthdate) {
                $errors[] = 'La date de naissance doit être au format AAAA-MM-JJ.';
            } elseif ($dt > new DateTimeImmutable('today')) {
                $errors[] = 'La date de naissance ne peut pas être dans le futur.';
            } elseif ($dt->diff(new DateTimeImmutable('today'))->y > 120) {
                $errors[] = 'La date de naissance n’est pas plausible (âge supérieur à 120 ans).';
            }
        }
        if ($genre === '' || !array_key_exists($genre, self::GENRES)) {
            $errors[] = 'Veuillez choisir un genre valide.';
        }
        if ($bloodtype === '' || !in_array($bloodtype, self::BLOOD_TYPES, true)) {
            $errors[] = 'Veuillez choisir un groupe sanguin valide.';
        }

        // Taille et poids : facultatifs, utilisés pour l'IMC (et par les modules Nutrition et Activité sportive).
        if ($height !== '' && (!ctype_digit($height) || (int)$height < 50 || (int)$height > 250)) {
            $errors[] = 'La taille doit être un nombre entier entre 50 et 250 cm.';
        }
        if ($weight !== '' && (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $weight) || (float)$weight < 2 || (float)$weight > 400)) {
            $errors[] = 'Le poids doit être compris entre 2 et 400 kg (deux décimales au maximum).';
        }

        $old = ['birthdate' => $birthdate, 'genre' => $genre, 'bloodtype' => $bloodtype, 'height_cm' => $height, 'weight_kg' => $weight];
        $normalized = [
            'birthdate' => $birthdate,
            'genre'     => $genre,
            'bloodtype' => $bloodtype,
            'height_cm' => $height === '' ? null : (int)$height,
            'weight_kg' => $weight === '' ? null : $weight,
        ];

        return [$normalized, $old, $errors];
    }

    /** @param array<string, mixed> $normalized */
    private static function upsertProfileForUser(int $userid, array $normalized): void
    {
        $stmt = Database::getConnexion()->prepare(
            'INSERT INTO health_profiles (userid, birthdate, genre, bloodtype, height_cm, weight_kg)
             VALUES (:uid, :birthdate, :genre, :bloodtype, :height_cm, :weight_kg)
             ON DUPLICATE KEY UPDATE
                 birthdate = VALUES(birthdate),
                 genre     = VALUES(genre),
                 bloodtype = VALUES(bloodtype),
                 height_cm = VALUES(height_cm),
                 weight_kg = VALUES(weight_kg)'
        );
        $stmt->execute([
            ':uid'       => $userid,
            ':birthdate' => $normalized['birthdate'],
            ':genre'     => $normalized['genre'],
            ':bloodtype' => $normalized['bloodtype'],
            ':height_cm' => $normalized['height_cm'],
            ':weight_kg' => $normalized['weight_kg'],
        ]);
    }

    public static function saveProfile(): void
    {
        self::requireRole(['user', 'professionnel']);
        self::requireCsrf();

        [$normalized, $old, $errors] = self::validateHealthProfileInput($_POST);
        if ($errors !== []) {
            self::failWith('mod1_profile', $errors, $old);
        }

        self::upsertProfileForUser(self::currentUserId(), $normalized);
        self::succeed('mod1_profile', 'Profil santé enregistré avec succès. Vous pouvez désormais planifier des consultations.');
    }

    public static function deleteProfile(): void
    {
        self::requireRole(['user', 'professionnel']);
        self::requireCsrf();

        $stmt = Database::getConnexion()->prepare('DELETE FROM health_profiles WHERE userid = :uid');
        $stmt->execute([':uid' => self::currentUserId()]);

        self::succeed('mod1_profile', 'Profil santé supprimé (ainsi que vos consultations).');
    }
}
