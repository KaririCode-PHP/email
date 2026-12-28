<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

/**
 * Settings that cannot work: an SMTP host, port, timeout or local domain
 * out of range, credentials in clear text, a failover without transports, a
 * size limit too small (3920-3929). Retrying the same settings fails the
 * same way.
 *
 * Implemented by InvalidCaFileException, InvalidCredentialsException,
 * InvalidHostException, InvalidLimitException, InvalidLocalDomainException,
 * InvalidPortException, InvalidTimeoutException,
 * NoCommonMechanismException, NoTransportsException,
 * PlaintextAuthenticationException. Since 3.0.0 it is an interface: each
 * failure is its own final class (ADR-007), and a catch of this name keeps
 * working.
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
 * use KaririCode\Email\Core\Smtp\SmtpSettings;
 * use KaririCode\Email\Exception\MailCode;
 * use KaririCode\Email\Exception\MailConfigurationException;
 *
 * try {
 *     new SmtpSettings('smtp.example.org', 70_000);
 * } catch (MailConfigurationException $refused) {
 *     // the same settings fail the same way: fix them
 *     assert($refused->errorCode === MailCode::InvalidPort);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc8314
 *
 * @api
 */
interface MailConfigurationException extends MailException {}
