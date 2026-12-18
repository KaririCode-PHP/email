<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

/**
 * A reply that breaks the grammar of RFC 5321 (3930-3933): the server, or
 * something between it and the client, is broken; another server may work.
 *
 * Implemented by InconsistentReplyException, MalformedReplyException,
 * ReplyTooLongException, UnexpectedReplyException. Since 3.0.0 it is an
 * interface: each failure is its own final class (ADR-007), and a catch of
 * this name keeps working.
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
 *     try {
 *         $transport->send($email);
 *     } catch (SmtpProtocolException) {
 *         $fallback->send($email);
 *     }
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-4.2
 *
 * @api
 */
interface SmtpProtocolException extends MailException {}
