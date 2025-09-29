<?php

declare(strict_types=1);

namespace App\Jobs;

use Hypervel\Queue\Contracts\ShouldQueue;
use Hypervel\Queue\Queueable;
use Hypervel\Support\Facades\Artisan;
use Hypervel\Support\Facades\Log;

class RunSeederJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(protected string $seederClass) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Artisan::call('db:seed', ['--path' => $this->seederClass, '--force' => true]);
        Log::info('Seeder executed', ['path' => $this->seederClass]);
    }
}
