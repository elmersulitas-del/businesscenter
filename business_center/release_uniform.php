<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/helpers/auth.php";
require_login();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$user = current_user();

function log_activity(mysqli $conn, ?int $userId, string $action, string $details): void
{
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $action, $details);
    $stmt->execute();
    $stmt->close();
}

$message = "";
$messageType = "success";

$trans_date = date('Y-m-d');
$student_name = "";
$gender = "";
$level_course = "";
$description = "";
$size = "";
$or_number = "";
$quantity = 1;

/*
Required columns in uniform_transactions:
- trans_date
- student_name
- gender
- level_course
- description
- size
- or_number
- quantity
- selling_price
- cost_price
- profit
*/

$inventoryMap = [];
$inventoryQuery = $conn->query("
    SELECT id, level_course, gender, description, size, selling_area_qty, stockroom_qty, quantity, status
    FROM uniform_items
    WHERE status = 'available' AND quantity > 0
    ORDER BY level_course ASC, gender ASC, description ASC, size ASC
");

if ($inventoryQuery) {
    while ($row = $inventoryQuery->fetch_assoc()) {
        $lc = $row['level_course'];
        $genderKey = $row['gender'];
        $desc = $row['description'];
        $sz = $row['size'];

        if (!isset($inventoryMap[$lc])) {
            $inventoryMap[$lc] = [];
        }

        if (!isset($inventoryMap[$lc][$genderKey])) {
            $inventoryMap[$lc][$genderKey] = [];
        }

        if (!isset($inventoryMap[$lc][$genderKey][$desc])) {
            $inventoryMap[$lc][$genderKey][$desc] = [];
        }

        $inventoryMap[$lc][$genderKey][$desc][] = [
            'id' => (int)$row['id'],
            'size' => $sz,
            'selling_area_qty' => (int)$row['selling_area_qty'],
            'stockroom_qty' => (int)$row['stockroom_qty'],
            'quantity' => (int)$row['quantity']
        ];
    }
}

$levelOptions = array_keys($inventoryMap);

/* RELEASE UNIFORM */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $trans_date = trim($_POST['trans_date'] ?? date('Y-m-d'));
    $student_name = trim($_POST['student_name'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $level_course = trim($_POST['level_course'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $size = trim($_POST['size'] ?? '');
    $or_number = trim($_POST['or_number'] ?? '');
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));

    if ($student_name === '' || $level_course === '' || $gender === '' || $description === '' || $size === '' || $or_number === '') {
        $message = "Please fill in all required fields.";
        $messageType = "error";
    } else {
        $checkOr = $conn->prepare("SELECT id FROM uniform_transactions WHERE or_number = ? LIMIT 1");
        $checkOr->bind_param("s", $or_number);
        $checkOr->execute();
        $orExists = $checkOr->get_result()->fetch_assoc();
        $checkOr->close();

        if ($orExists) {
            $message = "OR number already exists.";
            $messageType = "error";
        } else {
            $find = $conn->prepare("
    SELECT *
    FROM uniform_items
    WHERE level_course = ?
      AND description = ?
      AND size = ?
      AND status = 'available'
      AND (gender = ? OR gender = 'Unisex')
    ORDER BY CASE
        WHEN gender = ? THEN 1
        WHEN gender = 'Unisex' THEN 2
        ELSE 3
    END
    LIMIT 1
");

$find->bind_param("sssss", $level_course, $description, $size, $gender, $gender);

$find->execute();
$item = $find->get_result()->fetch_assoc();
$find->close();
            

            if (!$item) {
                $message = "No matching uniform found in inventory.";
                $messageType = "error";
            } else {
                $itemId = (int)$item['id'];
                $actualGender = trim($item['gender'] ?? $gender);
                $report_group = trim($item['report_group'] ?? '');
                $selling = (int)$item['selling_area_qty'];
                $stockroom = (int)$item['stockroom_qty'];
                $totalAvailable = $selling + $stockroom;
                $sellingPrice = (float)$item['price'];
                $costPrice = (float)$item['cost_price'];
                $profit = ($sellingPrice - $costPrice) * $quantity;

                if ($totalAvailable < $quantity) {
                    $message = "Not enough stock available.";
                    $messageType = "error";
                } else {
                    $remainingQty = $quantity;

                    if ($selling >= $remainingQty) {
                        $selling -= $remainingQty;
                        $remainingQty = 0;
                    } else {
                        $remainingQty -= $selling;
                        $selling = 0;
                    }

                    if ($remainingQty > 0) {
                        $stockroom -= $remainingQty;
                    }

                    $newTotal = $selling + $stockroom;
                    $newStatus = $newTotal > 0 ? 'available' : 'unavailable';

                    $conn->begin_transaction();

                    try {
                        $insert = $conn->prepare("
                            INSERT INTO uniform_transactions
                            (trans_date, student_name, gender, level_course, report_group, description, size, or_number, quantity, selling_price, cost_price, profit)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");
$insert->bind_param(
    "ssssssssiddd",
    $trans_date,
    $student_name,
    $actualGender,
    $level_course,
    $report_group,
    $description,
    $size,
    $or_number,
    $quantity,
    $sellingPrice,
    $costPrice,
    $profit
);
                        $insert->execute();
                        $insert->close();

                        $update = $conn->prepare("
                            UPDATE uniform_items
                            SET selling_area_qty = ?, stockroom_qty = ?, quantity = ?, status = ?
                            WHERE id = ?
                        ");
                        $update->bind_param("iiisi", $selling, $stockroom, $newTotal, $newStatus, $itemId);
                        $update->execute();
                        $update->close();

                        $conn->commit();

                        log_activity(
                            $conn,
                            $user['id'],
                            "Release Uniform",
                            "Released {$quantity} {$description} - {$size} ({$gender}) for {$student_name} ({$level_course}) OR#: {$or_number}"
                        );

                        $message = "Uniform released successfully.";
                        $messageType = "success";

                        $trans_date = date('Y-m-d');
                        $student_name = "";
                        $gender = "";
                        $level_course = "";
                        $description = "";
                        $size = "";
                        $or_number = "";
                        $quantity = 1;

                        $inventoryMap = [];
                        $inventoryQuery = $conn->query("
                            SELECT id, level_course, gender, description, size, selling_area_qty, stockroom_qty, quantity, status
                            FROM uniform_items
                            WHERE status = 'available' AND quantity > 0
                            ORDER BY level_course ASC, gender ASC, description ASC, size ASC
                        ");

                        if ($inventoryQuery) {
                            while ($row = $inventoryQuery->fetch_assoc()) {
                                $lc = $row['level_course'];
                                $genderKey = $row['gender'];
                                $desc = $row['description'];
                                $sz = $row['size'];

                                if (!isset($inventoryMap[$lc])) {
                                    $inventoryMap[$lc] = [];
                                }

                                if (!isset($inventoryMap[$lc][$genderKey])) {
                                    $inventoryMap[$lc][$genderKey] = [];
                                }

                                if (!isset($inventoryMap[$lc][$genderKey][$desc])) {
                                    $inventoryMap[$lc][$genderKey][$desc] = [];
                                }

                                $inventoryMap[$lc][$genderKey][$desc][] = [
                                    'id' => (int)$row['id'],
                                    'size' => $sz,
                                    'selling_area_qty' => (int)$row['selling_area_qty'],
                                    'stockroom_qty' => (int)$row['stockroom_qty'],
                                    'quantity' => (int)$row['quantity']
                                ];
                            }
                        }

                        $levelOptions = array_keys($inventoryMap);

                    } catch (Exception $e) {
                        $conn->rollback();
                        $message = "Failed to release uniform: " . $e->getMessage();
                        $messageType = "error";
                    }
                }
            }
        }
    }
}

$recentReleases = $conn->query("
    SELECT *
    FROM uniform_transactions
    ORDER BY id DESC
    LIMIT 15
");

$inventoryJson = json_encode($inventoryMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$todayLabel = date('F d, Y');
$userInitial = strtoupper(substr($user['full_name'] ?? 'A', 0, 1));

$availableCombinations = 0;
$availableTotalQty = 0;
foreach ($inventoryMap as $lcData) {
    foreach ($lcData as $genderData) {
        foreach ($genderData as $descData) {
            foreach ($descData as $itemData) {
                $availableCombinations++;
                $availableTotalQty += (int)$itemData['quantity'];
            }
        }
    }
}

$recentReleaseCount = 0;
$recentReleaseQty = 0;
$recentReleaseSummary = $conn->query("
    SELECT COUNT(*) AS total_rows, COALESCE(SUM(quantity), 0) AS total_qty
    FROM (
        SELECT quantity
        FROM uniform_transactions
        ORDER BY id DESC
        LIMIT 15
    ) t
");
if ($recentReleaseSummary) {
    $recentReleaseSummaryRow = $recentReleaseSummary->fetch_assoc();
    $recentReleaseCount = (int)($recentReleaseSummaryRow['total_rows'] ?? 0);
    $recentReleaseQty = (int)($recentReleaseSummaryRow['total_qty'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Release Uniform - Business Center</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }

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

        .search-input::placeholder {
            color: var(--secondary-color);
            opacity: .7;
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

        .top-card,
        .table-card,
        .form-card {
            border-radius: 24px;
            padding: 20px;
            background: rgba(148, 163, 184, 0.08);
            margin-bottom: 18px;
        }

        .top-card h3,
        .table-card h3,
        .form-card h3 {
            margin: 0 0 14px;
            font-size: 18px;
            color: var(--main-color);
        }

        .alert {
            padding: 14px 16px;
            border-radius: 14px;
            margin-bottom: 18px;
            font-size: 14px;
            font-weight: 500;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
        }

        .alert-error {
            background: #fee2e2;
            color: #b91c1c;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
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
        }

        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .btn-primary {
            border: none;
            background: #2563eb;
            color: #fff;
            padding: 12px 18px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        .stock-preview {
            margin-top: 14px;
            padding: 14px 16px;
            border-radius: 14px;
            background: rgba(37, 99, 235, 0.10);
            color: #1d4ed8;
            font-size: 14px;
            display: none;
            line-height: 1.6;
        }

        .stock-preview strong {
            color: var(--main-color);
        }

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

        table tbody tr:hover {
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

            .table-card,
            .top-card,
            .form-card {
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
                <input class="search-input" type="text" placeholder="Release uniform transactions" readonly>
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

            <button class="notification-btn" title="Release">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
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

            <a href="release_uniform.php" class="app-sidebar-link active" title="Release Uniform">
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
                <p>Release Uniform</p>
                <p class="time"><?php echo htmlspecialchars($todayLabel); ?></p>
            </div>

            <div class="projects-section-line">
                <div class="projects-status">
                    <div class="item-status">
                        <span class="status-number"><?php echo $availableCombinations; ?></span>
                        <span class="status-type">Available Variants</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number"><?php echo $availableTotalQty; ?></span>
                        <span class="status-type">Available Stock</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number"><?php echo $recentReleaseCount; ?></span>
                        <span class="status-type">Recent Records</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number"><?php echo $recentReleaseQty; ?></span>
                        <span class="status-type">Recent Released Qty</span>
                    </div>
                </div>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert <?php echo $messageType === 'success' ? 'alert-success' : 'alert-error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="form-card">
                <h3>Release Form</h3>

                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" name="trans_date" class="form-control" value="<?php echo htmlspecialchars($trans_date); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Student Name</label>
                            <input type="text" name="student_name" class="form-control" value="<?php echo htmlspecialchars($student_name); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Level / Course</label>
                            <select name="level_course" id="level_course" class="form-control" required>
                                <option value="">Select Level / Course</option>
                                <?php foreach ($levelOptions as $option): ?>
                                    <option value="<?php echo htmlspecialchars($option); ?>" <?php echo $level_course === $option ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($option); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Gender</label>
                            <select name="gender" id="gender" class="form-control" required>
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo $gender === 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo $gender === 'Female' ? 'selected' : ''; ?>>Female</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Description</label>
                            <select name="description" id="description" class="form-control" required>
                                <option value="">Select Description</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Size</label>
                            <select name="size" id="size" class="form-control" required>
                                <option value="">Select Size</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>OR Number</label>
                            <input type="text" name="or_number" class="form-control" value="<?php echo htmlspecialchars($or_number); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Quantity</label>
                            <input type="number" name="quantity" class="form-control" min="1" value="<?php echo (int)$quantity; ?>" required>
                        </div>
                    </div>

                    <div id="stockPreview" class="stock-preview"></div>

                    <div style="margin-top:16px;">
                        <button type="submit" class="btn-primary">Release Uniform</button>
                    </div>
                </form>
            </div>

            <div class="table-card">
                <h3>Recent Releases</h3>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Student Name</th>
                                <th>Gender</th>
                                <th>Level / Course</th>
                                <th>Description</th>
                                <th>Size</th>
                                <th>OR #</th>
                                <th>Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recentReleases && $recentReleases->num_rows > 0): ?>
                                <?php $no = 1; ?>
                                <?php while ($row = $recentReleases->fetch_assoc()): ?>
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
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align:center; padding:20px;">No release transactions yet.</td>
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
                <p>Release Guide</p>
            </div>

            <div class="messages">
                <div class="message-box">
                    <div class="message-avatar">01</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Choose Level / Course</div>
                        </div>
                        <p class="message-line">Start by selecting the student’s level or course before the dependent fields update.</p>
                        <p class="message-line time">Step 1</p>
                    </div>
                </div>

                <div class="message-box">
                    <div class="message-avatar">02</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Choose Gender</div>
                        </div>
                        <p class="message-line">After selecting gender, the available descriptions and sizes will load automatically.</p>
                        <p class="message-line time">Step 2</p>
                    </div>
                </div>

                <div class="message-box">
                    <div class="message-avatar">03</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Check Stock Preview</div>
                        </div>
                        <p class="message-line">The stock preview shows selling area, stockroom, and total available quantity.</p>
                        <p class="message-line time">Step 3</p>
                    </div>
                </div>

                <div class="message-box">
                    <div class="message-avatar">04</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Submit Release</div>
                        </div>
                        <p class="message-line">Once submitted, inventory quantities are deducted automatically and the transaction is recorded.</p>
                        <p class="message-line time">Step 4</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const inventoryMap = <?php echo $inventoryJson ?: '{}'; ?>;

const levelSelect = document.getElementById('level_course');
const genderSelect = document.getElementById('gender');
const descriptionSelect = document.getElementById('description');
const sizeSelect = document.getElementById('size');
const stockPreview = document.getElementById('stockPreview');

const selectedDescription = <?php echo json_encode($description); ?>;
const selectedSize = <?php echo json_encode($size); ?>;

function resetSelect(selectEl, placeholder) {
    selectEl.innerHTML = '';
    const option = document.createElement('option');
    option.value = '';
    option.textContent = placeholder;
    selectEl.appendChild(option);
}

function getMergedDescriptions(level, gender) {
    const merged = {};

    if (!inventoryMap[level]) return merged;

    if (inventoryMap[level]['Unisex']) {
        Object.keys(inventoryMap[level]['Unisex']).forEach(desc => {
            if (!merged[desc]) merged[desc] = [];
            merged[desc] = merged[desc].concat(inventoryMap[level]['Unisex'][desc]);
        });
    }

    if (gender && inventoryMap[level][gender]) {
        Object.keys(inventoryMap[level][gender]).forEach(desc => {
            if (!merged[desc]) merged[desc] = [];
            merged[desc] = merged[desc].concat(inventoryMap[level][gender][desc]);
        });
    }

    return merged;
}

function updateDescriptions() {
    const level = levelSelect.value;
    const gender = genderSelect.value;

    resetSelect(descriptionSelect, 'Select Description');
    resetSelect(sizeSelect, 'Select Size');
    stockPreview.style.display = 'none';
    stockPreview.innerHTML = '';

    if (!level || !gender) return;

    const mergedDescriptions = getMergedDescriptions(level, gender);
    const descriptions = Object.keys(mergedDescriptions);

    descriptions.forEach(desc => {
        const option = document.createElement('option');
        option.value = desc;
        option.textContent = desc;
        if (desc === selectedDescription && !descriptionSelect.dataset.initialized) {
            option.selected = true;
        }
        descriptionSelect.appendChild(option);
    });

    descriptionSelect.dataset.initialized = '1';
    updateSizes();
}

function updateSizes() {
    const level = levelSelect.value;
    const gender = genderSelect.value;
    const desc = descriptionSelect.value;

    resetSelect(sizeSelect, 'Select Size');
    stockPreview.style.display = 'none';
    stockPreview.innerHTML = '';

    if (!level || !gender || !desc) return;

    const mergedDescriptions = getMergedDescriptions(level, gender);
    if (!mergedDescriptions[desc]) return;

    const seenSizes = new Set();

    mergedDescriptions[desc].forEach(item => {
        if (seenSizes.has(item.size)) return;
        seenSizes.add(item.size);

        const option = document.createElement('option');
        option.value = item.size;
        option.textContent = item.size;
        if (item.size === selectedSize && !sizeSelect.dataset.initialized) {
            option.selected = true;
        }
        sizeSelect.appendChild(option);
    });

    sizeSelect.dataset.initialized = '1';
    updateStockPreview();
}

function updateStockPreview() {
    const level = levelSelect.value;
    const gender = genderSelect.value;
    const desc = descriptionSelect.value;
    const selectedSizeValue = sizeSelect.value;

    stockPreview.style.display = 'none';
    stockPreview.innerHTML = '';

    if (!level || !gender || !desc || !selectedSizeValue) return;

    const mergedDescriptions = getMergedDescriptions(level, gender);
    if (!mergedDescriptions[desc]) return;

    const match = mergedDescriptions[desc].find(item => item.size === selectedSizeValue);
    if (!match) return;

    stockPreview.innerHTML = `
        <strong>Available Stock Preview</strong><br>
        Selling Area: ${match.selling_area_qty} |
        Stockroom: ${match.stockroom_qty} |
        Total Available: ${match.quantity}
    `;
    stockPreview.style.display = 'block';
}

levelSelect.addEventListener('change', function() {
    descriptionSelect.dataset.initialized = '';
    sizeSelect.dataset.initialized = '';
    updateDescriptions();
});

genderSelect.addEventListener('change', function() {
    descriptionSelect.dataset.initialized = '';
    sizeSelect.dataset.initialized = '';
    updateDescriptions();
});

descriptionSelect.addEventListener('change', function() {
    sizeSelect.dataset.initialized = '';
    updateSizes();
});

sizeSelect.addEventListener('change', updateStockPreview);

updateDescriptions();
</script>
</body>
</html>