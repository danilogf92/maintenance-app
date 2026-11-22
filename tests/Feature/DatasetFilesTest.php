<?php

namespace Tests\Feature;

use App\Modules\DataManagement\Operations\{DatasetFiles, OperationException};
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatasetFilesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_seed_includes_nested_documents_and_public_assets(): void
    {
        Storage::disk('local')->put('documents/nested/report.txt', 'private attachment');
        Storage::disk('local')->put('root.txt', 'root attachment');
        Storage::disk('public')->put('brands/logo.txt', 'public attachment');
        $inventory = new DatasetFiles;
        $this->assertEqualsCanonicalizing(['root.txt', 'documents/nested/report.txt'], iterator_to_array($inventory->files('local'), false));
        $this->assertSame(['brands/logo.txt'], iterator_to_array($inventory->files('public'), false));
    }

    public function test_working_directories_are_pruned_before_descending(): void
    {
        $disk = Storage::disk('local');
        $disk->put('documents/keep.txt', 'include');
        foreach (['data-management', 'livewire-tmp', 'report-previews'] as $name) {
            $disk->put($name.'/nested/private.txt', 'exclude');
            $link = $disk->path($name.'/broken-link');
            if (function_exists('symlink')) { symlink($disk->path('missing-target'), $link); }
        }
        $this->assertSame(['documents/keep.txt'], iterator_to_array((new DatasetFiles)->files('local'), false));
    }

    public function test_public_working_directory_names_are_not_excluded(): void
    {
        Storage::disk('public')->put('data-management/asset.txt', 'include public data');
        $this->assertSame(['data-management/asset.txt'], iterator_to_array((new DatasetFiles)->files('public'), false));
    }

    public function test_links_in_data_fail_with_disk_and_relative_path(): void
    {
        if (!function_exists('symlink')) { $this->markTestSkipped('Symlink not supported.'); }
        $disk = Storage::disk('local');
        $disk->put('documents/source.txt', 'data');
        if (!symlink($disk->path('documents/source.txt'), $disk->path('documents/link.txt'))) {
            $this->markTestSkipped('Symlink permission required.');
        }
        try {
            iterator_to_array((new DatasetFiles)->files('local'), false);
            $this->fail('Links must not be followed.');
        } catch (OperationException $exception) {
            $this->assertSame('storage_link_not_allowed', $exception->reason);
            $this->assertSame('files', $exception->entity);
            $this->assertStringContainsString('Disco local', $exception->getMessage());
            $this->assertStringContainsString('documents/link.txt', $exception->getMessage());
        }
    }

    public function test_an_unused_missing_public_directory_has_no_attachments(): void
    {
        $root = Storage::disk('public')->path('');
        rmdir($root);
        $this->assertSame([], iterator_to_array((new DatasetFiles)->files('public'), false));
    }

    public function test_unreadable_data_directory_is_not_silently_skipped(): void
    {
        $disk = Storage::disk('local');
        $disk->put('documents/locked/private.txt', 'data');
        $directory = $disk->path('documents/locked');
        chmod($directory, 0000);
        try {
            if (is_readable($directory)) { $this->markTestSkipped('Run as an unprivileged user to test permissions.'); }
            $this->expectException(OperationException::class);
            $this->expectExceptionMessage('documents/locked');
            iterator_to_array((new DatasetFiles)->files('local'), false);
        } finally {
            chmod($directory, 0755);
        }
    }
}
