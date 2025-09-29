<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use App\ShipmentServicesHandlers\Enums\ODAStrategyEnum;
use Hyperf\Contract\Arrayable;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Facades\Validator;

class ServiceODAOpts implements Arrayable, ShouldValidate
{
    use MakeObjectTrait;

    /**
     * ODA is stand for out of delivery area.
     * ODA Service Config contains the options of ODA handling cases for each service
     */
    public bool $available;

    public null|string|ODAStrategyEnum $strategy;

    /**
     * Service Ids will be used & shouldn't be null if strategy is ANOTHER_SRV_COVERAGE OR ANOTHER_SRV_COVERAGE_EXTRA_FEES
     * This will set the consignee coverage of defined services
     * @var null|array|int  $services_ids
     */
    public null|array|int $services_ids;

    /**
     * if this is true, sub shipment will be created automatically if isset carrier_account_id
     * @var bool $sub_shipment_creation
     */
    public bool $sub_shipment_creation;

    /**
     * carrier_account_id will be used to create sub shipments (this feature is still in development)
     * @var null|int $carrier_account_id
     */
    public null|int $carrier_account_id;

    /**
     * Distance Limit will be used and shouldn't be null and the unit is KM if strategy is EXTRA_FEES_LIMITED_DISTANCE
     * @var float|null $distance_limit
     */
    public ?float $distance_limit;

    /**
     * Extra Fees Limit will be used if service policy has max limit for extra fees for ODA Feature
     * Use if strategy is EXTRA_FEES_LIMITED_DISTANCE OR EXTRA_FEES_UNLIMITED_DISTANCE OR ANOTHER_SRV_COVERAGE_EXTRA_FEES
     * @var float|null $extra_fees_max_limit
     */
    public float|null $extra_fees_max_limit;

    /**
     * How extra fees will be charged if service policy has extra fees for ODA Feature
     * Implementation is not clear for now but can be done in future
     * for now should be in array ['bolesa', 'shipper', 'as_cod']
     * @var string|null $extra_fees_charge_from
     */
    public string|null $extra_fees_charge_from;

    public function __construct(
        bool $available = false,
        null|string|ODAStrategyEnum $strategy = null,
        null|array|int $services_ids = null,
        bool $sub_shipment_creation = false,
        null|int $carrier_account_id = null,
        float|int|null $distance_limit = null,
        float|int|null $extra_fees_max_limit = null,
        string|null $extra_fees_charge_from = 'bolesa'
    ) {
        $this->available = $available;
        $this->strategy = $strategy;
        $this->services_ids = $services_ids;
        $this->sub_shipment_creation = $sub_shipment_creation;
        $this->carrier_account_id = $carrier_account_id;
        $this->distance_limit = $distance_limit;
        $this->extra_fees_max_limit = $extra_fees_max_limit;
        $this->extra_fees_charge_from = $extra_fees_charge_from;
    }

    /**
     * @return array
     * @throws \Exception
     */
    public function toArray(): array
    {
        $arr = [
            'available' => $this->available,
            'strategy' => $this->strategy,
            'services_ids' => $this->services_ids,
            'sub_shipment_creation' => $this->sub_shipment_creation,
            'carrier_account_id' => $this->carrier_account_id,
            'distance_limit' => $this->distance_limit,
            'extra_fees_max_limit' => $this->extra_fees_max_limit,
            'extra_fees_charge_from' => $this->extra_fees_charge_from
        ];
        $this->validateObject($arr);
        return $arr;
    }

    public function validateObject($arr): void
    {
        $validator = Validator::make($arr, self::validationRules());
        if (! $validator->passes()) {
            Log::error('Validation error while in creating ' . self::class . ' Check Log for more info', $validator->errors()->toArray());
            throw new \Exception('Validation error while in creating ' . self::class . ' Check Log for more info');
        }
    }

    /**
     * @return array
     */
    public function validationRules(): array
    {
        return [
            'available' => 'required|boolean',
            'strategy' => 'nullable|required_if:available,1|in:' . implode(',', ODAStrategyEnum::getValues()),
            'services_ids' => 'nullable',
            'sub_shipment_creation' => 'required|boolean',
            'carrier_account_id' => 'nullable|integer',
            'distance_limit' => 'nullable|numeric|required_if:strategy,extra_fees_limited_distance',
            'extra_fees_max_limit' => 'nullable|numeric',
            'extra_fees_charge_from' => 'required|string'
        ];
    }
}
