<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\RuntimeException;

/**
 * A TLS handshake with the SMTP server that failed.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Runtime, code 3941 (MailCode::TlsFailed). Its private
 * constructor fixes the code; each named constructor states one rule. It
 * implements ConnectionFailedException, so a catch of that name takes it
 * with the other failures of its block.
 *
 * Preconditions: built only by its named constructors; a message names
 * the rule, never an address, a host, a credential or the text of a
 * reply (E-047).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example: a server whose certificate names another host throws
 * handshake().
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc8314
 *
 * @api
 */
final class TlsFailedException extends RuntimeException implements ConnectionFailedException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::TlsFailed, message: $message);
    }

    public static function handshake(): self
    {
        return new self('The TLS handshake with the SMTP server failed: the certificate must be valid for the host and signed by a trusted authority or the CA file.');
    }
}
