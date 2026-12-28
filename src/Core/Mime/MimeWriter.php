<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Mime;

use DateTimeInterface;
use KaririCode\Email\Attachment;
use KaririCode\Email\Email;
use KaririCode\Email\Exception\InvalidLimitException;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Exception\MailConfigurationException;
use KaririCode\Email\Exception\MessageTooLargeException;
use KaririCode\Email\Exception\NoBodyException;
use KaririCode\Email\Exception\NoRecipientsException;
use Psr\Clock\ClockInterface;
use Random\Randomizer;

/**
 * Writes an Email as the bytes a server receives: the header fields of
 * RFC 5322 and a MIME body. A text and an HTML body become a
 * multipart/alternative, inline parts a multipart/related around them,
 * attachments a multipart/mixed around the rest. Bodies go as
 * quoted-printable and files as base64, so the message is 7-bit ASCII with
 * CRLF line ends and no line over 998 octets, and the SMTP transport needs
 * no extension to carry it.
 *
 * Every line break of a body is written as CRLF before encoding, so the
 * message holds no bare CR or LF for a server to read as the end of the
 * data (SMTP smuggling). Bcc never appears in a header. With only Bcc
 * recipients, To reads "undisclosed-recipients:;".
 *
 * Preconditions: the message has at least one recipient and one body, and
 * its bodies and attachments fit in maxBytes before encoding; the written
 * message fits in maxBytes after it.
 *
 * Thread-safety: immutable; the clock and the randomizer it holds decide
 * whether two writes may run at once.
 *
 * Side effects: reads the clock for the Date header and the randomizer for
 * the Message-ID and the MIME boundaries.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Core\Mime\MimeWriter;
 * use KaririCode\Email\Email;
 *
 * $email = new Email(new Address('shop@example.org'), 'Your order 42', text: 'It has shipped.')
 *     ->withTo(new Address('ana@example.net'));
 * $message = new MimeWriter()->write($email);
 *
 * assert(str_ends_with($message->messageId, '@example.org>'));
 * assert(str_contains($message->raw, "Subject: Your order 42\r\n"));
 * ```
 *
 * References: RFC 5322 §3.3 and §3.6; RFC 2045 §6; RFC 2046 §5.1; RFC 2387
 * (multipart/related); RFC 2183; SEC Consult, SMTP smuggling (2023);
 * ADR-002.
 *
 * @see https://www.rfc-editor.org/rfc/rfc2046#section-5.1
 *
 * @api
 */
