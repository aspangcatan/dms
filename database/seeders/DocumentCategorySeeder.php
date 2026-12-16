<?php

namespace Database\Seeders;

use App\Models\DocumentCategory;
use Illuminate\Database\Seeder;

/** Starter list. Safe to re-run: existing categories are left as they are. */
class DocumentCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Medical Certificate', 'Discharge Summary', 'Laboratory Results',
            'Imaging Results', 'Clinical Abstract', 'Other Medical Documents',
        ] as $name) {
            DocumentCategory::firstOrCreate(['name' => $name], ['access_days' => 7]);
        }
    }
}
