<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ValidationException;

/**
 * A message larger than the SIZE the server announced, or than the limit of
 * the MIME writer.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Validation, code 3913 (MailCode::MessageTooLarge). Its
 * private constructor fixes the code; each named constructor states one
 * rule. It implements InvalidMessageException, so a catch of that name
 * takes it with the other failures of its block.
 *
 * Preconditions: built only by its named constructors; a message names
 * the rule, never an address, a host, a credential or the text of a
 * reply (E-047).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Attachment;
 * use KaririCode\Email\Core\Mime\MimeWriter;
 * use KaririCode\Email\Email;
 * use KaririCode\Email\Exception\MessageTooLargeException;
 *
 * $email = new Email(new Address('shop@example.org'), 'Your order 42', text: 'It has shipped.')
 *     ->withTo(new Address('ana@example.net'));
 * $writer = new MimeWriter(maxBytes: 1024);
 *
 * try {
 *     $writer->write($email->withAttachment(Attachment::file(str_repeat('x', 2000), 'big.bin')));
 * } catch (MessageTooLargeException $refused) {
 *     assert($refused->limit === 1024);
 *     assert($refused->bytes > 1024);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc1870
 *
 * @api
 */
final class MessageTooLargeException extends ValidationException implements InvalidMessageException
{
    /** The size of the message, in bytes. */
    public private(set) int $bytes = 0;

    /** The most the server or the writer accepts, in bytes. */
    public private(set) int $limit = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::MessageTooLarge, message: $message);
    }

    public static function beyondServerLimit(int $bytes, int $limit): self
    {
        $failure = new self("The message takes {$bytes} bytes, more than the {$limit} the server accepts.");
        $failure->bytes = $bytes;
        $failure->limit = $limit;

        return $failure;
    }

    public static function beyondWriterLimit(int $bytes, int $limit): self
    {
        $failure = new self("The message takes {$bytes} bytes, more than the {$limit} the writer accepts.");
        $failure->bytes = $bytes;
        $failure->limit = $limit;

        return $failure;
    }
}