final readonly class MimeWriter
{
    /** 25 MiB: larger messages are refused by most providers. */
    public const int DEFAULT_MAX_BYTES = 26_214_400;

    public const int MIN_MAX_BYTES = 1024;

    /**
     * @param int $maxBytes the largest message the writer produces, encoding included
     *
     * @throws MailConfigurationException when maxBytes is below 1024
     */
    public function __construct(
        public int $maxBytes = self::DEFAULT_MAX_BYTES,
        private ClockInterface $clock = new SystemClock(),
        private Randomizer $randomizer = new Randomizer(),
    ) {
        if ($maxBytes < self::MIN_MAX_BYTES) {
            throw InvalidLimitException::belowMinimum(self::MIN_MAX_BYTES);
        }
    }

    /**
     * @throws InvalidMessageException when the message has no recipient or no body, or is over maxBytes
     */
    public function write(Email $email): MimeMessage
    {
        if ($email->recipients() === []) {
            throw NoRecipientsException::inMessage();
        }

        if ($email->text === null && $email->html === null) {
            throw NoBodyException::inMessage();
        }

        $this->checkSize(self::contentBytes($email));
        $messageId = '<' . bin2hex($this->randomizer->getBytes(16)) . '@' . $email->from->domain() . '>';
        $raw = $this->header($email, $messageId) . "\r\n" . $this->body($email)->render() . "\r\n";
        $this->checkSize(strlen($raw));

        return new MimeMessage($messageId, $raw);
    }

    private function header(Email $email, string $messageId): string
    {
        $lines = [
            'Date: ' . $this->clock->now()->format(DateTimeInterface::RFC2822),
            'Message-ID: ' . $messageId,
            HeaderEncoder::mailboxes('From', [$email->from]),
        ];

        if ($email->replyTo !== []) {
            $lines[] = HeaderEncoder::mailboxes('Reply-To', $email->replyTo);
        }

        if ($email->to === [] && $email->cc === []) {
            $lines[] = 'To: undisclosed-recipients:;';
        }

        if ($email->to !== []) {
            $lines[] = HeaderEncoder::mailboxes('To', $email->to);
        }

        if ($email->cc !== []) {
            $lines[] = HeaderEncoder::mailboxes('Cc', $email->cc);
        }

        $lines[] = HeaderEncoder::unstructured('Subject', $email->subject);
        $lines[] = 'MIME-Version: 1.0';

        foreach ($email->headers as $header) {
            $lines[] = HeaderEncoder::custom($header->name, $header->value);
        }

        return implode("\r\n", $lines);
    }

    private function body(Email $email): MimePart
    {
        $content = $this->alternative($email->text, $email->html);
        $inline = array_filter($email->attachments, static fn(Attachment $attachment): bool => $attachment->isInline());
        $files = array_filter($email->attachments, static fn(Attachment $attachment): bool => !$attachment->isInline());

        if ($inline !== []) {
            $content = MimePart::multipart(subtype: 'related', boundary: $this->boundary(), parts: [$content, ...array_map(self::attachment(...), $inline)]);
        }

        if ($files !== []) {
            $content = MimePart::multipart(subtype: 'mixed', boundary: $this->boundary(), parts: [$content, ...array_map(self::attachment(...), $files)]);
        }

        return $content;
    }

    private function alternative(?string $text, ?string $html): MimePart
    {
        if ($html === null) {
            return self::text((string) $text, 'plain');
        }

        if ($text === null) {
            return self::text($html, 'html');
        }

        return MimePart::multipart(subtype: 'alternative', boundary: $this->boundary(), parts: [self::text($text, 'plain'), self::text($html, 'html')]);
    }

    private function boundary(): string
    {
        return '=_' . bin2hex($this->randomizer->getBytes(12));
    }

    private function checkSize(int $bytes): void
    {
        if ($bytes > $this->maxBytes) {
            throw MessageTooLargeException::beyondWriterLimit(bytes: $bytes, limit: $this->maxBytes);
        }
    }

    private static function text(string $text, string $subtype): MimePart
    {
        return MimePart::leaf(
            ["Content-Type: text/{$subtype}; charset=utf-8", 'Content-Transfer-Encoding: quoted-printable'],
            self::quotedPrintable((string) preg_replace('/\r\n|\r|\n/', "\r\n", $text)),
        );
    }

    /**
     * quoted_printable_encode() leaves a space at the very end of its input
     * as it is; RFC 2045 §6.7 rule 3 forbids white space at the end of an
     * encoded line, so that space is written =20, after a soft line break
     * when the line would pass 76 characters.
     */
    private static function quotedPrintable(string $text): string
    {
        $encoded = quoted_printable_encode($text);

        if (!str_ends_with($encoded, ' ')) {
            return $encoded;
        }

        $lineStart = strrpos($encoded, "\r\n");
        $lineLength = strlen($encoded) - ($lineStart === false ? 0 : $lineStart + 2);

        return substr($encoded, 0, -1) . ($lineLength + 2 > 76 ? "=\r\n=20" : '=20');
    }

    private static function attachment(Attachment $attachment): MimePart
    {
        $type = 'Content-Type: ' . $attachment->contentType;
        $disposition = 'Content-Disposition: ' . ($attachment->isInline() ? 'inline' : 'attachment');

        if ($attachment->filename !== null) {
            $type .= '; ' . HeaderEncoder::parameter('name', $attachment->filename);
            $disposition .= '; ' . HeaderEncoder::parameter('filename', $attachment->filename);
        }

        $headers = [HeaderEncoder::fold($type), 'Content-Transfer-Encoding: base64', HeaderEncoder::fold($disposition)];

        if ($attachment->contentId !== null) {
            $headers[] = 'Content-ID: <' . $attachment->contentId . '>';
        }

        return MimePart::leaf($headers, rtrim(chunk_split(base64_encode($attachment->content), 76, "\r\n"), "\r\n"));
    }

    /** The bytes of the bodies and attachments before encoding, which only grow once encoded. */
    private static function contentBytes(Email $email): int
    {
        $bytes = strlen((string) $email->text) + strlen((string) $email->html);

        foreach ($email->attachments as $attachment) {
            $bytes += strlen($attachment->content);
        }

        return $bytes;
    }
}
