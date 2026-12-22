{{-- Prepared By / Received By block. Needs $invoice. --}}
<tr>
    <td>
        <div class="row table-borderless prepared-received-section no-page-break">
            <div class="col-md-6 prepared-by">
                <h3>Prepared By:</h3>
                <table class="custom-table" style="width: 100%; border-collapse: collapse; border: none;">
                    <tr>
                        <td><strong>Name</strong></td>
                        <td>:</td>
                        <td>{{ $invoice->user->name ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Mobile</strong></td>
                        <td>:</td>
                        <td>{{ $invoice->user->phone ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Mail</strong></td>
                        <td>:</td>
                        <td>{{ $invoice->user->email ?? 'N/A' }}</td>
                    </tr>
                </table>
            </div>

            <div class="col-md-6 received-by">
                <h3>Received By:</h3>
                <p class="signature-line"></p>
            </div>
        </div>
    </td>
</tr>
