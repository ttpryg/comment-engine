<?php

declare(strict_types=1);

namespace Ttpryg\CommentEngine\Domain\Event;

final readonly class CommentDeletedEvent
{
    public function __construct(
        public int|string $commentId,
        public bool $softDeleted,
        public int|string|null $tenantId = null
    ) {}
}
