<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

/**
 * A connection to the SMTP server that could not be opened, secured or kept
 * (3940-3944); another attempt, or another server, may work.
 *
 * Implemented by ConnectFailedException, ConnectionLostException,
 * GreetingRefusedException, StartTlsUnavailableException,
 * TlsFailedException. Since 3.0.0 it is an interface: each failure is its
 * own final class (ADR-007), and a catch of this name keeps working.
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
 *     } catch (ConnectionFailedException) {
 *         $outbox->retryLater($email);
 *     }
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-3.8
 *
 * @api
 */
interface ConnectionFailedException extends MailException {}
