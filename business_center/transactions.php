<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/helpers/auth.php";
require_login();

$user = current_user();

$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');
$filterLevelCourse = trim($_GET['level_course'] ?? '');
$filterDescription = trim($_GET['description'] ?? '');
$filterSize = trim($_GET['size'] ?? '');
$filterGender = trim($_GET['gender'] ?? '');

/* FILTER OPTIONS */
$levelOptions = $conn->query("SELECT DISTINCT level_course FROM uniform_transactions WHERE level_course IS NOT NULL AND level_course != '' ORDER BY level_course ASC");

$filterMap = [];
$mapQuery = $conn->query("
    SELECT DISTINCT level_course, description, size
    FROM uniform_transactions
    WHERE level_course IS NOT NULL AND level_course != ''
      AND description IS NOT NULL AND description != ''
      AND size IS NOT NULL AND size != ''
    ORDER BY level_course ASC, description ASC, size ASC
");

if ($mapQuery) {
    while ($row = $mapQuery->fetch_assoc()) {
        $lc = $row['level_course'];
        $desc = $row['description'];
        $sz = $row['size'];

        if (!isset($filterMap[$lc])) {
            $filterMap[$lc] = [];
        }

        if (!isset($filterMap[$lc][$desc])) {
            $filterMap[$lc][$desc] = [];
        }

        if (!in_array($sz, $filterMap[$lc][$desc], true)) {
            $filterMap[$lc][$desc][] = $sz;
        }
    }
}

/* BUILD QUERY */
$sql = "SELECT 
            t.*,
            t.gender AS trans_gender,
            i.price
        FROM uniform_transactions t
        LEFT JOIN uniform_items i 
            ON t.level_course = i.level_course
            AND t.description = i.description
            AND t.size = i.size
            AND t.gender = i.gender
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
$transactions = $stmt->get_result();

/* SUMMARY */
$summarySql = "SELECT 
                    COUNT(*) AS total_transactions,
                    COALESCE(SUM(t.quantity),0) AS total_quantity,
                    COALESCE(SUM(COALESCE(i.price,0) * t.quantity),0) AS total_sales
               FROM uniform_transactions t
               LEFT JOIN uniform_items i
                    ON t.level_course = i.level_course
                    AND t.description = i.description
                    AND t.size = i.size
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

$queryString = http_build_query([
    'date_from' => $date_from,
    'date_to' => $date_to,
    'level_course' => $filterLevelCourse,
    'description' => $filterDescription,
    'size' => $filterSize,
    'gender' => $filterGender
]);

$todayLabel = date('F d, Y');
$userInitial = strtoupper(substr($user['full_name'] ?? 'A', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - Business Center</title>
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
            overflow: auto;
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
            min-width: 150px;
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

        .summary-card,
        .table-card {
            border-radius: 24px;
            padding: 20px;
            background: rgba(148, 163, 184, 0.08);
            margin-bottom: 18px;
        }

        .summary-card h3,
        .table-card h3 {
            margin: 0 0 14px;
            font-size: 18px;
            color: var(--main-color);
        }

        .summary-layout {
            display: grid;
            grid-template-columns: 1.05fr 1.95fr;
            gap: 18px;
            align-items: start;
        }

        .summary-boxes {
            display: grid;
            gap: 14px;
        }

        .summary-item {
            background: var(--projects-section);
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
            font-size: 28px;
            font-weight: 700;
            color: var(--main-color);
            word-break: break-word;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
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
            outline: none;
            font-size: 14px;
            background: var(--search-area-bg);
            color: var(--main-color);
            min-height: 44px;
        }

        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .actions-row {
            margin-top: 16px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            border: none;
            padding: 11px 16px;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            min-height: 44px;
            white-space: nowrap;
        }

        .btn-success { background: #16a34a; color: #fff; }
        .btn-success:hover { background: #15803d; }

        .btn-secondary { background: rgba(148, 163, 184, 0.16); color: var(--main-color); }
        .btn-secondary:hover { background: rgba(148, 163, 184, 0.24); }

        .btn-print { background: #7c3aed; color: #fff; }
        .btn-print:hover { background: #6d28d9; }

        .table-wrap {
            overflow-x: auto;
            border-radius: 18px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
            overflow: hidden;
            background: var(--projects-section);
            border-radius: 18px;
        }

        table th, table td {
            padding: 13px 12px;
            border-bottom: 1px solid var(--message-box-border);
            text-align: center;
            vertical-align: middle;
            font-size: 14px;
            color: var(--main-color);
        }

        table th {
            background: rgba(148, 163, 184, 0.10);
            color: var(--main-color);
            font-weight: 700;
            white-space: nowrap;
        }

        tbody tr:hover {
            background: var(--message-box-hover);
        }

        .messages-section {
            flex-shrink: 0;
            background-color: var(--projects-section);
            flex: 0 0 340px;
            width: 340px;
            border-radius: 30px;
            position: relative;
            overflow: auto;
            transition: all 300ms cubic-bezier(0.19, 1, 0.56, 1);
            padding-bottom: 20px;
        }

        .messages-close {
            position: absolute;
            top: 12px;
            right: 12px;
            z-index: 3;
            border: none;
            background-color: transparent;
            color: var(--main-color);
            display: none;
        }

        .messages-section .projects-section-header {
            position: sticky;
            top: 0;
            z-index: 1;
            padding: 28px 24px 14px 24px;
            background-color: var(--projects-section);
            margin-bottom: 0;
        }

        .messages {
            padding: 0 0 8px;
        }

        .message-box {
            border-top: 1px solid var(--message-box-border);
            padding: 16px;
            display: flex;
            align-items: flex-start;
            width: 100%;
            gap: 12px;
        }

        .message-box:hover {
            background-color: var(--message-box-hover);
            border-top-color: var(--link-color-hover);
        }

        .message-avatar {
            border-radius: 50%;
            width: 42px;
            height: 42px;
            flex-shrink: 0;
            background: linear-gradient(135deg, #60a5fa, #8b5cf6);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
        }

        .message-content {
            width: 100%;
        }

        .message-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            gap: 8px;
        }

        .message-header .name {
            font-size: 15px;
            line-height: 22px;
            font-weight: 700;
            color: var(--main-color);
            margin: 0;
        }

        .message-line {
            font-size: 13px;
            line-height: 20px;
            margin: 8px 0;
            color: var(--secondary-color);
            opacity: .8;
        }

        .message-line.time {
            text-align: right;
            margin-bottom: 0;
            font-size: 12px;
        }

        .messages-btn {
            border-radius: 10px 0 0 10px;
            position: absolute;
            right: 0;
            top: 72px;
            background-color: var(--message-btn);
            border: none;
            color: var(--main-color);
            justify-content: center;
            align-items: center;
            padding: 6px;
            display: none;
            box-shadow: var(--card-shadow);
        }

        .print-header {
            display: none;
        }

        @page {
            size: legal landscape;
            margin: 10mm;
        }

        @media print {
            body {
                background: #fff;
                color: #000;
            }

            .app-header,
            .app-sidebar,
            .summary-card,
            .messages-section,
            .messages-btn {
                display: none !important;
            }

            .app-content,
            .projects-section {
                display: block;
                padding: 0;
                margin: 0;
                background: #fff;
                border-radius: 0;
            }

            .table-card {
                background: #fff;
                padding: 0;
                margin: 0;
            }

            .table-card h3 {
                display: none;
            }

            .print-header {
                display: block;
                text-align: center;
                margin-bottom: 12px;
            }

            .print-header h2 {
                margin: 0 0 10px;
                font-size: 24px;
            }

            table {
                width: 100%;
                min-width: 100%;
                border-collapse: collapse;
                background: #fff;
            }

            table th, table td {
                border: 1px solid #000;
                font-size: 12px;
                padding: 6px;
                color: #000;
            }
        }

        @media (max-width: 1250px) {
            .summary-layout {
                grid-template-columns: 1fr;
            }

            .filter-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media screen and (max-width: 980px) {
            .app-content {
                gap: 16px;
            }

            .messages-section {
                flex-basis: 300px;
                width: 300px;
            }
        }

        @media screen and (max-width: 880px) {
            .messages-section {
                transform: translateX(100%);
                position: fixed;
                right: 12px;
                top: 86px;
                opacity: 0;
                z-index: 60;
                height: calc(100vh - 100px);
                width: min(360px, calc(100vw - 24px));
            }

            .messages-section.show {
                transform: translateX(0);
                opacity: 1;
            }

            .messages-close {
                display: block;
            }

            .messages-btn {
                display: flex;
            }
        }

        @media screen and (max-width: 720px) {
            .app-name,
            .profile-btn span,
            .search-wrapper {
                display: none;
            }

            .app-header {
                padding: 14px 16px;
            }

            .app-content {
                padding: 12px 16px 16px 0;
            }

            .projects-section-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media screen and (max-width: 520px) {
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

            .filter-grid {
                grid-template-columns: 1fr;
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

            .summary-card,
            .table-card {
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
            <p class="app-name">Business Center</p>

            <div class="search-wrapper">
                <input class="search-input" type="text" placeholder="Transactions and filter summary" readonly>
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

            <button class="notification-btn" title="Transactions">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="12" y1="1" x2="12" y2="23"></line>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7H14.5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
            </button>

            <div class="profile-btn">
                <div class="profile-avatar"><?php echo htmlspecialchars($userInitial); ?></div>
                <span><?php echo htmlspecialchars($user['full_name']); ?></span>
            </div>

            <a href="logout.php" class="logout-link">Logout</a>
        </div>

        <button class="messages-btn" title="Open panel">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
            </svg>
        </button>
    </div>

    <div class="app-content">
        <div class="app-sidebar">
            <a href="dashboard.php" class="app-sidebar-link" title="Dashboard">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                <span class="tooltip">Dashboard</span>
            </a>

            <a href="inventory.php" class="app-sidebar-link" title="Uniform Inventory">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                    <polyline points="7.5 4.21 12 6.81 16.5 4.21"></polyline>
                    <polyline points="7.5 19.79 7.5 14.6 3 12"></polyline>
                    <polyline points="21 12 16.5 14.6 16.5 19.79"></polyline>
                    <polyline points="12 22.08 12 17"></polyline>
                </svg>
                <span class="tooltip">Uniform Inventory</span>
            </a>

            <a href="release_uniform.php" class="app-sidebar-link" title="Release Uniform">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
                </svg>
                <span class="tooltip">Release Uniform</span>
            </a>

            <a href="transactions.php" class="app-sidebar-link active" title="Transactions">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="12" y1="1" x2="12" y2="23"></line>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7H14.5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
                <span class="tooltip">Transactions</span>
            </a>

            <a href="monthly_transaction_summary.php" class="app-sidebar-link" title="Monthly Summary">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M3 3v18h18"></path>
                    <path d="M18 17V9"></path>
                    <path d="M13 17V5"></path>
                    <path d="M8 17v-3"></path>
                </svg>
                <span class="tooltip">Monthly Summary</span>
            </a>

            <a href="stock_in.php" class="app-sidebar-link" title="Stock In">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M12 19V5"></path>
                    <path d="M5 12l7-7 7 7"></path>
                </svg>
                <span class="tooltip">Stock In</span>
            </a>
        </div>

        <div class="projects-section">
            <div class="projects-section-header">
                <p>Transactions</p>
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
                        <span class="status-type">Released Qty</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number">₱<?php echo number_format((float)($summary['total_sales'] ?? 0), 2); ?></span>
                        <span class="status-type">Total Sales</span>
                    </div>
                </div>
            </div>

            <div class="summary-card">
                <h3>Filter Summary</h3>

                <div class="summary-layout">
                    <div class="summary-boxes">
                        <div class="summary-item">
                            <div class="label">Total Transactions</div>
                            <div class="value"><?php echo (int)($summary['total_transactions'] ?? 0); ?></div>
                        </div>

                        <div class="summary-item">
                            <div class="label">Total Released Quantity</div>
                            <div class="value"><?php echo (int)($summary['total_quantity'] ?? 0); ?></div>
                        </div>

                        <div class="summary-item">
                            <div class="label">Total Sales</div>
                            <div class="value">₱<?php echo number_format((float)($summary['total_sales'] ?? 0), 2); ?></div>
                        </div>
                    </div>

                    <div>
                        <form method="GET" id="filterForm">
                            <div class="filter-grid">
                                <div class="form-group">
                                    <label>Date From</label>
                                    <input type="date" name="date_from" class="form-control auto-filter" value="<?php echo htmlspecialchars($date_from); ?>">
                                </div>

                                <div class="form-group">
                                    <label>Date To</label>
                                    <input type="date" name="date_to" class="form-control auto-filter" value="<?php echo htmlspecialchars($date_to); ?>">
                                </div>

                                <div class="form-group">
                                    <label>Level / Course</label>
                                    <select name="level_course" id="level_course_filter" class="form-control auto-filter">
                                        <option value="">All Level / Course</option>
                                        <?php if ($levelOptions): ?>
                                            <?php while ($level = $levelOptions->fetch_assoc()): ?>
                                                <option value="<?php echo htmlspecialchars($level['level_course']); ?>" <?php echo ($filterLevelCourse === $level['level_course']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($level['level_course']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Gender</label>
                                    <select name="gender" class="form-control auto-filter">
                                        <option value="">All Gender</option>
                                        <option value="Male" <?php echo ($filterGender === 'Male') ? 'selected' : ''; ?>>Male</option>
                                        <option value="Female" <?php echo ($filterGender === 'Female') ? 'selected' : ''; ?>>Female</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Description</label>
                                    <select name="description" id="description_filter" class="form-control auto-filter">
                                        <option value="">All Description</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Size</label>
                                    <select name="size" id="size_filter" class="form-control auto-filter">
                                        <option value="">All Size</option>
                                    </select>
                                </div>
                            </div>

                            <div class="actions-row">
                                <a href="transactions.php" class="btn btn-secondary">Reset</a>
                                <a href="export_transactions_excel.php?<?php echo htmlspecialchars($queryString); ?>" class="btn btn-success">Download Excel</a>
                                <button type="button" class="btn btn-print" onclick="window.print()">Print</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="print-header">
                <h2>Business Center Uniform Transactions</h2>
            </div>

            <div class="table-card">
                <h3>Transaction List</h3>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Name</th>
                                <th>Gender</th>
                                <th>Level / Course</th>
                                <th>Size</th>
                                <th>Description</th>
                                <th>OR #</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($transactions && $transactions->num_rows > 0): ?>
                                <?php $no = 1; ?>
                                <?php while ($row = $transactions->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo htmlspecialchars($row['trans_date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['gender'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($row['level_course']); ?></td>
                                        <td><?php echo htmlspecialchars($row['size']); ?></td>
                                        <td><?php echo htmlspecialchars($row['description']); ?></td>
                                        <td><?php echo htmlspecialchars($row['or_number']); ?></td>
                                        <td>₱<?php echo number_format((float)($row['price'] ?? 0), 2); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="padding:20px;">No transactions found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="messages-section">
            <button class="messages-close" type="button">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                </svg>
            </button>

            <div class="projects-section-header">
                <p>Transactions Guide</p>
            </div>

            <div class="messages">
                <div class="message-box">
                    <div class="message-avatar">DT</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Date Filter</div>
                        </div>
                        <p class="message-line">Use Date From and Date To to narrow the report to a specific release period.</p>
                        <p class="message-line time">Filter</p>
                    </div>
                </div>

                <div class="message-box">
                    <div class="message-avatar">LC</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Level / Course</div>
                        </div>
                        <p class="message-line">Select a level/course first so description and size options update correctly.</p>
                        <p class="message-line time">Filter</p>
                    </div>
                </div>

                <div class="message-box">
                    <div class="message-avatar">EX</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Excel Export</div>
                        </div>
                        <p class="message-line">The Download Excel button keeps the current filter values in the exported report.</p>
                        <p class="message-line time">Export</p>
                    </div>
                </div>

                <div class="message-box">
                    <div class="message-avatar">PR</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Print Report</div>
                        </div>
                        <p class="message-line">Use Print to generate a landscape legal-size printable transaction report.</p>
                        <p class="message-line time">Print</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modeSwitch = document.querySelector('.mode-switch');
        var messagesBtn = document.querySelector('.messages-btn');
        var messagesClose = document.querySelector('.messages-close');
        var messagesSection = document.querySelector('.messages-section');

        var savedTheme = localStorage.getItem('bc_theme');
        if (savedTheme === 'dark') {
            document.documentElement.classList.add('dark');
            modeSwitch.classList.add('active');
        }

        modeSwitch.addEventListener('click', function () {
            document.documentElement.classList.toggle('dark');
            modeSwitch.classList.toggle('active');

            if (document.documentElement.classList.contains('dark')) {
                localStorage.setItem('bc_theme', 'dark');
            } else {
                localStorage.setItem('bc_theme', 'light');
            }
        });

        if (messagesBtn) {
            messagesBtn.addEventListener('click', function () {
                messagesSection.classList.add('show');
            });
        }

        if (messagesClose) {
            messagesClose.addEventListener('click', function () {
                messagesSection.classList.remove('show');
            });
        }
    });

    const filterMap = <?php echo json_encode($filterMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

    const filterForm = document.getElementById('filterForm');
    const levelFilter = document.getElementById('level_course_filter');
    const descriptionFilter = document.getElementById('description_filter');
    const sizeFilter = document.getElementById('size_filter');

    const selectedDescription = <?php echo json_encode($filterDescription); ?>;
    const selectedSize = <?php echo json_encode($filterSize); ?>;

    function resetSelect(selectEl, placeholder) {
        selectEl.innerHTML = '';
        const option = document.createElement('option');
        option.value = '';
        option.textContent = placeholder;
        selectEl.appendChild(option);
    }

    function populateDescriptions() {
        const level = levelFilter.value;
        resetSelect(descriptionFilter, 'All Description');
        resetSelect(sizeFilter, 'All Size');

        if (!level || !filterMap[level]) {
            return;
        }

        Object.keys(filterMap[level]).forEach(desc => {
            const option = document.createElement('option');
            option.value = desc;
            option.textContent = desc;
            if (desc === selectedDescription) {
                option.selected = true;
            }
            descriptionFilter.appendChild(option);
        });

        populateSizes();
    }

    function populateSizes() {
        const level = levelFilter.value;
        const desc = descriptionFilter.value;
        resetSelect(sizeFilter, 'All Size');

        if (!level || !desc || !filterMap[level] || !filterMap[level][desc]) {
            return;
        }

        filterMap[level][desc].forEach(sz => {
            const option = document.createElement('option');
            option.value = sz;
            option.textContent = sz;
            if (sz === selectedSize) {
                option.selected = true;
            }
            sizeFilter.appendChild(option);
        });
    }

    levelFilter.addEventListener('change', function () {
        populateDescriptions();
        filterForm.submit();
    });

    descriptionFilter.addEventListener('change', function () {
        populateSizes();
        filterForm.submit();
    });

    sizeFilter.addEventListener('change', function () {
        filterForm.submit();
    });

    document.querySelectorAll('.auto-filter').forEach(el => {
        if (el !== levelFilter && el !== descriptionFilter && el !== sizeFilter) {
            el.addEventListener('change', function () {
                filterForm.submit();
            });
        }
    });

    populateDescriptions();
</script>
</body>
</html>