<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/helpers/auth.php";
require_login();

$selected_month = (int)($_GET['month'] ?? date('n'));
$selected_year  = (int)($_GET['year'] ?? date('Y'));

if ($selected_month < 1 || $selected_month > 12) {
    $selected_month = (int)date('n');
}
if ($selected_year < 2000 || $selected_year > 2100) {
    $selected_year = (int)date('Y');
}

$monthLabel = date('M', mktime(0, 0, 0, $selected_month, 1, $selected_year)) . '-' . $selected_year;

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

$sqlMatrix = "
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

$stmtMatrix = $conn->prepare($sqlMatrix);
$stmtMatrix->bind_param("ii", $selected_month, $selected_year);
$stmtMatrix->execute();
$resultMatrix = $stmtMatrix->get_result();

$rawMatrix = [];

while ($row = $resultMatrix->fetch_assoc()) {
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

$matrix = [];
foreach ($allCategories as $category) {
    $matrix[$category] = [
        'Female' => $rawMatrix[$category]['Female'] ?? [],
        'Male' => $rawMatrix[$category]['Male'] ?? []
    ];
}

$matrixPages = array_chunk($matrix, 4, true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($monthLabel); ?> Matrix PDF</title>
    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            margin: 0;
            background: #ffffff;
            color: #000;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }

        .toolbar {
            padding: 16px 20px;
            text-align: center;
            border-bottom: 1px solid #ddd;
            background: #f8fafc;
        }

        .toolbar button,
        .toolbar a {
            border: none;
            padding: 10px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
            margin: 0 4px;
        }

        .btn-print {
            background: #2563eb;
            color: #fff;
        }

        .btn-back {
            background: #64748b;
            color: #fff;
        }

        .pdf-page {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            padding: 12mm 10mm;
            page-break-after: always;
            break-after: page;
        }

        .pdf-page:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        .report-header {
            text-align: center;
            margin-bottom: 10px;
        }

        .report-header h2 {
            margin: 0;
            font-size: 22px;
            font-weight: bold;
        }

        .matrix-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            align-items: start;
        }

        .matrix-box {
            border: 1px solid #333;
            background: #fff;
            width: 100%;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .matrix-title {
            text-align: center;
            font-weight: bold;
            padding: 6px;
            border-bottom: 1px solid #333;
            font-size: 13px;
            background: #ffffff;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #333;
            padding: 4px 4px;
            text-align: center;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
            font-size: 10px;
        }

        .report-table th {
            background: #9fd3ea;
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
            padding-left: 8px !important;
            background: #ffffff;
        }

        .size-label {
            text-align: left !important;
            padding-left: 14px !important;
        }

        .group-total {
            background: #ffffff;
            font-weight: bold;
        }

        @page {
            size: landscape;
            margin: 8mm;
        }

        @media print {
            .toolbar {
                display: none !important;
            }

            body {
                margin: 0;
                background: #fff !important;
            }

            .pdf-page {
                max-width: none;
                width: 100%;
                margin: 0 auto;
                padding: 0;
                page-break-after: always;
                break-after: page;
            }

            .pdf-page:last-child {
                page-break-after: auto;
                break-after: auto;
            }

            .matrix-grid {
                gap: 8px;
            }

            .report-header h2 {
                font-size: 18px;
                margin-bottom: 6px;
            }

            .report-table th,
            .report-table td {
                font-size: 8px !important;
                padding: 3px 3px !important;
            }

            .matrix-title {
                font-size: 11px !important;
                padding: 4px !important;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button class="btn-print" onclick="window.print()">Print / Save as PDF</button>
        <a class="btn-back" href="monthly_transaction_summary.php?month=<?php echo $selected_month; ?>&year=<?php echo $selected_year; ?>&view=matrix">Back</a>
    </div>

    <?php foreach ($matrixPages as $pageGroups): ?>
        <div class="pdf-page">
            <div class="report-header">
                <h2><?php echo htmlspecialchars($monthLabel); ?></h2>
            </div>

            <div class="matrix-grid">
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
                                    $genderTotalUnitPrice = 0;
                                    $genderTotalSellingPrice = 0;
                                    $genderTotalNetIncome = 0;
                                    $genderTotalNet = 0;
                                    ?>

                                    <?php if (!empty($genderRows)): ?>
                                        <?php foreach ($genderRows as $item): ?>
                                            <?php
                                            $genderTotalQty += (int)$item['qty_sold'];
                                            $genderTotalUnitPrice += (float)$item['unit_price'];
                                            $genderTotalSellingPrice += (float)$item['selling_price'];
                                            $genderTotalNetIncome += (float)$item['net_income'];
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
                                        <td><?php echo number_format($genderTotalUnitPrice, 2); ?></td>
                                        <td><?php echo number_format($genderTotalSellingPrice, 2); ?></td>
                                        <td><?php echo number_format($genderTotalNetIncome, 2); ?></td>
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
</body>
</html>