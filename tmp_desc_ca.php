<?php
require 'config/db.php';
$res = $conn->query("DESCRIBE consignaciones_agencia");
while ($row = $res->fetch_assoc()) {
    echo $row['Field'] . " | " . $row['Type'] . " | " . $row['Null'] . " | " . $row['Default'] . "\n";
}
