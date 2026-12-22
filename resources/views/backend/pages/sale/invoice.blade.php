@extends('backend.layouts.pad-document')

@section('doc-title', 'INVOICE')
@section('doc-card-title', 'Sales Invoice')
@section('doc-page-title', 'Sale')

@section('doc-body')
    <tr>
        <td>
            <section class="invoice-details px-3">
                <div class="invoice-info">
                    <table class="table-borderless" style="width: 100%; border-collapse: collapse; border: none;">
                        <tr>
                            <td width="150px;"><strong>Date:</strong></td>
                            <td width="5px;"><strong>:</strong></td>
                            <td>{{ $invoice->date }}</td>
                        </tr>
                        <tr>
                            <td><strong>Invoice No:</strong></td>
                            <td><strong>:</strong></td>
                            <td>{{ $invoice->invoice_no ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Challan No:</strong></td>
                            <td><strong>:</strong></td>
                            <td>{{ str_replace('SV', 'CN', $invoice->invoice_no ?? 'N/A') }}</td>
                        </tr>
                        <tr>
                            <td><strong>PO No:</strong></td>
                            <td><strong>:</strong></td>
                            <td>{{ $invoice->po_invoice }}</td>
                        </tr>
                        <tr>
                            <td><strong>PO Date:</strong></td>
                            <td><strong>:</strong></td>
                            <td>{{ $invoice->po_date }}</td>
                        </tr>
                    </table>
                </div>
            </section>
        </td>
    </tr>

    @include('backend.pad.parties')

    <tr>
        <td>
            <section class="product-table no-page-break px-3">
                <table>
                    <thead>
                        <tr>
                            <th>SN</th>
                            <th>Product Name</th>
                            <th>Quantity</th>
                            <th>Vat</th>
                            <th>Unit Price (Tk)</th>
                            <th>Total Price (Tk)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $totalQty = 0;
                            $totalUp = 0;
                            $totalPrice = 0;
                        @endphp

                        @foreach ($invoice->details as $detail)
                            @php
                                $totalQty += $detail->qty;
                                $totalUp += $detail->rate;
                                $totalPrice += $detail->price;
                                $subtotal = number_format($totalPrice, 2);
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $detail->product->name ?? 'N/A' }}</td>
                                <td class="text-center">{{ $detail->qty ?? 'N/A' }}
                                    {{ optional(optional(optional($detail)->product)->unit)->name ?? 'N/A' }}
                                </td>
                                <td class="text-center">{{ $detail->vat ?? '0' }}</td>
                                <td class="text-right">{{ number_format($detail->rate, 2) ?? '0' }}
                                </td>
                                <td class="text-right">
                                    {{ number_format($detail->price, 2) ?? 'N/A' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="1" style="text-align: center">TOTAL</th>
                            <th class="text-right"></th>
                            <th class="text-center">{{ number_format($totalQty, 2) }}</th>
                            <th class="text-right"></th>
                            <th class="text-right"></th>
                            <!--{{ number_format($totalUp, 2) }}-->
                            <th class="text-right"></th>
                            <!--{{ $subtotal }}-->
                        </tr>
                        @if ($invoice->discount)
                            <tr>
                                <td colspan="2"></td>
                                <th class="text-right"></th>
                                <th class="text-right"></th>
                                <th style="text-align:right;">Discount ( - ):</th>
                                <td style="text-align:right">
                                    <b>{{ number_format($invoice->discount, 2) ?? 0 }}</b>
                                </td>
                            </tr>
                        @endif
                        @if ($invoice->carrying_cost)
                            <tr>
                                <td colspan="2"></td>
                                <th class="text-right"></th>
                                <th class="text-right"></th>
                                <th style="text-align:right;">Carrying Cost ( + ):</th>
                                <td style="text-align:right">
                                    <b>{{ number_format($invoice->carrying_cost, 2) ?? 0 }}</b>
                                </td>
                            </tr>
                        @endif
                        @if ($invoice->labor_bill)
                            <tr>
                                <td colspan="2"></td>
                                <th class="text-right"></th>
                                <th class="text-right"></th>
                                <th style="text-align:right;">Labor bill ( + ):</th>
                                <td style="text-align:right">
                                    <b>{{ number_format($invoice->labor_bill, 2) ?? 0 }}</b>
                                </td>
                            </tr>
                        @endif
                        <tr>
                            <td colspan="2"></td>
                            <th class="text-right"></th>
                            <th class="text-right"></th>
                            <th style="text-align:right;">Total Payable Amount:</th>
                            <td style="text-align:right">
                                <b>{{ number_format($invoice->net_total, 2) ?? 0 }}</b>
                            </td>
                        </tr>
                        <tr>


                            <th colspan="6">
                                <b>In Words :</b>
                                {{ numberToWords((int) str_replace(',', '', $invoice->net_total)) }}
                            </th>

                        </tr>
                        {{-- <tr>
                        <td colspan="6"><b>Note :</b> {{ $invoice->narration ?? 'N/A' }}</td>
                    </tr> --}}
                    </tfoot>
                </table>
            </section>
        </td>
    </tr>

    <tr>
        <td>
            <section class="attachments px-3">
                <h3>Attachments:</h3>
                <ul>
                    <li>Purchase Order</li>
                    <li>Received Challan</li>
                    <li>Beneficiary's Bank Information as Following:
                        {{ $companyInfo->company_name }}</li>
                </ul>
            </section>
        </td>
    </tr>

    @include('backend.pad.prepared-received')
@endsection
