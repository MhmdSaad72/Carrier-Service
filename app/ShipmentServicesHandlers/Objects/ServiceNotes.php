<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use Hyperf\Contract\Arrayable;

class ServiceNotes implements Arrayable
{
    use MakeObjectTrait;

    public ?array $customer_notes;
    public ?array $pickup_notes;
    public ?array $shipper_notes;
    public ?array $packing_notes;
    public ?array $service_notes;
    public ?array $additional_notes;
    public null|array|FeatureNote $features_notes;

    public function __construct(
        null|array|string $customer_notes = null,
        null|array|string $pickup_notes = null,
        null|array|string $shipper_notes = null,
        null|array|string $packing_notes = null,
        null|array|string $service_notes = null,
        null|array|FeatureNote $features_notes = null,
        ...$args
    ) {
        $this->customer_notes = array_values(array_filter(is_array($customer_notes) ? $customer_notes : [$customer_notes]));
        $this->pickup_notes   = array_values(array_filter(is_array($pickup_notes) ? $pickup_notes : [$pickup_notes]));
        $this->shipper_notes  = array_values(array_filter(is_array($shipper_notes) ? $shipper_notes : [$shipper_notes]));
        $this->packing_notes  = array_values(array_filter(is_array($packing_notes) ? $packing_notes : [$packing_notes]));
        $this->service_notes  = array_values(array_filter(is_array($service_notes) ? $service_notes : [$service_notes]));
        $this->features_notes  = array_values(array_filter(is_array($features_notes) ? array_filter($features_notes, fn($v) => $v instanceof FeatureNote) : [$features_notes]));
        $this->additional_notes = array_filter($args, fn($key) => is_string($key), ARRAY_FILTER_USE_KEY);
    }


    /**
     * @return array
     */
    public function toArray(): array
    {
        $arr =  [
            'pickup_notes' =>   ['label_en' => 'Pickup Notes',   'label_ar' => 'ملاحظات التقاط الشحنة',  'notes' => $this->pickup_notes],
            'packing_notes' =>  ['label_en' => 'Packing Notes',  'label_ar' => 'ملاحظات للتغليف',  'notes' => $this->packing_notes],
            'shipper_notes' =>  ['label_en' => 'Shipper Notes',  'label_ar' => 'ملاحظات للتاجر',  'notes' => $this->shipper_notes],
            'service_notes' =>  ['label_en' => 'Service Notes',  'label_ar' => 'ملاحظات عن الخدمة',  'notes' => $this->service_notes],
            'customer_notes' => ['label_en' => 'Customer Notes', 'label_ar' => 'ملاحظات للعميل',  'notes' => $this->customer_notes],
            'features_notes' => ['label_en' => 'Features Notes', 'label_ar' => 'مميزات الخدمة',  'notes' => array_map(fn($f) => $f->toArray(), $this->features_notes)],
            ...$this->additional_notes
        ];
        return array_filter($arr, fn($v) => !empty($v['notes']), ARRAY_FILTER_USE_BOTH);
    }
}
