<?php

// use Illuminate\Support\Facades\Artisan;

use App\Http\Controllers\Api\HrmDashboardApiController;
use App\Http\Controllers\Api\HrmDashboardApiController as ApiHrmDashboardApiController;
use App\Http\Controllers\Backend\ActivityLogs\ActivityLogsController;
use App\Http\Controllers\Backend\Hrm\AttendanceController;
use App\Http\Controllers\Backend\InventorySetup\StockReportController;
use App\Http\Controllers\Backend\Settings\ContraVoucherController;
use App\Http\Controllers\Backend\Settings\WarehousesController;
use App\Http\Controllers\Backend\Settings\CreditVoucherController;
use App\Http\Controllers\Backend\Settings\DabitVoucherController;
use App\Http\Controllers\Backend\Settings\JournalVoucherController;
use App\Http\Controllers\Backend\Settings\OpeningController;
use App\Http\Controllers\Backend\Test\ZktecoSyncController;
use App\Http\Controllers\LedgerMergeController;
use App\Http\Controllers\Backend\Settings\TestPaymentVoucherController;
use App\Models\Accounts;
use App\Models\Customer;
use App\Models\Employee;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Rats\Zkteco\Lib\ZKTeco;
use App\Jobs\ZktecoSetUser;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\Backend\Dashboard\HrmDashboardController;
use App\Http\Controllers\Backend\Dashboard\FinanceDashboardController;
use App\Http\Controllers\Backend\Dashboard\HomeController;
use App\Http\Controllers\Backend\Dashboard\StoreDashboardController;
use App\Http\Controllers\Backend\Dashboard\ProcurementDashboardController;
use App\Http\Controllers\Backend\Dashboard\ProjectDashboardController;
use App\Http\Controllers\Backend\Dashboard\ManagementDashboardController;
use App\Http\Controllers\Backend\Dashboard\PosDashboardController;
use App\Http\Controllers\Backend\Settings\AccountsController;
use App\Http\Controllers\Backend\Settings\BranchController;
use App\Http\Controllers\Backend\Settings\ChartOfAccountTreeController;
use App\Http\Controllers\Backend\Settings\SmsSettingController;
use App\Http\Controllers\Backend\Usermanage\UserController;

//use App\Http\Controllers\AttendanceController;

/*
  |--------------------------------------------------------------------------
  | Web Routes
  |--------------------------------------------------------------------------
  |
  | Here is where you can register web routes for your application. These
  | routes are loaded by the RouteServiceProvider within a group which
  | contains the "web" middleware group. Now create something great!
  |
 */

Route::get('/', function () {
    return view('frontant.login');
})->middleware('guest');


Route::get('zkteco-sync', [ZktecoSyncController::class, 'index'])->name('hrm.zkteco-sync.index');
Route::get('zkteco-sync/{id}/check', [ZktecoSyncController::class, 'check'])->name('hrm.zkteco-sync.check');
Route::post('zkteco-sync/{id}/confirm', [ZktecoSyncController::class, 'confirm'])->name('hrm.zkteco-sync.confirm');
Route::post('zkteco-sync/{id}/apply-correction', [ZktecoSyncController::class, 'applyCorrection'])
    ->name('hrm.zkteco-sync.apply-correction');

Route::get('/create-employee', function () {

    $employee = Employee::find(216);

    dd($employee);

    $token = zktecoGetToken();
    if (!$token) {
        return "Error: Token not retrieved!";
    }

    $url = env("ZKTECO_IP") . "/personnel/api/employees/{$employee->id_card}/";

    $response = Http::withHeaders([
        'Authorization' => "Token $token",
        'Content-Type'  => 'application/json',
    ])->get($url);

    // Employee NOT found → create
    if ($response->status() == 404) {

        $createResponse = createZKTecoEmployee([
            "emp_code" => $employee->id_card,
            "first_name" => $employee->am_name,
            "card_no" => $employee->id_card ?? '',
            "department" => 1,
            "hire_date" => $employee->join_date ?? '',
            "gender" => strtolower($employee->gender) == 'male' ? 'M' : 'F',
            "birthday" => $employee->dob ?? null,
            "mobile" => $employee->personal_phone ?? null,
            "address" => $employee->present_address ?? null,
            "email" => $employee->email ?? null,
            "enable_att" => true,
            "enable_holiday" => true,
            "area" => [2],
            "app_status" => 0,
            "app_role" => 1
        ]);
        $employee->device_id = $createResponse['id'] ?? 0;
        $employee->save();

        return [
            'message' => 'Employee created in ZKTeco',
            'data' => $createResponse
        ];
    }

    // Employee already exists
    return [
        'message' => 'Employee already exists',
        'data' => $response->json()
    ];
});

// Route::match(['get', 'post'], '/product-report', [StockreportController::class, 'productSummarayDemo']);

Route::match(['get', 'post'], '/product-stock-matching', [StockreportController::class, 'stockMatchingEngine']);
Route::post('/product-stock-matching/bulk-update', [StockreportController::class, 'bulkUpdateStockStatus']);


