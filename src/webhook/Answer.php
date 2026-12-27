<?php

namespace birchseek\craft\webhook;

/**
 * An HTTP status and a JSON body
 */
final class Answer
{
    private function __construct(public readonly int $status, public readonly array $body)
    {
    }

    public static function ok(array $body): self
    {
        return new self(200, ['ok' => true] + $body);
    }

    public static function error(int $status, string $message): self
    {
        return new self($status, ['ok' => false, 'error' => $message]);
    }
}
