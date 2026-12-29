<?php
declare(strict_types=1);

final class DoctorLocationModel
{
    private ?int $id = null;
    private int $doctorId = 0;
    private string $doctorName = '';
    private string $specialty = '';
    private ?string $doctorPhone = null;
    private ?string $doctorPhoto = null;
    private string $clinicName = '';
    private string $address = '';
    private string $city = 'Tunis';
    private string $postalCode = '';
    private string $neighborhood = '';
    private float $x = 0.0;
    private float $y = 0.0;

    private array $geo = [];
    public function getGovernorate(): string { return (string)($this->geo['governorate'] ?? ''); }
    public function getDelegation(): string { return (string)($this->geo['delegation'] ?? ''); }
    public function toArray(): array
    {
        return ['id'=>$this->id,'doctor_id'=>$this->doctorId,'doctor_name'=>$this->doctorName,'specialty'=>$this->specialty,
            'clinic_name'=>$this->clinicName,'address'=>$this->address,'city'=>$this->city,'postal_code'=>$this->postalCode,
            'governorate'=>$this->getGovernorate(),'delegation'=>(string)($this->geo['delegation'] ?? ''),
            'phone'=>(string)($this->geo['phone'] ?? ''),'doctor_phone'=>(string)$this->doctorPhone,
            'latitude'=>isset($this->geo['latitude']) ? (float)$this->geo['latitude'] : null,
            'longitude'=>isset($this->geo['longitude']) ? (float)$this->geo['longitude'] : null];
    }
    public function getId(): ?int { return $this->id; }
    public function getDoctorId(): int { return $this->doctorId; }
    public function getDoctorName(): string { return $this->doctorName; }
    public function getSpecialty(): string { return $this->specialty; }
    public function getDoctorPhone(): ?string { return $this->doctorPhone; }
    public function getDoctorPhoto(): ?string { return $this->doctorPhoto; }
    public function getClinicName(): string { return $this->clinicName; }
    public function getAddress(): string { return $this->address; }
    public function getCity(): string { return $this->city; }
    public function getPostalCode(): string { return $this->postalCode; }
    public function getNeighborhood(): string { return $this->neighborhood; }
    public function getX(): float { return $this->x; }
    public function getY(): float { return $this->y; }

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->id = isset($row['id']) ? (int)$row['id'] : null;
        $m->doctorId = (int)($row['doctor_id'] ?? 0);
        $m->doctorName = (string)($row['doctor_name'] ?? '');
        $m->specialty = (string)($row['specialty'] ?? '');
        $m->doctorPhone = isset($row['doctor_phone']) && $row['doctor_phone'] !== '' ? (string)$row['doctor_phone'] : null;
        $m->doctorPhoto = isset($row['doctor_photo']) && $row['doctor_photo'] !== '' ? (string)$row['doctor_photo'] : null;
        $m->clinicName = (string)($row['clinic_name'] ?? '');
        $m->address = (string)($row['address'] ?? '');
        $m->city = (string)($row['city'] ?? 'Tunis');
        $m->postalCode = (string)($row['postal_code'] ?? '');
        $m->neighborhood = (string)($row['neighborhood'] ?? '');
        $m->x = (float)($row['x'] ?? 0);
        $m->y = (float)($row['y'] ?? 0);
        $m->geo = $row;
        return $m;
    }
}
