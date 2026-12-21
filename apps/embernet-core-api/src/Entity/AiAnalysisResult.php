<?php

namespace EmberNet\Core\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use EmberNet\Core\Enum\ResultStatus;
use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Repository\AiAnalysisResultRepository;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: AiAnalysisResultRepository::class)]
class AiAnalysisResult
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column(length: 128)]
    private ?string $sensor_identifier = null;

    #[ORM\Column(type: 'string', length: 50, enumType: SensorType::class)]
    private ?SensorType $sensor_type = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $analysis_period_from = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $analysis_period_to = null;

    #[ORM\Column(type: 'string', length: 50, enumType: ResultStatus::class)]
    private ?ResultStatus $status = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $summary = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $findings = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $anomalies = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $recommendation = null;

    #[ORM\Column(length: 255)]
    private ?string $model_used = null;

    #[ORM\Column(nullable: true)]
    private ?float $confidence = null;

    public function __construct(
        string $sensor_identifier,
        SensorType $sensor_type,
        \DateTimeImmutable $analysis_period_from,
        \DateTimeImmutable $analysis_period_to,
        ResultStatus $status,
        string $summary,
        string $findings,
        string $anomalies,
        string $model_used,
        ?string $recommendation = null,
        ?float $confidence = null
        )
    {
        $this->sensor_identifier = $sensor_identifier;
        $this->sensor_type = $sensor_type;
        $this->analysis_period_from = $analysis_period_from;
        $this->analysis_period_to = $analysis_period_to;
        $this->status = $status;
        $this->summary = $summary;
        $this->findings = $findings;
        $this->anomalies = $anomalies;
        $this->model_used = $model_used;
        $this->recommendation = $recommendation;
        $this->confidence = $confidence;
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

    public function getSensorType(): ?SensorType
    {
        return $this->sensor_type;
    }

    public function setSensorType(SensorType $sensor_type): static
    {
        $this->sensor_type = $sensor_type;

        return $this;
    }

    public function getAnalysisPeriodFrom(): ?\DateTimeImmutable
    {
        return $this->analysis_period_from;
    }

    public function setAnalysisPeriodFrom(\DateTimeImmutable $analysis_period_from): static
    {
        $this->analysis_period_from = $analysis_period_from;

        return $this;
    }

    public function getAnalysisPeriodTo(): ?\DateTimeImmutable
    {
        return $this->analysis_period_to;
    }

    public function setAnalysisPeriodTo(\DateTimeImmutable $analysis_period_to): static
    {
        $this->analysis_period_to = $analysis_period_to;

        return $this;
    }

    public function getStatus(): ?ResultStatus
    {
        return $this->status;
    }

    public function setStatus(ResultStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    public function setSummary(string $summary): static
    {
        $this->summary = $summary;

        return $this;
    }

    public function getFindings(): ?string
    {
        return $this->findings;
    }

    public function setFindings(string $findings): static
    {
        $this->findings = $findings;

        return $this;
    }

    public function getAnomalies(): ?string
    {
        return $this->anomalies;
    }

    public function setAnomalies(string $anomalies): static
    {
        $this->anomalies = $anomalies;

        return $this;
    }

    public function getRecommendation(): ?string
    {
        return $this->recommendation;
    }

    public function setRecommendation(?string $recommendation): static
    {
        $this->recommendation = $recommendation;

        return $this;
    }

    public function getModelUsed(): ?string
    {
        return $this->model_used;
    }

    public function setModelUsed(string $model_used): static
    {
        $this->model_used = $model_used;

        return $this;
    }

    public function getConfidence(): ?float
    {
        return $this->confidence;
    }

    public function setConfidence(?float $confidence): static
    {
        $this->confidence = $confidence;

        return $this;
    }
}
