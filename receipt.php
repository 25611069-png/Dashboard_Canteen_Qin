<?php
// receipt.php — Printable Order Receipt (uses window.print())
require_once 'config/db.php';
require_once 'includes/auth.php';
require_role(['cashier', 'manager']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT t.*, u.full_name AS cashier_name, c.name AS customer_name, c.nim_nip
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN customers c ON t.customer_id = c.id
    WHERE t.id = ?
");
$stmt->execute([$id]);
$tx = $stmt->fetch();

if (!$tx) {
    die("Receipt not found.");
}

$stmtDetails = $pdo->prepare("
    SELECT td.*, m.name AS menu_name
    FROM transaction_details td
    JOIN menus m ON td.menu_id = m.id
    WHERE td.transaction_id = ?
");
$stmtDetails->execute([$id]);
$details = $stmtDetails->fetchAll();

$page_title = 'Receipt ' . $tx['receipt_no'];
require_once 'includes/header.php';
?>

<div class="max-w-md mx-auto bg-white rounded-xl border border-slate-200 shadow-sm p-6">
    <div class="text-center border-b border-dashed border-slate-300 pb-4 mb-4">
        <h1 class="text-lg font-bold text-slate-900">Campus Canteen MIS</h1>
        <p class="text-xs text-slate-500">University Campus Food Court</p>
        <p class="text-xs font-mono text-slate-700 mt-2"><?= h($tx['receipt_no']) ?></p>
        <p class="text-xs text-slate-500"><?= h($tx['created_at']) ?></p>
    </div>

    <div class="text-xs text-slate-600 space-y-1 mb-4">
        <div class="flex justify-between">
            <span>Cashier:</span>
            <span class="font-medium text-slate-800"><?= h($tx['cashier_name']) ?></span>
        </div>
        <div class="flex justify-between">
            <span>Customer:</span>
            <span class="font-medium text-slate-800">
                <?= $tx['customer_name'] ? h($tx['customer_name']) : 'Walk-in' ?>
            </span>
        </div>
        <div class="flex justify-between">
            <span>Payment:</span>
            <span class="font-medium text-slate-800"><?= h($tx['payment_method']) ?></span>
        </div>
    </div>

    <table class="w-full text-xs border-t border-b border-dashed border-slate-300 py-2 mb-4">
        <thead>
            <tr class="text-slate-500">
                <th class="text-left py-1.5">Item</th>
                <th class="text-center py-1.5">Qty</th>
                <th class="text-right py-1.5">Price</th>
                <th class="text-right py-1.5">Subtotal</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php foreach ($details as $d): ?>
                <tr>
                    <td class="py-1.5 font-medium text-slate-800"><?= h($d['menu_name']) ?></td>
                    <td class="py-1.5 text-center"><?= (int)$d['qty'] ?></td>
                    <td class="py-1.5 text-right"><?= format_rp($d['unit_price']) ?></td>
                    <td class="py-1.5 text-right font-medium"><?= format_rp($d['subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="text-sm space-y-1 mb-6">
        <div class="flex justify-between font-bold text-slate-900 text-base">
            <span>Total</span>
            <span><?= format_rp($tx['total_amount']) ?></span>
        </div>
        <div class="flex justify-between text-slate-600">
            <span>Paid</span>
            <span><?= format_rp($tx['paid_amount']) ?></span>
        </div>
        <div class="flex justify-between text-slate-600">
            <span>Change</span>
            <span><?= format_rp($tx['change_amount']) ?></span>
        </div>
    </div>

    <div class="flex gap-2 no-print">
        <button onclick="window.print()" class="flex-1 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium">
            Print Receipt
        </button>
        <a href="pos.php" class="flex-1 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium text-center">
            New Order
        </a>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
