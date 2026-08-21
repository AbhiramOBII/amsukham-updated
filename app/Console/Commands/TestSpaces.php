<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class TestSpaces extends Command
{
    protected $signature = 'spaces:test';
    protected $description = 'Test DigitalOcean Spaces connection';

    public function handle(): int
    {
        $disk = Storage::disk('spaces');
        $file = 'amsukham-spaces-test.txt';
        $content = 'Connection test – ' . now()->toDateTimeString();

        $this->info('Testing DigitalOcean Spaces connection...');
        $this->newLine();

        // 1. Upload
        $this->line('① Uploading test file...');
        if (!$disk->put($file, $content)) {
            $this->error('   FAILED – could not upload.');
            return self::FAILURE;
        }
        $this->line('   ✓ Uploaded');

        // 2. Read back
        $this->line('② Reading file back...');
        $read = $disk->get($file);
        if ($read !== $content) {
            $this->error('   FAILED – content mismatch.');
            $disk->delete($file);
            return self::FAILURE;
        }
        $this->line('   ✓ Content matches');

        // 3. Public URL
        $this->line('③ Public URL:');
        $this->line('   ' . $disk->url($file));

        // 4. Delete
        $this->line('④ Deleting test file...');
        $disk->delete($file);
        $this->line('   ✓ Deleted');

        $this->newLine();
        $this->info('All checks passed – DO Spaces is working correctly.');

        return self::SUCCESS;
    }
}
