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

    public function workspacesForUser(string $userId): array
    {
        return $this->entityManager->getConnection()->fetchAllAssociative(
            'SELECT w.id, w.name, w.type, m.role
             FROM memberships m
             INNER JOIN workspaces w ON w.id = m.workspace_id
             WHERE m.user_id = :user
             ORDER BY w.name, w.id',
            ['user' => $userId],
        );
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
