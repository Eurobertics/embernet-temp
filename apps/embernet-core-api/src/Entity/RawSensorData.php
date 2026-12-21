<?php

namespace EmberNet\Core\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Repository\RawSensorDataRepository;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: RawSensorDataRepository::class)]
class RawSensorData
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column(length: 255)]
    private ?string $sensor_identifier = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $data = null;

    #[ORM\Column(type: 'string', length: 50, enumType: SensorType::class)]
    private ?SensorType $sensor_type = null;

    #[ORM\Column]
    private ?bool $is_processed = null;

    public function __construct(
        string $sensor_identifier,
        string $data,
        SensorType $sensor_type
    )
    {
        $this->id = Uuid::v7();
        $this->sensor_identifier = $sensor_identifier;
        $this->data = $data;
        $this->sensor_type = $sensor_type;
        $this->is_processed = false;
        $this->created_at = new \DateTimeImmutable();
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

    public function getSensorIdentifier(): ?string
    {
        return $this->sensor_identifier;
    }

    public function setSensorIdentifier(string $sensor_identifier): static
    {
        $this->sensor_identifier = $sensor_identifier;

        return $this;
    }

    public function getData(): ?string
    {
        return $this->data;
    }

    public function setData(string $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function getSensorType(): SensorType
    {
        return $this->sensor_type;
    }

    public function setSensorType(SensorType $sensor_type): static
    {
        $this->sensor_type = $sensor_type;

        return $this;
    }

    public function getIsProcessed(): ?bool
    {
        return $this->is_processed;
    }

    public function setIsProcessed(bool $is_processed): static
    {
        $this->is_processed = $is_processed;

        return $this;
    }
}
