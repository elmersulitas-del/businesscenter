<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/helpers/auth.php";
require_login();

$user = current_user();

$selected_month = (int)($_GET['month'] ?? date('n'));
$selected_year  = (int)($_GET['year'] ?? date('Y'));
$selected_description = trim($_GET['description'] ?? '');
$view = trim($_GET['view'] ?? 'summary');

if ($selected_month < 1 || $selected_month > 12) {
    $selected_month = (int)date('n');
}
if ($selected_year < 2000 || $selected_year > 2100) {
    $selected_year = (int)date('Y');
}
if (!in_array($view, ['summary', 'matrix'], true)) {
    $view = 'summary';
}

$monthLabel = date('M', mktime(0, 0, 0, $selected_month, 1, $selected_year)) . '-' . $selected_year;

/* DESCRIPTION OPTIONS */
$descriptionOptions = [];
$descQuery = $conn->query("
    SELECT DISTINCT description
    FROM uniform_items
    WHERE description IS NOT NULL AND description <> ''
    ORDER BY description ASC
");

if ($descQuery) {
    while ($row = $descQuery->fetch_assoc()) {
        $descriptionOptions[] = $row['description'];
    }
}

$isTypeA = strtoupper(trim($selected_description)) === 'TYPE A UNIFORM';
$genderList = $isTypeA ? ['Female', 'Male'] : ['Unisex'];

/* =========================
   SUMMARY DATA
========================= */
$summarySql = "
    SELECT
        level_course,
        description,
        gender,
        SUM(quantity) AS total_qty_sold,
        SUM(selling_price * quantity) AS total_amt_sold,
        SUM(profit) AS total_net_income
    FROM uniform_transactions
    WHERE MONTH(trans_date) = ? AND YEAR(trans_date) = ?
";
$summaryParams = [$selected_month, $selected_year];
$summaryTypes = "ii";

if ($selected_description !== '') {
    $summarySql .= " AND description = ?";
    $summaryParams[] = $selected_description;
    $summaryTypes .= "s";
}

$summarySql .= "
    GROUP BY level_course, description, gender
    ORDER BY level_course ASC, description ASC, gender ASC
";

$stmt = $conn->prepare($summarySql);
$stmt->bind_param($summaryTypes, ...$summaryParams);
$stmt->execute();
$result = $stmt->get_result();

$grouped = [];
$grand_qty = 0;
$grand_amt = 0;
$grand_net = 0;

while ($row = $result->fetch_assoc()) {
    $desc = $row['level_course'] . " - " . $row['description'];

    if (!isset($grouped[$desc])) {
        $grouped[$desc] = [];
    }

    $grouped[$desc][] = $row;
    $grand_qty += (int)$row['total_qty_sold'];
    $grand_amt += (float)$row['total_amt_sold'];
    $grand_net += (float)$row['total_net_income'];
}

/* =========================
   MATRIX DATA
========================= */
$allCategories = [];
$categorySql = "
    SELECT DISTINCT level_course
    FROM uniform_items
    WHERE level_course IS NOT NULL AND level_course <> ''
";
$categoryParams = [];
$categoryTypes = "";

if ($selected_description !== '') {
    $categorySql .= " AND description = ?";
    $categoryParams[] = $selected_description;
    $categoryTypes .= "s";
}

$categorySql .= " ORDER BY level_course ASC";

if (!empty($categoryParams)) {
    $categoryStmt = $conn->prepare($categorySql);
    $categoryStmt->bind_param($categoryTypes, ...$categoryParams);
    $categoryStmt->execute();
    $categoryResult = $categoryStmt->get_result();
} else {
    $categoryResult = $conn->query($categorySql);
}

if ($categoryResult) {
    while ($row = $categoryResult->fetch_assoc()) {
        $allCategories[] = $row['level_course'];
    }
}

$sqlMatrix = "
    SELECT
        ui.level_course,
        ui.description,
        ui.gender,
        ui.size,
        ui.cost_price AS unit_price,
        ui.price AS selling_price,
        (ui.price - ui.cost_price) AS net_income,
        COALESCE(SUM(ut.quantity), 0) AS qty_sold,
        COALESCE(SUM(ut.profit), 0) AS total_net_income
    FROM uniform_items ui
    LEFT JOIN uniform_transactions ut
        ON ut.level_course = ui.level_course
        AND ut.description = ui.description
        AND ut.gender = ui.gender
        AND ut.size = ui.size
        AND MONTH(ut.trans_date) = ?
        AND YEAR(ut.trans_date) = ?
    WHERE ui.level_course <> ''
";
$matrixParams = [$selected_month, $selected_year];
$matrixTypes = "ii";

if ($selected_description !== '') {
    $sqlMatrix .= " AND ui.description = ?";
    $matrixParams[] = $selected_description;
    $matrixTypes .= "s";
}

$sqlMatrix .= "
    GROUP BY
        ui.level_course,
        ui.description,
        ui.gender,
        ui.size,
        ui.cost_price,
        ui.price
    ORDER BY
        ui.level_course ASC,
        FIELD(ui.gender, 'Unisex', 'Female', 'Male'),
        ui.size ASC
";

$stmtMatrix = $conn->prepare($sqlMatrix);
$stmtMatrix->bind_param($matrixTypes, ...$matrixParams);
$stmtMatrix->execute();
$resultMatrix = $stmtMatrix->get_result();

$rawMatrix = [];

while ($row = $resultMatrix->fetch_assoc()) {
    $group = trim($row['level_course']);
    $gender = trim($row['gender']);

    if (!isset($rawMatrix[$group])) {
        $rawMatrix[$group] = [
            'Unisex' => [],
            'Female' => [],
            'Male' => []
        ];
    }

    $rawMatrix[$group][$gender][] = [
        'size' => $row['size'],
        'qty_sold' => (int)$row['qty_sold'],
        'unit_price' => (float)$row['unit_price'],
        'selling_price' => (float)$row['selling_price'],
        'net_income' => (float)$row['net_income'],
        'total_net_income' => (float)$row['total_net_income']
    ];
}

$matrix = [];
foreach ($allCategories as $category) {
    $matrix[$category] = [
        'Unisex' => $rawMatrix[$category]['Unisex'] ?? [],
        'Female' => $rawMatrix[$category]['Female'] ?? [],
        'Male' => $rawMatrix[$category]['Male'] ?? []
    ];
}

$matrixPages = array_chunk($matrix, 4, true);

$todayLabel = date('F d, Y');
$userInitial = strtoupper(substr($user['full_name'] ?? 'A', 0, 1));

$summaryGroupCount = count($grouped);
$matrixCategoryCount = count($allCategories);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly Transaction Summary - Business Center</title>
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
            --table-head: #9fd3ea;
            --table-accent: #efc2a9;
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
            --table-head: #5f8fa7;
            --table-accent: #8e6b5a;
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
            overflow-x: hidden;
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

        .filter-card,
        .report-card {
            border-radius: 24px;
            padding: 20px;
            background: rgba(148, 163, 184, 0.08);
            margin-bottom: 18px;
            width: 100%;
            min-width: 0;
        }

        .filter-card h3,
        .report-card h3 {
            margin: 0 0 14px;
            font-size: 18px;
            color: var(--main-color);
        }

        .filter-row {
            display: flex;
            gap: 12px;
            align-items: end;
            flex-wrap: wrap;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            min-width: 180px;
        }

        .form-group label {
            margin-bottom: 6px;
            font-size: 14px;
            font-weight: 700;
            color: var(--main-color);
        }

        .form-control {
            padding: 11px 12px;
            border: 1px solid var(--input-border);
            border-radius: 12px;
            outline: none;
            background: var(--search-area-bg);
            color: var(--main-color);
        }

        .btn {
            border: none;
            padding: 11px 16px;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary { background: #2563eb; color: #fff; }
        .btn-secondary { background: rgba(148, 163, 184, 0.16); color: var(--main-color); }
        .btn-print { background: #7c3aed; color: #fff; }

        .report-header {
            text-align: center;
            margin-bottom: 12px;
        }

        .report-header h3 {
            margin: 0;
        }

        .table-wrap {
            overflow-x: auto;
            border-radius: 18px;
            width: 100%;
        }

        .report-table {
            border-collapse: collapse;
            width: 100%;
            background: var(--projects-section);
            table-layout: fixed;
        }

        .report-table th,
        .report-table td {
            border: 1px solid var(--message-box-border);
            padding: 8px;
            text-align: center;
            color: var(--main-color);
            overflow-wrap: break-word;
        }

        .report-table th {
            background: var(--table-head);
        }

        .desc-header {
            background: var(--table-accent);
            font-weight: 700;
            text-align: left;
        }

        .sub-label {
            text-align: left;
            padding-left: 20px;
        }

        .grand-total {
            background: var(--table-accent);
            font-weight: 700;
        }

        .matrix-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            align-items: start;
            width: 100%;
        }

        .matrix-section {
            width: 100%;
        }

        .matrix-box {
            border: 1px solid var(--message-box-border);
            background: var(--projects-section);
            min-width: 0;
            width: 100%;
        }

        .matrix-title {
            text-align: center;
            font-weight: 700;
            padding: 8px;
            border-bottom: 1px solid var(--message-box-border);
        }

        .matrix-table {
            width: 100%;
            table-layout: fixed;
        }

        .matrix-table th,
        .matrix-table td {
            word-break: break-word;
            font-size: 13px;
        }

        .gender-head {
            font-weight: 700;
            text-align: left;
        }

        .size-label {
            text-align: left;
            padding-left: 16px;
        }

        .group-total {
            font-weight: 700;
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
            <?php if ($view === 'matrix'): ?>
            display: none;
            <?php endif; ?>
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

        <?php if($view === 'summary'): ?>
        @page {
            size: portrait;
            margin: 16mm 10mm 10mm 10mm;
        }
        <?php else: ?>
        @page {
            size: landscape;
            margin: 8mm;
        }
        <?php endif; ?>

        @media print {
            body {
                background: #fff;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .app-header,
            .app-sidebar,
            .projects-section-header,
            .projects-section-line,
            .filter-card,
            .messages-section,
            .messages-btn {
                display: none !important;
            }

            .app-content {
                display: block;
                padding: 0;
                margin: 0 auto;
            }

            .projects-section {
                padding: 0;
                margin: 0 auto;
                overflow: visible;
                background: #fff;
                border-radius: 0;
            }

            .report-card {
                box-shadow: none;
                border: none;
                padding: 0;
                margin: 0 auto;
                background: #fff;
            }

            .report-header {
                text-align: center;
                margin: 0 0 10px 0;
                padding: 0;
            }

            .report-header h3 {
                font-size: 18px;
                font-weight: bold;
                margin: 0;
                color: #000 !important;
            }

            .table-wrap {
                overflow: visible;
            }

            .report-table {
                width: auto;
                margin: auto;
            }

            <?php if($view === 'summary'): ?>
            .report-table.summary-table {
                width: 100%;
                table-layout: fixed;
            }

            .report-table.summary-table th,
            .report-table.summary-table td {
                font-size: 11px !important;
                padding: 5px 6px !important;
                color: #000 !important;
                border: 1px solid #333 !important;
            }

            .report-table.summary-table th {
                background: #9fd3ea !important;
            }
            <?php endif; ?>

            <?php if($view !== 'summary'): ?>
            .print-page {
                page-break-after: always;
            }

            .print-page:last-child {
                page-break-after: auto;
            }

            .print-two-only {
                display: grid;
                grid-template-columns: repeat(2,1fr);
                gap: 10px;
                width: fit-content;
                margin: auto;
            }

            .matrix-box {
                page-break-inside: avoid;
            }

            .report-table.matrix-table th,
            .report-table.matrix-table td {
                font-size: 9px;
                padding: 4px;
                color: #000 !important;
                border: 1px solid #333 !important;
            }

            .matrix-title {
                font-size: 12px;
                color: #000 !important;
            }

            .matrix-section:not(:first-of-type) .first-page-only {
                display: none !important;
            }
            <?php endif; ?>

            .desc-header,
            .grand-total {
                background: #efc2a9 !important;
            }
        }

        @media screen and (max-width: 1200px) {
            .matrix-grid {
                grid-template-columns: 1fr;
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

            .matrix-grid {
                grid-template-columns: 1fr;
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

            .filter-row {
                flex-direction: column;
                align-items: stretch;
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

            .filter-card,
            .report-card {
                padding: 16px;
            }

            .matrix-table th,
            .matrix-table td {
                font-size: 12px;
                padding: 6px;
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
                <input class="search-input" type="text" placeholder="Monthly transaction summary" readonly>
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

            <button class="notification-btn" title="Monthly Summary">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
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
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4A2 2 0 0 0 21 16z"></path>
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

            <a href="transactions.php" class="app-sidebar-link" title="Transactions">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="12" y1="1" x2="12" y2="23"></line>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7H14.5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
                <span class="tooltip">Transactions</span>
            </a>

            <a href="monthly_transaction_summary.php" class="app-sidebar-link active" title="Monthly Summary">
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
                <p>Monthly Transaction Summary</p>
                <p class="time"><?php echo htmlspecialchars($todayLabel); ?></p>
            </div>

            <div class="projects-section-line">
                <div class="projects-status">
                    <div class="item-status">
                        <span class="status-number"><?php echo (int)$grand_qty; ?></span>
                        <span class="status-type">Total Qty Sold</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number">₱<?php echo number_format($grand_amt, 2); ?></span>
                        <span class="status-type">Total Amount Sold</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number">₱<?php echo number_format($grand_net, 2); ?></span>
                        <span class="status-type">Total Net Income</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number"><?php echo $view === 'summary' ? $summaryGroupCount : $matrixCategoryCount; ?></span>
                        <span class="status-type"><?php echo $view === 'summary' ? 'Summary Groups' : 'Matrix Categories'; ?></span>
                    </div>
                </div>
            </div>

            <div class="filter-card">
                <h3>Report Filter</h3>

                <form method="GET">
                    <div class="filter-row">
                        <div class="form-group">
                            <label>Month</label>
                            <select name="month" class="form-control">
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?php echo $m; ?>" <?php echo $selected_month === $m ? 'selected' : ''; ?>>
                                        <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Year</label>
                            <select name="year" class="form-control">
                                <?php for ($y = date('Y') - 3; $y <= date('Y') + 2; $y++): ?>
                                    <option value="<?php echo $y; ?>" <?php echo $selected_year === $y ? 'selected' : ''; ?>>
                                        <?php echo $y; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Description</label>
                            <select name="description" class="form-control">
                                <option value="">All Description</option>
                                <?php foreach ($descriptionOptions as $desc): ?>
                                    <option value="<?php echo htmlspecialchars($desc); ?>" <?php echo $selected_description === $desc ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($desc); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" name="view" value="summary" class="btn <?php echo $view === 'summary' ? 'btn-primary' : 'btn-secondary'; ?>">
                            View Summary
                        </button>

                        <button type="submit" name="view" value="matrix" class="btn <?php echo $view === 'matrix' ? 'btn-primary' : 'btn-secondary'; ?>">
                            View Matrix
                        </button>

                        <button type="button" class="btn btn-print" onclick="window.print()">Print</button>
                    </div>
                </form>
            </div>

            <?php if ($view === 'summary'): ?>
                <div class="report-card">
                    <div class="report-header">
                        <h3><?php echo htmlspecialchars($monthLabel); ?></h3>
                    </div>

                    <div class="table-wrap">
                        <table class="report-table summary-table">
                            <thead>
                                <tr>
                                    <th>DESCRIPTION</th>
                                    <th>TOTAL QTY SOLD</th>
                                    <th>TOTAL AMT SOLD</th>
                                    <th>TOTAL NET INCOME</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($grouped)): ?>
                                    <?php foreach ($grouped as $desc => $items): ?>
                                        <tr>
                                            <td class="desc-header"><?php echo htmlspecialchars(strtoupper($desc)); ?></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                        </tr>

                                        <?php foreach ($items as $item): ?>
                                            <tr>
                                                <td class="sub-label"><?php echo htmlspecialchars(strtoupper($item['gender'])); ?></td>
                                                <td><?php echo (int)$item['total_qty_sold']; ?></td>
                                                <td><?php echo number_format((float)$item['total_amt_sold'], 2); ?></td>
                                                <td><?php echo number_format((float)$item['total_net_income'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>

                                    <tr class="grand-total">
                                        <td>TOTAL</td>
                                        <td><?php echo (int)$grand_qty; ?></td>
                                        <td><?php echo number_format($grand_amt, 2); ?></td>
                                        <td><?php echo number_format($grand_net, 2); ?></td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4">No monthly summary found for this period.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($view === 'matrix'): ?>
                <div class="report-card">
                    <?php foreach ($matrixPages as $pageIndex => $pageGroups): ?>
                        <div class="print-page matrix-section">
                            <div class="report-header first-page-only">
                                <h3><?php echo htmlspecialchars($monthLabel); ?></h3>
                            </div>

                            <div class="matrix-grid print-two-only">
                                <?php foreach ($pageGroups as $groupName => $genders): ?>
                                    <div class="matrix-box">
                                        <div class="matrix-title"><?php echo htmlspecialchars(strtoupper($groupName)); ?></div>

                                        <table class="report-table matrix-table">
                                            <thead>
                                                <tr>
                                                    <th>DESCRIPTION</th>
                                                    <th>QUANTITY SOLD</th>
                                                    <th>UNIT PRICE</th>
                                                    <th>SELLING PRICE</th>
                                                    <th>NET INCOME</th>
                                                    <th>TOTAL NET INCOME</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($genderList as $gender): ?>
                                                    <tr>
                                                        <td class="gender-head"><?php echo htmlspecialchars(strtoupper($gender)); ?></td>
                                                        <td></td>
                                                        <td></td>
                                                        <td></td>
                                                        <td></td>
                                                        <td></td>
                                                    </tr>

                                                    <?php
                                                    $genderRows = $genders[$gender] ?? [];
                                                    $genderTotalQty = 0;
                                                    $genderTotalNet = 0;
                                                    ?>

                                                    <?php if (!empty($genderRows)): ?>
                                                        <?php foreach ($genderRows as $item): ?>
                                                            <?php
                                                            $genderTotalQty += (int)$item['qty_sold'];
                                                            $genderTotalNet += (float)$item['total_net_income'];
                                                            ?>
                                                            <tr>
                                                                <td class="size-label"><?php echo htmlspecialchars(strtoupper($item['size'])); ?></td>
                                                                <td><?php echo (int)$item['qty_sold']; ?></td>
                                                                <td><?php echo number_format((float)$item['unit_price'], 2); ?></td>
                                                                <td><?php echo number_format((float)$item['selling_price'], 2); ?></td>
                                                                <td><?php echo number_format((float)$item['net_income'], 2); ?></td>
                                                                <td><?php echo number_format((float)$item['total_net_income'], 2); ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>

                                                        <tr class="group-total">
                                                            <td>TOTAL</td>
                                                            <td><?php echo $genderTotalQty; ?></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td><?php echo number_format($genderTotalNet, 2); ?></td>
                                                        </tr>
                                                    <?php else: ?>
                                                        <tr>
                                                            <td class="size-label">-</td>
                                                            <td>0</td>
                                                            <td>0.00</td>
                                                            <td>0.00</td>
                                                            <td>0.00</td>
                                                            <td>0.00</td>
                                                        </tr>
                                                        <tr class="group-total">
                                                            <td>TOTAL</td>
                                                            <td>0</td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td>0.00</td>
                                                        </tr>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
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
                <p>Summary Guide</p>
            </div>

            <div class="messages">
                <div class="message-box">
                    <div class="message-avatar">SM</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Summary View</div>
                        </div>
                        <p class="message-line">Shows grouped monthly totals by level/course, description, and gender.</p>
                        <p class="message-line time">View</p>
                    </div>
                </div>

                <div class="message-box">
                    <div class="message-avatar">MX</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Matrix View</div>
                        </div>
                        <p class="message-line">Shows quantity sold, pricing, and total net income by category, gender, and size.</p>
                        <p class="message-line time">View</p>
                    </div>
                </div>

                <div class="message-box">
                    <div class="message-avatar">PR</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Print Report</div>
                        </div>
                        <p class="message-line">Summary prints in portrait, while matrix prints in landscape automatically.</p>
                        <p class="message-line time">Print</p>
                    </div>
                </div>

                <div class="message-box">
                    <div class="message-avatar">FL</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Filters</div>
                        </div>
                        <p class="message-line">Use month, year, and description to narrow the monthly summary and matrix report.</p>
                        <p class="message-line time">Filter</p>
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

        if (messagesBtn && messagesSection) {
            messagesBtn.addEventListener('click', function () {
                messagesSection.classList.add('show');
            });
        }

        if (messagesClose && messagesSection) {
            messagesClose.addEventListener('click', function () {
                messagesSection.classList.remove('show');
            });
        }
    });
</script>
</body>
</html>