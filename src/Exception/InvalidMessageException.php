<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ValidationException;

/**
 * A message that cannot be written or sent as it is: an address, a header,
 * the subject, a body or an attachment breaks a rule of RFC 5322 or MIME,
 * the message has no recipient or no body, or it is larger than a limit.
 * Thrown while the message is built or written, before any byte reaches a
 * server, so a corrected message succeeds.
 *
 *     3900–3910  an address, a display name, a header, the subject, a body,
 *                an attachment's filename, content type or content id
 *     3911–3913  no recipient, no body, a message over the size limit
 *
 * Preconditions: built only through the named constructors. Messages state
 * the rule, never the rejected value: an address or a body may be personal
 * data (Specification E-047). A header name, which the code chooses, is
 * quoted.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new Address('ana@@example.org');
 *     // [MAIL_3900] An address must read local-part@domain: ...
 *
 * References: RFC 5322 §3.4.1 and §3.6; RFC 2045; kariricode/exception
 * ValidationException; ADR-001; ADR-006.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5322
 *
 * @api
 */
final class InvalidMessageException extends ValidationException implements MailException
{
    private function __construct(MailCode $code, string $message)
    {
        parent::__construct(errorCode: $code, message: $message);
    }

    public static function invalidAddress(): self
    {
        return new self(MailCode::InvalidAddress, 'An address must read local-part@domain: an ASCII local part of dot-separated atoms, at most 64 octets, and a domain of DNS labels of at most 63 octets, 254 octets in all.');
    }

    public static function invalidDisplayName(): self
    {
        return new self(MailCode::InvalidDisplayName, 'A display name must be valid UTF-8 without control characters, at most 256 bytes.');
    }

    public static function invalidHeaderName(): self
    {
        return new self(MailCode::InvalidHeaderName, 'A header name must be 1 to 76 printable ASCII characters other than a colon.');
    }

    public static function invalidHeaderValue(string $name): self
    {
        return new self(MailCode::InvalidHeaderValue, 'Header ' . self::quote($name) . ' must be valid UTF-8 on one line, without control characters, at most 900 bytes.');
    }

    public static function reservedHeader(string $name): self
    {
        return new self(MailCode::ReservedHeader, 'Header ' . self::quote($name) . ' is written from the message itself; set it through Email, not as a header.');
    }

    public static function invalidSubject(): self
    {
        return new self(MailCode::InvalidSubject, 'The subject must be valid UTF-8 on one line, without control characters.');
    }

    public static function invalidBody(string $part): self
    {
        return new self(MailCode::InvalidBody, "The {$part} body must be valid UTF-8.");
    }

    public static function invalidFilename(): self
    {
        return new self(MailCode::InvalidFilename, 'An attachment filename must be 1 to 255 bytes of UTF-8, without control characters, slashes or backslashes, and not "." or "..".');
    }

    public static function invalidContentType(): self
    {
        return new self(MailCode::InvalidContentType, 'A content type must read type/subtype, such as application/pdf, without parameters.');
    }

    public static function invalidContentId(): self
    {
        return new self(MailCode::InvalidContentId, 'A content id must read id-left@id-right, such as logo@example.com (RFC 2392).');
    }

    public static function duplicateContentId(string $contentId): self
    {
        return new self(MailCode::DuplicateContentId, 'Two inline attachments share the content id ' . self::quote($contentId) . '.');
    }

    public static function noRecipients(): self
    {
        return new self(MailCode::NoRecipients, 'The message needs at least one To, Cc or Bcc recipient.');
    }

    public static function noBody(): self
    {
        return new self(MailCode::NoBody, 'The message needs a text or an HTML body.');
    }

    public static function tooLarge(int $bytes, int $limit, string $limitOf): self
    {
        return new self(MailCode::MessageTooLarge, "The message takes {$bytes} bytes, more than the {$limit} {$limitOf} accepts.");
    }
}
