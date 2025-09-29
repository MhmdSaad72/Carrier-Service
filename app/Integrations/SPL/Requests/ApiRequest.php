<?php

declare(strict_types=1);

namespace App\Integrations\SPL\Requests;

use App\Contracts\RequestInterface;
use App\Models\Branch;
use App\Models\CarrierService;
use App\Services\PhoneNumberService;

class ApiRequest implements RequestInterface
{

    protected $carrier_id = 1;

    public function __construct(protected array $rawData,  protected ?CarrierService $carrier_service = null) {}

    public function __get(string $name): mixed
    {
        if (property_exists($this, $name)) return $this->{$name};
        return $this->rawData[$name] ?? null;
    }

    public function getRequestArray(): array
    {
        return $this->buildRequestData(false);
    }

    public function getReturnRequestArray(): array
    {
        return $this->buildRequestData(true);
    }

    public function getRawData(): array
    {
        return $this->rawData;
    }

    protected function buildRequestData(bool $isReturn): array
    {
        foreach ($this->rawData as $k => $v) $$k = $v;
        $items = $this->buildItemsObject();
        $creation_data = [
            'CRMAccountId' => $this->carrier_service->service_config['CRMAccountId'],
            'ContractId' => $this->carrier_service->service_config['ContractId'], // Mandatory if the customer have multiple contract
            // "BranchId" => 1760198,
            'PickupType' => 1, //$this->carrier_service->service_config['PickupType'], // 0 client will give items himself to POS 1 to be picked up
            'RequestTypeId' => $isReturn ? 2 : 1, // Package Delivery = 1, Reverse Logistic = 2
            'CustomerName' => $consignee_name,
            'CustomerMobileNumber' => PhoneNumberService::get($consignee_phone),
            'SenderName' => $shipper_name,
            'SenderMobileNumber' => PhoneNumberService::get($shipper_phone),
            'Items' => isset($items['ReferenceId']) ? [$items] : $items,
        ];
        return ['creation_data' => $creation_data, 'rawData' => $this->rawData];
    }

    private function buildItemsObject()
    {
        $payment_type = $this->payment_type == 'cc' ? 1 : 2;
        $totalAmount = $this->payment_type == 'cc' ? 0 : $this->getItemsTotalPrice();
        $number_of_pieces = $this->number_of_pieces;
        $finalArr = [
            'ReferenceId' => "{$this->order_number}-{$this->awb_reference}",
            'PaymentType' => $payment_type, // If PickupType = 0 PaymentType must be = 1
            'ContentPrice' => (float) $this->price,
            'ContentDescription' => $this->full_description ?? $this->description,
            'Weight' => (float) $this->weight,
            "DeliveryCost" => $this->issue_fees ?? $this->carrier_service->basc_cc_price,
            'TotalAmount' => (float) $totalAmount ?? 0, // Mandatory if PaymentType = 2 (cod),
            'SenderAddressDetail' => $this->getSenderAddressDetails(),
            'ReceiverAddressDetail' => $this->getReceiverAddressDetails(),
            'PiecesCount' => $number_of_pieces,
            'ItemPieces' =>  null
        ];
        if ($number_of_pieces > 1) {
            $pieces_dimensions = $this->getPiecesArray($number_of_pieces);
            //dd($pieces_dimensions + $finalArr);
            return $pieces_dimensions + $finalArr;
        }
        return $finalArr;
    }

    private function getPiecesArray(int $number_of_pieces): ?array
    {
        $parcels = $this->parcels ?? [['weight' => 1, 'length' => 20, 'width' => 20, 'height' => 20]];

        if (count($parcels) == 1) {
            $parcel = $parcels[0];
            for ($i = 0; $i < ($number_of_pieces - 1); $i++)  $parcels[] = $parcel;
        }

        $pieces_dimensions = [
            'BoxLength' => (float) $parcels[0]['length'],
            'BoxWidth' => (float) $parcels[0]['width'],
            'BoxHeight' => (float) $parcels[0]['height'],
        ];

        $pieces_dimensions['ItemPieces'] = array_map(fn($p) => [
            'PieceDescription' => "{$this->description}",
            'PieceWeight' => round(max(($p['actual_weight'] ?? ($p['weight'] ?? 1)), ((float)$p['length'] * (float)$p['width'] * (float)$p['height'] / 4000)), 2)
        ], $parcels);
        if (count($pieces_dimensions['ItemPieces']) == $number_of_pieces) {
            $pieces_dimensions['Weight'] = $pieces_dimensions['ItemPieces'][0]['PieceWeight'];
            unset($pieces_dimensions['ItemPieces'][0]);
            $pieces_dimensions['ItemPieces'] = array_values($pieces_dimensions['ItemPieces']);
        }
        return ($pieces_dimensions);
    }


