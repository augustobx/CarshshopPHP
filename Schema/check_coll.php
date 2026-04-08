<?php
require 'c:/xampp/htdocs/carshop/config/db.php';
$q = $conn->query("SHOW FULL COLUMNS FROM ventas");
echo "VENTAS:\n";
while($r = $q->fetch_assoc()) { if($r['Collation']) echo $r['Field'].': '.$r['Collation']."\n"; }

$q = $conn->query("SHOW FULL COLUMNS FROM prestamos");
echo "\nPRESTAMOS:\n";
while($r = $q->fetch_assoc()) { if($r['Collation']) echo $r['Field'].': '.$r['Collation']."\n"; }

$q = $conn->query("SHOW FULL COLUMNS FROM vehiculos");
echo "\nVEHICULOS:\n";
while($r = $q->fetch_assoc()) { if($r['Collation']) echo $r['Field'].': '.$r['Collation']."\n"; }

$q = $conn->query("SHOW FULL COLUMNS FROM clientes");
echo "\nCLIENTES:\n";
while($r = $q->fetch_assoc()) { if($r['Collation']) echo $r['Field'].': '.$r['Collation']."\n"; }
