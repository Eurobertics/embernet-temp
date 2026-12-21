<?php

namespace EmberNet\Core\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use EmberNet\Core\Repository\EmberScheduledTaskRepository;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: EmberScheduledTaskRepository::class)]
class EmberScheduledTask
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private ?Uuid $id = null;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 100)]
    private string $cron_expression;

    #[ORM\Column(type: Types::TEXT)]
    private string $execute_prompt;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $conversation_title_prefix = null;

    #[ORM\Column]
    private bool $is_active = true;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $last_run_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $next_run_at = null;

    #[ORM\Column]
    private \DateTimeImmutable $created_at;

    #[ORM\Column]
    private \DateTimeImmutable $updated_at;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->created_at = new \DateTimeImmutable();
        $this->updated_at = new \DateTimeImmutable();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getCronExpression(): string
    {
        return $this->cron_expression;
    }

    public function setCronExpression(string $cron_expression): static
    {
        $this->cron_expression = $cron_expression;
        return $this;
    }

    public function getExecutePrompt(): string
    {
        return $this->execute_prompt;
    }

    public function setExecutePrompt(string $execute_prompt): static
    {
        $this->execute_prompt = $execute_prompt;
        return $this;
    }

    public function getConversationTitlePrefix(): ?string
    {
        return $this->conversation_title_prefix;
    }

    public function setConversationTitlePrefix(?string $conversation_title_prefix): static
    {
        $this->conversation_title_prefix = $conversation_title_prefix;
        return $this;
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }

    public function setIsActive(bool $is_active): static
    {
        $this->is_active = $is_active;
        return $this;
    }

    public function getLastRunAt(): ?\DateTimeImmutable
    {
        return $this->last_run_at;
    }

    public function setLastRunAt(?\DateTimeImmutable $last_run_at): static
    {
        $this->last_run_at = $last_run_at;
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

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->created_at;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(\DateTimeImmutable $updated_at): static
    {
        $this->updated_at = $updated_at;
        return $this;
    }
}