    public function getSenderAddressDetails(): array
    {
        $sender_address_config = $this->carrier_service->service_config['sender_address_type_id'];
        $pickup_address_av = array_search('6', $sender_address_config) !== false || array_search('7', $sender_address_config) !== false || array_search('10', $sender_address_config) !== false;
        $branch_address_av = array_search('3', $sender_address_config) !== false || array_search('4', $sender_address_config) !== false;
        $pickupAvailable = $this->carrier_service->pickup_from_customers && $pickup_address_av;

        if (!empty($this->rawData['drop_off_branch_id']) && $branch_address_av && $this->pickup == 'branch') {
            $branch = Branch::find($this->drop_off_branch_id);
            $cityRel = $this->carrier_service->getCityRelData($branch->city_id);
            $branchLocation = $branch->api_data['source_city_id'] ??  $cityRel?->remarks->source_city_id;

            return [
                'AddressTypeID' => ($branch->api_data['type'] ?? 'Office') == 'ParcelStation' ? 3 : 4,
                'LocationID' => $branchLocation ?? null,
                'FinalOfficeID' => $branch->getSrcIdValue()
            ];
        }
        if (empty($this->drop_off_branch_id) && $pickupAvailable) {
            $cityRel = $this->carrier_service->getCityRelData($this->shipper_city_id);
            $addreTypeId = match (true) {
                !empty($this->shipper_sa_short_address) && (array_search('10', $sender_address_config) !== false) => 10,
                isset($this->shipper_latitude, $this->shipper_longitude) && (array_search('7', $sender_address_config) !== false) => 7,
                default => 6
            };
            $arr['AddressTypeID'] = $addreTypeId;
            $arr['LocationID'] = $cityRel?->remarks?->source_city_id ?? null;

            return match (true) {
                $addreTypeId == 6 => array_merge($arr, [
                    'AddressLine1' => $this->shipper_address_line_1,
                    'AddressLine2' => $this->shipper_line_2 ?? '',
                ]),
                $addreTypeId == 7 => array_merge($arr, [
                    'AddressLine1' => $this->shipper_address_line_1,
                    'AddressLine2' => $this->shipper_line_2 ?? '',
                    'Latitude' => $this->shipper_latitude,
                    'Longitude' => $this->shipper_longitude,
                ]),
                $addreTypeId == 10 => array_merge($arr, [
                    "ShortAddress" => $this->shipper_sa_short_address, // Mandatory if AddressTypeID = 10
                ]),
            };
        }
        throw new \Exception('Sender address cannot be detected');
    }

    public function getReceiverAddressDetails(): array
    {
        $receiver_address_config = $this->carrier_service->service_config['receiver_address_type_id'];

        if (!empty($this->rawData['delivery_branch_id']) && $this->deliver_to == 'branch') {
            $branch = Branch::find($this->delivery_branch_id);
            $cityRel = $this->carrier_service->getCityRelData($branch->city_id);
            $branchLocation = $branch->api_data['source_city_id'] ??  $cityRel?->remarks->source_city_id;
            return [
                'AddressTypeID' => ($branch->api_data['type'] ?? 'Office') == 'ParcelStation' ? 3 : 4,
                'LocationID' => $branchLocation ?? null,
                'FinalOfficeID' => $branch->getSrcIdValue()
            ];
        }
        if (empty($this->rawData['delivery_branch_id'])) {
            $cityRel = $this->carrier_service->getCityRelData($this->consignee_city_id);
            $addreTypeId = match (true) {
                !empty($this->consignee_sa_short_address) && (array_search('10', $receiver_address_config) !== false) => 10,
                isset($this->consignee_latitude, $this->consignee_longitude) && (array_search('7', $receiver_address_config) !== false) => 7,
                default => 6
            };
            $arr['AddressTypeID'] = $addreTypeId;
            $arr['LocationID'] = $cityRel?->remarks?->source_city_id ?? null;

            return match (true) {
                $addreTypeId == 6 => array_merge($arr, [
                    'AddressLine1' => $this->consignee_address_line_1,
                    'AddressLine2' => $this->consignee_line_2 ?? '',
                ]),
                $addreTypeId == 7 => array_merge($arr, [
                    'AddressLine1' => $this->consignee_address_line_1,
                    'AddressLine2' => $this->consignee_line_2 ?? '',
                    'Latitude' => $this->consignee_latitude,
                    'Longitude' => $this->consignee_longitude,
                ]),
                $addreTypeId == 10 => array_merge($arr, [
                    "ShortAddress" => $this->consignee_sa_short_address, // Mandatory if AddressTypeID = 10
                ]),
            };
        }
        throw new \Exception('consignee address cannot be detected');
    }


    protected function getItemsTotalPrice(): float
    {
        if (isset($this->price)) {
            return  floatval($this->price);
        }

        if (isset($this->shipped_items)) {
            $items = collect($this->shipped_items)->transform(function ($i) {
                $i['total'] = intval($i['quantity'] ?? 1) * floatval($i['price'] ?? 0);
                return $i;
            });
            return $items->sum('total');
        }
        return 0;
    }

    protected function getDimensionsData(): array
    {
        $parcels = $this->parcels ?? [['length' => 10, 'width' => 10, 'height' => 10, 'unit' => 'CM']];
        $number_of_pieces = $this->number_of_pieces ?? 1;
        $parcels = collect($parcels)->map(fn($p) => [
            'length' => floatval($p['length']),
            'width' => floatval($p['width']),
            'height' => floatval($p['height']),
        ]);
        if (count($parcels) == $number_of_pieces) {
            $length = $parcels->sum('length');
            $width = $parcels->sum('width');
            $height = $parcels->sum('height');
        } else {
            $length = $parcels->sum('length') * $number_of_pieces;
            $width = $parcels->sum('width') * $number_of_pieces;
            $height = $parcels->sum('height') * $number_of_pieces;
        }
        return [
            'Length' => $length,
            'Width' => $width,
            'Height' => $height,
            'Unit' => $parcels['unit'] ?? 'CM',
        ];
    }
}
