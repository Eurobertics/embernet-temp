<?php

namespace EmberNet\Core\Entity;

use Doctrine\ORM\Mapping as ORM;
use EmberNet\Core\Repository\SensorAnalysisStateRepository;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: SensorAnalysisStateRepository::class)]
class SensorAnalysisState
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\Column(length: 128, unique: true)]
    private ?string $sensor_identifier = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $last_analysis_at = null;

    #[ORM\Column]
    private ?int $unanalysed_points_count = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $next_analyses_due_at = null;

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

    public function getLastAnalysisAt(): ?\DateTimeImmutable
    {
        return $this->last_analysis_at;
    }

    public function setLastAnalysisAt(?\DateTimeImmutable $last_analysis_at): static
    {
        $this->last_analysis_at = $last_analysis_at;

        return $this;
    }

    public function getUnanalysedPointsCount(): ?int
    {
        return $this->unanalysed_points_count;
    }

    public function setUnanalysedPointsCount(int $unanalysed_points_count): static
    {
        $this->unanalysed_points_count = $unanalysed_points_count;

        return $this;
    }

    public function getNextAnalysesDueAt(): ?\DateTimeImmutable
    {
        return $this->next_analyses_due_at;
    }

    public function setNextAnalysesDueAt(\DateTimeImmutable $next_analyses_due_at): static
    {
        $this->next_analyses_due_at = $next_analyses_due_at;

        return $this;
    }

    public function incrementAnalysisCount(): void
    {
        $this->unanalysed_points_count++;
    }
}
