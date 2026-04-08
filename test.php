<?php
require 'config/db.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

$fromDT = "2026-02-25 00:00:00";
$toDT   = "2026-02-25 23:59:59";
$q=$conn->query("SELECT COALESCE(SUM(monto_usd),0) usd, COALESCE(SUM(monto_ars),0) ars
                 FROM gastos 
                 WHERE id_tarea IS NULL AND fecha_gasto>='$fromDT' AND fecha_gasto<='$toDT'");
print_r($q->fetch_assoc());
