<?php
// index.php — Public Read-Only Menu Catalog for Campus Community
require_once 'config/db.php';
require_once 'includes/auth.php';

$category = $_GET['category'] ?? 'All';
$allowed_categories = ['All', 'Food', 'Beverage', 'Snack'];
if (!in_array($category, $allowed_categories, true)) {
    $category = 'All';
}

if ($category === 'All') {
    $stmt = $pdo->query("SELECT * FROM menus WHERE is_available = 1 ORDER BY category, name");
} else {
    $stmt = $pdo->prepare("SELECT * FROM menus WHERE is_available = 1 AND category = ? ORDER BY name");
    $stmt->execute([$category]);
}
$menus = $stmt->fetchAll();

$page_title = 'Menu Catalog';
require_once 'includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Menu</h1>
        <p class="text-sm text-slate-600">Live portion availability for students, lecturers, and campus staff.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <?php foreach ($allowed_categories as $cat): ?>
            <a href="?category=<?= urlencode($cat) ?>"
               class="px-3 py-1.5 rounded-full text-sm font-medium border <?= $category === $cat ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100' ?>">
                <?= h($cat) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php if (empty($menus)): ?>
    <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500">
        No menu items available in this category.
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($menus as $m): ?>
            <?php
                $in_stock = (int)$m['stock_qty'] > 0;
                $low_stock = $in_stock && (int)$m['stock_qty'] <= (int)$m['min_stock'];
            ?>
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="text-xs font-semibold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">
                            <?= h($m['category']) ?>
                        </span>
                        <?php if (!$in_stock): ?>
                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700">Sold Out</span>
                        <?php elseif ($low_stock): ?>
                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800">Low Stock (<?= (int)$m['stock_qty'] ?>)</span>
                        <?php else: ?>
                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700">Available (<?= (int)$m['stock_qty'] ?>)</span>
                        <?php endif; ?>
                    </div>
                    <h2 class="text-lg font-semibold text-slate-900"><?= h($m['name']) ?></h2>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-lg font-bold text-emerald-700"><?= format_rp($m['price']) ?></span>
                    <span class="text-xs text-slate-400">Order at Counter</span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
