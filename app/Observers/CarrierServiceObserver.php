<?php

declare(strict_types=1);

namespace App\Observers;

use App\Jobs\RunSeederJob;
use App\Models\CarrierService;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;
use Hypervel\Support\Facades\Artisan;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Str;

class CarrierServiceObserver
{
    /**
     * Handle the CarrierService "created" event.
     */
    public function created(CarrierService $model): void
    {
        $initClass = $model->initiator_class;
        /* @var ?InitiatorInterface $initiator */
        $initiator = !empty($initClass) ? new $initClass() : null;
        $model->update([
            'service_ids_for_cities_rel' => [$model->id],
        ]);
        // $model->fill(['service_ids_for_cities_rel' => [$model->id]]);
        // $model->save();
        if ($model->is_default === true) {
            $model->carrier()->update(['def_service_id' => $model->id]);
        }

        if (!empty($initiator) && method_exists($initiator, 'seedServiceDependencies')) {
            $deps = $initiator->seedServiceDependencies();
            $this->resolveServiceDependencies($model, $initiator, $deps);
        }
    }

    /**
     * Handle the CarrierService "updated" event.
     */
    public function updated(CarrierService $model): void {}

    private function resolveServiceDependencies(CarrierService $model, ?InitiatorInterface $initiator, $deps)
    {
        array_map(function ($dep) use ($model, $initiator) {
            try {
                $depFunc = '';
                if (!empty($dep['seeder_path'])) {
                    $depFunc = $dep['seeder_path'];
                    $this->handleSeeder($model, $depFunc, !empty($dep['queue']) && $dep['queue'] === true);
                }

                if (!empty($dep['call_initiator_method'])) {
                    $depFunc = $dep['call_initiator_method'];
                    $initiator->{$dep['call_initiator_method']}($model);
                }

                Log::info("Seeded service dependency: {$depFunc} successfully");
            } catch (\Throwable $th) {
                $depFunc = $dep['seeder_path'] ?? ($dep['call_initiator_method'] ?? '');
                Log::error("Failed to seed service {$model->slug} dependency: {$depFunc}  with error: " . $th->getMessage());
            }
        }, $deps);
    }

    private function handleSeeder(CarrierService $model, string $seederPath, bool $queue): void
    {
        if ($queue) {
            if (!Str::contains($model->slug, ['spl_dom_dry'])) {
                $delay = $model->slug !== 'smsa_dom_dry_r2r' ? 20 : 21;
                dispatch(new RunSeederJob($seederPath))->delay(now()->addMinutes($delay));
            } else {
                dispatch(new RunSeederJob($seederPath));
            }
        } else {
            Artisan::call('db:seed', ['--path' => $seederPath, '--force' => true]);
        }
    }
}
