<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\QueryParameter;
use App\Repository\CheckResultRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;

#[ORM\Entity(repositoryClass: CheckResultRepository::class)]
#[ORM\Index(name: 'idx_check_result_site_checked_at', columns: ['site_id', 'checked_at'])]
#[ORM\Index(name: 'idx_check_result_checked_at', columns: ['checked_at'])]
#[ApiResource(
    operations: [
        new Get(uriTemplate: '/checks/{id}'),
        new GetCollection(
            uriTemplate: '/sites/{siteId}/checks',
            uriVariables: ['siteId' => new Link(toProperty: 'site', fromClass: Site::class)],
            parameters: ['checkedAt' => new QueryParameter(filter: new DateFilter(), property: 'checkedAt')],
        ),
    ],
    normalizationContext: ['groups' => ['check:read']],
    order: ['checkedAt' => 'DESC', 'id' => 'DESC'],
    paginationItemsPerPage: 50,
)]
class CheckResult
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['check:read'])]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Site $site,

        #[ORM\Column]
        #[Groups(['check:read'])]
        private \DateTimeImmutable $checkedAt,

        #[ORM\Column(name: 'is_up')]
        #[Groups(['check:read'])]
        #[SerializedName('isUp')]
        private bool $up,

        #[ORM\Column]
        #[Groups(['check:read'])]
        private int $responseTimeMs,

        #[ORM\Column(nullable: true)]
        #[Groups(['check:read'])]
        private ?int $statusCode = null,

        #[ORM\Column(length: 1024, nullable: true)]
        #[Groups(['check:read'])]
        private ?string $error = null,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSite(): Site
    {
        return $this->site;
    }

    public function getCheckedAt(): \DateTimeImmutable
    {
        return $this->checkedAt;
    }

    public function isUp(): bool
    {
        return $this->up;
    }

    public function getResponseTimeMs(): int
    {
        return $this->responseTimeMs;
    }

    public function getStatusCode(): ?int
    {
        return $this->statusCode;
    }

    public function getError(): ?string
    {
        return $this->error;
    }
}
