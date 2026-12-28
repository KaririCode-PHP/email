<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

/**
 * A message that breaks a rule of RFC 5321, 5322 or 2045: an address, a
 * header, a body, an attachment, its recipients or its size (3900-3913).
 *
 * Implemented by DuplicateContentIdException, InvalidAddressException,
 * InvalidBodyException, InvalidContentIdException,
 * InvalidContentTypeException, InvalidDisplayNameException,
 * InvalidFilenameException, InvalidHeaderNameException,
 * InvalidHeaderValueException, InvalidSubjectException,
 * MessageTooLargeException, NoBodyException, NoRecipientsException,
 * ReservedHeaderException. Since 3.0.0 it is an interface: each failure is
 * its own final class (ADR-007), and a catch of this name keeps working.
 *
 * Preconditions: implemented only by the final exceptions of this
 * namespace.
 *
 * Thread-safety: an interface; no state.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Email;
 * use KaririCode\Email\Exception\InvalidMessageException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * try {
 *     new Email(new Address('shop@example.org'), "Order 42\nshipped");
 * } catch (InvalidMessageException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidSubject);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5322
 *
 * @api
 */
interface InvalidMessageException extends MailException {}
