<?php

declare(strict_types=1);

namespace KaririCode\Email\Smtp;

/**
 * The service extensions a server announced in its EHLO reply, by keyword:
 * whether it offers STARTTLS, which AUTH mechanisms, and the SIZE limit.
 * A server's announcements after STARTTLS replace those before it.
 *
 * Preconditions: built from a 250 reply to EHLO; the first line is the
 * server's greeting, each later line a keyword and its parameters. The
 * older "AUTH=PLAIN LOGIN" form is read as AUTH.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $capabilities = Capabilities::fromEhlo(new SmtpReply(250, ['mx.example.org', 'SIZE 35882577', 'AUTH PLAIN LOGIN']));
 *     $capabilities->sizeLimit();   // 35882577
 *
 * References: RFC 5321 §4.1.1.1; RFC 1870 (SIZE); RFC 4954 §3 (AUTH);
 * RFC 3207 §4.2; ADR-003.
 *
 * @see https://www.rfc-editor.org/rfc/rfc1870
 *
 * @internal
 */
final readonly class Capabilities
{
    /** @param array<string, string> $keywords keywords in upper case, to their parameters */
    private function __construct(private array $keywords) {}

    public static function fromEhlo(SmtpReply $reply): self
    {
        $keywords = [];

        foreach (array_slice($reply->lines, 1) as $line) {
            $parts = explode(' ', trim($line), 2);
            $keyword = strtoupper($parts[0]);
            $parameters = $parts[1] ?? '';

            if (str_starts_with($keyword, 'AUTH=')) {
                [$keyword, $parameters] = ['AUTH', trim(substr($keyword, 5) . ' ' . $parameters)];
            }

            $keywords[$keyword] = isset($keywords[$keyword]) ? trim($keywords[$keyword] . ' ' . $parameters) : $parameters;
        }

        return new self($keywords);
    }

    public function has(string $keyword): bool
    {
        return isset($this->keywords[strtoupper($keyword)]);
    }

    /**
     * The mechanisms after AUTH, in upper case.
     *
     * @return list<string>
     */
    public function authMechanisms(): array
    {
        return array_values(array_filter(explode(' ', strtoupper($this->keywords['AUTH'] ?? '')), static fn(string $mechanism): bool => $mechanism !== ''));
    }

    /** The largest message the server accepts, or null when it gives none (SIZE without a number, or 0). */
    public function sizeLimit(): ?int
    {
        $size = $this->keywords['SIZE'] ?? '';

        return preg_match('/\A[1-9]\d{0,17}\z/', $size) === 1 ? (int) $size : null;
    }
}
