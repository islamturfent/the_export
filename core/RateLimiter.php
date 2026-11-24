<?php

declare(strict_types=1);

namespace Core;

class RateLimiter
{
    /**
     * Determine if a given key has been "accessed" too many times.
     */
    public static function tooManyAttempts(string $key, int $maxAttempts): bool
    {
        $now = time();
        $record = Database::fetchOne("SELECT hits, reset_time FROM rate_limits WHERE rate_key = ?", [$key]);

        if (!$record) {
            return false;
        }

        if ($record['reset_time'] <= $now) {
            Database::execute("DELETE FROM rate_limits WHERE rate_key = ?", [$key]);
            return false;
        }

        return (int)$record['hits'] >= $maxAttempts;
    }

    /**
     * Increment the counter for a given key for a given decay time.
     */
    public static function hit(string $key, int $decaySeconds = 60): int
    {
        $now = time();
        $resetTime = $now + $decaySeconds;

        $record = Database::fetchOne("SELECT id, hits, reset_time FROM rate_limits WHERE rate_key = ?", [$key]);

        if (!$record) {
            Database::execute("INSERT INTO rate_limits (rate_key, hits, reset_time) VALUES (?, 1, ?)", [$key, $resetTime]);
            return 1;
        }

        if ($record['reset_time'] <= $now) {
            Database::execute("UPDATE rate_limits SET hits = 1, reset_time = ? WHERE id = ?", [$resetTime, (int)$record['id']]);
            return 1;
        }

        $newHits = (int)$record['hits'] + 1;
        Database::execute("UPDATE rate_limits SET hits = ? WHERE id = ?", [$newHits, (int)$record['id']]);
        return $newHits;
    }

    /**
     * Get the number of seconds until the "key" is accessible again.
     */
    public static function availableIn(string $key): int
    {
        $now = time();
        $record = Database::fetchOne("SELECT reset_time FROM rate_limits WHERE rate_key = ?", [$key]);

        if (!$record || $record['reset_time'] <= $now) {
            return 0;
        }

        return (int)$record['reset_time'] - $now;
    }

    /**
     * Clear the hits and lockout for the key.
     */
    public static function clear(string $key): void
    {
        Database::execute("DELETE FROM rate_limits WHERE rate_key = ?", [$key]);
    }
}
