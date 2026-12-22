@extends('backend.layouts.pad-document')

@section('doc-title', 'Delivery Challan')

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
                            <th style="width: 8%;">SL</th>
                            <th style="width: 40%;">Product</th>
                            <th class="text-right" style="width: 14%;">Unit</th>
                            <th class="text-right" style="width: 19%;">Total Bag</th>
                            <th class="text-right" style="width: 19%;">Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $totalQty = 0;
                            $totalBag = 0;
                        @endphp
                        @foreach ($invoice->details as $detail)
                            @php
                                $totalQty += $detail->qty;
                                $totalBag += ($detail->qty ?? 0) / ($detail->product->box ?? 1);
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ optional($detail->product)->getRawOriginal('name') ?? 'N/A' }}</td>
                                <td class="text-right">
                                    @php
                                        $unit = DB::table('products')
                                            ->select('unit_id', 'product_units.name')
                                            ->where('products.id', $detail->product_id)
                                            ->join('product_units', 'product_units.id', '=', 'products.unit_id')
                                            ->first();
                                    @endphp
                                    {{ $unit->name ?? 'N/A' }}
                                </td>
                                <td class="text-right">{{ ($detail->qty ?? 0) / ($detail->product->box ?? 1) }}</td>
                                <td class="text-right">{{ $detail->qty ?? 'N/A' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" style="text-align: right">TOTAL</th>
                            <th style="text-align: right">{{ $totalBag }}</th>
                            <th class="text-right">{{ $totalQty }}</th>
                        </tr>
                    </tfoot>
                </table>
            </section>
        </td>
    </tr>

    <tr>
        <td>
            <section class="attachments px-3">
                <h3>Terms & Condition:</h3>
                <ul>
                    <li>Product unload by factory.</li>
                    <li>Product Should be checked before received</li>
                    <li>Challan should be checked before received.</li>
                </ul>
            </section>
        </td>
    </tr>

    @include('backend.pad.prepared-received')
@endsection
