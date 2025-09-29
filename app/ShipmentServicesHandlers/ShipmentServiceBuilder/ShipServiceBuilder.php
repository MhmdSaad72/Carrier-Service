<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\ShipmentServiceBuilder;

use App\Models\CarrierService;
use App\ShipmentServicesHandlers\Objects\AvailabilityOptions;
use App\ShipmentServicesHandlers\Objects\DualLangObj;
use App\ShipmentServicesHandlers\Objects\ServiceBranchesData;
use App\ShipmentServicesHandlers\Objects\ServiceBranchesOpts;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\Objects\ServiceRequirementsSpecs;
use App\ShipmentServicesHandlers\Objects\ServiceWeightSpecs;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\Traits\HttpResponse;
use Hyperf\Validation\Rule;
use Hypervel\Support\Facades\File;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Facades\Validator;

class ShipServiceBuilder
{
    use HttpResponse;

    public const AV_DELIVERY_LOC = ['home', 'branch'];

    protected int $carrier_id;
    protected string $name;
    protected string $slug;
    protected string $label_en;
    protected string $label_ar;
    protected null|array|DualLangObj $description;
    protected string|File $logo;
    protected array $service_categories;
    protected ?string $handler_class;
    protected string $initiator_class;

    protected bool $is_default;
    protected bool $is_international;
    protected bool $is_active;
    protected float|null $base_cc_price;
    protected float|null $base_cod_price;
    protected bool $cod_available;
    protected string $coverage_type;
    protected bool $is_return_available;
    protected bool $is_return_service;
    protected $return_service_id;

    protected ?ServiceBranchesData $drop_off_branches;
    protected array $av_delivery_loc = ['home']; // IN AV_DELIVERY_LOC
    protected ?ServiceBranchesOpts $branches_opts;

    protected ?array $status_mapping_object;
    protected ?array $service_config;

    protected bool $is_showable;
    protected bool $is_shipping_service;

    protected ServiceWeightSpecs $weight;

    protected ServiceRequirementsSpecs $requirements;
    protected ?ServiceNotes $service_notes;
    protected ServicePickupOpts $pickup_from_customers;
    protected ServiceODAOpts $oda_config;
    protected AvailabilityOptions $availablity_options;

