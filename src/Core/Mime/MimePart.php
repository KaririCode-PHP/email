<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Mime;

/**
 * One entity of the MIME tree: its header lines and either a body already
 * encoded for transfer or the parts of a multipart, with their boundary.
 *
 * Preconditions: header lines are complete and folded, without a trailing
 * CRLF; a body is 7-bit with CRLF line ends; the boundary appears in no
 * part (it starts with "=_", which neither base64 nor quoted-printable can
 * produce).
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     MimePart::leaf(['Content-Type: text/plain; charset=utf-8'], "Hello=2E")->render();
 *
 * References: RFC 2045 §3; RFC 2046 §5.1.1 (boundaries); ADR-002.
 *
 * @see https://www.rfc-editor.org/rfc/rfc2046#section-5.1.1
 *
 * @internal
 */
final readonly class MimePart
{
    /**
     * @param list<string>   $headers
     * @param list<MimePart> $parts
     */
    private function __construct(
        public array $headers,
        public string $body,
        public array $parts,
        public string $boundary,
    ) {}

    /** @param list<string> $headers */
    public static function leaf(array $headers, string $body): self
    {
        return new self(headers: $headers, body: $body, parts: [], boundary: '');
    }

    /** @param list<MimePart> $parts */
    public static function multipart(string $subtype, string $boundary, array $parts): self
    {
        return new self(headers: ["Content-Type: multipart/{$subtype}; boundary=\"{$boundary}\""], body: '', parts: $parts, boundary: $boundary);
    }

    /** The entity: its header lines, an empty line, then the body or the parts between boundaries. */
    public function render(): string
    {
        $entity = implode("\r\n", $this->headers) . "\r\n\r\n";

        if ($this->parts === []) {
            return $entity . $this->body;
        }

        foreach ($this->parts as $part) {
            $entity .= '--' . $this->boundary . "\r\n" . $part->render() . "\r\n";
        }

        return $entity . '--' . $this->boundary . '--';
    }
}
