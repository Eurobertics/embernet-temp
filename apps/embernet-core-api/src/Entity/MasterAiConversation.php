<?php

namespace EmberNet\Core\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use EmberNet\Core\Repository\MasterAiConversationRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: MasterAiConversationRepository::class)]
class MasterAiConversation
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
/*    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')] */
    private ?Uuid $id = null;

    #[ORM\OneToMany(targetEntity: MasterAiMessage::class, mappedBy: 'master_ai_conversation', cascade: ['remove'])]
    private Collection $master_ai_message;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $title = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updated_at = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $summary = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $summary_updated_at = null;

    public function __construct(?Uuid $externalId = null)
    {
        $this->master_ai_message = new ArrayCollection();
        $this->id = $externalId ?? Uuid::v7();
        $this->created_at = new \DateTimeImmutable();
        $this->updated_at = new \DateTimeImmutable();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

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

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    public function setSummary(?string $summary): static
    {
        $this->summary = $summary;

        return $this;
    }

    public function getSummaryUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->summary_updated_at;
    }

    public function setSummaryUpdatedAt(?\DateTimeImmutable $summary_updated_at): static
    {
        $this->summary_updated_at = $summary_updated_at;

        return $this;
    }
}
