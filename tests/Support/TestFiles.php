<?php

namespace Tests\Support;

/** Small real files: Laravel's fakes report the type their name suggests, which would hide a type check that does nothing. */
final class TestFiles
{
    public const PDF = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    public static function pdf(string $name = 'scan.pdf'): RealTypeFile
    {
        return self::make($name, self::PDF);
    }

    public static function png(string $name = 'scan.png'): RealTypeFile
    {
        return self::make($name, base64_decode(self::PNG));
    }

    public static function make(string $name, string $content): RealTypeFile
    {
        $handle = tmpfile();
        fwrite($handle, $content);

        return new RealTypeFile($name, $handle);
    }
}
