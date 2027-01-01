<?php

declare(strict_types=1);

namespace Ttpryg\CommentEngine\Domain\ValueObject;

/**
 * Generates ULID (Universally Unique Lexicographically Sortable Identifier).
 *
 * The ULID is a 26-character Crockford Base32 string: 10 characters for the
 * millisecond timestamp followed by 16 random characters.
 *
 * An optional prefix (max 4 characters) can be prepended, e.g. ``cmt_``.
 *
 * Generation is monotonic: identifiers created within the same millisecond
 * keep increasing (the random part is incremented instead of re-drawn), so
 * `ORDER BY id` always matches creation order.
 *
 * @see https://github.com/ulid/spec
 */
final class Ulid
{
    public const MAX_PREFIX_LENGTH = 4;

    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    private const RANDOM_BYTES = 10;

    private static ?int $lastTimestampMs = null;

    private static string $lastRandomBytes = '';

    /**
     * @param  string  $prefix  Optional prefix (max 4 characters). Default: ``cmt_``.
     *
     * @throws \InvalidArgumentException if the prefix exceeds 4 characters.
     */
    public static function generate(string $prefix = 'cmt_'): string
    {
        if (strlen($prefix) > self::MAX_PREFIX_LENGTH) {
            throw new \InvalidArgumentException(
                sprintf('ULID prefix must be at most %d characters.', self::MAX_PREFIX_LENGTH)
            );
        }

        $timestampMs = (int) floor(microtime(as_float: true) * 1000);
        $randomBytes = self::nextRandomBytes($timestampMs);

        // 6-byte big-endian timestamp (48 bits) + 10 random bytes (80 bits).
        $bytes = substr(pack('J', $timestampMs), 2, 6).$randomBytes;

        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        // 128 bits need 26 Base32 characters (130 bits): pad 2 leading zero bits.
        $bits = str_pad($bits, 130, '0', STR_PAD_LEFT);

        $ulid = '';
        for ($i = 0; $i < 26; $i++) {
            $index = (int) bindec(substr($bits, $i * 5, 5));
            $ulid .= self::ALPHABET[$index];
        }

        return $prefix.$ulid;
    }

    /**
     * Keeps identifiers monotonic: same millisecond → increment the previous
     * random part, otherwise draw a fresh one.
     */
    private static function nextRandomBytes(int $timestampMs): string
    {
        if (self::$lastTimestampMs !== $timestampMs || self::$lastRandomBytes === '') {
            self::$lastTimestampMs = $timestampMs;
            self::$lastRandomBytes = random_bytes(self::RANDOM_BYTES);

            return self::$lastRandomBytes;
        }

        $incremented = self::incrementBytes(self::$lastRandomBytes);
        $randomBytes = $incremented ?? random_bytes(self::RANDOM_BYTES);

        self::$lastRandomBytes = $randomBytes;

        return $randomBytes;
    }

    /**
     * Increments a big-endian byte string; returns null on overflow.
     */
    private static function incrementBytes(string $bytes): ?string
    {
        $characters = str_split($bytes);

        for ($i = count($characters) - 1; $i >= 0; $i--) {
            $value = ord($characters[$i]);

            if ($value < 0xFF) {
                $characters[$i] = chr($value + 1);

                return implode('', $characters);
            }

            $characters[$i] = "\x00";
        }

        return null;
    }
}
