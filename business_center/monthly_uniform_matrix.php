<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/helpers/auth.php";
require_login();

$user = current_user();

$selected_month = (int)($_GET['month'] ?? date('n'));
$selected_year  = (int)($_GET['year'] ?? date('Y'));
$view = trim($_GET['view'] ?? 'summary');
if (!in_array($view, ['summary', 'matrix'])) {
    $view = 'summary';
}
if ($selected_month < 1 || $selected_month > 12) {
    $selected_month = (int)date('n');
}
if ($selected_year < 2000 || $selected_year > 2100) {
    $selected_year = (int)date('Y');
}

$monthLabel = date('M', mktime(0, 0, 0, $selected_month, 1, $selected_year)) . '-' . $selected_year;

/* fixed 10 categories from your inventory quick filter */
$allCategories = [
    'Nursery and Kinder',
    'Elementary',
    'Junior High School',
    'Senior High School',
    'College / BSBA',
    'College / BSCS',
    'College / BEED',
    'College / BSED',
    'College / BSIT',
    'College / BSHM'
];

/*
    Build matrix from inventory + monthly transactions
    Uses level_course as the main category
    Shows rows even when qty sold = 0
*/
$sql = "
    SELECT
        ui.level_course,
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
        AND ut.gender = ui.gender
        AND ut.size = ui.size
        AND MONTH(ut.trans_date) = ?
        AND YEAR(ut.trans_date) = ?
    WHERE ui.level_course <> ''
    GROUP BY
        ui.level_course,
        ui.gender,
        ui.size,
        ui.cost_price,
        ui.price
    ORDER BY
        ui.level_course ASC,
        FIELD(ui.gender, 'Female', 'Male'),
        ui.size ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $selected_month, $selected_year);
$stmt->execute();
$result = $stmt->get_result();

$rawMatrix = [];

