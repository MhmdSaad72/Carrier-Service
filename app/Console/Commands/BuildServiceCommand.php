<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Carrier;
use App\Models\CarrierService;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;
use Hypervel\Console\Command;
use Hypervel\Support\Facades\Config;
use Hypervel\Support\Facades\Log;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

class BuildServiceCommand extends Command
{
    protected ?string $signature = 'build:services {--carrier=} {--service=} {--initiator=}';

    protected string $description = 'Description of your custom command';
    protected $carrier;
    protected $initiator;
    protected $serviceIdentifier;
    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        set_time_limit(0);
        try {
            $this->serviceIdentifier = CarrierService::resolveInstance($this->option('service') ??  null);
            if (!isset($this->serviceIdentifier)) {
                $this->carrier = Carrier::resolveInstance($this->option('carrier') ??  null);
            }
            $this->initiator = $this->option('initiator') ?? null;
            if (isset($this->initiator) && class_exists($this->initiator)) {
                $classes = [$this->initiator];
            } else {
                $interfaceName = InitiatorInterface::class;
                $directory = base_path('app/Initiators');

                $classes = $this->getClassesImplementingInterface($directory, $interfaceName);

                if (isset($this->serviceIdentifier) || isset($this->carrier)) {
                    $classes = $this->getClassesRelatedToCommandArguments($classes, $this->carrier, $this->serviceIdentifier);
                }
            }
            $this->applyServiceBuilderOnClasses($classes);
            $this->info("Your services built successfully for carrier");
        } catch (\Throwable $th) {
            $this->error('Error while building services, Check your log for more details.');
            Log::info('Error while building services', ['exception' => $th]);
        }
    }

    private function getClassesImplementingInterface($directory, $interfaceName)
    {
        if (!is_dir($directory)) {
            throw new \Exception("Directory $directory does not exist.");
        }
        array_map(function ($file) {
            include_once $file;
        }, $this->getPhpFiles($directory));

        return array_filter(get_declared_classes(), function ($class) use ($directory, $interfaceName) {
            $reflection = new ReflectionClass($class);

            $classFile = $reflection->getFileName();
            if ($classFile === false) return false;

            $realClassFile = realpath($classFile);
            if ($realClassFile === false) return false;

            return str_starts_with($realClassFile, $directory) && $reflection->implementsInterface($interfaceName);
        });
    }

    private function getPhpFiles($directory)
    {
        $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));

        return array_map(
            function ($file) {
                return $file->getPathname();
            },

            array_filter(iterator_to_array($rii), function ($file) {
                return !$file->isDir() && $file->getExtension() === 'php';
            })
        );
    }

    private function applyServiceBuilderOnClasses($classes): void
    {
        $country = Config::get('core_settings.bolesa.served_country');

        # ReArrange Classes
        $arrange = array_flip(Carrier::orderBy('id')->pluck('carrier')->toArray());
        $built = [];
        foreach ($arrange as $key => $value) {
            $arrange[$key] = array_values(array_filter($classes, fn($class) => $class::CARRIER_NAME == $key));
            if (count($arrange[$key]) == 0) {
                unset($arrange[$key]);
            } else {
                array_map(fn($class) => ($class::INIT && $country == $class::RUN_ON_COUNTRY) ? (new $class())->buildNewService() : null, $arrange[$key]);
                $built = array_merge($built, $arrange[$key]);
            }
        }
        $newCarriersServices = array_filter($classes, fn($class) => !in_array($class, $built));
        array_map(fn($class) => ($class::INIT && $country == $class::RUN_ON_COUNTRY) ? (new $class())->buildNewService() : null, $newCarriersServices);
    }

    private function getClassesRelatedToCommandArguments($classes, $carrier = null, $serviceIdentifier = null): array
    {

        if (isset($serviceIdentifier)) {
            $classes = array_map(function ($class) use ($serviceIdentifier) {
                if ($class::SERVICE_SLUG == $serviceIdentifier) {
                    return $class;
                }
            }, $classes);
        }
        if (isset($carrier)) {
            $classes = array_map(function ($class) use ($carrier) {
                if (isset($carrier) && $class::CARRIER_NAME == $carrier->carrier) {
                    return $class;
                }
            }, $classes);
        }
        if (isset($initiator)) {
            $classes = array_map(function ($class) use ($carrier) {
                if (isset($carrier) && $class::CARRIER_NAME == $carrier->carrier) {
                    return $class;
                }
            }, $classes);
        }

        return array_filter($classes);
    }
}
