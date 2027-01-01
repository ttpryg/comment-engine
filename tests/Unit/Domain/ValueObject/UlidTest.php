<?php

declare(strict_types=1);

namespace Ttpryg\CommentEngine\Tests\Unit\Domain\ValueObject;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Ttpryg\CommentEngine\Domain\Entity\Comment;
use Ttpryg\CommentEngine\Domain\ValueObject\Ulid;

/**
 * Membuktikan id comment memakai ULID (prefix maksimal 4 karakter + 26
 * karakter Crockford Base32) dan hanya di-generate saat caller tidak
 * menyediakan id sendiri.
 */
class UlidTest extends TestCase
{
    public function test_generate_returns_prefix_plus_26_character_ulid(): void
    {
        $id = Ulid::generate('cmt_');

        $this->assertSame(30, strlen($id));
        $this->assertStringStartsWith('cmt_', $id);
        $this->assertMatchesRegularExpression('/^cmt_[0-9A-HJKMNP-TV-Z]{26}$/', $id);
    }

    public function test_generate_supports_custom_and_empty_prefix(): void
    {
        $this->assertMatchesRegularExpression('/^cmn_[0-9A-HJKMNP-TV-Z]{26}$/', Ulid::generate('cmn_'));
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', Ulid::generate(''));
    }

    public function test_generate_rejects_prefix_longer_than_four_characters(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('ULID prefix must be at most 4 characters.');

        Ulid::generate('toolong');
    }

    public function test_generated_ids_are_unique(): void
    {
        $ids = [];
        for ($i = 0; $i < 100; $i++) {
            $ids[] = Ulid::generate('cmt_');
        }

        $this->assertCount(100, array_unique($ids));
    }

    public function test_generated_ids_are_monotonic_within_the_same_millisecond(): void
    {
        $ids = [];
        for ($i = 0; $i < 200; $i++) {
            $ids[] = Ulid::generate('cmt_');
        }

        $sorted = $ids;
        sort($sorted, SORT_STRING);

        $this->assertSame($sorted, $ids, 'ULIDs must increase in creation order so ORDER BY id is stable.');
    }

    public function test_comment_generates_ulid_when_id_omitted(): void
    {
        $comment = new Comment('content', 10, 7, 'Hello');

        $this->assertStringStartsWith(Comment::DEFAULT_ID_PREFIX, (string) $comment->getId());
        $this->assertSame(30, strlen((string) $comment->getId()));
    }

    public function test_comment_keeps_explicit_id(): void
    {
        $comment = new Comment('content', 10, 7, 'Hello', id: 50);

        $this->assertSame(50, $comment->getId());
    }

    public function test_default_id_prefix_is_at_most_four_characters(): void
    {
        $this->assertLessThanOrEqual(Ulid::MAX_PREFIX_LENGTH, strlen(Comment::DEFAULT_ID_PREFIX));
        $this->assertSame('cmt_', Comment::DEFAULT_ID_PREFIX);
    }
}
