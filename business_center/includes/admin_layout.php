<?php
if (!isset($pageTitle)) {
    $pageTitle = "Admin Panel";
}
if (!isset($activePage)) {
    $activePage = "";
}
if (!isset($user)) {
    $user = current_user();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - Business Center</title>
    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            margin: 0;
            background: #f1f5f9;
            color: #0f172a;
        }

        .topbar {
            background: #0f172a;
            color: #fff;
            height: 72px;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .topbar h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 700;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .logout-btn {
            display: inline-block;
            color: #fff;
            text-decoration: none;
            background: #dc2626;
            padding: 10px 14px;
            border-radius: 8px;
            font-weight: 600;
        }

        .logout-btn:hover {
            background: #b91c1c;
        }

        .admin-layout {
            display: flex;
            min-height: calc(100vh - 72px);
        }

        .sidebar {
            width: 240px;
            background: #1e293b;
            flex-shrink: 0;
            padding: 18px 0;
            min-height: calc(100vh - 72px);
        }

        .sidebar a {
            display: block;
            color: #e2e8f0;
            text-decoration: none;
            padding: 14px 22px;
            font-size: 16px;
            transition: 0.2s ease;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #334155;
            color: #fff;
        }

        .main-content {
            flex: 1;
            padding: 24px;
            overflow-x: auto;
        }

        .page-header {
            margin-bottom: 20px;
        }

        .page-header h2 {
            margin: 0 0 6px;
            font-size: 30px;
        }

        .muted {
            color: #64748b;
            font-size: 14px;
        }

        .card {
            background: #fff;
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 8px 18px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }

        @media (max-width: 900px) {
            .admin-layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-height: auto;
            }

            .topbar {
                height: auto;
                padding: 16px;
                align-items: flex-start;
                flex-direction: column;
                gap: 10px;
            }

            .main-content {
                padding: 18px;
            }
        }
    </style>
</head>
<body>
    <div class="topbar">
        <h1>Business Center System</h1>
        <div class="topbar-right">
            <span>Welcome, <?php echo htmlspecialchars($user['full_name']); ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

<div class="sidebar">
    <a href="dashboard.php" class="<?php echo $activePage === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
    <a href="inventory.php" class="<?php echo $activePage === 'inventory' ? 'active' : ''; ?>">Uniform Inventory</a>
    <a href="release_uniform.php" class="<?php echo $activePage === 'release_uniform' ? 'active' : ''; ?>">Release Uniform</a>
    <a href="transactions.php" class="<?php echo $activePage === 'transactions' ? 'active' : ''; ?>">Transactions</a>

    <!-- ADD THIS -->
    <a href="monthly_transaction_summary.php" class="<?php echo $activePage === 'monthly_summary' ? 'active' : ''; ?>">Monthly Summary</a>

    <a href="stock_in.php" class="<?php echo $activePage === 'stock_in' ? 'active' : ''; ?>">Stock In</a>
</div>

        <div class="main-content">