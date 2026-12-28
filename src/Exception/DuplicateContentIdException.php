<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ValidationException;

/**
 * Two inline attachments of one message with the same content id.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Validation, code 3910 (MailCode::DuplicateContentId).
 * Its private constructor fixes the code; each named constructor states one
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
 * use KaririCode\Email\Email;
 * use KaririCode\Email\Exception\DuplicateContentIdException;
 *
 * $logo = Attachment::inline('png bytes', 'logo@example.org', 'image/png');
 *
 * try {
 *     new Email(new Address('shop@example.org'), attachments: [$logo, $logo]);
 * } catch (DuplicateContentIdException $refused) {
 *     assert($refused->contentId === 'logo@example.org');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc2392
 *
 * @api
 */
final class DuplicateContentIdException extends ValidationException implements InvalidMessageException
{
    /** The content id the attachments share. */
    public private(set) string $contentId = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::DuplicateContentId, message: $message);
    }

    public static function shared(string $contentId): self
    {
        $failure = new self('Two inline attachments share the content id ' . self::quote($contentId) . '.');
        $failure->contentId = $contentId;

        return $failure;
    }
}
