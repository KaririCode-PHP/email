<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

/**
 * Marks every exception kariricode/email throws, so a caller can catch the
 * package's failures in one clause and read their code. Each exception also
 * belongs to one family of kariricode/exception, which tells whether a retry
 * can help: Validation and Configuration failures need a change first,
 * Runtime failures may pass on their own.
 *
 * Preconditions: implemented only by this package's exceptions; each
 * carries a MailCode.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Exception\MailException;
 *
 * try {
 *     new Address('not an address');
 * } catch (MailException $refused) {
 *     assert(str_starts_with($refused->getMessage(), '[MAIL_3900]'));
 * }
 * assert(isset($refused));
 * ```
 *
 * References: kariricode/exception ErrorCode; ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
interface MailException extends Throwable
{
    public ErrorCode $errorCode { get; }
}
