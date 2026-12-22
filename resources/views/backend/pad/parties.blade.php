{{-- Supplied By / Supplied For block. Needs $invoice and $companyInfo. --}}
<tr>
    <td>
        <section class="supplier-customer px-3">
            <div class="supplier" style="border-right: 1px solid;">
                <h5>Supplied By:</h5>
                <p><strong>{{ $companyInfo->company_name }}</strong></p>
                <p><strong>Office Address:</strong> {{ $companyInfo->address }}</p>
                <p><strong>Factory & Warehouse:</strong> {{ $invoice->warehouse->address ?? $invoice->branch->address }}
                </p>
            </div>


            <div class="customer">
                <h5>Supplied For:</h5>
                <p><strong>Customer:</strong>
                    {{ optional(optional($invoice->customer)->accountable)->co_name ?? ($invoice->customer->account_name ?? '') }}
                </p>
                <p><strong>Address:</strong>
                    {{ optional(optional($invoice->customer)->accountable)->address ?? '' }}
                </p>
            </div>
        </section>
    </td>
</tr>
