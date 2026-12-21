<?php

namespace EmberNet\Core\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use EmberNet\Core\Enum\AiRole;
use EmberNet\Core\Repository\MasterAiMessageRepository;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: MasterAiMessageRepository::class)]
class MasterAiMessage
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\ManyToOne(targetEntity: MasterAiConversation::class, inversedBy: 'master_ai_message')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private MasterAiConversation $master_ai_conversation;

    #[ORM\Column(type: 'string', length: 50, enumType: AiRole::class)]
    private ?AiRole $role = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $content = null;

    #[ORM\Column(nullable: true)]
    private ?int $input_tokens = null;

    #[ORM\Column(nullable: true)]
    private ?int $output_tokens = null;

    #[ORM\Column(nullable: true)]
    private ?int $total_tokens = null;

    #[ORM\Column(nullable: true)]
    private ?int $cached_tokens = null;

    #[ORM\Column(nullable: true)]
    private ?int $reasoning_tokens = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    public function __construct(
        MasterAiConversation $conversation,
        AiRole $role,
        string $content,
        ?int $input_tokens = null,
        ?int $output_tokens = null,
        ?int $total_tokens = null,
        ?int $cached_tokens = null,
        ?int $reasoning_tokens = null
    )
    {
        $this->master_ai_conversation = $conversation;
        $this->role = $role;
        $this->content = $content;
        $this->created_at = new \DateTimeImmutable();
        $this->input_tokens = $input_tokens;
        $this->output_tokens = $output_tokens;
        $this->total_tokens = $total_tokens;
        $this->cached_tokens = $cached_tokens;
        $this->reasoning_tokens = $reasoning_tokens;
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getMasterAiConversation(): MasterAiConversation
    {
        return $this->master_ai_conversation;
    }

    public function setMasterAiConversation(MasterAiConversation $master_ai_conversation): static
    {
        $this->master_ai_conversation = $master_ai_conversation;

        return $this;
    }

    public function getRole(): ?AiRole
    {
        return $this->role;
    }

    public function setRole(AiRole $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getInputTokens(): ?int
    {
        return $this->input_tokens;
    }

    public function setInputTokens(?int $input_tokens): static
    {
        $this->input_tokens = $input_tokens;
        return $this;
    }

    public function getOutputTokens(): ?int
    {
        return $this->output_tokens;
    }

    public function setOutputTokens(?int $output_tokens): static
    {
        $this->output_tokens = $output_tokens;
        return $this;
    }

    public function getTotalTokens(): ?int
    {
        return $this->total_tokens;
    }

    public function setTotalTokens(?int $total_tokens): static
    {
        $this->total_tokens = $total_tokens;
        return $this;
    }

    public function getCachedTokens(): ?int
    {
        return $this->cached_tokens;
    }

    public function setCachedTokens(?int $cached_tokens): static
    {
        $this->cached_tokens = $cached_tokens;
        return $this;
    }

    public function getReasoningTokens(): ?int
    {
        return $this->reasoning_tokens;
    }

    public function setReasoningTokens(?int $reasoning_tokens): static
    {
        $this->reasoning_tokens = $reasoning_tokens;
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
}
