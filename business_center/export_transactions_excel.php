<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/helpers/auth.php";
require_login();

$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');
$filterLevelCourse = trim($_GET['level_course'] ?? '');
$filterDescription = trim($_GET['description'] ?? '');
$filterSize = trim($_GET['size'] ?? '');
$filterGender = trim($_GET['gender'] ?? '');

$sql = "SELECT 
            trans_date,
            student_name,
            gender,
            level_course,
            description,
            size,
            or_number,
            quantity
        FROM uniform_transactions
        WHERE 1=1";
$params = [];
$types = "";

if ($date_from !== '') {
    $sql .= " AND trans_date >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if ($date_to !== '') {
    $sql .= " AND trans_date <= ?";
    $params[] = $date_to;
    $types .= "s";
}

if ($filterLevelCourse !== '') {
    $sql .= " AND level_course = ?";
    $params[] = $filterLevelCourse;
    $types .= "s";
}

if ($filterDescription !== '') {
    $sql .= " AND description = ?";
    $params[] = $filterDescription;
    $types .= "s";
}

if ($filterSize !== '') {
    $sql .= " AND size = ?";
    $params[] = $filterSize;
    $types .= "s";
}

if ($filterGender !== '') {
    $sql .= " AND gender = ?";
    $params[] = $filterGender;
    $types .= "s";
}

$sql .= " ORDER BY trans_date DESC, id DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$filename = "transactions_" . date("Ymd_His") . ".xls";

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "<table border='1'>";
echo "<tr>";
echo "<th>Date</th>";
echo "<th>Student Name</th>";
echo "<th>Gender</th>";
echo "<th>Level / Course</th>";
echo "<th>Description</th>";
echo "<th>Size</th>";
echo "<th>OR #</th>";
echo "<th>Quantity</th>";
echo "</tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['trans_date']) . "</td>";
    echo "<td>" . htmlspecialchars($row['student_name']) . "</td>";
    echo "<td>" . htmlspecialchars($row['gender']) . "</td>";
    echo "<td>" . htmlspecialchars($row['level_course']) . "</td>";
    echo "<td>" . htmlspecialchars($row['description']) . "</td>";
    echo "<td>" . htmlspecialchars($row['size']) . "</td>";
    echo "<td>" . htmlspecialchars($row['or_number']) . "</td>";
    echo "<td>" . (int)$row['quantity'] . "</td>";
    echo "</tr>";
}

echo "</table>";
exit;