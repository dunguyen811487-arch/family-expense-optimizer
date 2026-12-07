
<?php
require_once 'config/database.php';

echo "<h2>Kết nối MySQL thành công!</h2>";

$sql = "SHOW TABLES";
$stmt = $conn->query($sql);

echo "<h3>Danh sách bảng trong cơ sở dữ liệu:</h3>";

while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    echo htmlspecialchars($row[0]) . "<br>";
}