while ($row = $result->fetch_assoc()) {
    $group = trim($row['level_course']);
    $gender = trim($row['gender']);

    if (!isset($rawMatrix[$group])) {
        $rawMatrix[$group] = [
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

/* final matrix always shows all 10 categories */
$matrix = [];

foreach ($allCategories as $category) {
    $matrix[$category] = [
        'Female' => $rawMatrix[$category]['Female'] ?? [],
        'Male' => $rawMatrix[$category]['Male'] ?? []
    ];
}

$grandQty = 0;
$grandAmt = 0;
$grandNet = 0;

foreach ($matrix as $groupName => $genders) {
    foreach (['Female', 'Male'] as $gender) {
        foreach ($genders[$gender] as $item) {
            $grandQty += (int)$item['qty_sold'];
            $grandAmt += ((int)$item['qty_sold'] * (float)$item['selling_price']);
            $grandNet += (float)$item['total_net_income'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly Uniform Matrix</title>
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
            padding: 16px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .topbar h1 {
            margin: 0;
            font-size: 22px;
        }

        .wrapper {
            display: flex;
            min-height: calc(100vh - 64px);
        }

        .sidebar {
            width: 240px;
            background: #1e293b;
            padding: 20px 0;
            flex-shrink: 0;
        }

        .sidebar a {
            display: block;
            color: #e2e8f0;
            text-decoration: none;
            padding: 14px 22px;
            transition: .2s ease;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #334155;
        }

        .content {
            flex: 1;
            padding: 24px;
            overflow-x: auto;
        }

        .card {
            background: #fff;
            border-radius: 16px;
            padding: 22px;
            box-shadow: 0 8px 18px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }

        .card h2,
        .card h3 {
            margin-top: 0;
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
            font-weight: bold;
            color: #334155;
        }

        .form-control {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 14px;
            background: #fff;
        }

        .btn {
            border: none;
            padding: 11px 16px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }

        .btn-primary {
            background: #2563eb;
            color: #fff;
        }

        .btn-print {
            background: #7c3aed;
            color: #fff;
        }

        .logout-btn {
            color: #fff;
            text-decoration: none;
            background: #dc2626;
            padding: 10px 14px;
            border-radius: 8px;
        }

        .report-header {
            text-align: center;
            margin-bottom: 12px;
        }

        .report-header h3,
        .report-header h4 {
            margin: 4px 0;
        }

        .matrix-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
        }

        .matrix-box {
            border: 1px solid #333;
            background: #fff;
        }

        .matrix-title {
            text-align: center;
            font-weight: bold;
            padding: 8px;
            border-bottom: 1px solid #333;
            font-size: 14px;
            background: #f8fafc;
        }

        .table-wrap {
            overflow-x: auto;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #333;
            padding: 6px 6px;
            font-size: 12px;
            text-align: center;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .report-table th {
            background: #f8fafc;
            font-weight: bold;
        }

        .report-table th:nth-child(1),
        .report-table td:nth-child(1) {
            width: 26%;
        }

        .report-table th:nth-child(2),
        .report-table td:nth-child(2) {
            width: 14%;
        }

        .report-table th:nth-child(3),
        .report-table td:nth-child(3) {
            width: 16%;
        }

        .report-table th:nth-child(4),
        .report-table td:nth-child(4) {
            width: 16%;
        }

        .report-table th:nth-child(5),
        .report-table td:nth-child(5) {
            width: 14%;
        }

        .report-table th:nth-child(6),
        .report-table td:nth-child(6) {
            width: 14%;
        }

        .gender-head {
            font-weight: bold;
            text-align: left !important;
            padding-left: 10px !important;
            background: #f8fafc;
        }

        .size-label {
            text-align: left !important;
            padding-left: 16px !important;
        }

        .group-total {
            font-weight: bold;
            background: #f8fafc;
        }

        .grand-total-wrap {
            margin-top: 20px;
        }

        .grand-total-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .grand-total-table td {
            border: 1px solid #333;
            padding: 8px 10px;
            text-align: center;
            font-weight: bold;
            background: #efc2a9;
        }

        .grand-total-table td:nth-child(1) { width: 40%; }
        .grand-total-table td:nth-child(2) { width: 20%; }
        .grand-total-table td:nth-child(3) { width: 20%; }
        .grand-total-table td:nth-child(4) { width: 20%; }

        @page {
    size: legal landscape;
    margin: 8mm;
}

@media print {
    body {
        background: #fff;
    }

    .topbar,
    .sidebar,
    .filter-card,
    .print-hide {
        display: none !important;
    }

    .wrapper {
        display: block;
        min-height: auto;
    }

    .content {
        padding: 0;
        overflow: visible;
    }

    .card {
        box-shadow: none;
        border: none;
        border-radius: 0;
        padding: 0;
        margin: 0;
        background: #fff;
    }

    .print-page {
        page-break-after: always;
        break-after: page;
        min-height: 100vh;
        padding-top: 2mm;
    }

    .print-page:last-child {
        page-break-after: auto;
        break-after: auto;
    }

    .report-header {
        text-align: center;
        margin-bottom: 8px;
    }

    .report-header h3 {
        font-size: 18px;
        margin: 0 0 8px 0;
        font-weight: bold;
    }

    .print-two-only {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        align-items: start;
    }

    .matrix-box {
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .table-wrap {
        overflow: visible;
    }

    .report-table {
        width: 100%;
        table-layout: fixed;
    }

    .report-table th,
    .report-table td {
        font-size: 8px;
        padding: 3px 3px;
    }

    .matrix-title {
        font-size: 10px;
        padding: 4px;
    }

    .grand-total-wrap {
        display: none !important;
    }
}

        @media (max-width: 1000px) {
            .matrix-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 900px) {
            .wrapper {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }
        }
        .print-page {
    margin-bottom: 24px;
}

.print-two-only {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px;
}

.report-header {
    text-align: center;
    margin-bottom: 12px;
}

.report-header h3 {
    margin: 4px 0;
    font-size: 28px;
    font-weight: bold;
}

.report-header h4 {
    display: none;
}
    </style>
</head>
<body>
    <div class="topbar">
        <h1>Business Center System</h1>
        <div>
            Welcome, <?php echo htmlspecialchars($user['full_name']); ?> |
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <div class="wrapper">
        <div class="sidebar">
            <a href="dashboard.php">Dashboard</a>
            <a href="inventory.php">Uniform Inventory</a>
            <a href="release_uniform.php">Release Uniform</a>
            <a href="transactions.php">Transactions</a>
            <a href="monthly_transaction_summary.php">Monthly Summary</a>
            <a href="monthly_uniform_matrix.php" class="active">Monthly Matrix</a>
            <a href="stock_in.php">Stock In</a>
        </div>

        <div class="content">
            <div class="card filter-card">
                <h2>Monthly Uniform Matrix</h2>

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

                        <button type="submit" class="btn btn-primary">View Matrix</button>
                        <button type="button" class="btn btn-print print-hide" onclick="window.print()">Print</button>
                    </div>
                </form>
            </div>

            <div class="card">
                

                <?php $matrixPages = array_chunk($matrix, 4, true); ?>

<div class="card">
    <?php foreach ($matrixPages as $pageIndex => $pageGroups): ?>
        <div class="print-page">
            <div class="report-header">
                <h3><?php echo htmlspecialchars($monthLabel); ?></h3>
            </div>

            <div class="matrix-grid print-two-only">
                <?php foreach ($pageGroups as $groupName => $genders): ?>
                    <div class="matrix-box">
                        <div class="matrix-title"><?php echo htmlspecialchars(strtoupper($groupName)); ?></div>

                        <table class="report-table">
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
                                <?php foreach (['Female', 'Male'] as $gender): ?>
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
                                    <?php else: ?>
                                        <tr>
                                            <td class="size-label">-</td>
                                            <td>0</td>
                                            <td>0.00</td>
                                            <td>0.00</td>
                                            <td>0.00</td>
                                            <td>0.00</td>
                                        </tr>
                                    <?php endif; ?>

                                    <tr class="group-total">
                                        <td>TOTAL</td>
                                        <td><?php echo $genderTotalQty; ?></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td><?php echo number_format($genderTotalNet, 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    
</div>

                
            </div>
        </div>
    </div>
</body>
</html>