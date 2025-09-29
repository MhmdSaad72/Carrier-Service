<?php

declare(strict_types=1);

namespace App\Enums;

use App\Handlers\PdfContentHandler;

enum PdfSourceType
{
    case Download;
    case Response;
    case Base64;
    case Binary;

    public static function fromResponse(): PdfContentHandler
    {
        return new PdfContentHandler(self::Response);
    }

    public static function fromBase64(): PdfContentHandler
    {
        return new PdfContentHandler(self::Base64);
    }

    public static function fromDownload(): PdfContentHandler
    {
        return new PdfContentHandler(self::Download);
    }

    public static function fromBinary(): PdfContentHandler
    {
        return new PdfContentHandler(self::Binary);
    }
}
