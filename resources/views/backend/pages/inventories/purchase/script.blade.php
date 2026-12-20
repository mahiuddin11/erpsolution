<script type="text/javascript">
    let table = $('#systemDatatable').DataTable({
        "processing": true,
        "serverSide": true,
        "order": [
            [0, 'desc']
        ],

        "ajax": {
            "url": "{{ route('inventorySetup.purchase.dataProcessingPurchase') }}",
            "dataType": "json",
            "type": "GET",
            "data": {
                "_token": "<?= csrf_token() ?>"
            }
        },
        "columns": [{
                "data": "id",
                "orderable": true
            },
            {
                "data": "invoice_no",
                "orderable": true,
                "searchable": true,
            },
            {
                "data": "date",
                "orderable": true
            },
            {
                "data": "branch",
                "orderable": true,
                "searchable": true,

            },
            {
                "data": "warehouse",
                "orderable": true,
                "searchable": true,

            },
            {
                "data": "supplier",
                "orderable": true,
                "orderable": false,
                "searchable": true,
            },

            {
                "data": "quantity",
                "orderable": true
            },
            // {
            //     "data": "subtotal",
            //     "orderable": true
            // },
            {
                "data": "grand_total",
                "orderable": true
            },
            {
                "data": "discount",
                "orderable": true
            },

            {
                "data": "net_total",
                "orderable": true
            },

            {
                "data": "payment_type",
                "orderable": true,
                "searchable": true,
            },
            {
                "data": "payment",
                "orderable": true,
                "searchabe": true
            },
            {
                "data": "status",
                "orderable": false,
                "class": 'text-nowrap',
                "searchable": true,
            },
            {
                "data": "created_by",
                "orderable": false,
                "class": 'text-nowrap',
                "searchable": true,
            },
            {
                "data": "action",
                "class": 'text-nowrap',
                "searchable": false,
                "orderable": false
            },
        ],

        "fnDrawCallback": function() {
            $("[name='my-checkbox']").bootstrapSwitch({
                size: "small",
                onColor: "success",
                offColor: "danger"
            });
        },

    });


    var buttons = new $.fn.dataTable.Buttons(table, {
        buttons: [
            'copyHtml5',
            'excelHtml5',
            'csvHtml5',
            'pdfHtml5',
            'print',
        ]
    }).container().appendTo($('#buttons'));
</script>
