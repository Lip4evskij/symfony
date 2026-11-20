<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\SiteRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SiteRepository::class)]
#[UniqueEntity(fields: ['url'], message: 'This URL is already monitored.')]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(),
        new Patch(),
        new Delete(),
    ],
    normalizationContext: ['groups' => ['site:read']],
    denormalizationContext: ['groups' => ['site:write']],
    order: ['id' => 'ASC'],
)]
class Site
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['site:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 2048, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 2048)]
    #[Assert\Url(protocols: ['http', 'https'], requireTld: true)]
    #[Groups(['site:read', 'site:write'])]
    private string $url;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    #[Groups(['site:read', 'site:write'])]
    private string $name;

    #[ORM\Column(name: 'is_active', options: ['default' => true])]
    #[Groups(['site:read', 'site:write'])]
    #[SerializedName('isActive')]
    private bool $active = true;

    #[ORM\Column]
    #[Groups(['site:read'])]
    private \DateTimeImmutable $createdAt;

    /** Latest check outcome, denormalized so listing sites doesn't need to join the checks table. */
    #[ORM\Column(name: 'is_up', nullable: true)]
    #[Groups(['site:read'])]
    #[SerializedName('isUp')]
    private ?bool $up = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[Groups(['site:read'])]
    private ?\DateTimeImmutable $lastCheckedAt = null;

    public function __construct(string $url = '', string $name = '')
    {
        $this->url = $url;
        $this->name = $name;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function setUrl(string $url): void
    {
        $this->url = $url;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function isUp(): ?bool
    {
        return $this->up;
    }

    public function getLastCheckedAt(): ?\DateTimeImmutable
    {
        return $this->lastCheckedAt;
    }

    public function recordCheck(CheckResult $result): void
    {
        $this->up = $result->isUp();
        $this->lastCheckedAt = $result->getCheckedAt();
    }
}
