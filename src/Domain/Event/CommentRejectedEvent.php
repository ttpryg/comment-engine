<?php

declare(strict_types=1);

namespace Ttpryg\CommentEngine\Domain\Event;

use Ttpryg\CommentEngine\Domain\Entity\Comment;

final readonly class CommentRejectedEvent
{
    public function __construct(
        public Comment $comment,
        public int|string $moderatorId
    ) {}
}
