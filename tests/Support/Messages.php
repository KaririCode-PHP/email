<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Support;

use KaririCode\Email\Address;
use KaririCode\Email\Email;
use KaririCode\Email\Mime\MimeWriter;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/** Messages and a writer whose output never changes between runs. */
final class Messages
{
    public static function writer(int $seed = 42, int $maxBytes = MimeWriter::DEFAULT_MAX_BYTES): MimeWriter
    {
        return new MimeWriter($maxBytes, new FixedClock(), new Randomizer(new Xoshiro256StarStar($seed)));
    }

    public static function simple(): Email
    {
        return new Email(new Address('noreply@example.org', 'Example'), 'Your order 42')
            ->withTo(new Address('ana@example.net', 'Ana Souza'))
            ->withText("Hello, Ana.\nYour order has shipped.");
    }
}
