<?php
declare(strict_types=1);

/**
 * Entité Consultation (table `consultations`).
 * Attributs : id, healthcareprofileid, consultationdate, doctorid, prescription.
 * Les champs « patient_* » et « doctor_username » proviennent des jointures
 * consultations ⨝ health_profiles ⨝ users (lecture seule).
 */
final class ConsultationModel
{
    private ?int $id = null;
    private int $healthcareprofileid = 0;
    private string $consultationdate = '';
    private int $doctorid = 0;
    private ?string $prescription = null;
    private ?string $createdAt = null;

    // Données issues des jointures
    private ?string $doctorUsername = null;
    private ?int $patientUserid = null;
    private ?string $patientUsername = null;
    private ?string $patientEmail = null;
    private ?string $patientBirthdate = null;
    private ?string $patientGenre = null;
    private ?string $patientBloodtype = null;

    public function __construct()
    {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getHealthcareprofileid(): int
    {
        return $this->healthcareprofileid;
    }

    public function setHealthcareprofileid(int $healthcareprofileid): void
    {
        $this->healthcareprofileid = $healthcareprofileid;
    }

    public function getConsultationdate(): string
    {
        return $this->consultationdate;
    }

    public function setConsultationdate(string $consultationdate): void
    {
        $this->consultationdate = $consultationdate;
    }

    public function getDoctorid(): int
    {
        return $this->doctorid;
    }

    public function setDoctorid(int $doctorid): void
    {
        $this->doctorid = $doctorid;
    }

    public function getPrescription(): ?string
    {
        return $this->prescription;
    }

    public function setPrescription(?string $prescription): void
    {
        $this->prescription = $prescription;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getDoctorUsername(): ?string
    {
        return $this->doctorUsername;
    }

    public function getPatientUserid(): ?int
    {
        return $this->patientUserid;
    }

    public function getPatientUsername(): ?string
    {
        return $this->patientUsername;
    }

    public function getPatientEmail(): ?string
    {
        return $this->patientEmail;
    }

    public function getPatientBirthdate(): ?string
    {
        return $this->patientBirthdate;
    }

    public function getPatientGenre(): ?string
    {
        return $this->patientGenre;
    }

    public function getPatientBloodtype(): ?string
    {
        return $this->patientBloodtype;
    }

    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id                  = isset($row['id']) ? (int)$row['id'] : null;
        $model->healthcareprofileid = (int)($row['healthcareprofileid'] ?? 0);
        $model->consultationdate    = (string)($row['consultationdate'] ?? '');
        $model->doctorid            = (int)($row['doctorid'] ?? 0);
        $model->prescription        = isset($row['prescription']) ? (string)$row['prescription'] : null;
        $model->createdAt           = isset($row['created_at']) ? (string)$row['created_at'] : null;
        $model->doctorUsername      = isset($row['doctor_username']) ? (string)$row['doctor_username'] : null;
        $model->patientUserid       = isset($row['patient_userid']) ? (int)$row['patient_userid'] : null;
        $model->patientUsername     = isset($row['patient_username']) ? (string)$row['patient_username'] : null;
        $model->patientEmail        = isset($row['patient_email']) ? (string)$row['patient_email'] : null;
        $model->patientBirthdate    = isset($row['patient_birthdate']) ? (string)$row['patient_birthdate'] : null;
        $model->patientGenre        = isset($row['patient_genre']) ? (string)$row['patient_genre'] : null;
        $model->patientBloodtype    = isset($row['patient_bloodtype']) ? (string)$row['patient_bloodtype'] : null;
        return $model;
    }

    /* ------------------------------------------------------------------
       Aides métier / affichage (aucune requête SQL ici)
       ------------------------------------------------------------------ */

    private function toDateTime(): ?DateTimeImmutable
    {
        try {
            return new DateTimeImmutable($this->consultationdate);
        } catch (Throwable) {
            return null;
        }
    }

    /** La consultation est-elle encore à venir ? */
    public function isUpcoming(): bool
    {
        $dt = $this->toDateTime();
        return $dt !== null && $dt > new DateTimeImmutable('now');
    }

    public function hasPrescription(): bool
    {
        return $this->prescription !== null && trim($this->prescription) !== '';
    }

    /** Règle métier : le patient ne peut modifier/annuler qu'une consultation à venir et sans prescription. */
    public function isEditableByPatient(): bool
    {
        return $this->isUpcoming() && !$this->hasPrescription();
    }

    /** Date lisible : 25/12/2026 à 09:30. */
    public function getFormattedDate(): string
    {
        $dt = $this->toDateTime();
        return $dt === null ? $this->consultationdate : $dt->format('d/m/Y H:i');
    }

    /** Valeur pour un <input type="datetime-local">. */
    public function getInputDate(): string
    {
        $dt = $this->toDateTime();
        return $dt === null ? '' : $dt->format('Y-m-d\TH:i');
    }

    public function getPatientAge(): ?int
    {
        if ($this->patientBirthdate === null || $this->patientBirthdate === '') {
            return null;
        }
        try {
            return (new DateTimeImmutable($this->patientBirthdate))->diff(new DateTimeImmutable('today'))->y;
        } catch (Throwable) {
            return null;
        }
    }
}
