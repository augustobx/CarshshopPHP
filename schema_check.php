<?php
$c = new mysqli('localhost', 'root', '', 'c2801249_csdbv3');
echo "=== VENTAS ===\n";
$r = $c->query('DESCRIBE ventas');
while($row = $r->fetch_assoc()) { echo $row['Field'] . " - " . $row['Type'] . "\n"; }
echo "\n=== CUOTAS ===\n";
$r = $c->query('DESCRIBE cuotas');
while($row = $r->fetch_assoc()) { echo $row['Field'] . " - " . $row['Type'] . "\n"; }
?>
