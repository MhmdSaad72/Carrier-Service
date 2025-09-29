<?php

declare(strict_types=1);

namespace App\Integrations\Naqel\Requests;

use App\Contracts\RequestInterface;
use App\Integrations\Naqel\Traits\NaqelTrait;
use App\Models\CarrierService;
use App\Traits\CarrierRequestTrait;
use Carbon\Carbon;
use Hypervel\Support\Str;

class ApiRequest implements RequestInterface
{
    use CarrierRequestTrait, NaqelTrait;
    protected array $config = [];
    protected ?string $loadType = null;
    protected ?string $returnLoadType = null;

    public function __construct(protected array $rawData, protected ?CarrierService $carrier_service = null)
    {
        $this->config = $this->carrier_service?->service_config ?? [];
        $this->loadType = data_get($this->config, 'LoadType');
        $this->returnLoadType = data_get($this->config, 'returnLoadType');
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
        $payment_type = data_get($this->rawData, 'payment_type', 'cc');
        $BillingType = $payment_type == 'cod' ? 5 : 1;
        return [
            '_ManifestShipmentDetails' => [
                'ClientInfo' => $this->initClientInfo($this->rawData),
                'ConsigneeInfo' => [
                    'ConsigneeName' => data_get($this->rawData, 'consignee_name'),
                    'Email' => data_get($this->rawData, 'consignee_email'),
                    'Mobile' => data_get($this->rawData, 'consignee_phone'),
                    'PhoneNumber' => data_get($this->rawData, 'consignee_phone'),
                    'CityCode' => $this->getSourceCity(data_get($this->rawData, 'consignee_city_id'), 'code'),
                    'Address' => data_get($this->rawData, 'consignee_address_line_1'),
                    'District' => data_get($this->rawData, 'consignee_district') ?? data_get($this->rawData, 'consignee_city'),
                    'CountryCode' => 'KSA',
                ],
                '_CommercialInvoice' => [
                    'RefNo' => '__booking_id__',
                    'InvoiceNo' => '__booking_id__',
                    'InvoiceDate' => now()->format('Y-m-d\TH:i:s'),
                    'Consignee' => data_get($this->rawData, 'consignee_name'),
                    'ConsigneeAddress' => data_get($this->rawData, 'consignee_address_line_1'),
                    'ConsigneeEmail' => data_get($this->rawData, 'consignee_email'),
                    'MobileNo' => data_get($this->rawData, 'consignee_phone'),
                    'Phone' => data_get($this->rawData, 'consignee_phone'),
                    'TotalCost' =>  floatval(data_get($this->rawData, 'price', 0.0)),
                    'CurrencyCode' => 'SAR',
                ],
                'Latitude' => data_get($this->rawData, 'consignee_latitude', ''),
                'Longitude' => data_get($this->rawData, 'consignee_longitude', ''),
                'BillingType' => $BillingType,
                'PicesCount' => data_get($this->rawData, 'number_of_pieces', 1),
                'Weight' => data_get($this->rawData, 'weight', 1),
                'CODCharge' => floatval(data_get($this->rawData, 'price', 0.0)),
                'LoadTypeID' => !$isReturn ?  $this->loadType : $this->returnLoadType,
                'RefNo' => sprintf('%s-%d', Str::random(8), data_get($this->rawData, 'order_number')),
                'GeneratePiecesBarCodes' => true,
                'CreateBooking' => true,
                'PickUpPoint' => data_get($this->rawData, 'shipper_address_line_1'),
                'isRTO' => false,
            ],
            '_BookingShipmentDetail' => [
                'ClientInfo' => $this->initClientInfo($this->rawData),
                'BillingType' => 1,
                'PickUpReqDateTime' => Carbon::now('UTC')->addMinutes(90)->format('Y-m-d\TH:i:s'),
                'PicesCount' => 1,
                'Weight' => data_get($this->rawData, 'weight', 1),
                'PickUpPoint' => 'Office Entrance',
                'SpecialInstruction' => 'Handle with care',
                'OriginStationID' => $this->getSourceCity(data_get($this->rawData, 'shipper_city_id'), 'station_id'),
                'DestinationStationID' => $this->getSourceCity(data_get($this->rawData, 'consignee_city_id'), 'station_id'),
                'OfficeUpTo' => Carbon::now('UTC')->addHours(6)->format('Y-m-d\TH:i:s'),
                'ContactPerson' => data_get($this->rawData, 'shipper_name'),
                'ContactNumber' => data_get($this->rawData, 'shipper_phone'),
                'LoadTypeID' => $this->loadType,
            ],
        ];
    }
}
