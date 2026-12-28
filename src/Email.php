<?php

declare(strict_types=1);

namespace KaririCode\Email;

use KaririCode\Email\Exception\DuplicateContentIdException;
use KaririCode\Email\Exception\InvalidBodyException;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Exception\InvalidSubjectException;

/**
 * A message to send: the sender, the recipients, the subject, a text body,
 * an HTML body or both, attachments and the application's own headers. It
 * is immutable and checked as it is built, so a message that reaches a
 * transport is well formed; each with*() method returns a new message.
 *
 * Bcc recipients travel only in the SMTP envelope: the writer never puts
 * them in a header, so no recipient learns who else got a blind copy.
 * The envelope sender, where bounces go, is From unless set apart.
 *
 * Preconditions: the subject is UTF-8 on one line; each body is valid
 * UTF-8; inline attachments have distinct content ids. A message needs at
 * least one recipient and one body to be written; that is checked when it
 * is written, since a message is usually built in steps.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Email;
 *
 * $email = new Email(new Address('noreply@example.org', 'Example'), 'Your order 42')
 *     ->withTo(new Address('ana@example.net', 'Ana Souza'))
 *     ->withBcc(new Address('archive@example.org'))
 *     ->withText("Hello, Ana.\nYour order has shipped.")
 *     ->withHtml('<p>Hello, Ana.</p><p>Your order has shipped.</p>');
 *
 * assert(count($email->recipients()) === 2);
 * assert($email->sender()->address === 'noreply@example.org');
 * ```
 *
 * References: RFC 5322 §3.6; RFC 5321 §3.3 (the envelope); RFC 2046 §5.1
 * (multipart); ADR-001.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5322#section-3.6
 *
 * @api
 */
