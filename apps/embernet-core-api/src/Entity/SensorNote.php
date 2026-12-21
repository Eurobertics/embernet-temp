<?php

namespace EmberNet\Core\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use EmberNet\Core\Enum\SensorNoteCreator;
use EmberNet\Core\Repository\SensorNoteRepository;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: SensorNoteRepository::class)]
class SensorNote
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\Column(length: 255)]
    private ?string $sensor_identifier = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column(type: 'string', length: 50, enumType: SensorNoteCreator::class)]
    private ?SensorNoteCreator $created_by = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $note = null;

    public function __construct(
        string $sensor_identifier,
        SensorNoteCreator $created_by,
        string $note
    )
    {
        $this->sensor_identifier = $sensor_identifier;
        $this->created_by = $created_by;
        $this->note = $note;

        $this->created_at = new \DateTimeImmutable();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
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

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTimeImmutable $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getCreatedBy(): ?SensorNoteCreator
    {
        return $this->created_by;
    }

    public function setCreatedBy(SensorNoteCreator $created_by): static
    {
        $this->created_by = $created_by;

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(string $note): static
    {
        $this->note = $note;

        return $this;
    }
}
