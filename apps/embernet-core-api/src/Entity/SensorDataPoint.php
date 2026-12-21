<?php

namespace EmberNet\Core\Entity;

use Doctrine\ORM\Mapping as ORM;
use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Enum\SensorUnit;
use EmberNet\Core\Repository\SensorDataPointRepository;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: SensorDataPointRepository::class)]
class SensorDataPoint
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $measured_at = null;

    #[ORM\Column(length: 255)]
    private ?string $sensor_identifier = null;

    #[ORM\Column(type: 'string', length: 50, enumType: SensorType::class)]
    private ?SensorType $sensor_type = null;

    #[ORM\Column]
    private ?float $value = null;

    #[ORM\Column(type: 'string', length: 50, enumType: SensorUnit::class)]
    private ?SensorUnit $unit = null;

    #[ORM\Column(type: 'uuid')]
    private ?Uuid $raw_data_ref = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $ai_analysed_at = null;

    public function __construct(
        string $sensor_identifier,
        \DateTimeImmutable $measured_at,
        SensorType $sensor_type,
        float $value,
        SensorUnit $unit,
        Uuid $ref_uuid
    )
    {
        $this->sensor_identifier = $sensor_identifier;
        $this->measured_at = $measured_at;
        $this->sensor_type = $sensor_type;
        $this->value = $value;
        $this->unit = $unit;
        $this->raw_data_ref = $ref_uuid;
        $this->created_at = new \DateTimeImmutable();
        $this->ai_analysed_at = null;
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTimeImmutable $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getMeasuredAt(): ?\DateTimeImmutable
    {
        return $this->measured_at;
    }

    public function setMeasuredAt(\DateTimeImmutable $measured_at): static
    {
        $this->measured_at = $measured_at;

        return $this;
    }

    public function getSensorIdentifier(): ?string
    {
        return $this->sensor_identifier;
    }

    public function setSensorIdentifier(string $sensor_identifier): static
    {
        $this->sensor_identifier = $sensor_identifier;

        return $this;
    }

    public function getSensorType(): ?SensorType
    {
        return $this->sensor_type;
    }

    public function setSensorType(SensorType $sensor_type): static
    {
        $this->sensor_type = $sensor_type;

        return $this;
    }

    public function getValue(): ?float
    {
        return $this->value;
    }

    public function setValue(float $value): static
    {
        $this->value = $value;

        return $this;
    }

    public function getUnit(): ?SensorUnit
    {
        return $this->unit;
    }

    public function setUnit(SensorUnit $unit): static
    {
        $this->unit = $unit;

        return $this;
    }

    public function getRawDataRef(): ?Uuid
    {
        return $this->raw_data_ref;
    }

    public function setRawDataRef(Uuid $raw_data_ref): static
    {
        $this->raw_data_ref = $raw_data_ref;

        return $this;
    }

    public function getAiAnalysedAt(): ?\DateTimeImmutable
    {
        return $this->ai_analysed_at;
    }

    public function setAiAnalysedAt(?\DateTimeImmutable $ai_analysed_at): static
    {
        $this->ai_analysed_at = $ai_analysed_at;

        return $this;
    }
}
