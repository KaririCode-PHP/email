<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Support;

use KaririCode\Email\Address;
use KaririCode\Email\Attachment;
use KaririCode\Email\Core\Mime\MimeWriter;
use KaririCode\Email\Email;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/** Messages and a writer whose output never changes between runs. */
final class Messages
{
    public static function writer(int $seed = 42, int $maxBytes = MimeWriter::DEFAULT_MAX_BYTES): MimeWriter
    {
        return new MimeWriter($maxBytes, new FixedClock(), new Randomizer(new Xoshiro256StarStar($seed)));
    }

    public static function simple(): Email
    {
        return new Email(new Address('noreply@example.org', 'Example'), 'Your order 42')
            ->withTo(new Address('ana@example.net', 'Ana Souza'))
            ->withText("Hello, Ana.\nYour order has shipped.");
    }

    /** Every part the writer knows: names to encode, both bodies, an inline image and a file. */
    public static function everything(): Email
    {
        return new Email(new Address('noreply@example.org', 'Loja Exemplo'), 'Pedido nº 42 confirmado — obrigado pela compra, volte sempre!')
            ->withTo(new Address('ana@example.net', 'Ana Souza'), new Address('bia@example.net', 'Souza, Bia "B"'))
            ->withCc(new Address('caio@example.net'))
            ->withBcc(new Address('auditoria@example.org'))
            ->withReplyTo(new Address('suporte@example.org', 'Suporte'))
            ->withText("Olá, Ana.\n.Seu pedido foi enviado.\rFrom here on\r\nfim ")
            ->withHtml('<p>Olá, Ana.</p><img src="cid:logo@example.org">')
            ->withAttachment(
                Attachment::inline("\x89PNG\r\n", 'logo@example.org', 'image/png'),
                Attachment::file(str_repeat('A', 100), 'nota fiscal nº 42.pdf', 'application/pdf'),
            )
            ->withHeader('X-Campaign', 'inverno')
            ->withHeader('X-Note', 'Ação');
    }

    /** Recipients in Bcc only, and an HTML body alone. */
    public static function bccOnly(): Email
    {
        return new Email(new Address('a@example.org'))
            ->withBcc(new Address('b@example.org'))
            ->withHtml('<b>x</b>');
    }
}
