<?php
require 'c:/xampp/htdocs/carshop/config/db.php';
$conn->query('ALTER TABLE prestamos CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$conn->query('ALTER TABLE prestamo_cuotas CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
echo "Collations fixed correctly to utf8mb4_unicode_ci.\n";
