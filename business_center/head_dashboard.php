<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/helpers/auth.php";
require_login();

$user = current_user();

if (!in_array($user['role'], ['admin', 'head'])) {
    header("Location: dashboard.php");
    exit;
}

/* SALES */
$salesToday = 0;
$totalSales = 0;
$totalProfit = 0;
$totalInventory = 0;
$totalStocks = 0;

$res1 = $conn->query("
    SELECT COALESCE(SUM(selling_price * quantity), 0) AS total
    FROM uniform_transactions
    WHERE trans_date = CURDATE()
");
if ($res1) {
    $salesToday = (float)($res1->fetch_assoc()['total'] ?? 0);
}

$res2 = $conn->query("
    SELECT COALESCE(SUM(selling_price * quantity), 0) AS total
    FROM uniform_transactions
");
if ($res2) {
    $totalSales = (float)($res2->fetch_assoc()['total'] ?? 0);
}

$res3 = $conn->query("
    SELECT COALESCE(SUM(profit), 0) AS total
    FROM uniform_transactions
");
if ($res3) {
    $totalProfit = (float)($res3->fetch_assoc()['total'] ?? 0);
}

$res4 = $conn->query("SELECT COUNT(*) AS total FROM uniform_items");
if ($res4) {
    $totalInventory = (int)($res4->fetch_assoc()['total'] ?? 0);
}

$res5 = $conn->query("SELECT COALESCE(SUM(quantity), 0) AS total FROM uniform_items");
if ($res5) {
    $totalStocks = (int)($res5->fetch_assoc()['total'] ?? 0);
}

/* LOW STOCK */
$lowStock = $conn->query("
    SELECT item_code, level_course, description, size, quantity
    FROM uniform_items
    WHERE quantity <= reorder_level
    ORDER BY quantity ASC
    LIMIT 10
");

/* RECENT SALES */
$recentSales = $conn->query("
    SELECT trans_date, student_name, level_course, description, size, or_number, selling_price, quantity, profit
    FROM uniform_transactions
    ORDER BY id DESC
    LIMIT 10
");

$dailySales = $conn->query("
    SELECT 
        d.report_date AS trans_date,
        COALESCE(COUNT(t.id), 0) AS total_transactions,
        COALESCE(SUM(t.quantity), 0) AS total_quantity,
        COALESCE(SUM(t.selling_price * t.quantity), 0) AS total_sales,
        COALESCE(SUM(t.profit), 0) AS total_profit
    FROM (
        SELECT CURDATE() AS report_date
        UNION
        SELECT DISTINCT trans_date AS report_date
        FROM uniform_transactions
    ) d
    LEFT JOIN uniform_transactions t
        ON t.trans_date = d.report_date
    GROUP BY d.report_date
    ORDER BY d.report_date DESC
    LIMIT 30
");

$todayLabel = date('F d, Y');
$userInitial = strtoupper(substr($user['full_name'] ?? 'H', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Head Dashboard - Business Center</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }

        :root {
            --app-container: #f3f6fd;
            --main-color: #1f1c2e;
            --secondary-color: #4a4a4a;
            --link-color: #1f1c2e;
            --link-color-hover: #c3cff4;
            --link-color-active: #fff;
            --link-color-active-bg: #1f1c2e;
            --projects-section: #ffffff;
            --message-box-hover: #fafcff;
            --message-box-border: #e9ebf0;
            --button-bg: #1f1c24;
            --search-area-bg: #ffffff;
            --message-btn: #ffffff;
            --card-shadow: 0 2px 6px rgba(136,148,171,.2), 0 24px 20px -24px rgba(71,82,107,.1);
            --input-border: #dbe3f1;
        }

        html.dark {
            --app-container: #111827;
            --main-color: #ffffff;
            --secondary-color: rgba(255,255,255,.8);
            --projects-section: #1f2937;
            --link-color: rgba(255,255,255,.8);
            --link-color-hover: rgba(195, 207, 244, 0.1);
            --link-color-active-bg: rgba(195, 207, 244, 0.2);
            --button-bg: #1f2937;
            --search-area-bg: #1f2937;
            --message-box-hover: #243244;
            --message-box-border: rgba(255,255,255,.1);
            --message-btn: rgba(195, 207, 244, 0.1);
            --card-shadow: none;
            --input-border: rgba(255,255,255,.14);
        }

        html, body {
            width: 100%;
            min-height: 100vh;
            margin: 0;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background-color: var(--app-container);
            color: var(--main-color);
        }

        button, a, input, select {
            font-family: inherit;
        }

        button, a {
            cursor: pointer;
        }

        .app-container {
            width: 100%;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-color: var(--app-container);
            transition: .2s;
        }

        .app-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            padding: 16px 24px;
            position: sticky;
            top: 0;
            z-index: 50;
            background: var(--app-container);
        }

        .app-header-left,
        .app-header-right {
            display: flex;
            align-items: center;
        }

        .app-header-left {
            flex-grow: 1;
            gap: 16px;
        }

        .app-header-right button,
        .app-header-right a {
            margin-left: 10px;
        }

        .app-icon {
            width: 26px;
            height: 2px;
            border-radius: 4px;
            background-color: var(--main-color);
            position: relative;
            display: inline-block;
            flex-shrink: 0;
        }

        .app-icon:before,
        .app-icon:after {
            content: '';
            position: absolute;
            width: 12px;
            height: 2px;
            border-radius: 4px;
            background-color: var(--main-color);
            left: 50%;
            transform: translateX(-50%);
        }

        .app-icon:before { top: -6px; }
        .app-icon:after { bottom: -6px; }

        .app-name {
            color: var(--main-color);
            margin: 0;
            font-size: 20px;
            line-height: 24px;
            font-weight: 700;
            white-space: nowrap;
        }

        .search-wrapper {
            border-radius: 20px;
            background-color: var(--search-area-bg);
            padding-right: 12px;
            height: 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            max-width: 420px;
            color: var(--secondary-color);
            box-shadow: var(--card-shadow);
            overflow: hidden;
            margin-left: 8px;
        }

        .search-input {
            border: none;
            flex: 1;
            outline: none;
            height: 100%;
            padding: 0 20px;
            font-size: 15px;
            background-color: var(--search-area-bg);
            color: var(--main-color);
        }

        .mode-switch,
        .notification-btn {
            background-color: transparent;
            border: none;
            padding: 0;
            color: var(--main-color);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 32px;
            width: 32px;
        }

        .mode-switch.active .moon {
            fill: var(--main-color);
        }

        .profile-btn {
            padding: 0 0 0 12px;
            border: 0;
            background-color: transparent;
            display: flex;
            align-items: center;
            border-left: 2px solid rgba(148, 163, 184, 0.35);
            text-decoration: none;
        }

        .profile-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            margin-right: 8px;
            background: linear-gradient(135deg, #8b5cf6, #3b82f6);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            flex-shrink: 0;
        }

        .profile-btn span {
            color: var(--main-color);
            font-size: 15px;
            line-height: 24px;
            font-weight: 700;
            white-space: nowrap;
        }

        .logout-link {
            text-decoration: none;
            background: #ef4444;
            color: #fff;
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            margin-left: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .logout-link:hover {
            background: #dc2626;
        }

        .app-content {
            display: flex;
            flex: 1;
            overflow: hidden;
            padding: 16px 24px 24px 0;
            gap: 24px;
        }

        .app-sidebar {
            padding: 20px 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 88px;
            flex-shrink: 0;
        }

        .app-sidebar-link {
            color: var(--link-color);
            margin: 10px 0;
            transition: .2s;
            border-radius: 18px;
            width: 48px;
            height: 48px;
            display: flex;
            justify-content: center;
            align-items: center;
            text-decoration: none;
            position: relative;
        }

        .app-sidebar-link:hover {
            background-color: var(--link-color-hover);
            color: var(--link-color-active);
        }

        .app-sidebar-link.active {
            background-color: var(--link-color-active-bg);
            color: var(--link-color-active);
        }

        .app-sidebar-link .tooltip {
            position: absolute;
            left: 60px;
            white-space: nowrap;
            background: var(--projects-section);
            color: var(--main-color);
            padding: 8px 12px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            box-shadow: var(--card-shadow);
            opacity: 0;
            pointer-events: none;
            transform: translateY(4px);
            transition: .2s;
            z-index: 10;
        }

        .app-sidebar-link:hover .tooltip {
            opacity: 1;
            transform: translateY(0);
        }

        .projects-section {
            flex: 1;
            background-color: var(--projects-section);
            border-radius: 32px;
            padding: 28px 28px 24px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .projects-section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            color: var(--main-color);
            gap: 16px;
            flex-wrap: wrap;
        }

        .projects-section-header p {
            font-size: 26px;
            line-height: 32px;
            font-weight: 700;
            opacity: .95;
            margin: 0;
            color: var(--main-color);
        }

        .projects-section-header .time {
            font-size: 18px;
            color: var(--secondary-color);
        }

        .projects-section-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 28px;
            gap: 18px;
            flex-wrap: wrap;
        }

        .projects-status {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
        }

        .item-status {
            display: flex;
            flex-direction: column;
            min-width: 160px;
            background: rgba(148, 163, 184, 0.08);
            border-radius: 18px;
            padding: 14px 16px;
        }

        .status-number {
            font-size: 24px;
            line-height: 30px;
            font-weight: 700;
            color: var(--main-color);
        }

        .status-type {
            color: var(--secondary-color);
            font-size: 14px;
            margin-top: 2px;
        }

        .theme-btn {
            border: none;
            border-radius: 12px;
            padding: 11px 16px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: .2s;
        }

        .theme-btn.primary {
            background: #2563eb;
            color: #fff;
        }

        .theme-btn.primary:hover {
            background: #1d4ed8;
        }

        .section-card {
            border-radius: 24px;
            padding: 20px;
            background: rgba(148, 163, 184, 0.08);
            margin-bottom: 18px;
        }

        .section-card h3 {
            margin: 0 0 14px;
            font-size: 18px;
            color: var(--main-color);
        }

        .table-wrap {
            overflow-x: auto;
            border-radius: 18px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
            background: var(--projects-section);
            border-radius: 18px;
            overflow: hidden;
        }

        th, td {
            padding: 12px 10px;
            border-bottom: 1px solid var(--message-box-border);
            text-align: center;
            font-size: 14px;
            color: var(--main-color);
        }

        th {
            background: rgba(148, 163, 184, 0.10);
            font-weight: 700;
        }

        tr:hover td {
            background: var(--message-box-hover);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 999;
            inset: 0;
            background: rgba(0,0,0,0.5);
            padding: 20px;
            overflow-y: auto;
        }

        .modal-content {
            background: var(--projects-section);
            margin: 40px auto;
            padding: 25px;
            border-radius: 20px;
            width: 760px;
            max-width: 95%;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            color: var(--main-color);
        }

        .modal-lg {
            width: 1000px;
            max-width: 98%;
        }

        .close-btn {
            float: right;
            font-size: 28px;
            cursor: pointer;
            line-height: 1;
            background: transparent;
            border: none;
            color: var(--main-color);
        }

        @media (max-width: 980px) {
            .app-content {
                padding: 12px 16px 16px 0;
            }

            .projects-status {
                width: 100%;
            }
        }

        @media (max-width: 720px) {
            .app-name,
            .profile-btn span,
            .search-wrapper {
                display: none;
            }

            .app-header {
                padding: 14px 16px;
            }
        }

        @media (max-width: 520px) {
            .app-sidebar {
                display: none;
            }

            .app-content {
                padding: 12px;
            }

            .projects-section {
                padding: 22px 16px 18px;
                border-radius: 24px;
            }

            .projects-section-header p,
            .projects-section-header .time {
                font-size: 18px;
            }

            .item-status {
                min-width: calc(50% - 7px);
            }

            .profile-avatar {
                width: 28px;
                height: 28px;
                font-size: 12px;
                margin-right: 0;
            }

            .logout-link {
                padding: 8px 10px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
<div class="app-container">
    <div class="app-header">
        <div class="app-header-left">
            <span class="app-icon"></span>
            <p class="app-name">Business Center Head</p>

            <div class="search-wrapper">
                <input class="search-input" type="text" placeholder="Head dashboard overview" readonly>
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="M21 21l-4.35-4.35"></path>
                </svg>
            </div>
        </div>

        <div class="app-header-right">
            <button class="mode-switch" title="Switch Theme">
                <svg class="moon" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" width="24" height="24" viewBox="0 0 24 24">
                    <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"></path>
                </svg>
            </button>

            <button class="notification-btn" title="Overview">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M3 3v18h18"></path>
                    <path d="M18 17V9"></path>
                    <path d="M13 17V5"></path>
                    <path d="M8 17v-3"></path>
                </svg>
            </button>

            <div class="profile-btn">
                <div class="profile-avatar"><?php echo htmlspecialchars($userInitial); ?></div>
                <span><?php echo htmlspecialchars($user['full_name']); ?></span>
            </div>

            <a href="logout.php" class="logout-link">Logout</a>
        </div>
    </div>

    <div class="app-content">
        <?php include __DIR__ . "/includes/head_sidebar.php"; ?>

        <div class="projects-section">
            <div class="projects-section-header">
                <p>Overview</p>
                <p class="time"><?php echo htmlspecialchars($todayLabel); ?></p>
            </div>

            <div class="projects-section-line">
                <div class="projects-status">
                    <div class="item-status">
                        <span class="status-number">₱<?php echo number_format($salesToday, 2); ?></span>
                        <span class="status-type">Sales Today</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number">₱<?php echo number_format($totalSales, 2); ?></span>
                        <span class="status-type">Total Sales</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number">₱<?php echo number_format($totalProfit, 2); ?></span>
                        <span class="status-type">Total Profit</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number"><?php echo $totalInventory; ?></span>
                        <span class="status-type">Inventory Items</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number"><?php echo $totalStocks; ?></span>
                        <span class="status-type">Total Stocks</span>
                    </div>
                </div>

                <button class="theme-btn primary" onclick="openDailySalesModal()">📊 View Daily Sales Summary</button>
            </div>

            <div class="section-card">
                <h3>Low Stock Items</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Level / Course</th>
                                <th>Description</th>
                                <th>Size</th>
                                <th>Stock Left</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($lowStock && $lowStock->num_rows > 0): ?>
                                <?php while ($row = $lowStock->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['item_code']); ?></td>
                                        <td><?php echo htmlspecialchars($row['level_course']); ?></td>
                                        <td><?php echo htmlspecialchars($row['description']); ?></td>
                                        <td><?php echo htmlspecialchars($row['size']); ?></td>
                                        <td><?php echo (int)$row['quantity']; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5">No low stock items.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="section-card">
                <h3>Recent Sales</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Name</th>
                                <th>Level / Course</th>
                                <th>Description</th>
                                <th>Size</th>
                                <th>OR #</th>
                                <th>Sale</th>
                                <th>Profit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recentSales && $recentSales->num_rows > 0): ?>
                                <?php while ($row = $recentSales->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['trans_date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['level_course']); ?></td>
                                        <td><?php echo htmlspecialchars($row['description']); ?></td>
                                        <td><?php echo htmlspecialchars($row['size']); ?></td>
                                        <td><?php echo htmlspecialchars($row['or_number']); ?></td>
                                        <td>₱<?php echo number_format((float)$row['selling_price'] * (int)$row['quantity'], 2); ?></td>
                                        <td>₱<?php echo number_format((float)$row['profit'], 2); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="8">No sales yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="dailySalesModal" class="modal">
    <div class="modal-content modal-lg">
        <button class="close-btn" onclick="closeDailySalesModal()">&times;</button>

        <h3 style="margin-top:0;">Daily Sales Summary</h3>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Total Transactions</th>
                        <th>Total Quantity Sold</th>
                        <th>Total Sales</th>
                        <th>Total Profit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($dailySales && $dailySales->num_rows > 0): ?>
                        <?php while ($row = $dailySales->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['trans_date']); ?></td>
                                <td><?php echo (int)$row['total_transactions']; ?></td>
                                <td><?php echo (int)$row['total_quantity']; ?></td>
                                <td>₱<?php echo number_format((float)$row['total_sales'], 2); ?></td>
                                <td>₱<?php echo number_format((float)$row['total_profit'], 2); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">No daily sales records yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modeSwitch = document.querySelector('.mode-switch');

    var savedTheme = localStorage.getItem('bc_head_theme');
    if (savedTheme === 'dark') {
        document.documentElement.classList.add('dark');
        modeSwitch.classList.add('active');
    }

    modeSwitch.addEventListener('click', function () {
        document.documentElement.classList.toggle('dark');
        modeSwitch.classList.toggle('active');

        if (document.documentElement.classList.contains('dark')) {
            localStorage.setItem('bc_head_theme', 'dark');
        } else {
            localStorage.setItem('bc_head_theme', 'light');
        }
    });
});

function openDailySalesModal() {
    document.getElementById('dailySalesModal').style.display = 'block';
}

function closeDailySalesModal() {
    document.getElementById('dailySalesModal').style.display = 'none';
}

window.addEventListener('click', function(event) {
    const modal = document.getElementById('dailySalesModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
});
</script>
</body>
</html>