<?php

declare(strict_types=1);

namespace App\Platform\Workspace\Infrastructure\Persistence\Doctrine\Repository;

use App\Platform\Workspace\Domain\Entity\Membership;
use App\Platform\Workspace\Domain\Repository\MembershipRepository;
use App\Platform\Workspace\Domain\ValueObject\MembershipRole;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineMembershipRepository implements MembershipRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function save(Membership $membership): void
    {
        $this->entityManager->persist($membership);
    }

    public function roleFor(WorkspaceId $workspaceId, string $userId): ?MembershipRole
    {
        $role = $this->entityManager->getConnection()->fetchOne(
            'SELECT role FROM memberships WHERE workspace_id = :workspace AND user_id = :user',
            ['workspace' => $workspaceId->value(), 'user' => $userId],
        );

        return is_string($role) ? MembershipRole::tryFrom($role) : null;
    }
}
