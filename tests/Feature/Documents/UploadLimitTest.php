<?php

namespace Tests\Feature\Documents;

use App\Models\RequestDocument;
use Tests\Support\TestFiles;

class UploadLimitTest extends DocumentTestCase
{
    public function test_a_document_can_be_20_mb_and_no_larger(): void
    {
        $this->upload(TestFiles::pdf()->size(20 * 1024 + 1))->assertSessionHasErrors(['file' => 'The file can be up to 20 MB.']);
        $this->assertSame(0, RequestDocument::count());

        $this->upload(TestFiles::pdf()->size(20 * 1024))->assertSessionHasNoErrors();
        $this->assertSame(1, RequestDocument::count());
    }
}
