<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/helpers/auth.php";
require_login();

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

$filterLevelCourse = trim($_GET['level_course'] ?? '');

/* LOAD LEVEL / COURSE OPTIONS */
$levelCourseOptions = [];
$levelResult = $conn->query("SELECT level_name FROM levels_courses ORDER BY level_name ASC");
if ($levelResult) {
    while ($row = $levelResult->fetch_assoc()) {
        $levelCourseOptions[] = $row['level_name'];
    }
}

/* ADD LEVEL / COURSE */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_level_course') {
    $new_level_course = trim($_POST['new_level_course'] ?? '');

    if ($new_level_course === '') {
        $message = "Please enter a level/course name.";
        $messageType = "error";
    } else {
        $checkLevel = $conn->prepare("SELECT id FROM levels_courses WHERE level_name = ? LIMIT 1");
        $checkLevel->bind_param("s", $new_level_course);
        $checkLevel->execute();
        $existingLevel = $checkLevel->get_result()->fetch_assoc();
        $checkLevel->close();

        if ($existingLevel) {
            $message = "Level/Course already exists.";
            $messageType = "error";
        } else {
            $insertLevel = $conn->prepare("INSERT INTO levels_courses (level_name) VALUES (?)");
            $insertLevel->bind_param("s", $new_level_course);

            if ($insertLevel->execute()) {
                log_activity($conn, $user['id'], "Add Level/Course", "Added level/course {$new_level_course}");
                $message = "Level/Course added successfully.";
                $messageType = "success";

                if (!in_array($new_level_course, $levelCourseOptions, true)) {
                    $levelCourseOptions[] = $new_level_course;
                    sort($levelCourseOptions);
                }
            } else {
                $message = "Failed to add level/course.";
                $messageType = "error";
            }
            $insertLevel->close();
        }
    }
}

