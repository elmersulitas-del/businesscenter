<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/helpers/auth.php";
require_login();

$user = current_user();

if (!in_array($user['role'], ['admin', 'head'])) {
    header("Location: dashboard.php");
    exit;
}

$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');
$filterLevelCourse = trim($_GET['level_course'] ?? '');
$filterDescription = trim($_GET['description'] ?? '');
$filterSize = trim($_GET['size'] ?? '');
$filterGender = trim($_GET['gender'] ?? '');

$levelOptions = $conn->query("SELECT DISTINCT level_course FROM uniform_transactions ORDER BY level_course ASC");
$descriptionOptions = $conn->query("SELECT DISTINCT description FROM uniform_transactions ORDER BY description ASC");
$sizeOptions = $conn->query("SELECT DISTINCT size FROM uniform_transactions ORDER BY size ASC");
$genderOptions = $conn->query("SELECT DISTINCT gender FROM uniform_transactions ORDER BY gender ASC");

/* SUMMARY */
$summarySql = "SELECT
    COUNT(*) AS total_transactions,
    COALESCE(SUM(quantity), 0) AS total_quantity,
    COALESCE(SUM(selling_price * quantity), 0) AS total_sales,
    COALESCE(SUM(cost_price * quantity), 0) AS total_cost,
    COALESCE(SUM(profit), 0) AS total_profit
FROM uniform_transactions t
WHERE 1=1";

$summaryParams = [];
$summaryTypes = "";

if ($date_from !== '') {
    $summarySql .= " AND t.trans_date >= ?";
    $summaryParams[] = $date_from;
    $summaryTypes .= "s";
}
if ($date_to !== '') {
    $summarySql .= " AND t.trans_date <= ?";
    $summaryParams[] = $date_to;
    $summaryTypes .= "s";
}
if ($filterLevelCourse !== '') {
    $summarySql .= " AND t.level_course = ?";
    $summaryParams[] = $filterLevelCourse;
    $summaryTypes .= "s";
}
if ($filterDescription !== '') {
    $summarySql .= " AND t.description = ?";
    $summaryParams[] = $filterDescription;
    $summaryTypes .= "s";
}
if ($filterSize !== '') {
    $summarySql .= " AND t.size = ?";
    $summaryParams[] = $filterSize;
    $summaryTypes .= "s";
}
if ($filterGender !== '') {
    $summarySql .= " AND t.gender = ?";
    $summaryParams[] = $filterGender;
    $summaryTypes .= "s";
}

$summaryStmt = $conn->prepare($summarySql);
if (!empty($summaryParams)) {
    $summaryStmt->bind_param($summaryTypes, ...$summaryParams);
}
$summaryStmt->execute();
$summary = $summaryStmt->get_result()->fetch_assoc();

/* LIST */
$sql = "SELECT 
            t.*
        FROM uniform_transactions t
        WHERE 1=1";
$params = [];
$types = "";

if ($date_from !== '') {
    $sql .= " AND t.trans_date >= ?";
    $params[] = $date_from;
    $types .= "s";
}
if ($date_to !== '') {
    $sql .= " AND t.trans_date <= ?";
    $params[] = $date_to;
    $types .= "s";
}
if ($filterLevelCourse !== '') {
    $sql .= " AND t.level_course = ?";
    $params[] = $filterLevelCourse;
    $types .= "s";
}
if ($filterDescription !== '') {
    $sql .= " AND t.description = ?";
    $params[] = $filterDescription;
    $types .= "s";
}
if ($filterSize !== '') {
    $sql .= " AND t.size = ?";
    $params[] = $filterSize;
    $types .= "s";
}
if ($filterGender !== '') {
    $sql .= " AND t.gender = ?";
    $params[] = $filterGender;
    $types .= "s";
}

$sql .= " ORDER BY t.trans_date DESC, t.id DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$rows = $stmt->get_result();

