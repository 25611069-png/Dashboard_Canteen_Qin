<?php
// login.php — Role-based Staff Login
require_once 'config/db.php';
require_once 'includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . ($_SESSION['role'] === 'manager' ? 'dashboard.php' : 'pos.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            header('Location: ' . ($user['role'] === 'manager' ? 'dashboard.php' : 'pos.php'));
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

$page_title = 'Staff Login';
require_once 'includes/header.php';
?>

<div class="max-w-md mx-auto mt-8 bg-white rounded-xl border border-slate-200 shadow-sm p-6">
    <h1 class="text-xl font-bold text-slate-900 mb-1">Staff Login</h1>
    <p class="text-sm text-slate-500 mb-5">Sign in as Manager or Cashier to access POS and Inventory.</p>

    <?php if ($error): ?>
        <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">
            <?= h($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Username</label>
            <input type="text" name="username" required autofocus
                   class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <input type="password" name="password" required
                   class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <button type="submit" class="w-full py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">
            Sign In
        </button>
    </form>

    <div class="mt-6 pt-4 border-t border-slate-100 text-xs text-slate-500 space-y-1">
        <p class="font-semibold text-slate-600">Demo Accounts (password: <code>password123</code>):</p>
        <p>&bull; Manager: <code>manager</code></p>
        <p>&bull; Cashier: <code>cashier</code></p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
