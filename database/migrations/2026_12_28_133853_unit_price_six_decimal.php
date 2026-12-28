<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        //
        $columns = [
            // table => nullable?
            'purchases_details'               => true,
            'supplier_select_prices'          => false, // purchases_price column
            'purchase_order_details'          => true,
            'grn_details'                     => true,
            'stocks'                          => true,
            'purchase_return_details'         => false,
            'sale_return_details'             => false,
            'pr_details'                      => true,
            'project_requisition_details'     => true,
            'project_transfer_details'        => true,
            'transfer_details'                => true,
            'stock_ajdustment_detailsts'      => true,
            'product_opening_stock_details'   => true,
        ];

        foreach ($columns as $table => $nullable) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $column = $table === 'supplier_select_prices' ? 'purchases_price' : 'unit_price';

            if (!Schema::hasColumn($table, $column)) {
                continue;
            }

            $null = $nullable ? 'NULL' : 'NOT NULL';
            DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` DECIMAL(15,6) {$null}");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
        $columns = [
            'purchases_details'               => true,
            'supplier_select_prices'          => false,
            'purchase_order_details'          => true,
            'grn_details'                     => true,
            'stocks'                          => true,
            'purchase_return_details'         => false,
            'sale_return_details'             => false,
            'pr_details'                      => true,
            'project_requisition_details'     => true,
            'project_transfer_details'        => true,
            'transfer_details'                => true,
            'stock_ajdustment_detailsts'      => true,
            'product_opening_stock_details'   => true,
        ];

        foreach ($columns as $table => $nullable) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $column = $table === 'supplier_select_prices' ? 'purchases_price' : 'unit_price';

            if (!Schema::hasColumn($table, $column)) {
                continue;
            }

            $null = $nullable ? 'NULL' : 'NOT NULL';
            DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` DECIMAL(15,2) {$null}");
        }
    }
    
};
