<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * account_transactions table-e voucher_date check + correction.
 *
 * Chalano:
 *   php artisan voucher-date:fix           -> shudhu check, kichu change hobe na
 *   php artisan voucher-date:fix --fix     -> check dekhe confirm niye correction
 *   php artisan voucher-date:fix --fix --force -> confirm chara correction
 *
 * table_id mapping (live data diye verify kora, 2026-12-12):
 *   debit_voucher / credit_voucher / purchase / sale / sales_return = header id
 *   journal_voucher / contra_voucher = details id (details hoye header-e jete hoy)
 */
class FixVoucherDateCommand extends Command
{
    protected $signature = 'voucher-date:fix
                            {--fix : Apply correction (default: check only)}
                            {--force : Skip confirmation prompt}';

    protected $description = 'Check account_transactions.voucher_date against source vouchers, optionally fix it';

    /** type => [join sql, source date expression] */
    private array $sources = [
        'debit_voucher'   => ['JOIN dabit_vouchers v ON v.id = t.table_id', 'v.date'],
        'credit_voucher'  => ['JOIN credit_vouchers v ON v.id = t.table_id', 'v.date'],
        'purchase'        => ['JOIN purchases v ON v.id = t.table_id', 'v.date'],
        'sale'            => ['JOIN sales v ON v.id = t.table_id', 'v.date'],
        'journal_voucher' => ['JOIN journal_voucher_details d ON d.id = t.table_id JOIN journal_vouchers v ON v.id = d.journal_voucher_id', 'v.date'],
        'contra_voucher'  => ['JOIN contra_voucher_details d ON d.id = t.table_id JOIN contra_vouchers v ON v.id = d.contra_voucher_id', 'v.date'],
        'sales_return'    => ['JOIN sale_returns v ON v.id = t.table_id', 'v.return_date'],
    ];

    public function handle(): int
    {
        $this->info('=== Voucher Date Check ===');
        $this->printTable($this->checkAll());

        if (! $this->option('fix')) {
            $this->comment('Check only - nothing was changed.');
            $this->comment('To apply correction run: php artisan voucher-date:fix --fix');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Apply correction based on the check above?')) {
            $this->warn('Correction cancelled.');

            return self::SUCCESS;
        }

        $this->info('=== Applying correction ===');
        foreach ($this->sources as $type => [$join, $dateExpr]) {
            try {
                $affected = DB::affectingStatement(
                    "UPDATE account_transactions t {$join}
                     SET t.voucher_date = {$dateExpr}
                     WHERE t.type = ? AND (t.voucher_date IS NULL OR t.voucher_date <> {$dateExpr})",
                    [$type]
                );
                $this->line("{$type}: {$affected} row(s) corrected");
            } catch (\Throwable $e) {
                $this->error("{$type}: correction failed - " . $e->getMessage());
            }
        }

        // Source map-e nai emon type / source paoa jayni emon row: created_at-er tarikh
        $fallback = DB::affectingStatement(
            'UPDATE account_transactions SET voucher_date = DATE(created_at) WHERE voucher_date IS NULL'
        );
        $this->line("fallback (from created_at): {$fallback} row(s)");

        $this->info('=== Check after correction ===');
        $this->printTable($this->checkAll());

        return self::SUCCESS;
    }

    private function checkAll(): array
    {
        $rows = [];

        foreach ($this->sources as $type => [$join, $dateExpr]) {
            try {
                $r = DB::selectOne(
                    "SELECT COUNT(*) AS joined_total,
                            SUM(CASE WHEN t.voucher_date = {$dateExpr} THEN 1 ELSE 0 END) AS matched,
                            SUM(CASE WHEN t.voucher_date IS NULL THEN 1 ELSE 0 END) AS null_vd,
                            SUM(CASE WHEN t.voucher_date IS NOT NULL AND t.voucher_date <> {$dateExpr} THEN 1 ELSE 0 END) AS mismatched
                     FROM account_transactions t {$join}
                     WHERE t.type = ?",
                    [$type]
                );
                $totalAll = DB::table('account_transactions')->where('type', $type)->count();

                $rows[] = [
                    'type'       => $type,
                    'total'      => $totalAll,
                    'matched'    => (int) $r->matched,
                    'null'       => (int) $r->null_vd,
                    'mismatched' => (int) $r->mismatched,
                    'no_source'  => $totalAll - (int) $r->joined_total,
                ];
            } catch (\Throwable $e) {
                $rows[] = [
                    'type' => $type, 'total' => '-', 'matched' => '-',
                    'null' => '-', 'mismatched' => '-', 'no_source' => 'table missing',
                ];
            }
        }

        // Source map-e nai emon type gulo
        $others = DB::table('account_transactions')
            ->whereNotIn('type', array_keys($this->sources))
            ->selectRaw('type, COUNT(*) AS total, SUM(CASE WHEN voucher_date IS NULL THEN 1 ELSE 0 END) AS null_vd')
            ->groupBy('type')
            ->get();

        foreach ($others as $o) {
            $rows[] = [
                'type'       => $o->type . ' (fallback)',
                'total'      => (int) $o->total,
                'matched'    => '-',
                'null'       => (int) $o->null_vd,
                'mismatched' => '-',
                'no_source'  => '-',
            ];
        }

        return $rows;
    }

    private function printTable(array $rows): void
    {
        $this->table(
            ['Type', 'Total', 'Matched', 'Null (empty)', 'Mismatched (wrong date)', 'No source'],
            array_map(
                fn ($r) => [$r['type'], $r['total'], $r['matched'], $r['null'], $r['mismatched'], $r['no_source']],
                $rows
            )
        );

        $bad = 0;
        foreach ($rows as $r) {
            foreach (['null', 'mismatched', 'no_source'] as $k) {
                if (is_int($r[$k])) {
                    $bad += $r[$k];
                }
            }
        }

        if ($bad === 0) {
            $this->info('All rows matched - voucher_date is correct.');
        } else {
            $this->warn("Total {$bad} row(s) not matching (empty + wrong date + no source).");
        }
    }
}
