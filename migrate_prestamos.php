<?php
$c = new mysqli('localhost', 'root', '', 'c2801249_csdbv3');
if ($c->connect_error) { die("Connection failed: " . $c->connect_error); }

$sql = file_get_contents('Schema/03_prestamos.sql');
if ($c->multi_query($sql)) {
    do {
        // Store first result set
        if ($result = $c->store_result()) {
            $result->free();
        }
    } while ($c->more_results() && $c->next_result());
    echo "Tables created successfully.\n";
} else {
    echo "Error: " . $c->error;
}
$c->close();
?>
