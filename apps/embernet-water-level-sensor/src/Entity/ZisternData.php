<?php

namespace EmberNet\WaterLevelSensor\Entity;

use Doctrine\ORM\Mapping as ORM;
use EmberNet\WaterLevelSensor\Repository\ZisternDataRepository;

#[ORM\Entity(repositoryClass: ZisternDataRepository::class)]
class ZisternData
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column]
    private ?int $rangesensor = null;

    #[ORM\Column]
    private ?int $tempsensor = null;

    #[ORM\Column]
    private ?int $was_reboot = null;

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

    public function getRangesensor(): ?int
    {
        return $this->rangesensor;
    }

    public function setRangesensor(int $rangesensor): static
    {
        $this->rangesensor = $rangesensor;

        return $this;
    }

    public function getTempsensor(): ?int
    {
        return $this->tempsensor;
    }

    public function setTempsensor(int $tempsensor): static
    {
        $this->tempsensor = $tempsensor;

        return $this;
    }

    public function getWasReboot(): ?int
    {
        return $this->was_reboot;
    }

    public function setWasReboot(int $was_reboot): static
    {
        $this->was_reboot = $was_reboot;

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
