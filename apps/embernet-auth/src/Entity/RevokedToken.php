<?php

declare(strict_types=1);

namespace EmberNet\Auth\Entity;

use Doctrine\ORM\Mapping as ORM;
use EmberNet\Auth\Repository\RevokedTokenRepository;

#[ORM\Entity(repositoryClass: RevokedTokenRepository::class)]
#[ORM\Table(name: 'revoked_tokens')]
#[ORM\HasLifecycleCallbacks]
class RevokedToken
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?string $id = null;

    #[ORM\Column(type: 'string', length: 64, unique: true, nullable: false)]
    private string $tokenHash;

    #[ORM\Column(type: 'datetime_immutable', nullable: false)]
    private \DateTimeImmutable $expiresAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: false)]
    private \DateTimeImmutable $revokedAt;

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->revokedAt = new \DateTimeImmutable();
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    public function setTokenHash(string $tokenHash): static
    {
        $this->tokenHash = $tokenHash;

        return $this;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(\DateTimeImmutable $expiresAt): static
    {
        $this->expiresAt = $expiresAt;

        return $this;
    }

    public function getRevokedAt(): \DateTimeImmutable
    {
        return $this->revokedAt;
    }
}