    public function __construct(array $args = [])
    {
        foreach ($args as $key => $value) {
            if (property_exists(self::class, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function setBuilderProperty(string $key, mixed $property)
    {
        $validationKey = array_filter(self::validationRules($this->slug), fn($k) => ($k === $key || str_contains($k, $key)), ARRAY_FILTER_USE_KEY);
        $validator = Validator::make($property, $validationKey);

        try {
            if (! $validator->passes()) {
                Log::error('Validation error while adding new shipping service', $validator->errors()->toArray());
                throw new \Exception("Validation error while adding new shipping service");
            }
            $this->$key = $property;
            return $this->sendSuccess([]);
        } catch (\Throwable $th) {
            return  $this->sendValidationError($validator->errors()->toArray());
        }
    }


    public function validateForInit(?array $args = null): array
    {
        $validator = Validator::make($args ?? $this->toArray(), self::validationRules($this->slug));

        if (! $validator->passes()) {
            //Log::error('Validation error while adding new shipping service', $validator->errors()->toArray());
            throw new \Exception("Validation error while adding new shipping service");
        }
        return $this->sendSuccess([]);
    }

    public function insertIntoDB(): array
    {
        $validate = $this->validateForInit();

        try {
            if (! $validate['success']) {
                //throw new \Exception("Validation error while adding new shipping service");
                return $validate;
            }
            # Check Any Preparation Provided Before Initiation
            $service = CarrierService::query()->withoutGlobalScopes()->updateOrCreate(['slug' => $this->slug], $this->toArray());

            $mappedObject = !empty($this->status_mapping_object) ? getMapObject($this->status_mapping_object) : null;
            if (!empty($mappedObject)) $service->mappingStatuses()->updateOrCreate(['mappable_id' => $service->id], $mappedObject);

            return $this->sendSuccess(['item' => $service]);
        } catch (\Throwable $th) {
            Log::error('Error in service creation', [$th->getMessage(), $th->getTraceAsString()]);
            return $this->sendError($th->getMessage());
        }
    }

    public function toArray(): array
    {
        return [
            'carrier_id' => $this->carrier_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'label_en' => $this->label_en,
            'label_ar' => $this->label_ar,
            'description' => $this->description,
            'logo' => $this->logo,
            'service_categories' => $this->service_categories,
            //'service_code' => $this->service_code,
            'handler_class' => $this->handler_class,
            'service_config' => $this->service_config,
            'initiator_class' => $this->initiator_class,
            'is_default' => $this->is_default,
            'is_international' => $this->is_international,
            'is_active' => $this->is_active,
            'is_showable' => $this->is_showable,
            'base_cc_price' => $this->base_cc_price,
            'base_cod_price' => $this->base_cod_price,
            'cod_available' => $this->cod_available,
            'service_notes' => $this->service_notes,
            'coverage_type' => $this->coverage_type,
            'is_return_available' => $this->is_return_available,
            'is_return_service' => $this->is_return_service,
            'is_shipping_service' => $this->is_shipping_service,
            'return_service_id' => $this->return_service_id,
            'pickup_from_customers' => $this->pickup_from_customers,
            'oda_config' => $this->oda_config,
            'drop_off_branches' => $this->drop_off_branches,
            'av_delivery_loc' => $this->av_delivery_loc,
            'branches_opts' => $this->branches_opts,
            'weight' => $this->weight,
            'requirements' => $this->requirements,
            'availablity_options' => $this->availablity_options,
        ];
    }


    public static function validationRules($slug = null): array
    {
        return [
            'carrier_id' => ['required', Rule::exists('carriers', 'id')],
            'name' => 'required|string|max:255',
            'label_en' => 'nullable|string|max:255',
            'label_ar' => 'nullable|string|max:255',
            'description' => ['nullable', function ($attribute, $value, $fail) {
                if (is_object($value) && (!isset($value->ar) || !isset($value->en))) {
                    $fail('The ' . $attribute . ' should be an array with keys `ar` and `en` translations.');
                }
                if (is_array($value) && (!isset($value['ar']) || !isset($value['en']))) {
                    $fail('The ' . $attribute . ' should be an array or object with keys `ar` and `en` translations.');
                }
            }],
            'logo' => 'nullable|string|max:255',
            'availablity_options' => ['required', function ($attribute, $value, $fail) {
                if (! ($value instanceof AvailabilityOptions)) {
                    $fail('The ' . $attribute . ' must be an instance of AvailabilityOptions.');
                }
            }],
            'service_categories' => 'required|array',
            'service_categories.*' => 'required|exists:service_categories,id',
            //'service_code' => 'nullable|string|max:100',
            'handler_class' => ['nullable', function ($attribute, $value, $fail) {
                if (!class_exists($value)) {
                    $fail('The ' . $attribute . ' class not exists.');
                }
            }],
            'initiator_class' => ['required', function ($attribute, $value, $fail) {
                if (!class_exists($value)) {
                    $fail('The ' . $attribute . ' class not exists.');
                }
            }],
            'is_default' => 'required|boolean',
            'is_international' => 'required|boolean',
            'is_active' => 'required|boolean',
            'is_showable' => 'required|boolean',
            'base_cc_price' => 'nullable|numeric',
            'base_cod_price' => 'nullable|numeric',
            'cod_available' => 'required|boolean',
            'coverage_type' => 'required|string|max:60|in:cities_based,servicable_areas_based,countries_based,countries_cities_based',
            'is_shipping_service' => 'required|boolean',
            'is_return_service' => 'required|boolean',
            'is_return_available' => 'required|boolean',
            'return_service_id' => 'nullable|integer',
            'C.*' => ['nullable', 'integer'],
            'pickup_from_customers' => ['required', function ($attribute, $value, $fail) {
                if (! ($value instanceof ServicePickupOpts)) {
                    $fail('The ' . $attribute . ' must be an instance of ServicePickupOpts.');
                }
            }],
            'oda_config' => ['required', function ($attribute, $value, $fail) {
                if (! ($value instanceof ServiceODAOpts)) {
                    $fail('The ' . $attribute . ' must be an instance of ServiceODAOpts.');
                }
            }],

            'av_delivery_loc' => ['required', 'array', 'min:1'],
            'av_delivery_loc.*' => [Rule::in(self::AV_DELIVERY_LOC)],
            'drop_off_branches' => ['nullable', function ($attribute, $value, $fail) {
                if (! ($value instanceof ServiceBranchesData)) {
                    $fail('The ' . $attribute . ' must be an instance of ServiceBranchesData.');
                }
            }],
            'branches_opts' => ['nullable', function ($attribute, $value, $fail) {
                if (! ($value instanceof ServiceBranchesOpts)) {
                    $fail('The ' . $attribute . ' must be an instance of ServiceBranchesOpts.');
                }
            }],
            'service_config' => ['nullable', 'array'],
            'status_mapping_object' => ['nullable', 'array'],
            'status_mapping_object.*' => ['nullable', function ($attribute, $value, $fail) {
                if (! ($value instanceof MappedObject)) {
                    $fail('The ' . $attribute . ' must be an instance of MappedObject.');
                }
            }],
            'weight' => ['required', function ($attribute, $value, $fail) {
                if (! ($value instanceof ServiceWeightSpecs)) {
                    $fail('The ' . $attribute . ' must be an instance of ServiceWeightSpecs.');
                }
            }],
            'requirements' =>  [function ($attribute, $value, $fail) {
                if (! ($value instanceof ServiceRequirementsSpecs)) {
                    $fail('The ' . $attribute . ' must be an instance of ServiceRequirementsSpecs.');
                }
            }],
        ];
    }
}
