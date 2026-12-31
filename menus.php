<?php
// menus.php — Manager Menu CRUD & Stock Adjustment with Audit Logging
require_once 'config/db.php';
require_once 'includes/auth.php';
require_role(['manager']);

$user = current_user();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $category = $_POST['category'] ?? 'Food';
        $price = (float)($_POST['price'] ?? 0);
        $stock_qty = (int)($_POST['stock_qty'] ?? 0);
        $min_stock = (int)($_POST['min_stock'] ?? 5);

        if ($name === '' || $price <= 0) {
            $error = 'Menu name and valid price are required.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO menus (name, category, price, stock_qty, min_stock) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $category, $price, $stock_qty, $min_stock]);
            $message = "Menu item '$name' added.";
        }
    } elseif ($action === 'restock') {
        $menu_id = (int)($_POST['menu_id'] ?? 0);
        $add_qty = (int)($_POST['add_qty'] ?? 0);
        $reason = trim($_POST['reason'] ?? 'Daily restock');

        if ($menu_id > 0 && $add_qty !== 0) {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT stock_qty, name FROM menus WHERE id = ? FOR UPDATE");
            $stmt->execute([$menu_id]);
            $m = $stmt->fetch();

            if ($m) {
                $old_qty = (int)$m['stock_qty'];
                $new_qty = max(0, $old_qty + $add_qty);
                $pdo->prepare("UPDATE menus SET stock_qty = ? WHERE id = ?")->execute([$new_qty, $menu_id]);

                $logType = $add_qty > 0 ? 'RESTOCK' : 'ADJUSTMENT';
                $pdo->prepare("INSERT INTO correction_logs (user_id, menu_id, action_type, old_value, new_value, reason) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([$user['id'], $menu_id, $logType, (string)$old_qty, (string)$new_qty, $reason]);

                $pdo->commit();
                $message = "Stock updated for {$m['name']}: $old_qty → $new_qty.";
            } else {
                $pdo->rollBack();
            }
        }
    } elseif ($action === 'toggle') {
        $menu_id = (int)($_POST['menu_id'] ?? 0);
        $pdo->prepare("UPDATE menus SET is_available = 1 - is_available WHERE id = ?")->execute([$menu_id]);
        $message = "Menu availability updated.";
    }
}

$menus = $pdo->query("SELECT * FROM menus ORDER BY category, name")->fetchAll();

$page_title = 'Menu & Stock Management';
require_once 'includes/header.php';
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Menu &amp; Inventory Management</h1>
    <p class="text-sm text-slate-600">Add new menu items, toggle availability, or restock/adjust portions (logged for audit).</p>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm"><?= h($message) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm"><?= h($error) ?></div>
<?php endif; ?>

<!-- Add New Menu Form -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-6">
    <h2 class="font-semibold text-slate-800 mb-3">Add New Menu Item</h2>
    <form method="POST" class="grid grid-cols-1 sm:grid-cols-6 gap-3 items-end">
        <input type="hidden" name="action" value="add">
        <div class="sm:col-span-2">
            <label class="block text-xs font-medium text-slate-600 mb-1">Menu Name</label>
            <input type="text" name="name" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Category</label>
            <select name="category" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <option value="Food">Food</option>
                <option value="Beverage">Beverage</option>
                <option value="Snack">Snack</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Price (Rp)</label>
            <input type="number" name="price" min="500" step="500" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Initial Stock</label>
            <input type="number" name="stock_qty" min="0" value="10" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <button type="submit" class="w-full py-2 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                + Add Menu
            </button>
        </div>
    </form>
</div>

<!-- Menu Table -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Menu</th>
                    <th class="px-4 py-3">Category</th>
                    <th class="px-4 py-3 text-right">Price</th>
                    <th class="px-4 py-3 text-center">Stock</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3">Restock / Adjust</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($menus as $m): ?>
                    <?php $is_low = (int)$m['stock_qty'] <= (int)$m['min_stock']; ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-900"><?= h($m['name']) ?></td>
                        <td class="px-4 py-3 text-slate-500"><?= h($m['category']) ?></td>
                        <td class="px-4 py-3 text-right font-medium"><?= format_rp($m['price']) ?></td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold <?= $is_low ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700' ?>">
                                <?= (int)$m['stock_qty'] ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <form method="POST" class="inline">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="menu_id" value="<?= (int)$m['id'] ?>">
                                <button type="submit" class="px-2.5 py-1 rounded text-xs font-medium <?= $m['is_available'] ? 'bg-slate-900 text-white' : 'bg-slate-200 text-slate-600' ?>">
                                    <?= $m['is_available'] ? 'Active' : 'Hidden' ?>
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" class="flex items-center gap-2">
                                <input type="hidden" name="action" value="restock">
                                <input type="hidden" name="menu_id" value="<?= (int)$m['id'] ?>">
                                <input type="number" name="add_qty" placeholder="+/-" required class="w-16 px-2 py-1 rounded border border-slate-300 text-xs">
                                <input type="text" name="reason" placeholder="Reason" value="Restock" required class="w-28 px-2 py-1 rounded border border-slate-300 text-xs">
                                <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium">
                                    Save
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