// ================== UPDATED VERSION  ==================
Route::match(['get', 'post'], '/cleare-data', function () {

    // ================== POST Request Handle ==================
    if (request()->isMethod('post')) {
        $tables = request('tables', []);
        $single_table = request('single_table');

        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            if ($single_table) {
                // Single Table Truncate
                if (!in_array($single_table, ['users', 'password_resets', 'migrations', 'failed_jobs', 'personal_access_tokens'])) {
                    DB::table($single_table)->truncate();
                    return back()->with('success', " টেবিল <b>{$single_table}</b> সফলভাবে Truncate করা হয়েছে!");
                }
            } else {
                // Multiple Tables Truncate
                if (empty($tables)) {
                    return back()->with('error', 'কোনো টেবিল সিলেক্ট করা হয়নি!');
                }

                foreach ($tables as $table) {
                    if (!in_array($table, ['users', 'password_resets', 'migrations', 'failed_jobs', 'personal_access_tokens'])) {
                        DB::table($table)->truncate();
                    }
                }
                return back()->with('success', ' নির্বাচিত টেবিলগুলো সফলভাবে Truncate করা হয়েছে!');
            }

            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        } catch (\Exception $e) {
            return back()->with('error', '❌ ত্রুটি: ' . $e->getMessage());
        }
    }

    // ================== GET Request - টেবিল লিস্ট সহ Row Count ==================
    $allTables = DB::select("SHOW TABLES");
    $tables = [];
    foreach ($allTables as $table) {
        $tableName = array_values((array)$table)[0];

        // প্রত্যেক টেবিলের রো কাউন্ট বের করা
        try {
            $count = DB::table($tableName)->count();
        } catch (\Exception $e) {
            $count = 'N/A';
        }

        $tables[] = [
            'name' => $tableName,
            'count' => $count
        ];
    }

    // সার্চ ফিল্টার
    $search = request('search');
    if ($search) {
        $tables = array_filter($tables, function ($table) use ($search) {
            return stripos($table['name'], $search) !== false;
        });
    }

?>
    <!DOCTYPE html>
    <html lang="bn">

    <head>
        <meta charset="UTF-8">
        <title>Database Truncate Tool - Development Only</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                background: #f8f9fa;
                padding: 20px;
            }

            .container {
                max-width: 1100px;
                margin: auto;
                background: white;
                padding: 25px;
                border-radius: 10px;
                box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            }

            input[type="text"] {
                width: 100%;
                padding: 12px;
                font-size: 16px;
                margin-bottom: 15px;
                border: 1px solid #ccc;
                border-radius: 5px;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 10px;
            }

            th,
            td {
                padding: 12px;
                text-align: left;
                border-bottom: 1px solid #ddd;
            }

            th {
                background: #343a40;
                color: white;
            }

            .row-count {
                font-weight: bold;
                color: #007bff;
            }

            .single-truncate-btn {
                padding: 6px 14px;
                background: #dc3545;
                color: white;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                font-size: 14px;
            }

            .single-truncate-btn:hover {
                background: #c82333;
            }

            .truncate-btn {
                padding: 12px 25px;
                background: #dc3545;
                color: white;
                border: none;
                border-radius: 6px;
                font-size: 16px;
                cursor: pointer;
                margin-top: 15px;
                display: none;
            }

            .truncate-btn.show {
                display: inline-block;
            }

            .alert {
                padding: 12px;
                margin: 15px 0;
                border-radius: 5px;
                font-weight: bold;
            }

            .success {
                background: #d4edda;
                color: #155724;
            }

            .error {
                background: #f8d7da;
                color: #721c24;
            }
        </style>
    </head>

    <body>
        <div class="container">
            <h2>🗑️ ডেটাবেস Truncate টুল (শুধু ডেভেলপমেন্টের জন্য)</h2>

            <?php if (session('success')): ?>
                <div class="alert success"><?= session('success') ?></div>
            <?php endif; ?>
            <?php if (session('error')): ?>
                <div class="alert error"><?= session('error') ?></div>
            <?php endif; ?>

            <!-- সার্চ -->
            <form method="GET">
                <input type="text" name="search" placeholder="টেবিল খুঁজুন..." value="<?= htmlspecialchars($search ?? '') ?>" autofocus>
            </form>

            <form method="POST" id="bulkForm">
                <?= csrf_field() ?>

                <table>
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="selectAll" onclick="toggleAll(this)"></th>
                            <th>টেবিলের নাম</th>
                            <th>ডেটা সংখ্যা</th>
                            <th>একক অপারেশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tables as $table): ?>
                            <tr>
                                <td><input type="checkbox" name="tables[]" value="<?= $table['name'] ?>" class="table-checkbox" onchange="checkSelection()"></td>
                                <td><strong><?= $table['name'] ?></strong></td>
                                <td class="row-count"><?= number_format($table['count']) ?> টি</td>
                                <td>
                                    <!-- Single Table Truncate Button -->
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('আপনি কি নিশ্চিত যে টেবিল <?= $table['name'] ?> এর সব ডেটা Truncate করতে চান?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="single_table" value="<?= $table['name'] ?>">
                                        <button type="submit" class="single-truncate-btn">Truncate</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <button type="submit" class="truncate-btn" id="bulkTruncateBtn">
                    🗑️ SELECTED TABLES TRUNCATE করুন
                </button>
            </form>
        </div>

        <script>
            function toggleAll(source) {
                document.querySelectorAll('.table-checkbox').forEach(checkbox => {
                    checkbox.checked = source.checked;
                });
                checkSelection();
            }

            function checkSelection() {
                const selected = document.querySelectorAll('.table-checkbox:checked').length;
                const btn = document.getElementById('bulkTruncateBtn');
                btn.classList.toggle('show', selected > 0);
            }
        </script>
    </body>

    </html>
<?php
});



// Route::resource('attends',  AttendanceController::class);
Route::resource('attends', '\\' . AttendanceController::class);
// Route::get('/attends', [AttendanceController::class], 'index');

// Route::get('/lenk', function () {
//     Artisan::call('storage:link');
// });

Route::group(['prefix' => 'auth'], function () {
    Auth::routes();
});

Route::get('/comparison', function () {

    $jan = 110;
    $feb = 110;
    $change = monthPercentageChange($jan, $feb);

    if ($change > 0) {
        return "↑ " . $change . "% Up from last month";
    } elseif ($change < 0) {
        return "↓ " . abs($change) . "% Down from last month";
    } else {
        return "0";
    }
});


