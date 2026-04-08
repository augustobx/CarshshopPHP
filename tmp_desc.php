<?php
require 'config/db.php';
$res = $conn->query("DESCRIBE vehiculos");
$cols = [];
while ($row = $res->fetch_assoc()) {
    $cols[] = $row;
}
file_put_contents('tmp_schema.json', json_encode($cols, JSON_PRETTY_PRINT));
