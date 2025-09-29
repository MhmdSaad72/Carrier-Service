<html lang="en">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta charset="UTF-8" />

    <style>
        p {
            line-height: 20px;
            font-size: 12px;
        }

        body {
            width: 105mm;
            height: 150mm;
            margin: 0;
            padding: 0;
            font-family: Helvetica;
        }

        .order-label-container {
            border-top: 1px solid #101010;
            border-bottom: 1px solid #101010;
            line-height: 18px;
            width: 100%;
            height: 100%;
            color: #101010;
        }

        .order-label-container .order-label-section {
            border-bottom: 1px solid black;
            padding: 2px;
        }

        .order-label-container .label-order-info.label-two-column {
            width: 100%;
        }

        .order-label-container .label-order-info.label-two-column>div {
            width: 50%;
        }
    </style>
    <title>BARQ Label</title>
</head>

<body>

    <div class="order-label-container row" style="margin-right: auto; margin-left: auto">
        {{-- Direction --}}
        <div class="order-label-section" style="max-height: 70px; height: fit-content; overflow: hidden">

            <table style="width: 100%; height: 100%">
                <tbody>

                    <tr style="max-height: 90px; height: fit-content; overflow: hidden; font-weight: bold">

                        <td style="width: 50%; text-align: left; vertical-align: middle; height: 100%">
                            <b>{{ strtoupper(Hypervel\Support\Str::limit(\App\Models\ServicableArea::find($raw['additional_data']['servicable_area_id'])?->area_label, 3, '-')) }}</b>
                        </td>
                        <td
                            style="width: 50%; text-align: right; vertical-align: bottom; height: 100%; font-size: 12px;margin-bottom: 0">
                            <b>{{ $res['tracking_no'] }}</b>
                        </td>

                    </tr>
                </tbody>
            </table>
        </div>

        <div class="order-label-section" style="max-height: 90px; height: fit-content; overflow: hidden">
            <table style="width: 100%; height: 100%">
                <tbody>
                    <tr style="max-height: 100px; height: fit-content; overflow: hidden">

                        <td style="width: 60%; text-align: left; vertical-align: middle; height: 100%">
                            <img src="{{ public_path('barq.png') }}" width="80"
                                style="margin: 2px 10px; width: 80px; max-width: 80px" alt="BARQ" />

                            <img src="{{ public_path('bolesa-2.png') }}" width="70"
                                style="margin: 2px 10px; width: 70px; max-width: 70px" alt="BARQ" />

                        </td>
                        <td style="width: 40%; text-align: right; vertical-align: middle; height: 100%">

                            {{-- <img src="{!! app('BarcodeGenerator')->getBarcodePNG($res['pickup_otp'], 'QRCODE', 4, 4) !!}" alt="barcode" /> --}}
                            <br />
                        </td>

                    </tr>
                </tbody>
            </table>
        </div>

        {{-- TO --}}
        <div class="order-label-section" style="max-height: 90px; height: fit-content; overflow: hidden">

            <table style="width: 100%; height: 100%">

                <tbody>

                    <tr style="max-height: 150px; height: fit-content; overflow: hidden">

                        <td style="width: 50%; text-align: left; vertical-align: middle; height: 100%; font-size: 12px">
                            <b>To: </b>{{ $raw['additional_data']['consignee_name'] }} <br />
                            <b>Phone: </b>{{ $raw['additional_data']['consignee_phone'] }} <br />
                            <b>Address:
                            </b>{{ join([$raw['additional_data']['consignee_address_line_1'], $raw['additional_data']['consignee_line_2']]) }}
                        </td>

                    </tr>
                </tbody>
            </table>
        </div>

        {{-- FROM --}}
        <div class="order-label-section" style="max-height: 90px; height: fit-content; overflow: hidden">

            <table style="width: 100%; height: 100%">
                <tbody>
                    <tr style="max-height: 150px; height: fit-content; overflow: hidden">

                        <td style="width: 50%; text-align: left; vertical-align: middle; height: 100%; font-size: 12px">
                            <b>From:
                            </b>{{ $raw['additional_data']['shipper_company_name'] ?? $raw['additional_data']['shipper_name'] }}
                            <br />
                            <b>Phone: </b>{{ $raw['additional_data']['shipper_phone'] }} <br />
                            <b>Address:
                            </b>{{ join([$raw['additional_data']['shipper_address_line_1'], $raw['additional_data']['shipper_line_2']]) }}
                        </td>

                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Payment & Dates --}}
        <div class="order-label-section" style="max-height: 90px; height: fit-content; overflow: hidden">

            <table style="width: 100%; height: 100%">

                <tbody>

                    <tr style="max-height: 70px; height: fit-content; overflow: hidden">

                        <td style="width: 50%; text-align: left; vertical-align: middle; height: 100%; font-size: 12px">
                            <p style="margin-bottom:2px;"><b>Payment</b></p>
                            <p style="margin-top:2px;">
                                {{ $raw['additional_data']['payment_type'] == 'cc' ? 'PAID' : 'COD ' . $raw['additional_data']['price'] . localCountry()->currency_code }}
                            </p>
                        </td>
                        <td
                            style="width: 50%; text-align: left; vertical-align: middle; height: 100%; font-size: 12px;">
                            <p style="margin-bottom:2px;"><b>Created:</b></p>
                            <p style="margin-top:2px;">
                                {{ \Hypervel\Support\Carbon::parse($res['created_at'])->format('Y-m-d H:i') }}</p>
                        </td>

                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Bolesa Order No --}}
        <div class="order-label-section" style="max-height: 90px; height: fit-content; overflow: hidden">

            <table style="width: 100%; height: 100%">

                <tbody>

                    <tr style="max-height: 70px; height: fit-content; overflow: hidden">

                        <td style="width: 50%; text-align: left; vertical-align: middle; height: 100%; font-size: 10px">
                            <p style="margin-bottom:2px;margin-top:2px;font-size: 11px"><b>Bolesa Order # </b>
                                {{ $raw['additional_data']['order_number'] }}
                            </p>
                        </td>
                        <td style="width: 50%; text-align: left; vertical-align: middle; height: 100%; font-size: 10px">
                            <p style="margin-bottom:2px;margin-top:2px;font-size: 11px"><b>Bolesa Ref # </b>
                                {{ $raw['additional_data']['awb_reference'] }}
                            </p>
                        </td>

                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Barcodes --}}
        <div class="order-label-section" style="max-height: 90px; height: fit-content; overflow: hidden">

            <table style="width: 100%; height: 100%">

                <tbody>

                    <tr style="max-height: 100px; height: 90px; overflow: hidden">

                        <td
                            style="width: 50%; text-align: center; vertical-align: middle; height: 100%; font-size: 9px">
                            {{-- <img src="{!! app('BarcodeGenerator')->getBarcodePNG($res['tracking_no'], 'C128', 170, 50) !!}" alt="barcode" width="170" height="50" /> --}}
                            <br>
                            <span style='font-size: 9px;'>Tracking # {{ $res['tracking_no'] }}</span>
                        </td>
                        <td
                            style="width: 50%; text-align: center; vertical-align: middle; height: 100%; font-size: small">
                            {{-- <img src="data:image/png;base64,{!! DNS1D::getBarcodePNG('TP681254039', 'C128', 170, 50) !!}" alt="barcode" width="170"
                                height="50" /> --}}
                            <br>
                            <span style='font-size: 9px;'>Merchant Order ID # {{ $res['merchant_order_id'] }}</span>
                        </td>

                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Description & Notes --}}
        <div class="order-label-section"
            style="max-height: 150px;min-height: 100px; height: fit-content; overflow: hidden">

            <table style="width: 100%; height: 100%">

                <tbody>

                    <tr style="max-height: 90px; height: fit-content; overflow: hidden">

                        <td style="width: 50%; text-align: left; vertical-align: middle; height: 100%; font-size: 12px">
                            <b>Description: </b>{{ $raw['additional_data']['description'] }} <br />
                        </td>

                    </tr>
                </tbody>
            </table>
        </div>

        {{-- END --}}
        <div class="order-label-section" style="max-height: 40px; height: fit-content; overflow: hidden">

            <table style="width: 100%; height: 100%">

                <tbody>

                    <tr style="max-height: 90px; height: fit-content; overflow: hidden">

                        <td
                            style="width: 100%; text-align: center; vertical-align: middle; height: 100%; font-size: 9px">
                            /////// /////////// /////// /////// /////////// /////// /////// ///////////
                        </td>

                    </tr>
                </tbody>
            </table>
        </div>

    </div>
</body>

</html>
