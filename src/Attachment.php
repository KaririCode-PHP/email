<?php

declare(strict_types=1);

namespace KaririCode\Email;

use KaririCode\Email\Exception\InvalidContentIdException;
use KaririCode\Email\Exception\InvalidContentTypeException;
use KaririCode\Email\Exception\InvalidFilenameException;
use KaririCode\Email\Exception\InvalidMessageException;

/**
 * A file sent with a message: its bytes, its filename and its content type,
 * either as an attachment the reader saves or inline, as a part an HTML
 * body shows through cid:. An attachment is built from bytes the caller
 * already holds, never from a path, so the package opens no file on behalf
 * of a message (path traversal, CWE-22, has no way in; ADR-005).
 *
 * Preconditions: the filename is 1 to 255 bytes of UTF-8 without control
 * characters, slashes or backslashes, and not "." or ".."; the content type
 * reads type/subtype (RFC 6838) without parameters; an inline part's content
 * id reads id-left@id-right (RFC 2392) and the HTML refers to it as
 * cid:<content id>. The size counts towards the limit of the writer.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Attachment;
 *
 * $report = Attachment::file('%PDF-1.7 ...', 'report-2026-12.pdf', 'application/pdf');
 * $logo = Attachment::inline("\x89PNG...", 'logo@example.org', 'image/png');
 * // the HTML body shows the logo with <img src="cid:logo@example.org">
 *
 * assert(!$report->isInline());
 * assert($logo->isInline());
 * ```
 *
 * References: RFC 2183 (Content-Disposition); RFC 2392 (cid:); RFC 2231
 * (non-ASCII filenames); RFC 6838 §4.2; CWE-22; ADR-001; ADR-005.
 *
 * @see https://www.rfc-editor.org/rfc/rfc2183
 *
 * @api
 */
final readonly class Attachment
{
    private const string CONTENT_TYPE = '~\A[A-Za-z0-9][A-Za-z0-9!#$&^_.+-]{0,126}/[A-Za-z0-9][A-Za-z0-9!#$&^_.+-]{0,126}\z~';

    private const string DOT_ATOM = "[A-Za-z0-9!#$%&'*+/=?^_`{|}~-]+(?:\\.[A-Za-z0-9!#$%&'*+/=?^_`{|}~-]+)*";

    private const int MAX_FILENAME = 255;

    /**
     * @param ?string $contentId the id an HTML body refers to with cid:, for an inline part; null for an attachment
     */
    private function __construct(
        public string $content,
        public ?string $filename,
        public string $contentType,
        public ?string $contentId,
    ) {}

    /**
     * A file the reader sees in the list of attachments.
     *
     * @throws InvalidMessageException when the filename or the content type breaks the rules above
     */
    public static function file(string $content, string $filename, string $contentType = 'application/octet-stream'): self
    {
        self::checkFilename($filename);
        self::checkContentType($contentType);

        return new self(content: $content, filename: $filename, contentType: strtolower($contentType), contentId: null);
    }

    /**
     * A part an HTML body shows in place, such as a logo, referred to as cid:<content id>.
     *
     * @throws InvalidMessageException when the content id, the content type or the filename breaks the rules above
     */
    public static function inline(string $content, string $contentId, string $contentType, ?string $filename = null): self
    {
        if (preg_match(';\A' . self::DOT_ATOM . '@' . self::DOT_ATOM . '\z;', $contentId) !== 1 || strlen($contentId) > 250) {
            throw InvalidContentIdException::malformed();
        }

        if ($filename !== null) {
            self::checkFilename($filename);
        }

        self::checkContentType($contentType);

        return new self(content: $content, filename: $filename, contentType: strtolower($contentType), contentId: $contentId);
    }

    /** Whether the part shows in place in the HTML body rather than in the list of attachments. */
    public function isInline(): bool
    {
        return $this->contentId !== null;
    }

    private static function checkFilename(string $filename): void
    {
        if (
            $filename === ''
            || strlen($filename) > self::MAX_FILENAME
            || $filename === '.'
            || $filename === '..'
            || strpbrk($filename, '/\\') !== false
            || !Text::isLine($filename)
        ) {
            throw InvalidFilenameException::malformed();
        }
    }

    private static function checkContentType(string $contentType): void
    {
        if (preg_match(self::CONTENT_TYPE, $contentType) !== 1) {
            throw InvalidContentTypeException::malformed();
        }
    }
}
