<?php

namespace EmberNet\WaterLevelSensor\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use EmberNet\WaterLevelSensor\Repository\TempDataRepository;

#[ORM\Entity(repositoryClass: TempDataRepository::class)]
class TempData
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 3)]
    private ?string $tempsensor = null;

    #[ORM\Column]
    private ?bool $is_transmitted = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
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

    public function getTempsensor(): ?string
    {
        return $this->tempsensor;
    }

    public function setTempsensor(string $tempsensor): static
    {
        $this->tempsensor = $tempsensor;

        return $this;
    }

    public function isTransmitted(): ?bool
    {
        return $this->is_transmitted;
    }

    public function setIsTransmitted(bool $is_transmitted): static
    {
        $this->is_transmitted = $is_transmitted;

        return $this;
    }
}