final readonly class Email
{
    /**
     * @param list<Address>    $to
     * @param list<Address>    $cc
     * @param list<Address>    $bcc            recipients that no header names
     * @param list<Address>    $replyTo
     * @param list<Attachment> $attachments
     * @param list<Header>     $headers        the application's own fields, in order
     * @param ?Address         $envelopeSender where bounces go; From when null
     *
     * @throws InvalidMessageException when the subject, a body or the content ids break the rules above
     */
    public function __construct(
        public Address $from,
        public string $subject = '',
        public array $to = [],
        public array $cc = [],
        public array $bcc = [],
        public array $replyTo = [],
        public ?string $text = null,
        public ?string $html = null,
        public array $attachments = [],
        public array $headers = [],
        public ?Address $envelopeSender = null,
    ) {
        if (!Text::isLine($subject)) {
            throw InvalidSubjectException::malformed();
        }

        if ($text !== null && !Text::isUtf8($text)) {
            throw InvalidBodyException::textNotUtf8();
        }

        if ($html !== null && !Text::isUtf8($html)) {
            throw InvalidBodyException::htmlNotUtf8();
        }

        self::checkContentIds($attachments);
    }

    /** @throws InvalidMessageException when the subject breaks the rules above */
    public function withSubject(string $subject): self
    {
        return new self(from: $this->from, subject: $subject, to: $this->to, cc: $this->cc, bcc: $this->bcc, replyTo: $this->replyTo, text: $this->text, html: $this->html, attachments: $this->attachments, headers: $this->headers, envelopeSender: $this->envelopeSender);
    }

    /** Adds To recipients after those already there. */
    public function withTo(Address ...$addresses): self
    {
        return new self(from: $this->from, subject: $this->subject, to: [...$this->to, ...array_values($addresses)], cc: $this->cc, bcc: $this->bcc, replyTo: $this->replyTo, text: $this->text, html: $this->html, attachments: $this->attachments, headers: $this->headers, envelopeSender: $this->envelopeSender);
    }

    /** Adds Cc recipients after those already there. */
    public function withCc(Address ...$addresses): self
    {
        return new self(from: $this->from, subject: $this->subject, to: $this->to, cc: [...$this->cc, ...array_values($addresses)], bcc: $this->bcc, replyTo: $this->replyTo, text: $this->text, html: $this->html, attachments: $this->attachments, headers: $this->headers, envelopeSender: $this->envelopeSender);
    }

    /** Adds Bcc recipients, which only the envelope carries. */
    public function withBcc(Address ...$addresses): self
    {
        return new self(from: $this->from, subject: $this->subject, to: $this->to, cc: $this->cc, bcc: [...$this->bcc, ...array_values($addresses)], replyTo: $this->replyTo, text: $this->text, html: $this->html, attachments: $this->attachments, headers: $this->headers, envelopeSender: $this->envelopeSender);
    }

    /** Adds Reply-To addresses after those already there. */
    public function withReplyTo(Address ...$addresses): self
    {
        return new self(from: $this->from, subject: $this->subject, to: $this->to, cc: $this->cc, bcc: $this->bcc, replyTo: [...$this->replyTo, ...array_values($addresses)], text: $this->text, html: $this->html, attachments: $this->attachments, headers: $this->headers, envelopeSender: $this->envelopeSender);
    }

    /** @throws InvalidMessageException when the text is not valid UTF-8 */
    public function withText(string $text): self
    {
        return new self(from: $this->from, subject: $this->subject, to: $this->to, cc: $this->cc, bcc: $this->bcc, replyTo: $this->replyTo, text: $text, html: $this->html, attachments: $this->attachments, headers: $this->headers, envelopeSender: $this->envelopeSender);
    }

    /** @throws InvalidMessageException when the HTML is not valid UTF-8 */
    public function withHtml(string $html): self
    {
        return new self(from: $this->from, subject: $this->subject, to: $this->to, cc: $this->cc, bcc: $this->bcc, replyTo: $this->replyTo, text: $this->text, html: $html, attachments: $this->attachments, headers: $this->headers, envelopeSender: $this->envelopeSender);
    }

    /** @throws InvalidMessageException when an inline part repeats a content id */
    public function withAttachment(Attachment ...$attachments): self
    {
        return new self(from: $this->from, subject: $this->subject, to: $this->to, cc: $this->cc, bcc: $this->bcc, replyTo: $this->replyTo, text: $this->text, html: $this->html, attachments: [...$this->attachments, ...array_values($attachments)], headers: $this->headers, envelopeSender: $this->envelopeSender);
    }

    /** @throws InvalidMessageException when the name or the value breaks the rules of Header */
    public function withHeader(string $name, string $value): self
    {
        return new self(from: $this->from, subject: $this->subject, to: $this->to, cc: $this->cc, bcc: $this->bcc, replyTo: $this->replyTo, text: $this->text, html: $this->html, attachments: $this->attachments, headers: [...$this->headers, new Header($name, $value)], envelopeSender: $this->envelopeSender);
    }

    /** Sets where bounces go, apart from From (the MAIL FROM of the envelope). */
    public function withEnvelopeSender(Address $sender): self
    {
        return new self(from: $this->from, subject: $this->subject, to: $this->to, cc: $this->cc, bcc: $this->bcc, replyTo: $this->replyTo, text: $this->text, html: $this->html, attachments: $this->attachments, headers: $this->headers, envelopeSender: $sender);
    }

    /** The envelope sender: where the server sends bounces. */
    public function sender(): Address
    {
        return $this->envelopeSender ?? $this->from;
    }

    /**
     * The envelope recipients: To, Cc and Bcc in that order, each mailbox once.
     *
     * @return list<Address>
     */
    public function recipients(): array
    {
        $recipients = [];

        foreach ([...$this->to, ...$this->cc, ...$this->bcc] as $address) {
            $recipients[$address->key()] ??= $address;
        }

        return array_values($recipients);
    }

    /**
     * @param list<Attachment> $attachments
     *
     * @throws InvalidMessageException when two inline parts share a content id
     */
    private static function checkContentIds(array $attachments): void
    {
        $seen = [];

        foreach ($attachments as $attachment) {
            $contentId = $attachment->contentId;

            if ($contentId === null) {
                continue;
            }

            if (isset($seen[$contentId])) {
                throw DuplicateContentIdException::shared($contentId);
            }

            $seen[$contentId] = $attachment;
        }
    }
}
