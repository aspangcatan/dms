<?php

namespace Tests\Support;

use Illuminate\Http\Testing\File;

/** A test upload whose MIME type is detected from its content, as in production. */
final class RealTypeFile extends File
{
    public function getMimeType(): string
    {
        return (new \finfo(FILEINFO_MIME_TYPE))->file($this->tempFilePath());
    }
}
