
<?php

require_once __DIR__ . '/config/db.php';

try {
    $db = getDB();

    echo "MEDHA Database Connected Successfully!";

} catch (Throwable $e) {
    echo "Connection Error: " . $e->getMessage();
}
