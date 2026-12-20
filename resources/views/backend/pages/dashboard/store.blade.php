@extends('backend.layouts.master')

@section('title')
    {{ $pgTitle }} - Admin Panel
@endsection

@section('styles')
<link rel="stylesheet"
    href="{{ asset('css/dashboard-style.css') }}?v={{ filemtime(public_path('css/dashboard-style.css')) }}">

<style>
    .dashboard-wrap .scroll-box {
        height: auto !important;
        max-height: 380px;
        overflow-y: auto;
        padding-right: 6px;
    }

    .dashboard-wrap .panel.panel-fullscreen {
        inset: 12px;
        z-index: 1060;
    }

    .dashboard-wrap .panel.panel-fullscreen .scroll-box {
        max-height: none;
        height: auto !important;
    }

    .dashboard-wrap .panel-fullscreen-backdrop {
        z-index: 1059;
    }

    .dashboard-wrap .panel-expand-btn {
        background: #f1f5f9;
        color: #0f172a;
        border: 1px solid #cbd5e1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 30px;
        cursor: pointer;
    }

    .dashboard-wrap .panel-expand-btn:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .panel-header-flex {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
    }

    .panel-header-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .inv-summary-badges {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }

    .inv-pill {
        font-size: 11px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
        line-height: 1.3;
        white-space: nowrap;
    }

    .inv-pill-neutral { background: #f1f5f9; color: #334155; }
    .inv-pill-green   { background: #dcfce7; color: #166534; }
    .inv-pill-red     { background: #fee2e2; color: #991b1b; }
    .inv-pill-amber   { background: #fef3c7; color: #92400e; }

    /* ---- Warehouse Stock Value Cards ---- */
    .wh-stock-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
        gap: 12px;
    }

    .wh-stock-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px;
        cursor: pointer;
        transition: box-shadow .15s ease, transform .15s ease, border-color .15s ease;
    }

    .wh-stock-card:hover {
        box-shadow: 0 6px 16px rgba(15, 23, 42, .08);
        transform: translateY(-2px);
        border-color: #cbd5e1;
    }

    .wh-stock-metrics {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        margin-bottom: 10px;
    }

    .wh-stock-stat-label { font-size: 11px; color: #64748b; }
    .wh-stock-stat-val { font-size: 14px; font-weight: 700; color: #0f172a; }
    .wh-stock-progress-wrap { margin-bottom: 10px; }

    .wh-stock-progress-head {
        display: flex;
        justify-content: space-between;
        font-size: 11px;
        color: #475569;
        margin-bottom: 4px;
    }

    .wh-stock-progress {
        height: 8px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
    }

    .wh-stock-progress-bar {
        height: 100%;
        border-radius: 999px;
        transition: width .3s ease;
    }

    .wh-stock-name {
        font-size: 13px;
        font-weight: 600;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 6px;
        padding-top: 8px;
        border-top: 1px dashed #e2e8f0;
    }

    /* ---- Low Stock Items ---- */
    .low-filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
        margin-bottom: 12px;
    }

    .low-filter-bar .form-control {
        flex: 1 1 170px;
        min-width: 0;
    }

    .low-pill-group {
        display: inline-flex;
        gap: 4px;
        flex-wrap: wrap;
    }

    .low-pill-btn {
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #475569;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
        padding: 4px 10px;
        cursor: pointer;
        transition: .15s;
    }

    .low-pill-btn.active {
        background: #0f172a;
        border-color: #0f172a;
        color: #fff;
    }

    .low-item-card {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 12px;
        margin-bottom: 8px;
    }

    .low-item-main {
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 1 1 200px;
        min-width: 0;
    }

    .low-item-info {
        flex: 1;
        min-width: 0;
    }

    .low-item-title-row {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .low-item-name {
        font-size: 13px;
        font-weight: 600;
        color: #0f172a;
        word-break: break-word;
    }

    .low-item-code {
        font-size: 10.5px;
        font-weight: 600;
        background: #f1f5f9;
        color: #475569;
        padding: 1px 6px;
        border-radius: 6px;
    }

    .low-progress-wrap {
        margin-top: 5px;
    }

    .low-progress-text {
        display: flex;
        justify-content: space-between;
        font-size: 11px;
        color: #64748b;
        margin-bottom: 3px;
    }

    .low-progress {
        height: 6px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
    }

    .low-progress-bar {
        height: 100%;
        border-radius: 999px;
    }

    .low-item-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    /* ---- Stock Movement Today ---- */
    .mov-filter-grid {
        display: grid;
        grid-template-columns: minmax(130px, 1fr) minmax(105px, .85fr) minmax(145px, 1.3fr) auto;
        gap: 8px;
        margin-bottom: 12px;
        align-items: center;
    }

    .mov-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 12px;
        margin-bottom: 8px;
    }

    .mov-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        flex: 1;
    }

    .mov-body {
        min-width: 0;
        flex: 1;
    }

    .mov-title-line {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        margin-bottom: 2px;
    }

    .mov-right {
        text-align: right;
        flex-shrink: 0;
    }

    .mov-qty {
        font-size: 13.5px;
        font-weight: 700;
    }

    .mov-date {
        font-size: 11px;
        color: #64748b;
    }

    /* ---- Recent Stock Transactions ---- */
    .txn-filter-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr)) auto;
        gap: 8px;
        align-items: end;
        margin-bottom: 14px;
    }

    .txn-filter-field label {
        display: block;
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 3px;
    }

    @media (min-width: 769px) {
        .dashboard-wrap .txn-row .txn-meta-grid {
            display: contents;
        }
    }

    @media (max-width: 991px) {
        .txn-filter-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .mov-filter-grid {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (max-width: 768px) and (min-width: 577px) {
        .dashboard-wrap .txn-row .txn-meta-grid {
            display: contents;
        }
    }

    @media (max-width: 576px) {
        .dashboard-wrap .panel.panel-fullscreen {
            inset: 6px;
        }

        .txn-filter-grid {
            grid-template-columns: 1fr 1fr;
        }

        .txn-filter-search {
            grid-column: 1 / -1;
        }

        .txn-filter-reset {
            grid-column: 1 / -1;
        }

        .txn-filter-reset .btn {
            width: 100%;
        }

        .mov-filter-grid {
            grid-template-columns: 1fr 1fr;
        }

        .mov-filter-search {
            grid-column: 1 / -1;
        }

        .mov-filter-reset {
            grid-column: 1 / -1;
        }

        .mov-filter-reset .btn {
            width: 100%;
        }

        .low-item-actions {
            width: 100%;
            justify-content: space-between;
            padding-top: 6px;
            border-top: 1px dashed #e2e8f0;
        }
    }
</style>
@endsection
@section('navbar-content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">{{ $pgTitle }}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item active"><a href="#">{{ $pgTitle }}</a></li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('admin-content')
    <div class="dashboard-wrap">

        <div class="row g-3 mb-4" id="primaryMetrics"></div>

        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="panel h-100">
                    <div class="panel-header"><i class="fas fa-warehouse"></i> Warehouse-wise Stock Value</div>
                    <div class="panel-body">
                        <div class="scroll-box" id="warehouseDistribution"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="panel h-100">
                    <div class="panel-header"><i class="fas fa-bolt"></i> Quick Actions</div>
                    <div class="panel-body">
                        <div class="scroll-box" id="quickActions"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="panel h-100">
                    <div class="panel-header panel-header-flex">
                        <span class="panel-header-title"><i class="fas fa-exclamation-triangle text-warning"></i> Low Stock Items</span>
                        <div class="inv-summary-badges" id="lowStockSummary"></div>
                    </div>
                    <div class="panel-body">
                        <div class="low-filter-bar">
                            <input type="text" id="lowStockSearch" class="form-control form-control-sm" placeholder="Search low stock product...">
                            <div class="low-pill-group" id="lowStockPills">
                                <button type="button" class="low-pill-btn active" data-severity="all">All</button>
                                <button type="button" class="low-pill-btn" data-severity="low">Low</button>
                                <button type="button" class="low-pill-btn" data-severity="out">Out</button>
                            </div>
                        </div>
                        <div class="scroll-box" id="lowStockList"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="panel h-100">
                    <div class="panel-header panel-header-flex">
                        <span class="panel-header-title">
                            <i class="fas fa-exchange-alt text-info"></i>
                            @if ($isAdmin)
                                Stock Movement Today
                            @else
                                Stock Movement (Last 30 Days)
                            @endif
                        </span>
                        <div class="inv-summary-badges" id="movSummary"></div>
                    </div>
                    <div class="panel-body">
                        <div class="mov-filter-grid" id="movFilterBar">
                            @if ($isAdmin)
                                <select id="movBranch" class="form-control form-control-sm">
                                    <option value="">All Warehouses</option>
                                </select>
                            @endif
                            <select id="movDirection" class="form-control form-control-sm">
                                <option value="">All Types</option>
                                <option value="in">Stock In</option>
                                <option value="out">Stock Out</option>
                            </select>
                            <div class="mov-filter-search">
                                <input type="text" id="movSearch" class="form-control form-control-sm" placeholder="Search product or voucher...">
                            </div>
                            <div class="mov-filter-reset">
                                <button type="button" id="movResetBtn" class="btn btn-sm btn-outline-secondary" title="Reset filters">
                                    <i class="fas fa-undo"></i> Reset
                                </button>
                            </div>
                        </div>
                        <div class="scroll-box" id="stockMovement"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-12">
                <div class="panel h-100" id="recentTxnPanel">
                    <div class="panel-header panel-header-flex">
                        <span class="panel-header-title"><i class="fas fa-history text-primary"></i> Recent Stock Transactions</span>
                        <div class="d-flex align-items-center flex-wrap" style="gap:8px;">
                            <div class="inv-summary-badges" id="txnSummary"></div>
                            <button type="button" class="panel-expand-btn" id="recentTxnExpandBtn" title="Open full page">
                                <i class="fas fa-expand-arrows-alt"></i>
                            </button>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div id="recentTransactions"></div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="modal fade" id="kpiDetailModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="kpiDetailModalTitle">Details</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body" id="kpiDetailModalBody">
                    <div class="text-center text-muted py-3">Loading...</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Branch Stock Breakdown Modal, Print + Excel export shoho --}}
    <div class="modal fade" id="branchStockModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="branchStockModalTitle">Stock Breakdown</h5>
                    <div>
                        <button type="button" id="branchStockPrintBtn" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-print"></i> Print
                        </button>
                        <button type="button" id="branchStockExcelBtn" class="btn btn-sm btn-outline-success">
                            <i class="fas fa-file-excel"></i> Excel
                        </button>
                        <button type="button" class="close" data-dismiss="modal"
                            style="margin-left:10px;">&times;</button>
                    </div>
                </div>
                <div class="modal-body" id="branchStockModalBody">
                    <div class="text-center text-muted py-3">Loading...</div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

    <script>
        const isAdmin = @json($isAdmin);
        const API_BASE = '/api/store-dashboard';

        function escHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function metricCard({
            title,
            value,
            sub = '',
            icon,
            theme,
            type
        }) {
            return `<div class="col-6 col-lg-3">
      <div class="metric-card card-${theme} kpi-clickable" style="cursor:pointer" data-kpi-type="${type}">
        <div class="metric-top"><div class="metric-title">${title}</div><i class="${icon} metric-icon fs-5"></i></div>
        <div class="metric-value">${value}</div>
        <div class="metric-sub">${sub ?? ''}</div>
      </div></div>`;
        }

        function bindKpiClicks() {
            document.querySelectorAll('.kpi-clickable').forEach(el => {
                el.addEventListener('click', () => {
                    const type = el.dataset.kpiType;
                    if (!type) return;
                    openKpiDetailModal(type, el.querySelector('.metric-title').textContent);
                });
            });
        }

        function openKpiDetailModal(type, title) {
            document.getElementById('kpiDetailModalTitle').textContent = title;
            document.getElementById('kpiDetailModalBody').innerHTML =
                `<div class="text-center text-muted py-3">Loading...</div>`;
            $('#kpiDetailModal').modal('show');

            fetch(`${API_BASE}/kpi-details?type=${type}`)
                .then(r => r.json())
                .then(rows => {
                    const body = document.getElementById('kpiDetailModalBody');
                    body.innerHTML = rows.length ?
                        `<ul class="list-group">${rows.map(r => `
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span>${r.title}</span><span class="text-muted small">${r.subtitle}</span>
                                    </li>`).join('')}</ul>` :
                        `<div class="empty-state"><i class="fas fa-inbox"></i><p>No records found</p></div>`;
                })
                .catch(() => {
                    document.getElementById('kpiDetailModalBody').innerHTML =
                        `<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Failed to load details</p></div>`;
                });
        }

        /* ---- Point 1: KPI Cards ---- */

        fetch(`${API_BASE}/kpis`).then(r => r.json()).then(k => {
            document.getElementById('primaryMetrics').innerHTML = [
                metricCard({
                    title: 'Total SKU',
                    value: k.total_sku,
                    sub: '৳ ' + Number(k.total_stock_value).toLocaleString(),
                    icon: 'fas fa-boxes',
                    theme: 'blue',
                    type: ''
                }),
                metricCard({
                    title: 'Stock In Today',
                    value: k.stock_in_today,
                    sub: 'Units received',
                    icon: 'fas fa-arrow-circle-down',
                    theme: 'green',
                    type: 'stock_in_today'
                }),
                metricCard({
                    title: 'Stock Out Today',
                    value: k.stock_out_today,
                    sub: 'Units issued',
                    icon: 'fas fa-arrow-circle-up',
                    theme: 'teal',
                    type: 'stock_out_today'
                }),
                metricCard({
                    title: 'Low Stock',
                    value: k.low_stock_count,
                    sub: 'Need reorder',
                    icon: 'fas fa-exclamation-triangle',
                    theme: 'purple',
                    type: 'low_stock'
                }),
                metricCard({
                    title: 'Out of Stock',
                    value: k.out_of_stock_count,
                    sub: '',
                    icon: 'fas fa-times-circle',
                    theme: 'red',
                    type: 'out_of_stock'
                }),
                metricCard({
                    title: 'Branches',
                    value: k.branchs,
                    sub: 'Active branches',
                    icon: 'fas fa-sitemap',
                    theme: 'indigo',
                    type: 'branches'
                }),
                metricCard({
                    title: 'Warehouses',
                    value: k.warehouses,
                    sub: 'Active warehouses',
                    icon: 'fas fa-warehouse',
                    theme: 'indigo',
                    type: 'warehouses'
                }),
            ].join('');
            bindKpiClicks();
        }).catch(() => {
            document.getElementById('primaryMetrics').innerHTML =
                `<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Failed to load KPI data</p></div>`;
        });

        /* ---- Point 2: Warehouse Distribution ---- */
        function renderWarehouseDistribution() {
            fetch(`${API_BASE}/warehouse-distribution`).then(r => r.json()).then(data => {
                const box = document.getElementById('warehouseDistribution');
                box.innerHTML = data.length ? `<div class="wh-stock-grid">${data.map(d => {
                    const color = d.present_percent >= 40 ? '#16a34a' : d.present_percent >= 15 ? '#f59e0b' : '#94a3b8';
                    return `<div class="wh-stock-card dept-card-clickable" data-branch-id="${d.id}" data-type="warehouse" title="${d.name}: ৳${Number(d.total).toLocaleString()}">
                        <div class="wh-stock-metrics">
                            <div>
                                <div class="wh-stock-stat-label">Products / Qty</div>
                                <div class="wh-stock-stat-val">${Number(d.product_count)} Products · ${Number(d.total_qty).toLocaleString()} Qty</div>
                            </div>
                            <div class="text-right">
                                <div class="wh-stock-stat-label">Stock Value</div>
                                <div class="wh-stock-stat-val">৳${Number(d.total).toLocaleString()}</div>
                            </div>
                        </div>
                        <div class="wh-stock-progress-wrap">
                            <div class="wh-stock-progress-head">
                                <span>Total Stock Share</span>
                                <strong>${d.present_percent}%</strong>
                            </div>
                            <div class="wh-stock-progress">
                                <div class="wh-stock-progress-bar" style="width:${d.present_percent}%;background:${color};"></div>
                            </div>
                        </div>
                        <div class="wh-stock-name">
                            <i class="fas fa-warehouse text-primary"></i>
                            <span>${d.name}</span>
                        </div>
                    </div>`;
                }).join('')}</div>` :
                    `<div class="empty-state"><i class="fas fa-warehouse"></i><p>No data found</p></div>`;

                bindBranchCardClicks('warehouseDistribution');
            }).catch(() => {
                document.getElementById('warehouseDistribution').innerHTML =
                    `<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Failed to load</p></div>`;
            });
        }

        function bindBranchCardClicks(containerId) {
            document.querySelectorAll(`#${containerId} .dept-card-clickable`).forEach(el => {
                el.addEventListener('click', () => {
                    openBranchStockModal(el.dataset.branchId, el.dataset.type);
                });
            });
        }

        renderWarehouseDistribution();

        let currentBranchRows = [];
        let filteredBranchRows = [];
        let currentBranchTitle = '';
        let currentPage = 1;
        const PAGE_SIZE = 100;

        function openBranchStockModal(id, type = 'warehouse') {
            document.getElementById('branchStockModalBody').innerHTML =
                `<div class="text-center text-muted py-3">Loading...</div>`;
            $('#branchStockModal').modal('show');

            const endpoint = type === 'branch' ?
                `${API_BASE}/branch-stock-details?branch_id=${id}` :
                `${API_BASE}/warehouse-stock-details?warehouse_id=${id}`;

            fetch(endpoint)
                .then(r => r.json())
                .then(data => {
                    currentBranchRows = data.rows;
                    filteredBranchRows = data.rows;
                    currentBranchTitle = data.warehouse_name + ' - Stock Breakdown';
                    currentPage = 1;

                    document.getElementById('branchStockModalTitle').textContent = currentBranchTitle;

                    if (!data.rows.length) {
                        document.getElementById('branchStockModalBody').innerHTML =
                            `<div class="empty-state"><i class="fas fa-inbox"></i><p>No stock found</p></div>`;
                        return;
                    }

                    renderBranchStockPage(data.grand_total);
                })
                .catch(() => {
                    document.getElementById('branchStockModalBody').innerHTML =
                        `<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Failed to load details</p></div>`;
                });
        }

        function applyBranchStockSearch(query, grandTotal) {
            const q = query.trim().toLowerCase();
            filteredBranchRows = !q ? currentBranchRows : currentBranchRows.filter(r =>
                (r.product_code || '').toLowerCase().includes(q) ||
                (r.product || '').toLowerCase().includes(q) ||
                (r.category || '').toLowerCase().includes(q)
            );
            currentPage = 1;
            renderBranchStockTable(grandTotal);
        }

        function renderBranchStockPage(grandTotal) {
            const body = document.getElementById('branchStockModalBody');
            body.innerHTML = `
                <div class="mb-2">
                    <input type="text" id="branchStockSearch" class="form-control form-control-sm"
                        placeholder="Search by Product Code, Name, or Category...">
                </div>
                <div id="branchStockTableWrap"></div>
            `;

            document.getElementById('branchStockSearch').addEventListener('input', function() {
                applyBranchStockSearch(this.value, grandTotal);
            });

            renderBranchStockTable(grandTotal);
        }

        function renderBranchStockTable(grandTotal) {
            const totalPages = Math.ceil(filteredBranchRows.length / PAGE_SIZE) || 1;
            const start = (currentPage - 1) * PAGE_SIZE;
            const pageRows = filteredBranchRows.slice(start, start + PAGE_SIZE);

            const wrap = document.getElementById('branchStockTableWrap');

            if (!filteredBranchRows.length) {
                wrap.innerHTML =
                    `<div class="empty-state"><i class="fas fa-search"></i><p>No matching products found</p></div>`;
                return;
            }

            wrap.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small">Showing ${start + 1}-${start + pageRows.length} of ${filteredBranchRows.length}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered" id="branchStockTable">
                        <thead>
                            <tr>
                                <th>Product Code</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Avg Unit Price</th>
                                <th class="text-right">Total Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${pageRows.map(r => `
                                        <tr>
                                            <td>${r.product_code}</td>
                                            <td>${r.product}</td>
                                            <td>${r.category}</td>
                                            <td class="text-right">${r.qty}</td>
                                            <td class="text-right">${Number(r.avg_price).toLocaleString()}</td>
                                            <td class="text-right">${Number(r.total).toLocaleString()}</td>
                                        </tr>`).join('')}
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="5" class="text-right">Grand Total (All Pages)</th>
                                <th class="text-right">৳ ${Number(grandTotal).toLocaleString()}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                ${totalPages > 1 ? renderPaginationControls(totalPages) : ''}
            `;

            if (totalPages > 1) {
                document.querySelectorAll('.branch-page-btn').forEach(btn => {
                    btn.addEventListener('click', () => {
                        currentPage = parseInt(btn.dataset.page);
                        renderBranchStockTable(grandTotal);
                    });
                });
            }
        }

        function renderPaginationControls(totalPages) {
            let buttons = '';
            for (let p = 1; p <= totalPages; p++) {
                buttons +=
                    `<button type="button" class="btn btn-sm ${p === currentPage ? 'btn-primary' : 'btn-outline-secondary'} branch-page-btn" data-page="${p}">${p}</button>`;
            }
            return `<div class="d-flex gap-1 flex-wrap justify-content-center mt-2">${buttons}</div>`;
        }

        function askExportScope(callback) {
            const totalPages = Math.ceil(currentBranchRows.length / PAGE_SIZE);
            if (totalPages <= 1) {
                callback('all');
                return;
            }

            const choiceHtml = `
                <div class="modal fade" id="exportScopeModal" tabindex="-1" role="dialog">
                    <div class="modal-dialog modal-sm" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h6 class="modal-title">Export Range</h6>
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                            </div>
                            <div class="modal-body text-center">
                                <button type="button" class="btn btn-outline-primary btn-block mb-2" id="exportScopeAll">
                                    All Data (${currentBranchRows.length} rows)
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-block" id="exportScopeThisPage">
                                    This Page Only (Page ${currentPage})
                                </button>
                            </div>
                        </div>
                    </div>
                </div>`;

            document.getElementById('exportScopeModal')?.remove();
            document.body.insertAdjacentHTML('beforeend', choiceHtml);

            $('#exportScopeModal').modal('show');

            document.getElementById('exportScopeAll').addEventListener('click', () => {
                $('#exportScopeModal').modal('hide');
                callback('all');
            });
            document.getElementById('exportScopeThisPage').addEventListener('click', () => {
                $('#exportScopeModal').modal('hide');
                callback('page');
            });
        }

        function getExportRows(scope) {
            if (scope === 'all') return currentBranchRows;
            const start = (currentPage - 1) * PAGE_SIZE;
            return currentBranchRows.slice(start, start + PAGE_SIZE);
        }

        document.getElementById('branchStockPrintBtn').addEventListener('click', function() {
            if (!currentBranchRows.length) return;

            askExportScope(function(scope) {
                const rows = getExportRows(scope);
                const total = rows.reduce((sum, r) => sum + Number(r.total), 0);

                const tableHtml = `
                    <table>
                        <thead>
                            <tr><th>Product Code</th><th>Product Name</th><th>Category</th><th>Qty</th><th>Avg Unit Price</th><th>Total Value</th></tr>
                        </thead>
                        <tbody>
                            ${rows.map(r => `
                                        <tr>
                                            <td>${r.product_code}</td>
                                            <td>${r.product}</td>
                                            <td>${r.category}</td>
                                            <td class="text-right">${r.qty}</td>
                                            <td class="text-right">${Number(r.avg_price).toLocaleString()}</td>
                                            <td class="text-right">${Number(r.total).toLocaleString()}</td>
                                        </tr>`).join('')}
                        </tbody>
                        <tfoot>
                            <tr><th colspan="5" class="text-right">Total</th><th class="text-right">৳ ${total.toLocaleString()}</th></tr>
                        </tfoot>
                    </table>`;

                const printWin = window.open('', '_blank');
                printWin.document.write(`
                    <html><head><title>${currentBranchTitle}</title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 20px; }
                        table { width: 100%; border-collapse: collapse; }
                        th, td { border: 1px solid #ccc; padding: 6px 10px; font-size: 13px; }
                        th { background: #f1f5f9; }
                        .text-right { text-align: right; }
                    </style>
                    </head><body>
                    <h3>${currentBranchTitle}</h3>
                    <p style="color:#666;font-size:12px;">${scope === 'all' ? `All ${rows.length} items` : `Page ${currentPage} (${rows.length} items)`}</p>
                    ${tableHtml}
                    </body></html>`);
                printWin.document.close();
                printWin.focus();
                printWin.print();
            });
        });

        document.getElementById('branchStockExcelBtn').addEventListener('click', function() {
            if (!currentBranchRows.length) return;

            askExportScope(function(scope) {
                const rows = getExportRows(scope);

                const exportData = rows.map(r => ({
                    'Product Code': r.product_code,
                    'Product Name': r.product,
                    'Category': r.category,
                    'Qty': r.qty,
                    'Avg Unit Price': r.avg_price,
                    'Total Value': r.total,
                }));

                const ws = XLSX.utils.json_to_sheet(exportData);
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Stock');
                const suffix = scope === 'all' ? 'all' : `page${currentPage}`;
                XLSX.writeFile(wb, `${currentBranchTitle.replace(/[^a-z0-9]/gi, '_')}_${suffix}.xlsx`);
            });
        });

        /* ---- Point 3: Quick Actions ---- */
        fetch(`${API_BASE}/quick-actions`).then(r => r.json()).then(actions => {
            document.getElementById('quickActions').innerHTML = actions.length ?
                actions.map(a =>
                    `<button class="quick-btn" type="button" onclick="location.href='${a.url}'"><i class="${a.icon}"></i> ${a.label}</button>`
                ).join('') :
                `<div class="empty-state"><i class="fas fa-bolt"></i><p>No actions available</p></div>`;
        }).catch(() => {
            document.getElementById('quickActions').innerHTML =
                `<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Failed to load</p></div>`;
        });

        /* ---- Point 4: Low Stock Items (filterable, progress + Restock action) ---- */
        let lowStockItemsCache = [];
        let lowSeverityFilter = 'all';

        function renderLowStockList() {
            const box = document.getElementById('lowStockList');
            const summary = document.getElementById('lowStockSummary');
            const q = (document.getElementById('lowStockSearch')?.value || '').trim().toLowerCase();

            const lowCount = lowStockItemsCache.filter(i => i.severity === 'low').length;
            const outCount = lowStockItemsCache.filter(i => i.severity === 'out').length;
            summary.innerHTML = `
                <span class="inv-pill inv-pill-amber">${lowCount} Low</span>
                <span class="inv-pill inv-pill-red">${outCount} Out</span>
            `;

            const filtered = lowStockItemsCache.filter(i => {
                if (lowSeverityFilter !== 'all' && i.severity !== lowSeverityFilter) return false;
                if (q && !i.name.toLowerCase().includes(q) && !(i.code || '').toLowerCase().includes(q)) return false;
                return true;
            });

            if (!filtered.length) {
                box.innerHTML = `<div class="empty-state"><i class="fas fa-check-circle text-success"></i><p>${lowStockItemsCache.length ? 'No matching low stock items' : 'No low stock items'}</p></div>`;
                return;
            }

            box.innerHTML = filtered.map(i => {
                const isOut = i.severity === 'out';
                const accent = isOut ? '#dc2626' : '#d97706';
                const badgeCls = isOut ? 'inv-pill-red' : 'inv-pill-amber';
                const badgeLabel = isOut ? 'OUT' : 'LOW';
                const pct = Number(i.percent || 0);

                return `<div class="low-item-card">
                    <div class="low-item-main">
                        <div class="avatar" style="background:${accent}"><i class="fas fa-box-open"></i></div>
                        <div class="low-item-info">
                            <div class="low-item-title-row">
                                <span class="low-item-name">${escHtml(i.name)}</span>
                                ${i.code ? `<span class="low-item-code">${escHtml(i.code)}</span>` : ''}
                            </div>
                            <div class="low-progress-wrap">
                                <div class="low-progress-text">
                                    <span>Stock: <strong>${Number(i.qty).toLocaleString()}</strong> / Min: ${Number(i.low_stock).toLocaleString()}</span>
                                    <span>${pct}%</span>
                                </div>
                                <div class="low-progress">
                                    <div class="low-progress-bar" style="width:${pct}%;background:${accent};"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="low-item-actions">
                        <span class="inv-pill ${badgeCls}">${badgeLabel}</span>
                        ${i.restock_url ? `<a href="${i.restock_url}" class="btn btn-xs btn-outline-primary"><i class="fas fa-plus"></i> Restock</a>` : ''}
                    </div>
                </div>`;
            }).join('');
        }

        document.getElementById('lowStockSearch').addEventListener('input', renderLowStockList);
        document.querySelectorAll('#lowStockPills .low-pill-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('#lowStockPills .low-pill-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                lowSeverityFilter = btn.dataset.severity;
                renderLowStockList();
            });
        });

        fetch(`${API_BASE}/low-stock-items`).then(r => r.json()).then(data => {
            lowStockItemsCache = Array.isArray(data) ? data : [];
            renderLowStockList();
        }).catch(() => {
            document.getElementById('lowStockList').innerHTML =
                `<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Failed to load</p></div>`;
        });

        /* ---- Point 5: Stock Movement (debounced search + direction + warehouse + voucher) ---- */
        let movFilters = {
            warehouse_id: '',
            direction: '',
            search: ''
        };

        function loadStockMovement() {
            const query = new URLSearchParams(movFilters).toString();
            const box = document.getElementById('stockMovement');
            const summary = document.getElementById('movSummary');

            fetch(`${API_BASE}/stock-movement` + (query ? '?' + query : ''))
                .then(r => r.json())
                .then(data => {
                    const rows = Array.isArray(data) ? data : [];
                    const totalIn = rows.filter(r => r.direction === 'in').reduce((s, r) => s + Number(r.quantity || 0), 0);
                    const totalOut = rows.filter(r => r.direction === 'out').reduce((s, r) => s + Number(r.quantity || 0), 0);

                    summary.innerHTML = `
                        <span class="inv-pill inv-pill-neutral">${rows.length} Entries</span>
                        <span class="inv-pill inv-pill-green">+${totalIn.toLocaleString()} In</span>
                        <span class="inv-pill inv-pill-red">-${totalOut.toLocaleString()} Out</span>
                    `;

                    box.innerHTML = rows.length ? rows.map(s => {
                        const isIn = s.direction === 'in';
                        const isOut = s.direction === 'out';
                        const color = isIn ? '#16a34a' : isOut ? '#dc2626' : '#64748b';
                        const icon = isIn ? 'fas fa-arrow-down' : isOut ? 'fas fa-arrow-up' : 'fas fa-exchange-alt';
                        const sign = isIn ? '+' : isOut ? '-' : '';
                        const locText = s.warehouse && s.warehouse !== 'N/A' ? `${s.branch} (${s.warehouse})` : s.branch;

                        return `<div class="mov-row">
                            <div class="mov-left">
                                <div class="avatar" style="background:${color}"><i class="${icon}"></i></div>
                                <div class="mov-body">
                                    <div class="mov-title-line">
                                        <span class="person-name mb-0">${escHtml(s.product)}</span>
                                        ${s.voucher && s.voucher !== '-' ? `<span class="txn-voucher"><i class="fas fa-receipt"></i> ${escHtml(s.voucher)}</span>` : ''}
                                    </div>
                                    <div class="person-sub">${escHtml(s.status)} · ${escHtml(locText)}</div>
                                </div>
                            </div>
                            <div class="mov-right">
                                <div class="mov-qty" style="color:${color}">${sign}${Number(s.quantity).toLocaleString()}</div>
                                <div class="mov-date">${escHtml(s.date)}</div>
                            </div>
                        </div>`;
                    }).join('') :
                        `<div class="empty-state"><i class="fas fa-inbox"></i><p>No movement found</p></div>`;
                })
                .catch(() => {
                    document.getElementById('stockMovement').innerHTML =
                        `<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Failed to load</p></div>`;
                });
        }

        document.getElementById('movBranch')?.addEventListener('change', e => {
            movFilters.warehouse_id = e.target.value;
            loadStockMovement();
        });
        document.getElementById('movDirection').addEventListener('change', e => {
            movFilters.direction = e.target.value;
            loadStockMovement();
        });
        document.getElementById('movSearch').addEventListener('input', debounce(e => {
            movFilters.search = e.target.value;
            loadStockMovement();
        }, 350));
        document.getElementById('movResetBtn').addEventListener('click', () => {
            movFilters = { warehouse_id: '', direction: '', search: '' };
            if (document.getElementById('movBranch')) document.getElementById('movBranch').value = '';
            document.getElementById('movDirection').value = '';
            document.getElementById('movSearch').value = '';
            loadStockMovement();
        });

        loadStockMovement();

        /* ---- Point 6: Recent Transactions -- labeled responsive filters + warehouse + mobile meta grid + working fullscreen ---- */
        const defaultTxnFrom = '{{ Carbon\Carbon::now()->startOfMonth()->format('Y-m-d') }}';
        const defaultTxnTo = '{{ Carbon\Carbon::now()->endOfMonth()->format('Y-m-d') }}';

        let txnFilters = {
            from_date: defaultTxnFrom,
            to_date: defaultTxnTo,
            warehouse_id: '',
            type: '',
            search: ''
        };

        function renderTxnFilterBar() {
            return `
                <div class="txn-filter-grid">
                    <div class="txn-filter-field">
                        <label for="txnFrom">From Date</label>
                        <input type="date" id="txnFrom" class="form-control form-control-sm" value="${txnFilters.from_date}">
                    </div>
                    <div class="txn-filter-field">
                        <label for="txnTo">To Date</label>
                        <input type="date" id="txnTo" class="form-control form-control-sm" value="${txnFilters.to_date}">
                    </div>
                    <div class="txn-filter-field">
                        <label for="txnWarehouse">Warehouse</label>
                        <select id="txnWarehouse" class="form-control form-control-sm">
                            <option value="">All Warehouses</option>
                        </select>
                    </div>
                    <div class="txn-filter-field">
                        <label for="txnType">Type</label>
                        <select id="txnType" class="form-control form-control-sm">
                            <option value="">All Types</option>
                            <option value="in">Stock In</option>
                            <option value="out">Stock Out</option>
                        </select>
                    </div>
                    <div class="txn-filter-field txn-filter-search">
                        <label for="txnSearch">Search</label>
                        <input type="text" id="txnSearch" class="form-control form-control-sm" placeholder="Product or voucher no...">
                    </div>
                    <div class="txn-filter-field txn-filter-reset">
                        <button type="button" id="txnResetBtn" class="btn btn-sm btn-outline-secondary" title="Reset filters">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                    </div>
                </div>`;
        }

        function loadRecentTransactions() {
            const box = document.getElementById('recentTransactions');
            box.innerHTML = renderTxnFilterBar() +
                `<div class="scroll-box" id="txnListWrap"><div class="text-center text-muted py-3">Loading...</div></div>`;

            document.getElementById('txnFrom').addEventListener('change', e => {
                txnFilters.from_date = e.target.value;
                fetchTxnList();
            });
            document.getElementById('txnTo').addEventListener('change', e => {
                txnFilters.to_date = e.target.value;
                fetchTxnList();
            });
            document.getElementById('txnWarehouse').addEventListener('change', e => {
                txnFilters.warehouse_id = e.target.value;
                fetchTxnList();
            });
            document.getElementById('txnType').addEventListener('change', e => {
                txnFilters.type = e.target.value;
                fetchTxnList();
            });
            document.getElementById('txnSearch').addEventListener('input', debounce(e => {
                txnFilters.search = e.target.value;
                fetchTxnList();
            }, 350));
            document.getElementById('txnResetBtn').addEventListener('click', () => {
                txnFilters = {
                    from_date: defaultTxnFrom,
                    to_date: defaultTxnTo,
                    warehouse_id: '',
                    type: '',
                    search: ''
                };
                document.getElementById('txnFrom').value = defaultTxnFrom;
                document.getElementById('txnTo').value = defaultTxnTo;
                document.getElementById('txnWarehouse').value = '';
                document.getElementById('txnType').value = '';
                document.getElementById('txnSearch').value = '';
                fetchTxnList();
            });

            fetchTxnList();
        }

        function debounce(fn, delay) {
            let timer;
            return (...args) => {
                clearTimeout(timer);
                timer = setTimeout(() => fn(...args), delay);
            };
        }

        function fetchTxnList() {
            const query = new URLSearchParams(txnFilters).toString();
            const wrap = document.getElementById('txnListWrap');
            const summary = document.getElementById('txnSummary');
            wrap.innerHTML = `<div class="text-center text-muted py-3">Loading...</div>`;

            fetch(`${API_BASE}/recent-transactions?${query}`)
                .then(r => r.json())
                .then(data => {
                    const rowsData = Array.isArray(data) ? data : [];
                    const totalIn = rowsData.filter(t => t.direction === 'in').reduce((s, t) => s + Number(t.quantity || 0), 0);
                    const totalOut = rowsData.filter(t => t.direction === 'out').reduce((s, t) => s + Number(t.quantity || 0), 0);

                    summary.innerHTML = `
                        <span class="inv-pill inv-pill-neutral">${rowsData.length} Entries</span>
                        <span class="inv-pill inv-pill-green">+${totalIn.toLocaleString()} In</span>
                        <span class="inv-pill inv-pill-red">-${totalOut.toLocaleString()} Out</span>
                    `;

                    if (!rowsData.length) {
                        wrap.innerHTML =
                            `<div class="empty-state"><i class="fas fa-history"></i><p>No transactions found</p></div>`;
                        return;
                    }

                    const header = `
                        <div class="txn-table-header">
                            <div></div>
                            <div>Product</div>
                            <div>Branch / Warehouse</div>
                            <div style="text-align:right">Qty</div>
                            <div style="text-align:right">Date</div>
                        </div>`;

                    const rows = rowsData.map(t => {
                        const isIn = t.direction === 'in';
                        const isOut = t.direction === 'out';
                        const color = isIn ? '#16a34a' : isOut ? '#dc2626' : '#64748b';
                        const icon = isIn ? 'fas fa-arrow-down' : isOut ? 'fas fa-arrow-up' : 'fas fa-exchange-alt';
                        const qtySign = isIn ? '+' : isOut ? '-' : '';
                        const branchWh = t.warehouse && t.warehouse !== 'N/A' ? `${t.branch} · ${t.warehouse}` : t.branch;

                        return `
                            <div class="txn-row">
                                <div class="txn-top">
                                    <div class="txn-icon" style="background:${color}"><i class="${icon}"></i></div>
                                    <div style="min-width:0; flex:1">
                                        <div class="txn-title">${escHtml(t.title)}</div>
                                        <div class="txn-sub">
                                            <span>${escHtml(t.status)}</span>
                                            <span class="txn-voucher"><i class="fas fa-receipt"></i> ${escHtml(t.voucher)}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="txn-meta-grid">
                                    <div class="txn-branch" title="${escHtml(branchWh)}">
                                        <span class="txn-field-label">Branch / Warehouse</span>${escHtml(branchWh)}
                                    </div>
                                    <div class="txn-qty" style="color:${color}">
                                        <span class="txn-field-label">Quantity</span>${qtySign}${Number(t.quantity).toLocaleString()}
                                    </div>
                                    <div class="txn-date">
                                        <span class="txn-field-label">Date</span>${escHtml(t.date)}
                                    </div>
                                </div>
                            </div>`;
                    }).join('');

                    wrap.innerHTML = header + rows;
                })
                .catch(() => {
                    wrap.innerHTML =
                        `<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Failed to load</p></div>`;
                });
        }

        loadRecentTransactions();

        // Populate shared Warehouse dropdowns (Stock Movement + Recent Transactions)
        fetch(`${API_BASE}/warehouse-options`).then(r => r.json()).then(warehouses => {
            if (!Array.isArray(warehouses)) return;
            const optsHtml = `<option value="">All Warehouses</option>` +
                warehouses.map(w => `<option value="${w.id}">${escHtml(w.name)}</option>`).join('');

            const movSelect = document.getElementById('movBranch');
            if (movSelect) movSelect.innerHTML = optsHtml;

            const txnSelect = document.getElementById('txnWarehouse');
            if (txnSelect) txnSelect.innerHTML = optsHtml;
        }).catch(() => {});

        // Generic fullscreen toggle (FontAwesome 5 icons matching loaded CSS)
        let txnFullscreenBackdrop = null;

        document.getElementById('recentTxnExpandBtn').addEventListener('click', function() {
            const panel = document.getElementById('recentTxnPanel');
            const isFullscreen = panel.classList.contains('panel-fullscreen');

            if (isFullscreen) {
                panel.classList.remove('panel-fullscreen');
                txnFullscreenBackdrop?.remove();
                txnFullscreenBackdrop = null;
                this.querySelector('i').className = 'fas fa-expand-arrows-alt';
                this.title = 'Open full page';
            } else {
                panel.classList.add('panel-fullscreen');
                txnFullscreenBackdrop = document.createElement('div');
                txnFullscreenBackdrop.className = 'panel-fullscreen-backdrop';
                document.body.appendChild(txnFullscreenBackdrop);
                this.querySelector('i').className = 'fas fa-compress-arrows-alt';
                this.title = 'Exit full page';

                txnFullscreenBackdrop.addEventListener('click', () => this.click());
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const panel = document.getElementById('recentTxnPanel');
                if (panel.classList.contains('panel-fullscreen')) {
                    document.getElementById('recentTxnExpandBtn').click();
                }
            }
        });
    </script>
@endsection
