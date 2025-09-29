<?php

declare(strict_types=1);

namespace App\Integrations\Aymakan\Services;

use App\Contracts\CreateShipmentInterface;
use App\Enums\PdfSourceType;
use App\Integrations\Aymakan\Requests\PickupRequest;
use App\ResponseFormatters\ShipmentResponseFormatter;
use Carbon\Carbon;
use Hypervel\HttpClient\Response;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class CreateShipment extends ShipmentManager implements CreateShipmentInterface
{
    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     * @return array
     */
    public function createShipmentOnly(array $data, ...$params): ShipmentResponseFormatter
    {
        $url = $this->buildUrl($this->config['create_awb_url']);
        $response = $this->sendPostRequest($url, $data);

        Log::info('SUCCESS - AYMAKAN RESPONSE: ', ['response' => $response->json()]);

        return $this->getResponseArray($response);
    }

    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     * @return array
     */
    public function createReturnShipmentOnly(array $data, ...$params)
    {
        return $this->createShipmentOnly($data, $params);
    }

    /**
     * @param Response $response
     * @return ShipmentResponseFormatter
     */
    public function getResponseArray(Response $response): ShipmentResponseFormatter
    {
        try {
            if (!$response->ok()) {
                $errors = firstKeyValue(['errors', 'response'], $response->json(), []);
                $message =  firstKeyValue(['message', 'error'], $response->json(), 'Error!');
                $this->formattedResponse =  ShipmentResponseFormatter::failure($errors, $message);
            } else {
                $data = $response->json('shipping');
                $label = $this->getPdfLabel($data['tracking_number'], $data['pdf_label']);
                $this->formattedResponse = ShipmentResponseFormatter::success($data['tracking_number'], $label);
            }
        } catch (\Throwable $th) {
            Log::error('ERROR - AYMAKAN RESPONSE: ', ['exception' => $th]);
            $this->formattedResponse = ShipmentResponseFormatter::failure([$th->getMessage()], $th->getMessage());
        }
        return $this->formattedResponse;
    }

    public function createPickupOnly(array $data, ...$params)
    {
        $url = $this->buildUrl($this->config['pickup_url']);

        [$pickupDate, $timeSlot] = $this->findAvailableTimeSlot();
        $data['pickup_date'] = $pickupDate;
        $data['time_slot'] = $timeSlot;
        $data['awb'] = $params[0]->awb;

        $pickupReq = new PickupRequest($data);
        $pickupData = $pickupReq->getRequestArray();
        return $this->sendPostRequest($url, $pickupData);
    }


    public function createPickupWithShipment(array $data, ...$params)
    {
        $shipment = $this->createShipmentOnly($data, ...$params);
        $pickupResponse = $this->createPickupOnly($data, $shipment);
        if ($pickupResponse->ok()) {
            $pickupId = $pickupResponse->json('data.id');
            $this->formattedResponse->pickup_id = !empty($pickupId) ? (is_string($pickupId) ? $pickupId : "{$pickupId}") : null;
        }
        return $this->formattedResponse;
    }

    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     * @return array
     */
    public function createReturnPickupWithShipment(array $data, ...$params)
    {
        return $this->createReturnShipmentOnly($data, ...$params);
    }


    /**
     * @return ?string
     */
    protected function getPdfLabel(string $awb, string $label): ?string
    {
        $awbFile = Http::withHeaders($this->headers)->get($label);
        return PdfSourceType::fromResponse()->getContent($awbFile)->getLabel($awb);
    }

    /**
     * Find an available time slot for pickup.
     *
     * @return array
     */
    protected function findAvailableTimeSlot(): array
    {
        for ($trial = 0; $trial < 3; ++$trial) {
            $pickupDate = Carbon::now()->addDays($trial)->format('Y-m-d');

            $slot_url = str_replace("{pickupDate}", $pickupDate, $this->config['time_slot_url']);
            $url = $this->buildUrl($slot_url);

            $slotResponse = Http::acceptJson()
                ->withHeaders($this->headers)
                ->get($url);

            if ($slotResponse->ok()) {
                return [$slotResponse->json('data.date'), array_key_first($slotResponse->json('data.slots'))];
            }
        }

        return [null, null]; // No available slots found within 3 trials.
    }

    /**
     * Send a POST request to the given URL with the specified data.
     *
     * @param string $url
     * @param array $data
     * @return Response
     */
    protected function sendPostRequest(string $url, array $data): Response
    {
        return Http::acceptJson()
            ->withHeaders($this->headers)
            ->post($url, $data);
    }

    /**
     * Build the full URL for the API request.
     *
     * @param string $endpoint
     * @return string
     */
    protected function buildUrl(string $endpoint): string
    {
        return "{$this->config['base_url']}{$this->config['v']}{$endpoint}";
    }
}
