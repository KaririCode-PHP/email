<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A message size limit for the MIME writer below its minimum.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Configuration, code 3927 (MailCode::InvalidLimit). Its
 * private constructor fixes the code; each named constructor states one
 * rule. It implements MailConfigurationException, so a catch of that name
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
 * use KaririCode\Email\Core\Mime\MimeWriter;
 * use KaririCode\Email\Exception\InvalidLimitException;
 *
 * try {
 *     new MimeWriter(maxBytes: 10);
 * } catch (InvalidLimitException $refused) {
 *     assert($refused->minimum === MimeWriter::MIN_MAX_BYTES);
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
final class InvalidLimitException extends ConfigurationException implements MailConfigurationException
{
    /** The least limit the writer accepts, in bytes. */
    public private(set) int $minimum = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidLimit, message: $message);
    }

    public static function belowMinimum(int $minimum): self
    {
        $failure = new self("The message size limit must be at least {$minimum} bytes.");
        $failure->minimum = $minimum;

        return $failure;
    }
}