Route::get('/attendance', 'ZktecoController@zktectoAttendance');
Route::get('/attendance/store', 'ZktecoController@storeAtten');
Route::get('/attendance/reset/{id?}', 'ZktecoController@reset');
Route::group(['prefix' => 'admin', 'namespace' => 'Backend'], function () {

    Route::group(['middleware' => ['web', 'auth'], 'namespace' => 'Dashboard'], function () {

        Route::get('/dashboard/hrm', [HrmDashboardController::class, 'index'])->name('dashboard.hrm');
        Route::get('/dashboard/inventory', [StoreDashboardController::class, 'index'])->name('dashboard.inventory');
        Route::get('/dashboard/finance', [FinanceDashboardController::class, 'index'])->name('dashboard.finance');
        Route::get('/dashboard/pos', [PosDashboardController::class, 'index'])->name('dashboard.pos');
        // Route::get('/dashboard/procurement', [ProcurementDashboardController::class, 'index'])->name('dashboard.procurement');
        Route::get('/dashboard/project', [ProjectDashboardController::class, 'index'])->name('dashboard.project');
        // Route::get('/dashboard/management', [ManagementDashboardController::class, 'index'])->name('dashboard.management');
        Route::get('/home', [HomeController::class, 'index'])->name('home');
    });

    Route::group(['middleware' => ['web', 'auth'], 'namespace' => 'Backend\ActivityLog'], function () {
        Route::get('/activity-log-list', [ActivityLogsController::class, 'index'])->name('activitylog.index');
        Route::get('/activity-log-dataprocessing', [ActivityLogsController::class, 'dataProcessing'])->name('activitylog.dataProcessingActivity');
    });


    Route::group(['middleware' => ['web', 'auth'], 'namespace' => 'Settings'], function () {

        //Commission Role crud operation start
        Route::get('/settings-commissionRules-list', 'CommissionRulesController@index')->name('settings.commissionRules.index');
        Route::get('/dataProcessing-commissionRules', 'CommissionRulesController@dataProcessing')->name('settings.commissionRules.dataProcessing');
        Route::get('/settings-commissionRules-create', 'CommissionRulesController@create')->name('settings.commissionRules.create');
        Route::post('/settings-commissionRules-store', 'CommissionRulesController@store')->name('settings.commissionRules.store');
        Route::get('/settings-commissionRules-edit/{id}', 'CommissionRulesController@edit')->name('settings.commissionRules.edit');
        Route::get('/settings-commissionRules-show/{id}', 'CommissionRulesController@show')->name('settings.commissionRules.show');
        Route::post('/settings-commissionRules-update/{id}', 'CommissionRulesController@update')->name('settings.commissionRules.update');
        Route::get('/settings-commissionRules-delete/{id}', 'CommissionRulesController@destroy')->name('settings.commissionRules.destroy');
        //Commission Role crud operation end

        //branch crud operation start
        Route::get('/settings-branch-list', 'BranchController@index')->name('settings.branch.index');
        Route::get('/dataProcessingBranch', 'BranchController@dataProcessingBranch')->name('settings.branch.dataProcessingBranch');
        Route::get('/settings-branch-create', 'BranchController@create')->name('settings.branch.create');
        Route::get('/settings-get-sub-warehouses/{branch}', 'BranchController@getSubWare')->name('settings.sub.warehouses');
        Route::post('/settings-branch-store', 'BranchController@store')->name('settings.branch.store');
        Route::get('/settings-branch-edit/{id}', 'BranchController@edit')->name('settings.branch.edit');
        Route::get('/settings-branch-show/{id}', 'BranchController@show')->name('settings.branch.show');
        Route::post('/settings-branch-update/{id}', 'BranchController@update')->name('settings.branch.update');
        Route::get('/settings-branch-delete/{id}', 'BranchController@destroy')->name('settings.branch.destroy');
        Route::get('/settings-branch-status/{id}/{status}', [BranchController::class, 'statusUpdate'])->name('settings.branch.status');
        //branch crud operation end

        //Warehouses crud operation start
        Route::get('/settings-warehouses-list', [WarehousesController::class, 'index'])->name('settings.warehouses.index');
        Route::get('/dataProcessingWarehouses', [WarehousesController::class, 'dataProcessingBranch'])->name('settings.warehouses.dataProcessingWarehouses');
        Route::get('/settings-warehouses-create', [WarehousesController::class, 'create'])->name('settings.warehouses.create');
        Route::post('/settings-warehouses-store', [WarehousesController::class, 'store'])->name('settings.warehouses.store');
        Route::get('/settings-warehouses-edit/{id}', [WarehousesController::class, 'edit'])->name('settings.warehouses.edit');
        Route::get('/settings-warehouses-show/{id}', [WarehousesController::class, 'show'])->name('settings.warehouses.show');
        Route::post('/settings-warehouses-update/{id}', [WarehousesController::class, 'update'])->name('settings.warehouses.update');
        Route::get('/settings-warehouses-delete/{id}', [WarehousesController::class, 'destroy'])->name('settings.warehouses.destroy');
        Route::get('/settings-warehouses-status/{id}/{status}', [WarehousesController::class, 'statusUpdate'])->name('settings.warehouses.status');
        //Warehouses crud operation end

        //store crud operation start
        Route::get('/settings-store-list', 'StoreController@index')->name('settings.store.index');
        Route::get('/dataProcessingStore', 'StoreController@dataProcessingStore')->name('settings.store.dataProcessingStore');
        Route::get('/settings-store-create', 'StoreController@create')->name('settings.store.create');
        Route::post('/settings-store-store', 'StoreController@store')->name('settings.store.store');
        Route::get('/settings-store-edit/{id}', 'StoreController@edit')->name('settings.store.edit');
        Route::get('/settings-store-show/{id}', 'StoreController@show')->name('settings.store.show');
        Route::post('/settings-store-update/{id}', 'StoreController@update')->name('settings.store.update');
        Route::get('/settings-store-delete/{id}', 'StoreController@destroy')->name('settings.store.destroy');
        Route::get('/settings-store-status/{id}/{status}', 'StoreController@statusUpdate')->name('settings.store.status');
        //store crud operation end

        //navigation crud operation start
        Route::get('/navigation', 'NavigationController@index')->name('setup.index');
        Route::get('/navigation-add', 'NavigationController@create')->name('setup.create');
        Route::post('/navigation-store', 'NavigationController@store')->name('setup.store');
        Route::get('/navigation-edit/{id}', 'NavigationController@edit')->name('setup.edit');
        Route::post('/navigation-edit/{id}', 'NavigationController@update')->name('setup.update');
        Route::delete('/navigation-delete/{id}', 'NavigationController@destroy')->name('setup.destroy');
        //navigation crud operation start

        //smpt crud operation start
        Route::get('/settings-smpt-list', 'SmtpController@index')->name('settings.smpt.index');
        Route::get('/dataProcessingSmpt', 'SmtpController@dataProcessingSmpt')->name('settings.smpt.dataProcessingSmpt');
        Route::get('/settings-smpt-create', 'SmtpController@create')->name('settings.smpt.create');
        Route::post('/settings-smpt-store', 'SmtpController@store')->name('settings.smpt.store');
        Route::get('/settings-smpt-edit/{id}', 'SmtpController@edit')->name('settings.smpt.edit');
        Route::get('/settings-smpt-show/{id}', 'SmtpController@show')->name('settings.smpt.show');
        Route::post('/settings-smpt-update/{id}', 'SmtpController@update')->name('settings.smpt.update');
        Route::get('/settings-smpt-delete/{id}', 'SmtpController@destroy')->name('settings.smpt.destroy');
        Route::get('/settings-smpt-status/{id}/{status}', 'SmtpController@statusUpdate')->name('settings.smpt.status');

        //Currency crud operation start
        Route::get('/settings-currency-list', 'CurrencyController@index')->name('settings.currency.index');
        Route::get('/dataProcessingCurrency', 'CurrencyController@dataProcessingCurrency')->name('settings.currency.dataProcessingCurrency');
        Route::get('/settings-currency-create', 'CurrencyController@create')->name('settings.currency.create');
        Route::post('/settings-currency-store', 'CurrencyController@store')->name('settings.currency.store');
        Route::get('/settings-currency-edit/{id}', 'CurrencyController@edit')->name('settings.currency.edit');
        Route::get('/settings-currency-show/{id}', 'CurrencyController@show')->name('settings.currency.show');
        Route::post('/settings-currency-update/{id}', 'CurrencyController@update')->name('settings.currency.update');
        Route::get('/settings-currency-delete/{id}', 'CurrencyController@destroy')->name('settings.currency.destroy');
        Route::get('/settings-currency-status/{id}/{status}', 'CurrencyController@statusUpdate')->name('settings.currency.status');
        //Currency crud operation end

        //language crud operation start
        Route::get('/settings-language-list', 'LanguageController@index')->name('settings.language.index');
        Route::get('/dataProcessingLanguage', 'LanguageController@dataProcessingLanguage')->name('settings.language.dataProcessingLanguage');
        Route::get('/settings-language-create', 'LanguageController@create')->name('settings.language.create');
        Route::post('/settings-language-store', 'LanguageController@store')->name('settings.language.store');
        Route::get('/settings-language-edit/{id}', 'LanguageController@edit')->name('settings.language.edit');
        Route::get('/settings-language-show/{id}', 'LanguageController@show')->name('settings.language.show');
        Route::post('/settings-language-update/{id}', 'LanguageController@update')->name('settings.language.update');
        Route::get('/settings-language-delete/{id}', 'LanguageController@destroy')->name('settings.language.destroy');
        Route::get('/settings-language-status/{id}/{status}', 'LanguageController@statusUpdate')->name('settings.language.status');
        //language crud operation end

        //company crud operation start
        Route::get('/settings-company-list', 'CompanyController@index')->name('settings.company.index');
        Route::get('/dataProcessingCompany', 'CompanyController@dataProcessingCompany')->name('settings.company.dataProcessingCompany');
        Route::get('/settings-company-create', 'CompanyController@create')->name('settings.company.create');
        Route::post('/settings-company-store', 'CompanyController@store')->name('settings.company.store');
        Route::get('/settings-company-edit/{id}', 'CompanyController@edit')->name('settings.company.edit');
        Route::get('/settings-company-show/{id}', 'CompanyController@show')->name('settings.company.show');
        Route::post('/settings-company-update/{id}', 'CompanyController@update')->name('settings.company.update');
        Route::get('/settings-company-delete/{id}', 'CompanyController@destroy')->name('settings.company.destroy');
        Route::get('/settings-company-status/{id}/{status}', 'CompanyController@statusUpdate')->name('settings.company.status');
        //company crud operation end

        //fiscal_year crud operation start
        Route::get('/settings-fiscal_year-list', 'FiscalYearController@index')->name('settings.fiscal_year.index');
        Route::get('/dataProcessingFiscalYear', 'FiscalYearController@dataProcessingFiscalYear')->name('settings.fiscal_year.dataProcessingFiscalYear');
        Route::get('/settings-fiscal_year-create', 'FiscalYearController@create')->name('settings.fiscal_year.create');
        Route::post('/settings-fiscal_year-store', 'FiscalYearController@store')->name('settings.fiscal_year.store');
        Route::get('/settings-fiscal_year-edit/{id}', 'FiscalYearController@edit')->name('settings.fiscal_year.edit');
        Route::get('/settings-fiscal_year-show/{id}', 'FiscalYearController@show')->name('settings.fiscal_year.show');
        Route::post('/settings-fiscal_year-update/{id}', 'FiscalYearController@update')->name('settings.fiscal_year.update');
        Route::get('/settings-fiscal_year-delete/{id}', 'FiscalYearController@destroy')->name('settings.fiscal_year.destroy');
        Route::get('/settings-fiscal_year-status/{id}/{status}', 'FiscalYearController@statusUpdate')->name('settings.fiscal_year.status');
        //fiscal_year crud operation end

        //sms congigaretion operation start
        Route::get('setting-sms-config', [SmsSettingController::class, 'index'])->name('setting.sms.config');

        //sms congigaretion operation end

        //account crud operation start
        Route::get('/settings-account-list', [AccountsController::class, 'index'])->name('settings.account.index');
        Route::get('/dataProcessingAccount', [AccountsController::class, 'dataProcessingAccount'])->name('settings.account.dataProcessingAccount');
        Route::get('/settings-account-create', [AccountsController::class, 'create'])->name('settings.account.create');
        Route::post('/settings-account-store', [AccountsController::class, 'store'])->name('settings.account.store');
        Route::get('/settings-account-edit/{id}', [AccountsController::class, 'edit'])->name('settings.account.edit');
        Route::get('/settings-account-show/{id}', [AccountsController::class, 'show'])->name('settings.account.show');
        Route::post('/settings-account-update/{id}', [AccountsController::class, 'update'])->name('settings.account.update');
        Route::get('/settings-account-delete/{id}', [AccountsController::class, 'destroy'])->name('settings.account.destroy');
        Route::get('/settings-account-status/{id}/{status}', [AccountsController::class, 'statusUpdate'])->name('settings.account.status');
        //account crud operation end

        //coa tree start 
        Route::get('/settings-account-tree',  [ChartOfAccountTreeController::class, 'index'])->name('settings.coa.tree');
        Route::get('/settings-account-data',  [ChartOfAccountTreeController::class, 'treeData'])->name('settings.coa.tree.data');
        //coa tree end

        //account crud operation start
        Route::get('/settings-transfer-list', 'TransferController@index')->name('settings.transfer.index');
        Route::get('/dataProcessingBalanceTransfer', 'TransferController@dataProcessingBalanceTransfer')->name('settings.transfer.dataProcessingBalanceTransfer');
        Route::get('/settings-transfer-create', 'TransferController@create')->name('settings.transfer.create');
        Route::post('/settings-transfer-store', 'TransferController@store')->name('settings.transfer.store');
        Route::get('/settings-transfer-edit/{id}', 'TransferController@edit')->name('settings.transfer.edit');
        Route::get('/settings-transfer-show/{id}', 'TransferController@show')->name('settings.transfer.show');
        Route::post('/settings-transfer-update/{id}', 'TransferController@update')->name('settings.transfer.update');
        Route::get('/settings-transfer-delete/{id}', 'TransferController@destroy')->name('settings.transfer.destroy');
        Route::get('/settings-transfer-status/{id}/{status}', 'TransferController@statusUpdate')->name('settings.transfer.status');
        Route::get('/getAccountBalance', 'TransferController@getAccountBalance')->name('settings.transfer.checkBalance');
        //account crud operation end

        //Expance       crud operation start
        Route::get('/settings-expense-list', 'ExpenseController@index')->name('settings.expense.index');
        Route::get('/dataProcessingExpense', 'ExpenseController@dataProcessingExpense')->name('settings.expense.dataProcessingExpense');
        Route::get('/settings-expense-create', 'ExpenseController@create')->name('settings.expense.create');
        Route::get('/settings-expense-accountsearch', 'ExpenseController@accountsearch')->name('settings.expense.accountsearch');
        Route::post('/settings-expense-store', 'ExpenseController@store')->name('settings.expense.store');
        Route::get('/settings-expense-edit/{id}', 'ExpenseController@edit')->name('settings.expense.edit');
        Route::get('/settings-expense-show/{id}', 'ExpenseController@show')->name('settings.expense.show');
        Route::post('/settings-expense-update/{id}', 'ExpenseController@update')->name('settings.expense.update');
        Route::get('/settings-expense-delete/{id}', 'ExpenseController@destroy')->name('settings.expense.destroy');
        Route::get('/settings-expense-status/{id}/{status}', 'ExpenseController@statusUpdate')->name('settings.expense.status');
        Route::get('/getSubCategory', 'ExpenseController@getSubCategory')->name('settings.expense.getSubCategory');
        //account crud operation end

        //test paymet voucher start
            Route::get('/test-payment-voucher-list', [TestPaymentVoucherController::class, 'index'])->name('test.payment.voucher.index');
            Route::get('/test-payment-voucher-create', [TestPaymentVoucherController::class, 'create'])->name('test.payment.voucher.create');
            Route::post('/test-payment-voucher-store', [TestPaymentVoucherController::class, 'store'])->name('test.payment.voucher.store');
            Route::get('/test-payment-voucher-approve/{id}', [TestPaymentVoucherController::class, 'approve'])->name('test.payment.voucher.approve');
            Route::get('/test-payment-voucher-check-bill-by-bill', [TestPaymentVoucherController::class, 'checkBillByBill'])->name('test.payment.voucher.checkBillByBill');
            Route::any('/test-ledger-report', [TestPaymentVoucherController::class, 'testLedger'])->name('test.payment.voucher.ledger');
            Route::get('/test-voucher-show/{id}', [TestPaymentVoucherController::class, 'testVoucherShow'])->name('test.payment.voucher.show');
        //test paymet voucher end

        //Debit Voicher crud operation start
            Route::get('/settings-dabit-voucher-list', [DabitVoucherController::class, 'index'])->name('settings.dabit.voucher.index');
            Route::get('/dataProcessingDabitvoucher', [DabitVoucherController::class, 'dataProcessing'])->name('settings.dabit.voucher.dataProcessingDabitVoucher');
            Route::get('/settings-dabit-voucher-create', [DabitVoucherController::class, 'create'])->name('settings.dabit.voucher.create');
            Route::get('/settings-dabit-voucher-accountsearch', [DabitVoucherController::class, 'accountsearch'])->name('settings.dabit.voucher.accountsearch');
            Route::post('/settings-dabit-voucher-store', [DabitVoucherController::class, 'store'])->name('settings.dabit.voucher.store');
            Route::get('/settings-dabit-voucher-edit/{id}', [DabitVoucherController::class, 'edit'])->name('settings.dabit.voucher.edit');
            Route::get('/settings-dabit-voucher-show/{id}', [DabitVoucherController::class, 'show'])->name('settings.dabit.voucher.show');
            Route::get('/settings-dabit-voucher-approve/{id}', [DabitVoucherController::class, 'approve'])->name('settings.dabit.voucher.approve');
            Route::post('/settings-dabit-voucher-update/{id}', [DabitVoucherController::class, 'update'])->name('settings.dabit.voucher.update');
            Route::get('/settings-dabit-voucher-delete/{id}', [DabitVoucherController::class, 'destroy'])->name('settings.dabit.voucher.destroy');
            Route::get('/settings-dabit-voucher-singledestroy/{id}', [DabitVoucherController::class, 'singledestroy'])->name('settings.dabit.voucher.singledestroy');
            Route::get('/settings-dabit-voucher-status/{id}/{status}', [DabitVoucherController::class, 'statusUpdate'])->name('settings.dabit.voucher.status');
            Route::get('/getSubCategory', [DabitVoucherController::class, 'getSubCategory'])->name('settings.dabit.voucher.getSubCategory');
            Route::get('/settings-dabit-voucher-purchasevoucher', [DabitVoucherController::class, 'purchasevoucher'])->name('settings.dabit.voucher.purchasevoucher');
            Route::get('/settings-dabit-voucher-employeevoucher', [DabitVoucherController::class, 'employeevoucher'])->name('settings.dabit.voucher.employeevoucher');
            Route::get('/settings-dabit-voucher-customervoucher', [DabitVoucherController::class, 'customervoucher'])->name('settings.dabit.voucher.customervoucher');
            Route::get('/settings-check-bill-by-bill', [DabitVoucherController::class, 'checkBillByBill'])->name('settings.dabit.voucher.checkBillByBill');
        //Debit Voicher operation end
  
        //Credit Voicher crud operation start
        Route::get('/settings-credit-voucher-list', [CreditVoucherController::class, 'index'])->name('settings.credit.voucher.index');
        Route::get('/dataProcessingcreditvoucher', [CreditVoucherController::class, 'dataProcessing'])->name('settings.credit.voucher.dataProcessingDabitVoucher');
        Route::get('/settings-credit-voucher-create', [CreditVoucherController::class, 'create'])->name('settings.credit.voucher.create');
        Route::get('/settings-credit-voucher-accountsearch', [CreditVoucherController::class, 'accountsearch'])->name('settings.credit.voucher.accountsearch');
        Route::post('/settings-credit-voucher-store', [CreditVoucherController::class, 'store'])->name('settings.credit.voucher.store');
        Route::get('/settings-credit-voucher-edit/{id}', [CreditVoucherController::class, 'edit'])->name('settings.credit.voucher.edit');
        Route::get('/settings-credit-voucher-show/{id}', [CreditVoucherController::class, 'show'])->name('settings.credit.voucher.show');
        Route::get('/settings-credit-voucher-approve/{id}', [CreditVoucherController::class, 'approve'])->name('settings.credit.voucher.approve');
        Route::post('/settings-credit-voucher-update/{id}', [CreditVoucherController::class, 'update'])->name('settings.credit.voucher.update');
        Route::get('/settings-credit-voucher-delete/{id}', [CreditVoucherController::class, 'destroy'])->name('settings.credit.voucher.destroy');
        Route::get('/settings-credit-voucher-singledestroy/{id}', [CreditVoucherController::class, 'singledestroy'])->name('settings.credit.voucher.singledestroy');
        Route::get('/settings-credit-voucher-status/{id}/{status}', [CreditVoucherController::class, 'statusUpdate'])->name('settings.credit.voucher.status');
        Route::get('/getSubCategory', [CreditVoucherController::class, 'getSubCategory'])->name('settings.credit.voucher.getSubCategory');
        Route::get('/settings-credit-voucher-purchasevoucher', [CreditVoucherController::class, 'purchasevoucher'])->name('settings.credit.voucher.purchasevoucher');
        Route::get('/settings-credit-voucher-employeevoucher', [CreditVoucherController::class, 'employeevoucher'])->name('settings.credit.voucher.employeevoucher');
        Route::get('/settings-credit-voucher-customervoucher', [CreditVoucherController::class, 'customervoucher'])->name('settings.credit.voucher.customervoucher');
        //Credit Voicher operation end


        //Contra Voicher crud operation start
        Route::get('/settings-contra-voucher-list', [ContraVoucherController::class, 'index'])->name('settings.contra.voucher.index');
        Route::get('/dataProcessingcontravoucher', [ContraVoucherController::class, 'dataProcessing'])->name('settings.contra.voucher.dataProcessingContraVoucher');
        Route::get('/settings-contra-voucher-create', [ContraVoucherController::class, 'create'])->name('settings.contra.voucher.create');
        Route::get('/settings-contra-voucher-accountsearch', [ContraVoucherController::class, 'accountsearch'])->name('settings.contra.voucher.accountsearch');
        Route::post('/settings-contra-voucher-store', [ContraVoucherController::class, 'store'])->name('settings.contra.voucher.store');
        Route::get('/settings-contra-voucher-edit/{id}', [ContraVoucherController::class, 'edit'])->name('settings.contra.voucher.edit');
        Route::get('/settings-contra-voucher-show/{id}', [ContraVoucherController::class, 'show'])->name('settings.contra.voucher.show');
        Route::post('/settings-contra-voucher-update/{id}', [ContraVoucherController::class, 'update'])->name('settings.contra.voucher.update');
        Route::get('/settings-contra-voucher-delete/{id}', [ContraVoucherController::class, 'destroy'])->name('settings.contra.voucher.destroy');
        Route::get('/settings-contra-voucher-singledestroy/{id}', [ContraVoucherController::class, 'singledestroy'])->name('settings.contra.voucher.singledestroy');
        Route::get('/settings-contra-voucher-status/{id}/{status}', [ContraVoucherController::class, 'statusUpdate'])->name('settings.contra.voucher.status');
        Route::get('/getSubCategory', [ContraVoucherController::class, 'getSubCategory'])->name('settings.contra.voucher.getSubCategory');
        Route::get('/contra-getAccountBalance', [ContraVoucherController::class, 'getAccountBalance'])->name('settings.contra.checkBalance');



        //Contra Voicher crud operation start
        Route::get('/settings-journal-voucher-list', [JournalVoucherController::class, 'index'])->name('settings.journal.voucher.index');
        Route::get('/dataProcessingjournalvoucher', [JournalVoucherController::class, 'dataProcessing'])->name('settings.journal.voucher.dataProcessingJournalVoucher');
        Route::get('/settings-journal-voucher-create', [JournalVoucherController::class, 'create'])->name('settings.journal.voucher.create');
        Route::get('/settings-journal-voucher-accountsearch', [JournalVoucherController::class, 'accountsearch'])->name('settings.journal.voucher.accountsearch');
        Route::post('/settings-journal-voucher-store', [JournalVoucherController::class, 'store'])->name('settings.journal.voucher.store');
        Route::get('/settings-journal-voucher-edit/{id}', [JournalVoucherController::class, 'edit'])->name('settings.journal.voucher.edit');
        Route::get('/settings-journal-voucher-show/{id}', [JournalVoucherController::class, 'show'])->name('settings.journal.voucher.show');
        Route::post('/settings-journal-voucher-update/{id}', [JournalVoucherController::class, 'update'])->name('settings.journal.voucher.update');
        Route::get('/settings-journal-voucher-delete/{id}', [JournalVoucherController::class, 'destroy'])->name('settings.journal.voucher.destroy');
        Route::get('/settings-journal-voucher-singledestroy/{id}', [JournalVoucherController::class, 'singledestroy'])->name('settings.journal.voucher.singledestroy');
        Route::get('/settings-journal-voucher-status/{id}/{status}', [JournalVoucherController::class, 'statusUpdate'])->name('settings.journal.voucher.status');
        Route::get('/getSubCategory', [JournalVoucherController::class, 'getSubCategory'])->name('settings.contra.voucher.getSubCategory');
        //Contra Voicher operation end

        //Expance category crud operation start
        Route::get('/settings-category-list', 'ExpenseCategoryController@index')->name('settings.category.index');
        Route::get('/dataProcessingExpensecategory', 'ExpenseCategoryController@dataProcessingExpensecategory')->name('settings.category.dataProcessingExpensecategory');
        Route::get('/settings-category-create', 'ExpenseCategoryController@create')->name('settings.category.create');
        Route::post('/settings-category-store', 'ExpenseCategoryController@store')->name('settings.category.store');
        Route::get('/settings-category-edit/{id}', 'ExpenseCategoryController@edit')->name('settings.category.edit');
        // Route::get('/settings-category-show/{id}', 'ExpenseCategoryController@show')->name('settings.category.show');
        Route::post('/settings-category-update/{id}', 'ExpenseCategoryController@update')->name('settings.category.update');
        Route::get('/settings-category-delete/{id}', 'ExpenseCategoryController@destroy')->name('settings.category.destroy');
        Route::get('/settings-category-status/{id}/{status}', 'ExpenseCategoryController@statusUpdate')->name('settings.category.status');
        //Expance crud operation end

        //opening balance crud operation start
        Route::get('/settings-openingbalance-list', [OpeningController::class, 'index'])->name('settings.openingbalance.index');
        Route::get('/dataProcessingOpeningBalance', [OpeningController::class, 'dataProcessingOpeningBalance'])->name('settings.openingbalance.dataProcessingOpeningBalance');
        Route::get('/settings-openingbalance-create', [OpeningController::class, 'create'])->name('settings.openingbalance.create');
        Route::post('/settings-openingbalance-store', [OpeningController::class, 'store'])->name('settings.openingbalance.store');
        Route::get('/settings-openingbalance-edit/{id}', [OpeningController::class, 'edit'])->name('settings.openingbalance.edit');
        Route::get('/settings-openingbalance-show/{id}', [OpeningController::class, 'show'])->name('settings.openingbalance.show');
        Route::post('/settings-openingbalance-update/{id}', [OpeningController::class, 'update'])->name('settings.openingbalance.update');
        Route::get('/settings-openingbalance-delete/{id}', [OpeningController::class, 'destroy'])->name('settings.openingbalance.destroy');
        Route::get('/settings-openingbalance-status/{id}/{status}', [OpeningController::class, 'statusUpdate'])->name('settings.openingbalance.status');
        Route::get('/getAllAccountHead', [OpeningController::class, 'getAllAccountHead'])->name('settings.openingbalance.getAllAccountHead');
        //opening balance crud operation end

        //customer opening balance crud operation start
        Route::get('/settings-customerOpening-list', 'CustomerOpeningController@index')->name('settings.customerOpening.index');
        Route::get('/dataProcessingCustomerOpening', 'CustomerOpeningController@dataProcessingOpeningBalance')->name('settings.customerOpening.dataProcessingCustomerOpening');
        Route::get('/settings-customerOpening-create', 'CustomerOpeningController@create')->name('settings.customerOpening.create');
        Route::post('/settings-customerOpening-store', 'CustomerOpeningController@store')->name('settings.customerOpening.store');
        Route::get('/settings-customerOpening-edit/{id}', 'CustomerOpeningController@edit')->name('settings.customerOpening.edit');
        Route::get('/settings-customerOpening-show/{id}', 'CustomerOpeningController@show')->name('settings.customerOpening.show');
        Route::post('/settings-customerOpening-update/{id}', 'CustomerOpeningController@update')->name('settings.customerOpening.update');
        Route::get('/settings-customerOpening-delete/{id}', 'CustomerOpeningController@destroy')->name('settings.customerOpening.destroy');
        Route::get('/settings-customerOpening-status/{id}/{status}', 'CustomerOpeningController@statusUpdate')->name('settings.customerOpening.status');
        //customer opening balance crud operation end

        //Hrm setup start
        Route::get('/settings-hrm-setup-list', 'HrmSetupController@index')->name('settings.hrm.setup.index');
        Route::get('/settings-hrm-setup-create', 'HrmSetupController@create')->name('settings.hrm.setup.create');
        Route::get('/dataProcessingHrmSetup', 'HrmSetupController@dataProcessingHrmSetup')->name('settings.hrm.setup.dataProcessingHrm');
        Route::post('/settings-hrm-setup-store', 'HrmSetupController@store')->name('settings.hrm.setup.store');
        Route::get('/settings-hrm-setup-edit/{id}', 'HrmSetupController@edit')->name('settings.hrm.setup.edit');
        Route::get('/settings-hrm-setup-show/{id}', 'HrmSetupController@show')->name('settings.hrm.setup.show');
        Route::post('/settings-hrm-setup-update/{id}', 'HrmSetupController@update')->name('settings.hrm.setup.update');
        Route::get('/settings-hrm-setup-delete/{id}', 'HrmSetupController@destroy')->name('settings.hrm.setup.destroy');
        Route::get('/settings-hrm-setup-status/{id}/{status}', 'HrmSetupController@statusUpdate')->name('settings.hrm.setup.status');
        //Hrm setup end

        Route::get('paidup/capital', 'PaidupcapitalController@index')->name('paidup.capital.index');
        Route::post('/paidup/capital', 'PaidupcapitalController@paidupcapital')->name('paidup.capital.store');

        Route::post('/authorized/capital/store', 'AuthorizedcapitalController@Authorized_capital')->name('authorized.capital.store');
        Route::get('authorized/capital', 'AuthorizedcapitalController@index')->name('authorized_capital.index');
    });


    Route::group(['middleware' => ['web', 'auth'], 'namespace' => 'Usermanage'], function () {
        //admin role operation start
        Route::get('/usermanage-userRole-list', 'UserRoleController@index')->name('usermanage.userRole.index');
        Route::get('/dataProcessingUserRole', 'UserRoleController@dataProcessinguserRole')->name('usermanage.userRole.dataProcessingRole');
        Route::get('/usermanage-userRole-create', 'UserRoleController@create')->name('usermanage.userRole.create');
        Route::post('/usermanage-userRole-store', 'UserRoleController@store')->name('usermanage.userRole.store');
        Route::get('/usermanage-userRole-edit/{id}', 'UserRoleController@edit')->name('usermanage.userRole.edit');
        Route::get('/usermanage-userRole-show/{id}', 'UserRoleController@show')->name('usermanage.userRole.show');
        Route::post('/usermanage-userRole-update/{id}', 'UserRoleController@update')->name('usermanage.userRole.update');
        Route::get('/usermanage-userRole-delete/{id}', 'UserRoleController@destroy')->name('usermanage.userRole.destroy');
        Route::get('/usermanage-userRole-status/{id}/{status}', 'UserRoleController@statusUpdate')->name('usermanage.userRole.status');

        Route::get('/usermanage-userRole-profile/{id}', 'UserRoleController@profile')->name('usermanage.userRole.profile');

        Route::post('/usermanage-userRole-profileupdate/{id}', 'UserRoleController@profileupdate')->name('usermanage.userRole.profileupdate');
        //admin role operation end

        //user role operation start
        Route::get('/usermanage-user-list', [UserController::class, 'index'])->name('usermanage.user.index');
        Route::get('/dataProcessingUser', [UserController::class, 'dataProcessinguser'])->name('usermanage.user.dataProcessingUser');
        Route::get('/usermanage-user-create', [UserController::class, 'create'])->name('usermanage.user.create');
        Route::post('/usermanage-user-store', [UserController::class, 'store'])->name('usermanage.user.store');
        Route::get('/usermanage-user-edit/{id}', [UserController::class, 'edit'])->name('usermanage.user.edit');
        Route::get('/usermanage-user-show/{id}', [UserController::class, 'show'])->name('usermanage.user.show');
        Route::post('/usermanage-user-update/{id}', [UserController::class, 'update'])->name('usermanage.user.update');
        Route::get('/usermanage-user-delete/{id}', [UserController::class, 'destroy'])->name('usermanage.user.destroy');
        Route::get('/usermanage-user-status/{id}/{status}', [UserController::class, 'statusUpdate'])->name('usermanage.user.status');
        //user role operation end
    });

    Route::prefix('ledger-merge')->name('ledger.merge.')->middleware(['auth'])->group(function () {

        Route::get('/',         [LedgerMergeController::class, 'index'])->name('index');
        Route::get('/search',   [LedgerMergeController::class, 'search'])->name('search');
        Route::post('/preview', [LedgerMergeController::class, 'preview'])->name('preview');
        Route::post('/execute', [LedgerMergeController::class, 'merge'])->name('execute');
        Route::get('/table-detail', [LedgerMergeController::class, 'tableDetail'])->name('tableDetail');
    });

    Route::get('/debug/balance-sheet', function () {

        return view('debug');
    });
});
