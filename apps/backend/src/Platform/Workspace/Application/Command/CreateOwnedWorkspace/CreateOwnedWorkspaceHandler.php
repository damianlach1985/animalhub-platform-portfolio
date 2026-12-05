<?php

declare(strict_types=1);

namespace App\Platform\Workspace\Application\Command\CreateOwnedWorkspace;

use App\Platform\Workspace\Application\Command\CreateWorkspace\CreateWorkspaceHandler;
use App\Platform\Workspace\Domain\Entity\Membership;
use App\Platform\Workspace\Domain\Repository\MembershipRepository;
use App\Platform\Workspace\Domain\ValueObject\MembershipRole;
use App\Shared\Application\CommandHandler;

final readonly class CreateOwnedWorkspaceHandler implements CommandHandler
{
    public function __construct(
        private CreateWorkspaceHandler $createWorkspace,
        private MembershipRepository $memberships,
    ) {
    }

    public function __invoke(CreateOwnedWorkspaceCommand $command): void
    {
        $workspace = ($this->createWorkspace)($command->workspace);
        $this->memberships->save(new Membership($workspace, $command->owner, MembershipRole::OWNER));
    }
}
