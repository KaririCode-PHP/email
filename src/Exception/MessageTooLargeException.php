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
 * Example: a message of 31,457,280 bytes to a server that announces SIZE
 * 26214400 throws beyondServerLimit(31457280, 26214400). a MimeWriter with
 * a limit of 1,048,576 bytes throws beyondWriterLimit($bytes, 1048576) for
 * a larger message.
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
