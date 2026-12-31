<?php
// includes/header.php
$user = current_user();
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? h($page_title) . ' — ' : '' ?>Canteen Qin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">
    <nav class="bg-slate-900 text-white shadow-md no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center gap-6">
                    <a href="index.php" class="font-bold text-lg tracking-tight text-emerald-400">
                        🍽️ Canteen Qin
                    </a>
                    <div class="hidden md:flex items-center gap-2 text-sm">
                        <a href="index.php" class="px-3 py-2 rounded-md <?= $current_page === 'index.php' ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' ?>">
                            Menu Catalog
                        </a>
                        <?php if ($user): ?>
                            <a href="pos.php" class="px-3 py-2 rounded-md <?= $current_page === 'pos.php' ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' ?>">
                                Cashier POS
                            </a>
                            <?php if ($user['role'] === 'manager'): ?>
                                <a href="menus.php" class="px-3 py-2 rounded-md <?= $current_page === 'menus.php' ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' ?>">
                                    Menu &amp; Stock
                                </a>
                                <a href="dashboard.php" class="px-3 py-2 rounded-md <?= $current_page === 'dashboard.php' ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' ?>">
                                    Manager Dashboard
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flex items-center gap-3 text-sm">
                    <?php if ($user): ?>
                        <span class="text-slate-300 hidden sm:inline">
                            <?= h($user['full_name']) ?>
                            <span class="ml-1 px-2 py-0.5 text-xs rounded-full bg-emerald-600 text-white uppercase"><?= h($user['role']) ?></span>
                        </span>
                        <a href="logout.php" class="px-3 py-1.5 rounded-md bg-rose-600 hover:bg-rose-700 text-white font-medium">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="px-3 py-1.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white font-medium">Staff Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
