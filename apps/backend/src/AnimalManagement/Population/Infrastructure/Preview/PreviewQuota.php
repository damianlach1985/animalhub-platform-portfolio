<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Infrastructure\Preview;

use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class PreviewQuota
{
    public function __construct(
        private Connection $connection,
        #[Autowire('%env(int:ANIMAL_PREVIEW_USER_LIMIT)%')] private int $userLimit,
        #[Autowire('%env(int:ANIMAL_PREVIEW_WORKSPACE_LIMIT)%')] private int $workspaceLimit,
        #[Autowire('%env(int:ANIMAL_PREVIEW_WINDOW_SECONDS)%')] private int $windowSeconds,
    ) {
        if (min($this->userLimit, $this->workspaceLimit, $this->windowSeconds) < 1) {
            throw new \InvalidArgumentException('Preview limits and window must be positive.');
        }
    }

    public function consume(string $userId, string $workspaceId): void
    {
        $this->connection->transactional(function (Connection $connection) use ($userId, $workspaceId): void {
            $now = (int) $connection->fetchOne('SELECT FLOOR(EXTRACT(EPOCH FROM clock_timestamp()))');
            $window = intdiv($now, $this->windowSeconds) * $this->windowSeconds;
            // Keep the lock order consistent and commit both reservations together.
            foreach (['user' => [$userId, $this->userLimit], 'workspace' => [$workspaceId, $this->workspaceLimit]] as $scope => [$id, $limit]) {
                $count = $connection->fetchOne(
                    <<<'SQL'
                    INSERT INTO animal_preview_quota (scope, subject_id, window_start, attempts)
                    VALUES (:scope, :id, :window, 1)
                    ON CONFLICT (scope, subject_id) DO UPDATE
                    SET window_start = EXCLUDED.window_start,
                        attempts = CASE WHEN animal_preview_quota.window_start < EXCLUDED.window_start
                                        THEN 1 ELSE animal_preview_quota.attempts + 1 END
                    WHERE animal_preview_quota.window_start < EXCLUDED.window_start
                       OR (animal_preview_quota.window_start = EXCLUDED.window_start AND animal_preview_quota.attempts < :limit)
                    RETURNING attempts
                    SQL,
                    ['scope' => $scope, 'id' => $id, 'window' => $window, 'limit' => $limit],
                );

                if (false === $count) {
                    throw new PreviewRateExceeded(max(1, $window + $this->windowSeconds - $now));
                }
            }
        });
    }
}