$todayLabel = date('F d, Y');
$userInitial = strtoupper(substr($user['full_name'] ?? 'H', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profit Report - Business Center</title>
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

.section-card {
    border-radius: 24px;
    padding: 20px;
    background: rgba(148, 163, 184, 0.08);
    margin-bottom: 18px;
}

.section-card h3,
.section-card h2 {
    margin: 0 0 14px;
    font-size: 18px;
    color: var(--main-color);
}

.filter-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 14px;
    align-items: end;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    margin-bottom: 6px;
    font-size: 14px;
    font-weight: 700;
    color: var(--main-color);
}

.form-control {
    width: 100%;
    padding: 11px 12px;
    border: 1px solid var(--input-border);
    border-radius: 12px;
    font-size: 14px;
    background: var(--search-area-bg);
    color: var(--main-color);
    min-height: 44px;
    outline: none;
}

.form-control:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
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

.theme-btn.secondary {
    background: rgba(148, 163, 184, 0.16);
    color: var(--main-color);
}

.theme-btn.secondary:hover {
    background: rgba(148, 163, 184, 0.24);
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
}

.summary-item {
    background: rgba(148, 163, 184, 0.08);
    border: 1px solid var(--message-box-border);
    border-radius: 18px;
    padding: 18px;
    text-align: center;
}

.summary-item .label {
    font-size: 14px;
    color: var(--secondary-color);
    margin-bottom: 8px;
}

.summary-item .value {
    font-size: 24px;
    font-weight: 700;
    color: var(--main-color);
    word-break: break-word;
}

.table-wrap {
    overflow-x: auto;
    border-radius: 18px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1100px;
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

@media (max-width: 1200px) {
    .filter-grid,
    .summary-grid {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 980px) {
    .app-content {
        padding: 12px 16px 16px 0;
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

    .filter-grid,
    .summary-grid {
        grid-template-columns: 1fr;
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

    .section-card {
        padding: 16px;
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
                <input class="search-input" type="text" placeholder="Profit report and filters" readonly>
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

            <button class="notification-btn" title="Profit">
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
        <?php include __DIR__ . '/includes/head_sidebar.php'; ?>

        <div class="projects-section">
            <div class="projects-section-header">
                <p>Profit Report</p>
                <p class="time"><?php echo htmlspecialchars($todayLabel); ?></p>
            </div>

            <div class="projects-section-line">
                <div class="projects-status">
                    <div class="item-status">
                        <span class="status-number"><?php echo (int)($summary['total_transactions'] ?? 0); ?></span>
                        <span class="status-type">Transactions</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number"><?php echo (int)($summary['total_quantity'] ?? 0); ?></span>
                        <span class="status-type">Quantity</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number">₱<?php echo number_format((float)($summary['total_sales'] ?? 0), 2); ?></span>
                        <span class="status-type">Total Sales</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number">₱<?php echo number_format((float)($summary['total_cost'] ?? 0), 2); ?></span>
                        <span class="status-type">Total Cost</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number">₱<?php echo number_format((float)($summary['total_profit'] ?? 0), 2); ?></span>
                        <span class="status-type">Total Profit</span>
                    </div>
                </div>
            </div>

            <div class="section-card">
                <h2>Profit Filters</h2>
                <form method="GET">
                    <div class="filter-grid">
                        <div class="form-group">
                            <label>Date From</label>
                            <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>

                        <div class="form-group">
                            <label>Date To</label>
                            <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>

                        <div class="form-group">
                            <label>Level / Course</label>
                            <select name="level_course" class="form-control">
                                <option value="">All</option>
                                <?php while ($row = $levelOptions->fetch_assoc()): ?>
                                    <option value="<?php echo htmlspecialchars($row['level_course']); ?>" <?php echo $filterLevelCourse === $row['level_course'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($row['level_course']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Description</label>
                            <select name="description" class="form-control">
                                <option value="">All</option>
                                <?php while ($row = $descriptionOptions->fetch_assoc()): ?>
                                    <option value="<?php echo htmlspecialchars($row['description']); ?>" <?php echo $filterDescription === $row['description'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($row['description']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Size</label>
                            <select name="size" class="form-control">
                                <option value="">All</option>
                                <?php while ($row = $sizeOptions->fetch_assoc()): ?>
                                    <option value="<?php echo htmlspecialchars($row['size']); ?>" <?php echo $filterSize === $row['size'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($row['size']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Gender</label>
                            <select name="gender" class="form-control">
                                <option value="">All</option>
                                <?php while ($row = $genderOptions->fetch_assoc()): ?>
                                    <option value="<?php echo htmlspecialchars($row['gender']); ?>" <?php echo $filterGender === $row['gender'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($row['gender']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>

                    <div style="margin-top:14px; display:flex; gap:10px; flex-wrap:wrap;">
                        <button type="submit" class="theme-btn primary">Filter</button>
                        <a href="profit_report.php" class="theme-btn secondary">Reset</a>
                    </div>
                </form>
            </div>

            <div class="section-card">
                <h3>Profit Summary</h3>
                <div class="summary-grid">
                    <div class="summary-item">
                        <div class="label">Total Transactions</div>
                        <div class="value"><?php echo (int)$summary['total_transactions']; ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="label">Total Quantity</div>
                        <div class="value"><?php echo (int)$summary['total_quantity']; ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="label">Total Sales</div>
                        <div class="value">₱<?php echo number_format((float)$summary['total_sales'], 2); ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="label">Total Cost</div>
                        <div class="value">₱<?php echo number_format((float)$summary['total_cost'], 2); ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="label">Total Profit</div>
                        <div class="value">₱<?php echo number_format((float)$summary['total_profit'], 2); ?></div>
                    </div>
                </div>
            </div>

            <div class="section-card">
                <h3>Profit Transactions</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Name</th>
                                <th>Gender</th>
                                <th>Level / Course</th>
                                <th>Description</th>
                                <th>Size</th>
                                <th>OR #</th>
                                <th>Qty</th>
                                <th>Selling Price</th>
                                <th>Cost Price</th>
                                <th>Profit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($rows && $rows->num_rows > 0): ?>
                                <?php $no = 1; ?>
                                <?php while ($row = $rows->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo htmlspecialchars($row['trans_date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['gender'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($row['level_course']); ?></td>
                                        <td><?php echo htmlspecialchars($row['description']); ?></td>
                                        <td><?php echo htmlspecialchars($row['size']); ?></td>
                                        <td><?php echo htmlspecialchars($row['or_number']); ?></td>
                                        <td><?php echo (int)$row['quantity']; ?></td>
                                        <td><?php echo number_format((float)$row['selling_price'], 2); ?></td>
                                        <td><?php echo number_format((float)$row['cost_price'], 2); ?></td>
                                        <td><?php echo number_format((float)$row['profit'], 2); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="12">No profit records found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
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
</script>
</body>
</html>