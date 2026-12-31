<?php
// dashboard.php — Manager MIS Dashboard (Sales Cards, Trends, Low-Stock Alerts, Audit Logs)
require_once 'config/db.php';
require_once 'includes/auth.php';
require_role(['manager']);

// Summary KPIs
$todaySales = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0) AS revenue, COUNT(*) AS orders
    FROM transactions
    WHERE DATE(created_at) = CURDATE()
")->fetch();

$allTimeSales = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0) AS revenue, COUNT(*) AS orders
    FROM transactions
")->fetch();

$lowStockMenus = $pdo->query("
    SELECT name, category, stock_qty, min_stock
    FROM menus
    WHERE stock_qty <= min_stock AND is_available = 1
    ORDER BY stock_qty ASC
")->fetchAll();

// Top Selling Menus
$topMenus = $pdo->query("
    SELECT m.name, SUM(td.qty) AS total_qty, SUM(td.subtotal) AS total_revenue
    FROM transaction_details td
    JOIN menus m ON td.menu_id = m.id
    GROUP BY td.menu_id, m.name
    ORDER BY total_qty DESC
    LIMIT 5
")->fetchAll();

// Recent Transactions
$recentTx = $pdo->query("
    SELECT t.id, t.receipt_no, t.total_amount, t.payment_method, t.created_at, u.full_name AS cashier_name
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    ORDER BY t.created_at DESC
    LIMIT 8
")->fetchAll();

// Recent Correction Logs
$logs = $pdo->query("
    SELECT cl.*, m.name AS menu_name, u.full_name AS staff_name
    FROM correction_logs cl
    JOIN menus m ON cl.menu_id = m.id
    JOIN users u ON cl.user_id = u.id
    ORDER BY cl.created_at DESC
    LIMIT 6
")->fetchAll();

$page_title = 'Manager Dashboard';
require_once 'includes/header.php';
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Manager MIS Dashboard</h1>
    <p class="text-sm text-slate-600">Real-time sales performance, inventory alerts, and audit trail.</p>
</div>

<!-- KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs font-medium text-slate-500 uppercase">Today's Revenue</p>
        <p class="text-2xl font-bold text-emerald-700 mt-1"><?= format_rp($todaySales['revenue']) ?></p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs font-medium text-slate-500 uppercase">Today's Orders</p>
        <p class="text-2xl font-bold text-slate-900 mt-1"><?= (int)$todaySales['orders'] ?></p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs font-medium text-slate-500 uppercase">All-Time Revenue</p>
        <p class="text-2xl font-bold text-slate-900 mt-1"><?= format_rp($allTimeSales['revenue']) ?></p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs font-medium text-slate-500 uppercase">Low-Stock Alerts</p>
        <p class="text-2xl font-bold <?= count($lowStockMenus) > 0 ? 'text-amber-600' : 'text-emerald-600' ?> mt-1">
            <?= count($lowStockMenus) ?>
        </p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Low Stock Alerts -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <h2 class="font-semibold text-slate-800">Low-Stock Alerts</h2>
            <a href="menus.php" class="text-xs text-emerald-700 font-medium hover:underline">Manage Stock &rarr;</a>
        </div>
        <?php if (empty($lowStockMenus)): ?>
            <div class="p-6 text-sm text-slate-500 text-center">All active menus have healthy stock levels.</div>
        <?php else: ?>
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">Menu</th>
                        <th class="px-4 py-2.5 text-center">Current</th>
                        <th class="px-4 py-2.5 text-center">Min</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($lowStockMenus as $lm): ?>
                        <tr>
                            <td class="px-4 py-2.5 font-medium text-slate-900"><?= h($lm['name']) ?></td>
                            <td class="px-4 py-2.5 text-center font-bold text-rose-600"><?= (int)$lm['stock_qty'] ?></td>
                            <td class="px-4 py-2.5 text-center text-slate-500"><?= (int)$lm['min_stock'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Top Selling Menus -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
            <h2 class="font-semibold text-slate-800">Top Selling Menus</h2>
        </div>
        <?php if (empty($topMenus)): ?>
            <div class="p-6 text-sm text-slate-500 text-center">No sales recorded yet.</div>
        <?php else: ?>
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">Menu</th>
                        <th class="px-4 py-2.5 text-center">Portions Sold</th>
                        <th class="px-4 py-2.5 text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($topMenus as $tm): ?>
                        <tr>
                            <td class="px-4 py-2.5 font-medium text-slate-900"><?= h($tm['name']) ?></td>
                            <td class="px-4 py-2.5 text-center"><?= (int)$tm['total_qty'] ?></td>
                            <td class="px-4 py-2.5 text-right font-medium text-emerald-700"><?= format_rp($tm['total_revenue']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Transactions & Audit Logs -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
            <h2 class="font-semibold text-slate-800">Recent Transactions</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">Receipt</th>
                        <th class="px-4 py-2.5">Method</th>
                        <th class="px-4 py-2.5 text-right">Total</th>
                        <th class="px-4 py-2.5 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($recentTx as $tx): ?>
                        <tr>
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-700"><?= h($tx['receipt_no']) ?></td>
                            <td class="px-4 py-2.5 text-slate-600"><?= h($tx['payment_method']) ?></td>
                            <td class="px-4 py-2.5 text-right font-medium"><?= format_rp($tx['total_amount']) ?></td>
                            <td class="px-4 py-2.5 text-center">
                                <a href="receipt.php?id=<?= (int)$tx['id'] ?>" class="text-xs text-emerald-700 hover:underline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
            <h2 class="font-semibold text-slate-800">Stock Correction Audit Log</h2>
        </div>
        <?php if (empty($logs)): ?>
            <div class="p-6 text-sm text-slate-500 text-center">No stock corrections logged yet.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Menu</th>
                            <th class="px-4 py-2.5">Change</th>
                            <th class="px-4 py-2.5">Reason</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-900"><?= h($l['menu_name']) ?></td>
                                <td class="px-4 py-2.5 text-xs">
                                    <?= h($l['old_value']) ?> &rarr; <strong><?= h($l['new_value']) ?></strong>
                                </td>
                                <td class="px-4 py-2.5 text-xs text-slate-500"><?= h($l['reason']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
