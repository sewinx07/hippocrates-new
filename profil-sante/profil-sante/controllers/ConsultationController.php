<?php
declare(strict_types=1);

/**
 * Entité Consultation : CRUD côté patient (Front Office)
 * et côté professionnel (Back Office « Espace professionnel »).
 *
 * Règles métiers :
 *  R1. Pas de consultation sans profil santé (le patient doit d'abord créer son profil).
 *  R2. Le patient planifie à une date future (max. 1 an à l'avance) avec un médecin actif.
 *  R3. Un médecin ne peut pas avoir deux consultations à moins de 30 min d'écart ;
 *      un patient non plus.
 *  R4. Le patient ne peut modifier / annuler qu'une consultation à venir et sans prescription.
 *  R5. Seul le médecin rédige la prescription, et seulement une fois la consultation commencée.
 *  R6. Un médecin ne gère que SES consultations ; il ne peut pas se consulter lui-même.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/ControllerHelpers.php';
require_once __DIR__ . '/HealthProfileController.php';
require_once __DIR__ . '/../models/ConsultationModel.php';

final class ConsultationController extends Security
{
    use ControllerHelpers;

    /** Écart minimal (en minutes) entre deux consultations d'un même médecin / patient. */
    private const SLOT_MINUTES = 30;
    private const MAX_PRESCRIPTION = 3000;
    private const DB_FORMAT = 'Y-m-d H:i:s';

    /** Requête de base avec jointures : consultations ⨝ users (médecin) ⨝ health_profiles ⨝ users (patient). */
    private const SELECT_JOINED =
        'SELECT c.*,
                COALESCE(NULLIF(d.full_name, \'\'), d.username) AS doctor_username,
                u.id        AS patient_userid,
                COALESCE(NULLIF(u.full_name, \'\'), u.username) AS patient_username,
                u.email     AS patient_email,
                hp.birthdate AS patient_birthdate,
                hp.genre     AS patient_genre,
                hp.bloodtype AS patient_bloodtype
         FROM consultations c
         INNER JOIN users d ON d.id = c.doctorid
         INNER JOIN health_profiles hp ON hp.id = c.healthcareprofileid
         INNER JOIN users u ON u.id = hp.userid';

    /* ================================================================
       LECTURE (READ)
       ================================================================ */

    /** @param array<string, mixed> $params @return array<int, ConsultationModel> */
    private static function fetchMany(string $where, array $params): array
    {
        $stmt = Database::getConnexion()->prepare(
            self::SELECT_JOINED . ' ' . $where . ' ORDER BY c.consultationdate DESC, c.id DESC'
        );
        $stmt->execute($params);
        $list = [];
        foreach ($stmt->fetchAll() as $row) {
            $list[] = ConsultationModel::fromArray($row);
        }
        return $list;
    }

    public static function findById(int $id): ?ConsultationModel
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = Database::getConnexion()->prepare(self::SELECT_JOINED . ' WHERE c.id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : ConsultationModel::fromArray($row);
    }

    /** Historique d'un patient (Front Office). @return array<int, ConsultationModel> */
    public static function forProfile(int $healthProfileId): array
    {
        return self::fetchMany('WHERE c.healthcareprofileid = :hpid', [':hpid' => $healthProfileId]);
    }

    /** Consultations d'un médecin avec les infos de ses patients (Back Office pro). @return array<int, ConsultationModel> */
    public static function forDoctor(int $doctorId): array
    {
        return self::fetchMany('WHERE c.doctorid = :did', [':did' => $doctorId]);
    }

    /** Toutes les consultations, pour l'administrateur. @return array<int, ConsultationModel> */
    public static function all(): array
    {
        return self::fetchMany('', []);
    }

    /** Export CSV de l'administrateur. Le texte des prescriptions reste privé : il n'est pas exporté. */
    public static function export(): void
    {
        self::requireRole('admin');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="consultations-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', 'Date', 'Patient', 'Médecin', 'Statut', 'Prescription rédigée'], ';', '"', '');
        foreach (self::all() as $c) {
            $ligne = [$c->getId(), $c->getFormattedDate(), $c->getPatientUsername(), $c->getDoctorUsername(), $c->isUpcoming() ? 'À venir' : 'Passée', $c->hasPrescription() ? 'Oui' : 'Non'];
            // Une cellule commençant par = + - @ serait exécutée comme une formule par Excel.
            fputcsv($out, array_map(static fn ($v): string => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : (string)$v, $ligne), ';', '"', '');
        }
        fclose($out);
        exit;
    }

    /** @return array{total:int, upcoming:int, patients:int} */
    public static function doctorStats(int $doctorId): array
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN consultationdate > :now THEN 1 ELSE 0 END) AS upcoming,
                    COUNT(DISTINCT healthcareprofileid) AS patients
             FROM consultations
             WHERE doctorid = :did'
        );
        $stmt->execute([':now' => date(self::DB_FORMAT), ':did' => $doctorId]);
        $row = $stmt->fetch() ?: [];

        return [
            'total'    => (int)($row['total'] ?? 0),
            'upcoming' => (int)($row['upcoming'] ?? 0),
            'patients' => (int)($row['patients'] ?? 0),
        ];
    }

    /**
     * Patients ayant un profil santé (seuls ceux-ci peuvent recevoir une consultation).
     * @return array<int, array<string, mixed>>
     */
    public static function patientsWithProfile(int $excludeUserId): array
    {
        $stmt = Database::getConnexion()->prepare(
            "SELECT hp.id AS profileid, hp.birthdate, hp.genre, hp.bloodtype,
                    u.id AS userid, COALESCE(NULLIF(u.full_name, ''), u.username) AS username, u.email
             FROM health_profiles hp
             INNER JOIN users u ON u.id = hp.userid
             WHERE u.status = 'active' AND u.role <> 'admin' AND u.id <> :uid
             ORDER BY u.username ASC"
        );
        $stmt->execute([':uid' => $excludeUserId]);

        return $stmt->fetchAll();
    }

    /** Consultation modifiable par le patient connecté (R4), sinon null. */
    public static function findEditableForPatient(int $id, int $userId): ?ConsultationModel
    {
        $profile      = HealthProfileController::findProfile($userId);
        $consultation = self::findById($id);
        if ($profile === null || $consultation === null) {
            return null;
        }
        if ($consultation->getHealthcareprofileid() !== $profile->getId() || !$consultation->isEditableByPatient()) {
            return null;
        }
        return $consultation;
    }

    /** Ordonnance imprimable : visible seulement par le patient concerné ou par le médecin qui l'a rédigée. */
    public static function findPrescription(int $id, int $userId): ?ConsultationModel
    {
        $consultation = self::findById($id);
        if ($consultation === null || !$consultation->hasPrescription()) {
            return null;
        }
        return in_array($userId, [$consultation->getPatientUserid(), $consultation->getDoctorid()], true) ? $consultation : null;
    }

    /** Consultation appartenant au médecin connecté (R6), sinon null. */
    public static function findOwnedByDoctor(int $id, int $doctorId): ?ConsultationModel
    {
        $consultation = self::findById($id);
        return ($consultation !== null && $consultation->getDoctorid() === $doctorId) ? $consultation : null;
    }

    /* ================================================================
       Validation & règles métiers (privées)
       ================================================================ */

    private static function parseDateTime(string $raw): ?DateTimeImmutable
    {
        $normalized = str_replace('T', ' ', trim($raw));
        if (strlen($normalized) === 16) {
            $normalized .= ':00';
        }
        $dt = DateTimeImmutable::createFromFormat(self::DB_FORMAT, $normalized);
        if ($dt === false || $dt->format(self::DB_FORMAT) !== $normalized) {
            return null;
        }
        return $dt;
    }

    /** R3 : chevauchement de créneaux (médecin ou patient). @return array<int, string> */
    private static function conflictErrors(int $doctorId, int $profileId, DateTimeImmutable $dt, int $ignoreId): array
    {
        $pdo    = Database::getConnexion();
        $window = self::SLOT_MINUTES . ' minutes';
        $params = [
            ':s'  => $dt->modify('-' . $window)->format(self::DB_FORMAT),
            ':e'  => $dt->modify('+' . $window)->format(self::DB_FORMAT),
            ':id' => $ignoreId,
        ];
        $errors = [];

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM consultations
             WHERE doctorid = :did AND consultationdate > :s AND consultationdate < :e AND id <> :id'
        );
        $stmt->execute($params + [':did' => $doctorId]);
        if ((int)$stmt->fetchColumn() > 0) {
            $errors[] = 'Ce médecin a déjà une consultation à moins de ' . self::SLOT_MINUTES . ' minutes de ce créneau.';
        }

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM consultations
             WHERE healthcareprofileid = :hpid AND consultationdate > :s AND consultationdate < :e AND id <> :id'
        );
        $stmt->execute($params + [':hpid' => $profileId]);
        if ((int)$stmt->fetchColumn() > 0) {
            $errors[] = 'Le patient a déjà une consultation à moins de ' . self::SLOT_MINUTES . ' minutes de ce créneau.';
        }

        return $errors;
    }

    /**
     * Validation d'une planification côté patient (R2 + R3).
     * @return array{0: ?DateTimeImmutable, 1: array<int, string>}
     */
    private static function validatePatientBooking(int $profileId, int $patientUserId, string $rawDate, int $doctorId, int $ignoreId): array
    {
        $errors = [];

        $dt = self::parseDateTime($rawDate);
        if ($dt === null) {
            $errors[] = 'La date et l’heure de la consultation sont invalides.';
        } elseif ($dt <= new DateTimeImmutable('now')) {
            $errors[] = 'La consultation doit être planifiée à une date et une heure futures.';
        } elseif ($dt > new DateTimeImmutable('+1 year')) {
            $errors[] = 'La consultation ne peut pas être planifiée plus d’un an à l’avance.';
        }

        $doctor = HealthProfileController::findUser($doctorId);
        if ($doctor === null || $doctor->getRole() !== 'professionnel' || $doctor->getStatus() !== 'active') {
            $errors[] = 'Veuillez choisir un médecin valide.';
        } elseif ($doctor->getId() === $patientUserId) {
            $errors[] = 'Vous ne pouvez pas planifier une consultation avec vous-même.';
        }

        if ($errors === [] && $dt !== null) {
            $errors = self::conflictErrors($doctorId, $profileId, $dt, $ignoreId);
        }

        return [$dt, $errors];
    }

    /**
     * Validation d'une consultation côté médecin (date, prescription R5, conflits R3).
     * @return array{0: ?DateTimeImmutable, 1: array<int, string>}
     */
    private static function validateDoctorEntry(int $doctorId, int $profileId, string $rawDate, string $prescription, int $ignoreId): array
    {
        $errors = [];

        $dt = self::parseDateTime($rawDate);
        if ($dt === null) {
            $errors[] = 'La date et l’heure de la consultation sont invalides.';
        } elseif ($dt < new DateTimeImmutable('-5 years') || $dt > new DateTimeImmutable('+1 year')) {
            $errors[] = 'La date doit se situer entre les 5 dernières années et l’année à venir.';
        }

        if (mb_strlen($prescription) > self::MAX_PRESCRIPTION) {
            $errors[] = 'La prescription ne peut pas dépasser ' . self::MAX_PRESCRIPTION . ' caractères.';
        }
        if ($dt !== null && $prescription !== '' && $dt > new DateTimeImmutable('now')) {
            $errors[] = 'Une prescription ne peut être saisie qu’à partir de l’heure de la consultation.';
        }

        if ($errors === [] && $dt !== null) {
            $errors = self::conflictErrors($doctorId, $profileId, $dt, $ignoreId);
        }

        return [$dt, $errors];
    }

    /* ================================================================
       FRONT OFFICE — CRUD du patient sur ses propres consultations
       ================================================================ */

    public static function createForPatient(): void
    {
        self::requireRole(['user', 'professionnel']);
        self::requireCsrf();

        $userId  = self::currentUserId();
        $profile = HealthProfileController::findProfile($userId);

        // R1 : pas de consultation sans profil santé.
        if ($profile === null || $profile->getId() === null) {
            self::failWith('mod1_profile', ['Vous devez d’abord créer votre profil santé avant de planifier une consultation.']);
        }

        $rawDate  = trim((string)($_POST['consultationdate'] ?? ''));
        $doctorId = (int)($_POST['doctorid'] ?? 0);
        $old      = ['consultationdate' => $rawDate, 'doctorid' => (string)$doctorId];

        [$dt, $errors] = self::validatePatientBooking((int)$profile->getId(), $userId, $rawDate, $doctorId, 0);
        if ($errors !== [] || $dt === null) {
            self::failWith('mod1_profile', $errors, $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'INSERT INTO consultations (healthcareprofileid, consultationdate, doctorid, prescription)
             VALUES (:hpid, :cdate, :docid, NULL)'
        );
        $stmt->execute([
            ':hpid'  => $profile->getId(),
            ':cdate' => $dt->format(self::DB_FORMAT),
            ':docid' => $doctorId,
        ]);

        self::succeed('mod1_profile', 'Consultation planifiée avec succès.');
    }

    public static function updateForPatient(): void
    {
        self::requireRole(['user', 'professionnel']);
        self::requireCsrf();

        $userId = self::currentUserId();
        $id     = (int)($_POST['id'] ?? 0);

        $consultation = self::findEditableForPatient($id, $userId);
        if ($consultation === null) {
            self::failWith('mod1_profile', ['Cette consultation est introuvable ou ne peut plus être modifiée (déjà passée ou déjà prescrite).']);
        }

        $rawDate  = trim((string)($_POST['consultationdate'] ?? ''));
        $doctorId = (int)($_POST['doctorid'] ?? 0);
        $old      = ['consultationdate' => $rawDate, 'doctorid' => (string)$doctorId];

        [$dt, $errors] = self::validatePatientBooking($consultation->getHealthcareprofileid(), $userId, $rawDate, $doctorId, $id);
        if ($errors !== [] || $dt === null) {
            self::failWith('mod1_consultation_edit&id=' . $id, $errors, $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'UPDATE consultations SET consultationdate = :cdate, doctorid = :docid
             WHERE id = :id AND healthcareprofileid = :hpid'
        );
        $stmt->execute([
            ':cdate' => $dt->format(self::DB_FORMAT),
            ':docid' => $doctorId,
            ':id'    => $id,
            ':hpid'  => $consultation->getHealthcareprofileid(),
        ]);

        self::succeed('mod1_profile', 'Consultation mise à jour.');
    }

    public static function deleteForPatient(): void
    {
        self::requireRole(['user', 'professionnel']);
        self::requireCsrf();

        $id           = (int)($_POST['id'] ?? 0);
        $consultation = self::findEditableForPatient($id, self::currentUserId());
        if ($consultation === null) {
            self::failWith('mod1_profile', ['Cette consultation est introuvable ou ne peut plus être annulée (déjà passée ou déjà prescrite).']);
        }

        $stmt = Database::getConnexion()->prepare('DELETE FROM consultations WHERE id = :id AND healthcareprofileid = :hpid');
        $stmt->execute([':id' => $id, ':hpid' => $consultation->getHealthcareprofileid()]);

        self::succeed('mod1_profile', 'Consultation annulée.');
    }

    /* ================================================================
       BACK OFFICE PROFESSIONNEL — CRUD du médecin sur SES consultations
       ================================================================ */

    public static function createForDoctor(): void
    {
        self::requireRole('professionnel');
        self::requireCsrf();

        $doctorId     = self::currentUserId();
        $profileId    = (int)($_POST['healthcareprofileid'] ?? 0);
        $rawDate      = trim((string)($_POST['consultationdate'] ?? ''));
        $prescription = trim((string)($_POST['prescription'] ?? ''));
        $old          = ['healthcareprofileid' => (string)$profileId, 'consultationdate' => $rawDate, 'prescription' => $prescription];
        $errors       = [];

        $profile = HealthProfileController::findProfileById($profileId);
        if ($profile === null) {
            $errors[] = 'Patient introuvable : sélectionnez un patient ayant déjà créé son profil santé.';
        } elseif ($profile->getUserid() === $doctorId) {
            $errors[] = 'Vous ne pouvez pas créer une consultation pour votre propre profil.';
        }

        [$dt, $dateErrors] = self::validateDoctorEntry($doctorId, $profileId, $rawDate, $prescription, 0);
        $errors = array_merge($errors, $dateErrors);

        if ($errors !== [] || $dt === null) {
            self::failWith('mod1_pro_consultations', $errors, $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'INSERT INTO consultations (healthcareprofileid, consultationdate, doctorid, prescription)
             VALUES (:hpid, :cdate, :docid, :presc)'
        );
        $stmt->execute([
            ':hpid'  => $profileId,
            ':cdate' => $dt->format(self::DB_FORMAT),
            ':docid' => $doctorId,
            ':presc' => $prescription === '' ? null : $prescription,
        ]);

        self::succeed('mod1_pro_consultations', 'Consultation enregistrée avec succès.');
    }

    public static function updateForDoctor(): void
    {
        self::requireRole('professionnel');
        self::requireCsrf();

        $doctorId     = self::currentUserId();
        $id           = (int)($_POST['id'] ?? 0);
        $rawDate      = trim((string)($_POST['consultationdate'] ?? ''));
        $prescription = trim((string)($_POST['prescription'] ?? ''));
        $old          = ['consultationdate' => $rawDate, 'prescription' => $prescription];

        $consultation = self::findOwnedByDoctor($id, $doctorId);
        if ($consultation === null) {
            self::failWith('mod1_pro_consultations', ['Consultation introuvable ou non autorisée.']);
        }

        [$dt, $errors] = self::validateDoctorEntry($doctorId, $consultation->getHealthcareprofileid(), $rawDate, $prescription, $id);
        if ($errors !== [] || $dt === null) {
            self::failWith('mod1_pro_consultation_edit&id=' . $id, $errors, $old);
        }

        // Le patient et le médecin ne changent pas : seuls la date et la prescription sont modifiables.
        $stmt = Database::getConnexion()->prepare(
            'UPDATE consultations SET consultationdate = :cdate, prescription = :presc
             WHERE id = :id AND doctorid = :did'
        );
        $stmt->execute([
            ':cdate' => $dt->format(self::DB_FORMAT),
            ':presc' => $prescription === '' ? null : $prescription,
            ':id'    => $id,
            ':did'   => $doctorId,
        ]);

        self::succeed('mod1_pro_consultations', 'Consultation mise à jour.');
    }

    public static function deleteForDoctor(): void
    {
        self::requireRole('professionnel');
        self::requireCsrf();

        $doctorId = self::currentUserId();
        $id       = (int)($_POST['id'] ?? 0);

        if (self::findOwnedByDoctor($id, $doctorId) === null) {
            self::failWith('mod1_pro_consultations', ['Consultation introuvable ou non autorisée.']);
        }

        $stmt = Database::getConnexion()->prepare('DELETE FROM consultations WHERE id = :id AND doctorid = :did');
        $stmt->execute([':id' => $id, ':did' => $doctorId]);

        self::succeed('mod1_pro_consultations', 'Consultation supprimée.');
    }
}
