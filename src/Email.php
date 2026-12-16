<?php

declare(strict_types=1);

namespace KaririCode\Email;

use KaririCode\Email\Exception\InvalidMessageException;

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
 *     $email = new Email(new Address('noreply@example.org', 'Example'), 'Your order 42')
 *         ->withTo(new Address('ana@example.net', 'Ana Souza'))
 *         ->withText("Hello, Ana.\nYour order has shipped.")
 *         ->withHtml('<p>Hello, Ana.</p><p>Your order has shipped.</p>');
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
            throw InvalidMessageException::invalidSubject();
        }

        if ($text !== null && !Text::isUtf8($text)) {
            throw InvalidMessageException::invalidBody('text');
        }

        if ($html !== null && !Text::isUtf8($html)) {
            throw InvalidMessageException::invalidBody('HTML');
        }

        self::checkContentIds($attachments);
    }

    /** @throws InvalidMessageException when the subject breaks the rules above */
    public function withSubject(string $subject): self
    {
        return new self($this->from, $subject, $this->to, $this->cc, $this->bcc, $this->replyTo, $this->text, $this->html, $this->attachments, $this->headers, $this->envelopeSender);
    }

    /** Adds To recipients after those already there. */
    public function withTo(Address ...$addresses): self
    {
        return new self($this->from, $this->subject, [...$this->to, ...array_values($addresses)], $this->cc, $this->bcc, $this->replyTo, $this->text, $this->html, $this->attachments, $this->headers, $this->envelopeSender);
    }

    /** Adds Cc recipients after those already there. */
    public function withCc(Address ...$addresses): self
    {
        return new self($this->from, $this->subject, $this->to, [...$this->cc, ...array_values($addresses)], $this->bcc, $this->replyTo, $this->text, $this->html, $this->attachments, $this->headers, $this->envelopeSender);
    }

    /** Adds Bcc recipients, which only the envelope carries. */
    public function withBcc(Address ...$addresses): self
    {
        return new self($this->from, $this->subject, $this->to, $this->cc, [...$this->bcc, ...array_values($addresses)], $this->replyTo, $this->text, $this->html, $this->attachments, $this->headers, $this->envelopeSender);
    }

    /** Adds Reply-To addresses after those already there. */
    public function withReplyTo(Address ...$addresses): self
    {
        return new self($this->from, $this->subject, $this->to, $this->cc, $this->bcc, [...$this->replyTo, ...array_values($addresses)], $this->text, $this->html, $this->attachments, $this->headers, $this->envelopeSender);
    }

    /** @throws InvalidMessageException when the text is not valid UTF-8 */
    public function withText(string $text): self
    {
        return new self($this->from, $this->subject, $this->to, $this->cc, $this->bcc, $this->replyTo, $text, $this->html, $this->attachments, $this->headers, $this->envelopeSender);
    }

    /** @throws InvalidMessageException when the HTML is not valid UTF-8 */
    public function withHtml(string $html): self
    {
        return new self($this->from, $this->subject, $this->to, $this->cc, $this->bcc, $this->replyTo, $this->text, $html, $this->attachments, $this->headers, $this->envelopeSender);
    }

    /** @throws InvalidMessageException when an inline part repeats a content id */
    public function withAttachment(Attachment ...$attachments): self
    {
        return new self($this->from, $this->subject, $this->to, $this->cc, $this->bcc, $this->replyTo, $this->text, $this->html, [...$this->attachments, ...array_values($attachments)], $this->headers, $this->envelopeSender);
    }

    /** @throws InvalidMessageException when the name or the value breaks the rules of Header */
    public function withHeader(string $name, string $value): self
    {
        return new self($this->from, $this->subject, $this->to, $this->cc, $this->bcc, $this->replyTo, $this->text, $this->html, $this->attachments, [...$this->headers, new Header($name, $value)], $this->envelopeSender);
    }

    /** Sets where bounces go, apart from From (the MAIL FROM of the envelope). */
    public function withEnvelopeSender(Address $sender): self
    {
        return new self($this->from, $this->subject, $this->to, $this->cc, $this->bcc, $this->replyTo, $this->text, $this->html, $this->attachments, $this->headers, $sender);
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
        $seen = [];
        $recipients = [];

        foreach ([...$this->to, ...$this->cc, ...$this->bcc] as $address) {
            $key = $address->key();

            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $recipients[] = $address;
            }
        }

        return $recipients;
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
            if ($attachment->contentId === null) {
                continue;
            }

            if (isset($seen[$attachment->contentId])) {
                throw InvalidMessageException::duplicateContentId($attachment->contentId);
            }

            $seen[$attachment->contentId] = true;
        }
    }
}
