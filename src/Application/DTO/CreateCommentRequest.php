<?php

declare(strict_types=1);

namespace Ttpryg\CommentEngine\Application\DTO;

final readonly class CreateCommentRequest
{
    public function __construct(
        public int|string|null $tenantId,
        public string $commentableType,
        public int|string $commentableId,
        public int|string|null $authorId,
        public string $body,
        public int|string|null $parentId = null
    ) {}
}