/* ADD ITEM */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_item') {
    $item_code = trim($_POST['item_code'] ?? '');
    $level_course = trim($_POST['level_course'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $size = trim($_POST['size'] ?? '');
    $gender = trim($_POST['gender'] ?? 'Unisex');
    $selling_area_qty = (int)($_POST['selling_area_qty'] ?? 0);
    $stockroom_qty = (int)($_POST['stockroom_qty'] ?? 0);
    $quantity = $selling_area_qty + $stockroom_qty;
    $reorder_level = (int)($_POST['reorder_level'] ?? 5);
    $price = (float)($_POST['price'] ?? 0);
    $cost_price = (float)($_POST['cost_price'] ?? 0);
    $status = trim($_POST['status'] ?? 'available');

    if ($item_code === '' || $level_course === '' || $description === '' || $size === '') {
        $message = "Please fill in item code, level/course, description, and size.";
        $messageType = "error";
    } else {
        $check = $conn->prepare("SELECT id FROM uniform_items WHERE item_code = ? LIMIT 1");
        $check->bind_param("s", $item_code);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc();
        $check->close();

        if ($exists) {
            $message = "Item code already exists.";
            $messageType = "error";
        } else {
            $stmt = $conn->prepare("
                INSERT INTO uniform_items
                (item_code, level_course, description, size, gender, selling_area_qty, stockroom_qty, quantity, reorder_level, price, cost_price, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "sssssiiiidds",
                $item_code,
                $level_course,
                $description,
                $size,
                $gender,
                $selling_area_qty,
                $stockroom_qty,
                $quantity,
                $reorder_level,
                $price,
                $cost_price,
                $status
            );

            if ($stmt->execute()) {
                log_activity($conn, $user['id'], "Add Uniform", "Added {$item_code} - {$description} - {$size}");
                $message = "Uniform item added successfully.";
                $messageType = "success";
            } else {
                $message = "Failed to add uniform item.";
                $messageType = "error";
            }
            $stmt->close();
        }
    }
}

/* UPDATE ITEM */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_item') {
    $id = (int)($_POST['id'] ?? 0);
    $item_code = trim($_POST['item_code'] ?? '');
    $level_course = trim($_POST['level_course'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $size = trim($_POST['size'] ?? '');
    $gender = trim($_POST['gender'] ?? 'Unisex');
    $selling_area_qty = (int)($_POST['selling_area_qty'] ?? 0);
    $stockroom_qty = (int)($_POST['stockroom_qty'] ?? 0);
    $quantity = $selling_area_qty + $stockroom_qty;
    $reorder_level = (int)($_POST['reorder_level'] ?? 5);
    $price = (float)($_POST['price'] ?? 0);
    $cost_price = (float)($_POST['cost_price'] ?? 0);
    $status = trim($_POST['status'] ?? 'available');

    if ($id <= 0 || $item_code === '' || $level_course === '' || $description === '' || $size === '') {
        $message = "Invalid update request.";
        $messageType = "error";
    } else {
        $check = $conn->prepare("SELECT id FROM uniform_items WHERE item_code = ? AND id != ? LIMIT 1");
        $check->bind_param("si", $item_code, $id);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc();
        $check->close();

        if ($exists) {
            $message = "Another item already uses that item code.";
            $messageType = "error";
        } else {
            $stmt = $conn->prepare("
                UPDATE uniform_items
                SET item_code = ?, level_course = ?, description = ?, size = ?, gender = ?,
                    selling_area_qty = ?, stockroom_qty = ?, quantity = ?, reorder_level = ?, price = ?, cost_price = ?, status = ?
                WHERE id = ?
            ");
            $stmt->bind_param(
                "sssssiiiiddsi",
                $item_code,
                $level_course,
                $description,
                $size,
                $gender,
                $selling_area_qty,
                $stockroom_qty,
                $quantity,
                $reorder_level,
                $price,
                $cost_price,
                $status,
                $id
            );

            if ($stmt->execute()) {
                log_activity($conn, $user['id'], "Update Uniform", "Updated {$item_code} - {$description} - {$size}");
                $message = "Uniform item updated successfully.";
                $messageType = "success";
            } else {
                $message = "Failed to update uniform item.";
                $messageType = "error";
            }
            $stmt->close();
        }
    }
}

/* FETCH INVENTORY LIST */
$sql = "SELECT * FROM uniform_items WHERE 1=1";
$params = [];
$types = "";

if ($filterLevelCourse !== '') {
    $sql .= " AND level_course = ?";
    $params[] = $filterLevelCourse;
    $types .= "s";
}

$sql .= " ORDER BY level_course ASC, gender ASC, size ASC, description ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$items = $stmt->get_result();

$totalInventoryItems = 0;
$totalInventoryQty = 0;
$lowStockCount = 0;
$outOfStockCount = 0;

$summaryQuery = $conn->query("SELECT quantity, reorder_level FROM uniform_items");
if ($summaryQuery) {
    while ($summaryRow = $summaryQuery->fetch_assoc()) {
        $totalInventoryItems++;
        $qty = (int)$summaryRow['quantity'];
        $reorder = (int)$summaryRow['reorder_level'];
        $totalInventoryQty += $qty;

        if ($qty <= 0) {
            $outOfStockCount++;
        } elseif ($qty <= $reorder) {
            $lowStockCount++;
        }
    }
}

$userInitial = strtoupper(substr($user['full_name'] ?? 'A', 0, 1));
$todayLabel = date('F d, Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Uniform Inventory - Business Center</title>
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

        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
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

        .top-card {
            border-radius: 24px;
            padding: 20px;
            background: rgba(148, 163, 184, 0.08);
            margin-bottom: 18px;
        }

        .top-card h3 {
            margin: 0 0 14px;
            font-size: 18px;
            color: var(--main-color);
        }

        .quick-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-chip {
            text-decoration: none;
            padding: 10px 14px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            transition: .2s;
            background: rgba(148, 163, 184, 0.14);
            color: var(--main-color);
        }

        .filter-chip:hover {
            background: rgba(148, 163, 184, 0.24);
        }

        .filter-chip.active {
            background: var(--link-color-active-bg);
            color: var(--link-color-active);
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

        .table-card {
            border-radius: 26px;
            padding: 20px;
            background: rgba(148, 163, 184, 0.08);
        }

        .table-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }

        .table-card-header h3 {
            margin: 0;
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
            min-width: 1250px;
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

        .clickable-row {
            cursor: pointer;
        }

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }

        .badge-ok {
            background: #dcfce7;
            color: #166534;
        }

        .badge-low {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-out {
            background: #fee2e2;
            color: #b91c1c;
        }

        .status-pill {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            background: rgba(37, 99, 235, 0.1);
            color: #2563eb;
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

        .modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 999;
            background: rgba(15, 23, 42, 0.55);
            overflow-y: auto;
            padding: 24px;
        }

        .modal-content {
            background: var(--projects-section);
            margin: 40px auto;
            padding: 24px;
            border-radius: 24px;
            width: 820px;
            max-width: 96%;
            box-shadow: 0 18px 35px rgba(0,0,0,0.22);
            color: var(--main-color);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 22px;
        }

        .close-btn {
            font-size: 30px;
            cursor: pointer;
            line-height: 1;
            background: transparent;
            border: none;
            color: var(--main-color);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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

        .modal-actions {
            margin-top: 18px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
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
            .top-card {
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
                <input class="search-input" type="text" placeholder="Uniform inventory management" readonly>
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

            <button class="notification-btn" title="Inventory">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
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

            <a href="inventory.php" class="app-sidebar-link active" title="Uniform Inventory">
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
                <p>Uniform Inventory</p>
                <p class="time"><?php echo htmlspecialchars($todayLabel); ?></p>
            </div>

            <div class="projects-section-line">
                <div class="projects-status">
                    <div class="item-status">
                        <span class="status-number"><?php echo $totalInventoryItems; ?></span>
                        <span class="status-type">Item Records</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number"><?php echo $totalInventoryQty; ?></span>
                        <span class="status-type">Total Quantity</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number"><?php echo $lowStockCount; ?></span>
                        <span class="status-type">Low Stock</span>
                    </div>

                    <div class="item-status">
                        <span class="status-number"><?php echo $outOfStockCount; ?></span>
                        <span class="status-type">Out of Stock</span>
                    </div>
                </div>

                <div class="action-buttons">
                    <button class="theme-btn primary" type="button" onclick="openAddModal()">+ Add Uniform</button>
                    <a href="inventory.php" class="theme-btn secondary">Refresh</a>
                </div>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert <?php echo $messageType === 'success' ? 'alert-success' : 'alert-error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="top-card">
                <h3>Quick Category Filter</h3>
                <div class="quick-buttons">
                    <a href="inventory.php" class="filter-chip <?php echo $filterLevelCourse === '' ? 'active' : ''; ?>">All</a>
                    <?php foreach ($levelCourseOptions as $option): ?>
                        <a href="inventory.php?level_course=<?php echo urlencode($option); ?>" class="filter-chip <?php echo $filterLevelCourse === $option ? 'active' : ''; ?>">
                            <?php echo htmlspecialchars($option); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="table-card">
                <div class="table-card-header">
                    <h3>Inventory List</h3>
                    <div style="color: var(--secondary-color); font-size: 14px;">
                        Click any row to update item details
                    </div>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Item Code</th>
                            <th>Level / Course</th>
                            <th>Description</th>
                            <th>Gender</th>
                            <th>Size</th>
                            <th>Selling Area</th>
                            <th>Stockroom</th>
                            <th>Total Qty</th>
                            <th>Reorder Level</th>
                            <th>Price</th>
                            <th>Cost Price</th>
                            <th>Status</th>
                            <th>Stock Alert</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if ($items && $items->num_rows > 0): ?>
                            <?php $no = 1; ?>
                            <?php while ($row = $items->fetch_assoc()): ?>
                                <?php
                                $qty = (int)$row['quantity'];
                                $reorder = (int)$row['reorder_level'];

                                if ($qty <= 0) {
                                    $stockBadge = '<span class="badge badge-out">Out of Stock</span>';
                                } elseif ($qty <= $reorder) {
                                    $stockBadge = '<span class="badge badge-low">Low Stock</span>';
                                } else {
                                    $stockBadge = '<span class="badge badge-ok">Normal</span>';
                                }
                                ?>
                                <tr class="clickable-row"
                                    onclick="openUpdateModal(
                                        '<?php echo (int)$row['id']; ?>',
                                        '<?php echo htmlspecialchars(addslashes($row['item_code'])); ?>',
                                        '<?php echo htmlspecialchars(addslashes($row['level_course'])); ?>',
                                        '<?php echo htmlspecialchars(addslashes($row['description'])); ?>',
                                        '<?php echo htmlspecialchars(addslashes($row['size'])); ?>',
                                        '<?php echo htmlspecialchars(addslashes($row['gender'])); ?>',
                                        '<?php echo (int)$row['selling_area_qty']; ?>',
                                        '<?php echo (int)$row['stockroom_qty']; ?>',
                                        '<?php echo (int)$row['reorder_level']; ?>',
                                        '<?php echo (float)$row['price']; ?>',
                                        '<?php echo (float)$row['cost_price']; ?>',
                                        '<?php echo htmlspecialchars(addslashes($row['status'])); ?>'
                                    )">
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo htmlspecialchars($row['item_code']); ?></td>
                                    <td><?php echo htmlspecialchars($row['level_course']); ?></td>
                                    <td><?php echo htmlspecialchars($row['description']); ?></td>
                                    <td><?php echo htmlspecialchars($row['gender']); ?></td>
                                    <td><?php echo htmlspecialchars($row['size']); ?></td>
                                    <td><?php echo (int)$row['selling_area_qty']; ?></td>
                                    <td><?php echo (int)$row['stockroom_qty']; ?></td>
                                    <td><?php echo (int)$row['quantity']; ?></td>
                                    <td><?php echo (int)$row['reorder_level']; ?></td>
                                    <td>₱<?php echo number_format((float)$row['price'], 2); ?></td>
                                    <td>₱<?php echo number_format((float)$row['cost_price'], 2); ?></td>
                                    <td><span class="status-pill"><?php echo htmlspecialchars(ucfirst($row['status'])); ?></span></td>
                                    <td><?php echo $stockBadge; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="14" style="text-align:center; padding:20px;">No uniform items found.</td>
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
                <p>Inventory Help</p>
            </div>

            <div class="messages">
                <div class="message-box">
                    <div class="message-avatar">AD</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Add Uniform</div>
                        </div>
                        <p class="message-line">Use the add button to create a new uniform item with sizes, stock, and pricing.</p>
                        <p class="message-line time">Create</p>
                    </div>
                </div>

                <div class="message-box">
                    <div class="message-avatar">UP</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Update by Row</div>
                        </div>
                        <p class="message-line">Click any table row to open the update modal and edit that uniform item.</p>
                        <p class="message-line time">Edit</p>
                    </div>
                </div>

                <div class="message-box">
                    <div class="message-avatar">FL</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Quick Filter</div>
                        </div>
                        <p class="message-line">Use level/course chips above to filter the inventory list quickly.</p>
                        <p class="message-line time">Filter</p>
                    </div>
                </div>

                <div class="message-box">
                    <div class="message-avatar">ST</div>
                    <div class="message-content">
                        <div class="message-header">
                            <div class="name">Stock Alerts</div>
                        </div>
                        <p class="message-line">Low stock and out of stock items are clearly marked in the stock alert column.</p>
                        <p class="message-line time">Monitor</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ADD MODAL -->
<div id="addUniformModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add Uniform</h3>
            <button class="close-btn" type="button" onclick="closeAddModal()">&times;</button>
        </div>

        <form method="POST">
            <input type="hidden" name="action" value="add_item">
            <input type="hidden" name="status" value="available">

            <div class="form-grid">
                <div class="form-group">
                    <label>Item Code</label>
                    <input type="text" name="item_code" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Level / Course</label>
                    <div style="display:flex; gap:8px; align-items:center;">
                        <select name="level_course" class="form-control" required style="flex:1;">
                            <option value="">Select Level</option>
                            <?php foreach ($levelCourseOptions as $option): ?>
                                <option value="<?php echo htmlspecialchars($option); ?>">
                                    <?php echo htmlspecialchars($option); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="theme-btn primary" style="padding: 10px 12px;" onclick="openLevelModal()">+</button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <input type="text" name="description" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Size</label>
                    <input type="text" name="size" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" class="form-control">
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Unisex">Unisex</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Selling Area Qty</label>
                    <input type="number" name="selling_area_qty" class="form-control" min="0" value="0">
                </div>

                <div class="form-group">
                    <label>Stockroom Qty</label>
                    <input type="number" name="stockroom_qty" class="form-control" min="0" value="0">
                </div>

                <div class="form-group">
                    <label>Reorder Level</label>
                    <input type="number" name="reorder_level" class="form-control" min="0" value="5">
                </div>

                <div class="form-group">
                    <label>Cost Price</label>
                    <input type="number" name="cost_price" class="form-control" step="0.01" min="0" value="0">
                </div>

                <div class="form-group">
                    <label>Price</label>
                    <input type="number" name="price" class="form-control" step="0.01" min="0" value="0">
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="theme-btn secondary" onclick="closeAddModal()">Cancel</button>
                <button type="submit" class="theme-btn primary">Save Uniform</button>
            </div>
        </form>
    </div>
</div>

<!-- UPDATE MODAL -->
<div id="updateUniformModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Update Uniform</h3>
            <button class="close-btn" type="button" onclick="closeUpdateModal()">&times;</button>
        </div>

        <form method="POST">
            <input type="hidden" name="action" value="update_item">
            <input type="hidden" name="id" id="update_id">

            <div class="form-grid">
                <div class="form-group">
                    <label>Item Code</label>
                    <input type="text" name="item_code" id="update_item_code" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Level / Course</label>
                    <select name="level_course" id="update_level_course" class="form-control" required>
                        <?php foreach ($levelCourseOptions as $option): ?>
                            <option value="<?php echo htmlspecialchars($option); ?>"><?php echo htmlspecialchars($option); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <input type="text" name="description" id="update_description" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Size</label>
                    <input type="text" name="size" id="update_size" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" id="update_gender" class="form-control">
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Unisex">Unisex</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Selling Area Qty</label>
                    <input type="number" name="selling_area_qty" id="update_selling_area_qty" class="form-control" min="0">
                </div>

                <div class="form-group">
                    <label>Stockroom Qty</label>
                    <input type="number" name="stockroom_qty" id="update_stockroom_qty" class="form-control" min="0">
                </div>

                <div class="form-group">
                    <label>Reorder Level</label>
                    <input type="number" name="reorder_level" id="update_reorder_level" class="form-control" min="0">
                </div>

                <div class="form-group">
                    <label>Cost Price</label>
                    <input type="number" name="cost_price" id="update_cost_price" class="form-control" step="0.01" min="0" value="0">
                </div>

                <div class="form-group">
                    <label>Price</label>
                    <input type="number" name="price" id="update_price" class="form-control" step="0.01" min="0">
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="update_status" class="form-control">
                        <option value="available">Available</option>
                        <option value="unavailable">Unavailable</option>
                    </select>
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="theme-btn secondary" onclick="closeUpdateModal()">Cancel</button>
                <button type="submit" class="theme-btn primary">Update Uniform</button>
            </div>
        </form>
    </div>
</div>

<!-- LEVEL / COURSE MODAL -->
<div id="levelCourseModal" class="modal">
    <div class="modal-content" style="max-width:500px;">
        <div class="modal-header">
            <h3>Add Level / Course</h3>
            <button class="close-btn" type="button" onclick="closeLevelModal()">&times;</button>
        </div>

        <form method="POST">
            <input type="hidden" name="action" value="add_level_course">

            <div class="form-group">
                <label>Level / Course Name</label>
                <input type="text" name="new_level_course" class="form-control" required>
            </div>

            <div class="modal-actions">
                <button type="button" class="theme-btn secondary" onclick="closeLevelModal()">Cancel</button>
                <button type="submit" class="theme-btn primary">Save</button>
            </div>
        </form>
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

    function openAddModal() {
        document.getElementById("addUniformModal").style.display = "block";
    }

    function closeAddModal() {
        document.getElementById("addUniformModal").style.display = "none";
    }

    function openUpdateModal(id, itemCode, levelCourse, description, size, gender, sellingAreaQty, stockroomQty, reorderLevel, price, costPrice, status) {
        document.getElementById('update_id').value = id;
        document.getElementById('update_item_code').value = itemCode;
        document.getElementById('update_level_course').value = levelCourse;
        document.getElementById('update_description').value = description;
        document.getElementById('update_size').value = size;
        document.getElementById('update_gender').value = gender;
        document.getElementById('update_selling_area_qty').value = sellingAreaQty;
        document.getElementById('update_stockroom_qty').value = stockroomQty;
        document.getElementById('update_reorder_level').value = reorderLevel;
        document.getElementById('update_price').value = price;
        document.getElementById('update_cost_price').value = costPrice;
        document.getElementById('update_status').value = status;
        document.getElementById('updateUniformModal').style.display = 'block';
    }

    function closeUpdateModal() {
        document.getElementById('updateUniformModal').style.display = 'none';
    }

    function openLevelModal() {
        document.getElementById("levelCourseModal").style.display = "block";
    }

    function closeLevelModal() {
        document.getElementById("levelCourseModal").style.display = "none";
    }

    window.onclick = function(event) {
        const addModal = document.getElementById("addUniformModal");
        const updateModal = document.getElementById("updateUniformModal");
        const levelModal = document.getElementById("levelCourseModal");

        if (event.target === addModal) {
            addModal.style.display = "none";
        }

        if (event.target === updateModal) {
            updateModal.style.display = "none";
        }

        if (event.target === levelModal) {
            levelModal.style.display = "none";
        }
    };
</script>
</body>
</html>