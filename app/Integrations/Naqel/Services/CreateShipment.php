<?php

declare(strict_types=1);

namespace App\Integrations\Naqel\Services;

use App\Contracts\CreateShipmentInterface;
use App\Enums\PdfSourceType;
use App\Integrations\Naqel\Traits\NaqelTrait;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\Traits\CarrierCreateShipmentTrait;
use App\Traits\CarrierRequestTrait;
use Hypervel\Support\Facades\Log;

class CreateShipment extends ShipmentManager implements CreateShipmentInterface
{
    use CarrierCreateShipmentTrait;
    use CarrierRequestTrait;
    use NaqelTrait;

    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     * @return array
     */
    public function createShipmentOnly(array $data, ...$params)
    {
        throw new \Exception('Method createShipmentOnly not found in handler.');
    }

    public function createReturnShipmentOnly(array $data, ...$params)
    {
        return $this->createShipmentOnly($data, $params);
    }

    /**
     * @return ShipmentResponseFormatter
     */
    public function getResponseArray($response, array $creation_data): ShipmentResponseFormatter
    {
        try {
            $data['WaybillNo'] = $response->CreateWaybillResult->WaybillNo;
            $data['StickerSize'] = 'FourMSixthInches';
            $data['clientInfo'] = $this->initClientInfo($creation_data);

            $labelResponse = $this->client->GetWaybillSticker($data);
            $label = PdfSourceType::fromBinary()->getContent($labelResponse->GetWaybillStickerResult)->getLabel("{$data['WaybillNo']}");
            $pickup_id = firstKeyValue($creation_data, ['_ManifestShipmentDetails._CommercialInvoice.RefNo', '_ManifestShipmentDetails._CommercialInvoice.InvoiceNo']);
            $this->formattedResponse = ShipmentResponseFormatter::success("{$data['WaybillNo']}", $label, $pickup_id);
        } catch (\Throwable $th) {
            Log::error('ERROR - NAQEL CREATE SHIPMENT RESPONSE: ', ['exception' => $th]);
            $this->formattedResponse = ShipmentResponseFormatter::failure([$th->getMessage()], $th->getMessage());
        }
        return $this->formattedResponse;
    }

    public function createPickupOnly(array $data, ...$params): array
    {
        try {
            $response = $this->client->CreateBooking(['_BookingShipmentDetail' => $data['_BookingShipmentDetail']]);
            $booking_id = $response->CreateBookingResult->BookingRefNo;
            return ['booking_id' => $booking_id];
        } catch (\Throwable $th) {
            Log::error('NAQEL - CREATE BOOKING: ', ['EXC' => $th]);
            return [];
        }
    }
    public function createPickupWithShipment(array $data, ...$params)
    {
        $bookingResponse = $this->createPickupOnly($data, ...$params);
        $bookingId = data_get($bookingResponse, 'booking_id');

        array_walk_recursive($data, function (&$value) use ($bookingId) {
            if ($value === '__booking_id__') {
                $value = $bookingId;
            }
        });
        unset($data['_BookingShipmentDetail']);
        $response = $this->client->CreateWaybill($data);
        return $this->getResponseArray($response, $data);
    }

    public function createReturnPickupWithShipment(array $data, ...$params)
    {
        return $this->createReturnShipmentOnly($data, ...$params);
    }
}
