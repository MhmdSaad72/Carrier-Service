<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Hyperf\Support\Filesystem\Filesystem;
use Hypervel\Console\Command;

class StorageLinkCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected ?string $signature = 'storage:link';

    /**
     * The console command description.
     */
    protected string $description = 'Create a symbolic link from "public/storage" to "storage/app/public"';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $filesystem = new Filesystem();

        $target = storage_path('app/public');
        $link = public_path('storage');

        if (file_exists($link)) {
            return $this->error('The "public/storage" directory already exists.');
        }

        // Create the directory structure if it doesn't exist
        if (!$filesystem->exists($target)) {
            $filesystem->makeDirectory($target, 0755, true);
        }

        // Create the symbolic link
        $filesystem->link($target, $link);

        $this->info('The [public/storage] directory has been linked.');
    }
}
