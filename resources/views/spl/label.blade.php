
<html lang="en">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta charset="UTF-8" />

    <style>
        p {
            line-height: 20px;
            font-size: 14px;
        }

        body {
            width: 105mm;
            height: 150mm;
            margin: 0;
            padding: 0;
            font-family: Helvetica;
        }

        .order-label-container {
            border: 1px solid #101010;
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
    <title>SPL Label</title>
</head>
<body>


    <div class="order-label-container row" style="margin-right: auto; margin-left: auto">
        <div class="order-label-section" style="max-height: 90px; height: fit-content; overflow: hidden">
            <table style="width: 100%; height: 100%">
                <tbody>
                    <tr style="max-height: 90px; height: fit-content; overflow: hidden">
                        <td style="width: 50%; text-align: left; vertical-align: middle; height: 100%">
                            <img src="https://i.postimg.cc/ydKnkP61/bolesa.png" width="55"
                                style="margin: 2px 0; width: 55px; max-width: 55px" alt="SPL" />
                            <p
                                style="
                                        font-size: 12px;
                                        margin: 15px 0;
                                        /* text-decoration: underline; */
                                        /* letter-spacing: 2px; */
                                        margin-bottom: 7px;
                                        margin-top: 7px;
                                        line-height: 8px;
                                    ">
                                www.bolesa.net
                            </p>
                        </td>

                        <td style="width: 50%; text-align: right; vertical-align: middle">
                            <img src="https://iconape.com/wp-content/files/vi/379843/svg/379843.svg" width="75"
                                style="margin: 10px 0; width: 75px; max-width: 75px" alt="SPL" />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="order-label-section">
            <table style="width: 100%">
                <tbody>
                    <tr>
                        <td style="width: 100%">
                            <div
                                style="
                                        font-weight: bold;
                                        height: 100%;
                                        font-size: 16px;
                                        width: 100%;
                                        text-align: center;
                                    ">
                                <span style="font-size: 11px">Order No#:</span>


                                <span
                                    style="font-family: Arial"> {{ ($rawData['order_number'] ?? '') . ($rawData['awb_reference'] ?? '') ?: 'N/A' }}</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="order-label-section" style="height: 130px; overflow: hidden">
            <table style="width: 100%; height: 100%">
                <tbody>
                    <tr>
                        <td
                            style="
                                    width: 50%;
                                    text-align: left;
                                    vertical-align: middle;
                                    height: 100%;
                                    /* background-color: #eeeeee;
                                    padding: 4px; */
                                ">
                            <!-- <div style="font-weight: bold; margin-bottom: 4px; font-size: 13px">
                                    Order No#: 523200
                                </div> -->
                            <div style="margin-bottom: 4px; font-size: 10px">From</div>
                            <div style="font-weight: bold; margin-bottom: 4px; font-size: 13px">
                                {{ $rawData['shipper_name'] ?? 'N/A' }}</div>
                            <div style="margin-bottom: 4px; font-size: 13px">Mobile No:
                                {{ $rawData['shipper_phone'] ?? 'N/A' }}</div>
                            <div style="margin-bottom: 4px; font-size: 13px">
                                {{ $rawData['shipper_address_line_1'] ?? 'N/A' }}
                            </div>
                            <div style="margin-bottom: 4px; font-weight: bold; font-size: 13px">
                                {{ $rawData['shipper_city'] ?? 'N/A' }} </div>
                        </td>
                        <td
                            style="
                                    width: 50%;
                                    text-align: left;
                                    vertical-align: middle;
                                    height: 100%;
                                    /* background-color: #eeeeee;
                                    padding: 4px; */
                                ">
                            <div style="margin-bottom: 4px; font-size: 10px">To</div>
                            <div style="font-weight: bold; margin-bottom: 4px; font-size: 13px">
                                {{ $rawData['consignee_name'] ?? 'N/A' }}</div>
                            <div style="margin-bottom: 4px; font-size: 13px">Mobile No:
                                {{ $rawData['consignee_phone'] ?? 'N/A' }}</div>
                            <div style="margin-bottom: 4px; font-size: 13px">
                                {{ $rawData['consignee_address_line_1'] ?? 'N/A' }}
                            </div>
                            <div style="margin-bottom: 4px; font-weight: bold; font-size: 13px">
                                {{ $rawData['consignee_city'] }} -
                                {{ $rawData['consignee_country_code'] }}</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- <div class="order-label-section" style="height: 130px; overflow: hidden">
                <table style="width: 100%; height: 100%">
                    <tbody>
                        <tr>
                            <td style="width: 50%; text-align: left; vertical-align: middle; height: 100%">
                                <div style="font-weight: bold; margin-bottom: 5px; font-size: 13px">
                                    Mohamed Gharieb
                                </div>
                                <div style="margin-bottom: 5px; font-size: 13px">Mobile No: 00966522222222</div>
                                <div style="margin-bottom: 5px; font-size: 13px">
                                    الدمام, محافظة الدمام, المنطقة الشرقية, 31441 ,Shifa Al
                                </div>
                                <div style="margin-bottom: 4px; font-weight: bold; font-size: 13px">Dammam - SA</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div> -->

        <div class="order-label-section" style="height: fit-content; max-height: 40px; overflow: hidden; padding: 0">
            <table style="width: 100%">
                <tbody>
                    <tr>
                        <!-- {{-- Tracking Number --}} -->

                        <td
                            style="
                                    width: 100%;
                                    padding-top: 7px;
                                    padding-bottom: 7px;
                                    text-align: center;
                                    vertical-align: middle;
                                    height: 100%;
                                ">


                            <p style="font-weight: bold; margin-bottom: 4px; font-size: 17px; margin: 0">
                                {{ $currentPage == 1 ? $item->Barcode: ($item->ItemPiecesResponse[$currentPage - 2]?->PieceBarcode ?? '') }}
                            </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="order-label-section" style="height: fit-content; max-height: 40px; overflow: hidden; padding: 0">
            <table style="width: 100%; height: 30px">
                <tbody>
                    <tr>
                        <!-- {{-- ShippingTypeCode --}} -->
                        <!-- <td
                                style="
                                    width: 12%;
                                    vertical-align: middle;
                                    text-align: center;
                                    height: 100%;
                                    border-left: 1px solid black;
                                    background: #bcbcbc;
                                "
                            >
                                <p style="font-weight: bold; font-size: 11px; margin: 0; text-align: center">
                                    RS
                                </p>
                            </td> -->

                        <td
                            style="
                                    width: 13%;
                                    vertical-align: middle;
                                    text-align: center;
                                    height: 100%;
                                    border-right: 1px solid black;
                                    border-left: 1px solid black;
                                ">

                            <p style="font-weight: bold; font-size: 11px; margin: 0; text-align: center">
                                {{ $currentPage }} / {{ $pagesCount }}</p>
                        </td>

                        <!-- {{-- Pages --}} -->
                        <td style="width: 30%; height: 100%; text-align: center; background: #bcbcbc">
                            <p style="font-weight: bold; font-size: 12px; margin: 0">RS</p>
                        </td>

                        <!-- {{-- COD --}} -->
                        <td style="width: 30%; height: 100%; text-align: center; background: #bcbcbc">
                            <p style="font-weight: bold; font-size: 12px; margin: 0">
                                COD:
                                <span>{{ $rawData['payment_type'] === 'cod' ? $rawData['price'] : 0 }}</span>
                                <span style="font-size: 8px; font-weight: bold">SAR</span>
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="order-label-section" style="height: 85px; overflow: hidden">
            <table style="width: 100%; height: 100%">
                <tbody>
                    <tr>
                        <td style="width: 50%; text-align: left; vertical-align: middle">
                            <p style="margin: 2px 0; font-size: 12px">
                                <span style="font-weight: bold; margin: 2px 0">Date:</span>
                                {{ now()->format('d-m-Y H:i:s') }}
                            </p>
                        </td>
                        <td style="width: 50%; text-align: left; vertical-align: middle">
                            <p style="margin: 2px 0; font-size: 12px">
                                <span style="font-weight: bold">Ref1 #</span>
                                {{ $rawData['awb_reference'] ?? 'N/A' }}
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" style="width: 100%; text-align: left; vertical-align: top">
                            <p style="margin: 2px 0; font-size: 12px">
                                <span style="font-weight: bold; margin: 2px 0">Description:</span><br />
                                {{ $rawData ['description'] }}
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="order-label-section" style="height: 80px; overflow: hidden">
            <table style="width: 100%; height: 100%">
                <tbody>
                    <tr>

                        <td style="width: 200px; text-align: center; vertical-align: middle; height: 100%">
                            <img src="data:image/png;base64,{!! DNS1D::getBarcodePNG($currentPage == 1 ? $item->Barcode: ($item->ItemPiecesResponse[$currentPage - 2]?->PieceBarcode ?? ''), 'C128', 180, 60) !!}" alt="barcode"
                                style="width: 180px; height: 60px" />
                            <br /><span style="font-size: 9px">{{ $currentPage == 1 ? $item->Barcode: ($item->ItemPiecesResponse[$currentPage - 2]?->PieceBarcode ?? '') }}</span>
                        </td>

                        {{--
                            <td style="width: 200px; text-align: center; vertical-align: middle; height: 100%">
        <img src="data:image/png;base64,{!! base64_encode(DNS1D::getBarcodePNG($item->Barcode, 'C128')) !!}"
             alt="barcode"
             style="width: 180px; height: 60px" />
        <br />
        <span style="font-size: 9px">{{ $item->Barcode }}</span>
    </td>

                        --}}

                        {{-- <td style="width: 100%; height: 100%; text-align: center">
                            <img src="https://i.postimg.cc/jdfKbx1z/barcode.png" alt="barcode"
                                style="height: 70px; max-width: 100%" />
                        </td> --}}
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>
