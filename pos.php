<?php
// pos.php — Cashier Point of Sale with Stock Validation & Automatic Deduction
require_once 'config/db.php';
require_once 'includes/auth.php';
require_role(['cashier', 'manager']);

$error = '';
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $items = $_POST['qty'] ?? [];
    $customer_id = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
    $payment_method = ($_POST['payment_method'] ?? 'Cash') === 'QRIS' ? 'QRIS' : 'Cash';
    $paid_amount = (float)($_POST['paid_amount'] ?? 0);

    // Filter selected items with qty > 0
    $selected = [];
    foreach ($items as $menu_id => $qty) {
        $qty = (int)$qty;
        if ($qty > 0) {
            $selected[(int)$menu_id] = $qty;
        }
    }

    if (empty($selected)) {
        $error = 'Please select at least one menu item with quantity > 0.';
    } else {
        try {
            $pdo->beginTransaction();

            $total_amount = 0.0;
            $line_items = [];

            // Lock selected menu rows for update to prevent race conditions
            $stmtMenu = $pdo->prepare("SELECT id, name, price, stock_qty, is_available FROM menus WHERE id = ? FOR UPDATE");
            foreach ($selected as $menu_id => $qty) {
                $stmtMenu->execute([$menu_id]);
                $menu = $stmtMenu->fetch();

                if (!$menu || !$menu['is_available']) {
                    throw new Exception("Menu item #$menu_id is not available.");
                }
                if ((int)$menu['stock_qty'] < $qty) {
                    throw new Exception("Insufficient stock for {$menu['name']} (Available: {$menu['stock_qty']}, Requested: $qty).");
                }

                $unit_price = (float)$menu['price'];
                $subtotal = $unit_price * $qty;
                $total_amount += $subtotal;

                $line_items[] = [
                    'menu_id' => $menu['id'],
                    'qty' => $qty,
                    'unit_price' => $unit_price,
                    'subtotal' => $subtotal,
                ];
            }

            if ($payment_method === 'QRIS') {
                $paid_amount = $total_amount;
            } elseif ($paid_amount < $total_amount) {
                throw new Exception("Paid amount (" . format_rp($paid_amount) . ") is less than total (" . format_rp($total_amount) . ").");
            }

            $change_amount = max(0, $paid_amount - $total_amount);
            $receipt_no = 'INV-' . date('Ymd-His') . '-' . rand(100, 999);

            // Insert Transaction Header
            $stmtTx = $pdo->prepare("
                INSERT INTO transactions (receipt_no, user_id, customer_id, total_amount, paid_amount, change_amount, payment_method)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtTx->execute([$receipt_no, $user['id'], $customer_id, $total_amount, $paid_amount, $change_amount, $payment_method]);
            $transaction_id = (int)$pdo->lastInsertId();

            // Insert Transaction Details & Deduct Stock
            $stmtDetail = $pdo->prepare("
                INSERT INTO transaction_details (transaction_id, menu_id, qty, unit_price, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtDeduct = $pdo->prepare("UPDATE menus SET stock_qty = stock_qty - ? WHERE id = ?");

            foreach ($line_items as $li) {
                $stmtDetail->execute([$transaction_id, $li['menu_id'], $li['qty'], $li['unit_price'], $li['subtotal']]);
                $stmtDeduct->execute([$li['qty'], $li['menu_id']]);
            }

            $pdo->commit();
            header("Location: receipt.php?id=$transaction_id");
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}

$menus = $pdo->query("SELECT * FROM menus WHERE is_available = 1 ORDER BY category, name")->fetchAll();
$customers = $pdo->query("SELECT id, name, nim_nip FROM customers ORDER BY id")->fetchAll();

$page_title = 'Cashier POS';
require_once 'includes/header.php';
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Cashier Point of Sale (POS)</h1>
    <p class="text-sm text-slate-600">Select menu items, link an optional customer, and process payment.</p>
</div>

<?php if ($error): ?>
    <div class="mb-4 p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm font-medium">
        <?= h($error) ?>
    </div>
<?php endif; ?>

<form method="POST" id="posForm" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Menu Selection -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h2 class="font-semibold text-slate-800">Available Menu Items</h2>
            <span class="text-xs text-slate-500">Enter quantity to add to order</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Menu</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3 text-right">Price</th>
                        <th class="px-4 py-3 text-center">Stock</th>
                        <th class="px-4 py-3 text-center w-28">Qty</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($menus as $m): ?>
                        <?php $disabled = (int)$m['stock_qty'] <= 0; ?>
                        <tr class="<?= $disabled ? 'bg-slate-50 opacity-60' : 'hover:bg-slate-50' ?>">
                            <td class="px-4 py-3 font-medium text-slate-900"><?= h($m['name']) ?></td>
                            <td class="px-4 py-3 text-slate-500"><?= h($m['category']) ?></td>
                            <td class="px-4 py-3 text-right font-medium"><?= format_rp($m['price']) ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $disabled ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' ?>">
                                    <?= (int)$m['stock_qty'] ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <input type="number"
                                       name="qty[<?= (int)$m['id'] ?>]"
                                       min="0"
                                       max="<?= (int)$m['stock_qty'] ?>"
                                       value="0"
                                       data-price="<?= (float)$m['price'] ?>"
                                       <?= $disabled ? 'disabled' : '' ?>
                                       class="qty-input w-20 px-2 py-1 text-center rounded border border-slate-300 focus:ring-2 focus:ring-emerald-500">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Order Summary & Payment -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 h-fit space-y-4">
        <h2 class="font-semibold text-slate-800 border-b border-slate-200 pb-3">Order Summary</h2>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Customer (Optional)</label>
            <select name="customer_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <option value="">-- Walk-in / Anonymous --</option>
                <?php foreach ($customers as $c): ?>
                    <option value="<?= (int)$c['id'] ?>">
                        <?= h($c['name']) ?><?= $c['nim_nip'] ? ' (' . h($c['nim_nip']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Payment Method</label>
            <select name="payment_method" id="paymentMethod" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <option value="Cash">Cash</option>
                <option value="QRIS">QRIS</option>
            </select>
        </div>

        <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
            <div class="flex justify-between text-sm text-slate-600">
                <span>Total Amount</span>
                <span id="totalDisplay" class="text-lg font-bold text-slate-900">Rp 0</span>
            </div>
            <div id="cashFields" class="space-y-2 pt-2 border-t border-slate-200">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Paid Amount (Rp)</label>
                    <input type="number" name="paid_amount" id="paidAmount" min="0" step="500" value="0"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm font-semibold">
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-slate-600">Change</span>
                    <span id="changeDisplay" class="font-semibold text-emerald-700">Rp 0</span>
                </div>
            </div>
        </div>

        <button type="submit" class="w-full py-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold shadow-sm">
            Complete Order &amp; Print Receipt
        </button>
    </div>
</form>

<script>
    const qtyInputs = document.querySelectorAll('.qty-input');
    const totalDisplay = document.getElementById('totalDisplay');
    const paidInput = document.getElementById('paidAmount');
    const changeDisplay = document.getElementById('changeDisplay');
    const paymentMethod = document.getElementById('paymentMethod');
    const cashFields = document.getElementById('cashFields');

    function formatRp(num) {
        return 'Rp ' + Math.max(0, num).toLocaleString('id-ID');
    }

    function recalculate() {
        let total = 0;
        qtyInputs.forEach(input => {
            const q = parseInt(input.value || '0', 10);
            const p = parseFloat(input.dataset.price || '0');
            if (q > 0) total += q * p;
        });
        totalDisplay.textContent = formatRp(total);

        if (paymentMethod.value === 'QRIS') {
            cashFields.style.display = 'none';
            paidInput.value = total;
        } else {
            cashFields.style.display = 'block';
            const paid = parseFloat(paidInput.value || '0');
            changeDisplay.textContent = formatRp(paid - total);
        }
    }

    qtyInputs.forEach(i => i.addEventListener('input', recalculate));
    paidInput.addEventListener('input', recalculate);
    paymentMethod.addEventListener('change', recalculate);
    recalculate();
</script>

<?php require_once 'includes/footer.php'; ?>
