<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;
use Override;

/**
 * The error codes of kariricode/email, block 3900–3999 under the prefix
 * MAIL in the registry of kariricode/exception. A code names one rule, so
 * a log or a test reads it without parsing the message.
 *
 *     3900–3913  a message: an address, a display name, a header, the
 *                subject, a body, an attachment, the recipients, the size
 *     3920–3929  the configuration: the host, the port, the timeout, the
 *                local domain, credentials and TLS, transports, limits
 *     3930–3933  replies that break RFC 5321
 *     3940–3944  the connection: connect, TLS, STARTTLS, the greeting,
 *                a closed connection
 *     3950–3975  the outcome: refused credentials, a timeout, a deferred
 *                or rejected command, an unconfirmed message, a failover
 *                that ran out of transports
 *
 * Preconditions: codes are stable API (registry rule 4): a retired code is
 * never reused.
 *
 * Thread-safety: an enum case is immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Exception\MailCode;
 *
 * assert(MailCode::NoRecipients->value === 3911);
 * assert(MailCode::prefix() === 'MAIL');
 * assert(MailCode::block()->first === 3900);
 * ```
 *
 * References: kariricode/exception CODE-BLOCKS.md (3900–3999, MAIL); ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
enum MailCode: int implements ErrorCode
{
    case InvalidAddress = 3900;
    case InvalidDisplayName = 3901;
    case InvalidHeaderName = 3902;
    case InvalidHeaderValue = 3903;
    case ReservedHeader = 3904;
    case InvalidSubject = 3905;
    case InvalidBody = 3906;
    case InvalidFilename = 3907;
    case InvalidContentType = 3908;
    case InvalidContentId = 3909;
    case DuplicateContentId = 3910;
    case NoRecipients = 3911;
    case NoBody = 3912;
    case MessageTooLarge = 3913;
    case InvalidHost = 3920;
    case InvalidPort = 3921;
    case InvalidTimeout = 3922;
    case InvalidLocalDomain = 3923;
    case PlaintextAuthentication = 3924;
    case NoTransports = 3925;
    case NoCommonMechanism = 3926;
    case InvalidLimit = 3927;
    case InvalidCredentials = 3928;
    case InvalidCaFile = 3929;
    case MalformedReply = 3930;
    case ReplyTooLong = 3931;
    case InconsistentReply = 3932;
    case UnexpectedReply = 3933;
    case ConnectFailed = 3940;
    case TlsFailed = 3941;
    case StartTlsUnavailable = 3942;
    case GreetingRefused = 3943;
    case ConnectionLost = 3944;
    case AuthenticationRejected = 3950;
    case TimedOut = 3955;
    case Deferred = 3960;
    case Rejected = 3965;
    case Uncertain = 3970;
    case AllTransportsFailed = 3975;

    #[Override]
    public static function prefix(): string
    {
        return 'MAIL';
    }

    #[Override]
    public static function block(): CodeBlock
    {
        return new CodeBlock(3900, 3999);
    }
}
