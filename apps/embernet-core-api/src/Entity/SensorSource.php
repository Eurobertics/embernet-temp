<?php

namespace EmberNet\Core\Entity;

use Doctrine\ORM\Mapping as ORM;
use EmberNet\Core\Enum\SensorType;
use EmberNet\Core\Repository\SensorSourceRepository;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: SensorSourceRepository::class)]
class SensorSource
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\Column(length: 128, unique: true)]
    private ?string $identifier = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: 'string', length: 50, enumType: SensorType::class)]
    private ?SensorType $sensor_type;

    #[ORM\Column]
    private ?bool $enabled = null;

    #[ORM\Column(length: 2048)]
    private ?string $endpoint_url = null;

    #[ORM\Column(length: 2048, nullable: true)]
    private ?string $confirm_url = null;

    #[ORM\Column(length: 512)]
    private ?string $auth_token = null;

    #[ORM\Column]
    private ?int $interval_seconds = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $next_run_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $last_success_at = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $updated_at = null;

    #[ORM\Column(nullable: true)]
    private ?int $analysis_interval_seconds = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $location = null;

    public function __construct(
        string $name,
        SensorType $sensor_type,
        string $identifier,
        bool $enabled,
        string $endpoint_url,
        string $auth_token,
        int $interval_seconds,
        ?string $confirm_url = null,
        ?int $analysis_interval_seconds = null,
        ?string $location = null
    )
    {
        $this->name = $name;
        $this->sensor_type = $sensor_type;
        $this->identifier = $identifier;
        $this->enabled = $enabled;
        $this->endpoint_url = $endpoint_url;
        $this->auth_token = $auth_token;
        $this->interval_seconds = $interval_seconds;
        $this->created_at = new \DateTimeImmutable();
        $this->updated_at = new \DateTimeImmutable();
        if($confirm_url !== null) {
            $this->confirm_url = $confirm_url;
        }
        $this->analysis_interval_seconds = $analysis_interval_seconds;
        $this->location = $location;
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getIdAsString(): ?string
    {
        return $this->id?->toRfc4122();
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    public function setIdentifier(string $identifier): self
    {
        $this->identifier = $identifier;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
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

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function isEnabled(): ?bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): static
    {
        $this->enabled = $enabled;

        return $this;
    }

    public function getEndpointUrl(): ?string
    {
        return $this->endpoint_url;
    }

    public function setEndpointUrl(string $endpoint_url): static
    {
        $this->endpoint_url = $endpoint_url;

        return $this;
    }

    public function getConfirmUrl(): ?string
    {
        return $this->confirm_url;
    }

    public function setConfirmUrl(?string $confirm_url): self
    {
        $this->confirm_url = $confirm_url;

        return $this;
    }

    public function getAuthToken(): ?string
    {
        return $this->auth_token;
    }

    public function setAuthToken(string $auth_token): static
    {
        $this->auth_token = $auth_token;

        return $this;
    }

    public function getIntervalSeconds(): ?int
    {
        return $this->interval_seconds;
    }

    public function setIntervalSeconds(int $interval_seconds): static
    {
        $this->interval_seconds = $interval_seconds;

        return $this;
    }

    public function getNextRunAt(): ?\DateTimeImmutable
    {
        return $this->next_run_at;
    }

    public function setNextRunAt(?\DateTimeImmutable $next_run_at): static
    {
        $this->next_run_at = $next_run_at;

        return $this;
    }

    public function getLastSuccessAt(): ?\DateTimeImmutable
    {
        return $this->last_success_at;
    }

    public function setLastSuccessAt(?\DateTimeImmutable $last_success_at): static
    {
        $this->last_success_at = $last_success_at;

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

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(\DateTimeImmutable $updated_at): static
    {
        $this->updated_at = $updated_at;

        return $this;
    }

    public function getAnalysisIntervalSeconds(): ?int
    {
        return $this->analysis_interval_seconds;
    }

    public function setAnalysisIntervalSeconds(?int $analysis_interval_seconds): static
    {
        $this->analysis_interval_seconds = $analysis_interval_seconds;

        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(?string $location): static
    {
        $this->location = $location;

        return $this;
    }
}
