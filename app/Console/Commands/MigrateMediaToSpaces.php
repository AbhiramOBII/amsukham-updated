<?php

namespace App\Console\Commands;

use App\Models\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrateMediaToSpaces extends Command
{
    protected $signature = 'spaces:migrate
                            {--delete-local : Delete local file after successful upload}
                            {--dry-run      : Show what would be migrated without doing anything}
                            {--files-only   : Scan storage folder directly, skip DB updates}';

    protected $description = 'Migrate locally stored media files to DigitalOcean Spaces';

    public function handle(): int
    {
        $dryRun    = $this->option('dry-run');
        $deleteLocal = $this->option('delete-local');
        $filesOnly = $this->option('files-only');

        $local  = Storage::disk('public');
        $spaces = Storage::disk('spaces');

        if ($filesOnly) {
            return $this->migrateFromFilesystem($local, $spaces, $dryRun, $deleteLocal);
        }

        return $this->migrateFromDatabase($local, $spaces, $dryRun, $deleteLocal);
    }

    private function migrateFromDatabase($local, $spaces, bool $dryRun, bool $deleteLocal): int
    {
        $media = Media::where('disk', 'public')->get();

        if ($media->isEmpty()) {
            $this->info('No local media records found – nothing to migrate.');
            return self::SUCCESS;
        }

        $this->info("Found {$media->count()} file(s) on local disk (from DB).");
        if ($dryRun)      $this->warn('DRY RUN – no changes will be made.');
        if ($deleteLocal) $this->warn('Local files will be deleted after upload.');
        $this->newLine();

        $bar = $this->output->createProgressBar($media->count());
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% – %message%');
        $bar->start();

        $migrated = $skipped = $failed = 0;

        foreach ($media as $item) {
            $bar->setMessage($item->file_name);

            if (!$local->exists($item->path)) {
                $skipped++;
                $bar->advance();
                continue;
            }

            if ($dryRun) {
                $migrated++;
                $bar->advance();
                continue;
            }

            try {
                $stream = $local->readStream($item->path);
                $spaces->writeStream($item->path, $stream, ['visibility' => 'public']);
                $item->update(['disk' => 'spaces']);
                if ($deleteLocal) $local->delete($item->path);
                $migrated++;
            } catch (\Throwable $e) {
                $this->newLine();
                $this->error("  FAILED: {$item->file_name} – {$e->getMessage()}");
                $failed++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->printSummary($migrated, $skipped, $failed, $dryRun);

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function migrateFromFilesystem($local, $spaces, bool $dryRun, bool $deleteLocal): int
    {
        $files = $local->allFiles();

        if (empty($files)) {
            $this->info('No files found in local storage.');
            return self::SUCCESS;
        }

        $this->info('Found ' . count($files) . ' file(s) in storage/app/public (filesystem scan).');
        if ($dryRun)      $this->warn('DRY RUN – no changes will be made.');
        if ($deleteLocal) $this->warn('Local files will be deleted after upload.');
        $this->newLine();

        $bar = $this->output->createProgressBar(count($files));
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% – %message%');
        $bar->start();

        $migrated = $skipped = $failed = 0;

        foreach ($files as $path) {
            $bar->setMessage(basename($path));

            if ($spaces->exists($path)) {
                $skipped++;
                $bar->advance();
                continue;
            }

            if ($dryRun) {
                $migrated++;
                $bar->advance();
                continue;
            }

            try {
                $stream = $local->readStream($path);
                $spaces->writeStream($path, $stream, ['visibility' => 'public']);

                // Update DB if media table exists and record matches
                try {
                    Media::where('path', $path)->where('disk', 'public')->update(['disk' => 'spaces']);
                } catch (\Throwable) {
                    // DB not migrated yet – skip silently
                }

                if ($deleteLocal) $local->delete($path);
                $migrated++;
            } catch (\Throwable $e) {
                $this->newLine();
                $this->error("  FAILED: {$path} – {$e->getMessage()}");
                $failed++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->printSummary($migrated, $skipped, $failed, $dryRun);

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function printSummary(int $migrated, int $skipped, int $failed, bool $dryRun): void
    {
        $this->table(
            ['Status', 'Count'],
            [
                ['✓ Migrated',             $migrated],
                ['⚠ Skipped (already exists)', $skipped],
                ['✗ Failed',               $failed],
            ]
        );

        if ($dryRun) {
            $this->warn('Dry run complete – run without --dry-run to apply.');
        } else {
            $this->info('Migration complete.');
        }
    }
}
