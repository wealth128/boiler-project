<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Backups zip the picture files: never the real storage/app/private in a test.
        config(['census.backup.files_path' => storage_path('framework/testing/no-pictures')]);

        // HTTPS certificates (Step 7h): never the real storage/app/https or for-office-pcs in a test.
        config([
            'census.https.folder' => storage_path('framework/testing/no-https'),
            'census.https.office_folder' => storage_path('framework/testing/no-office-folder'),
        ]);
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
