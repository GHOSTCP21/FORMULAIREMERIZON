<?php
require_once 'config.php';
if (isset($_GET['date']) && isset($_GET['heure'])) {
    echo json_encode(['libre' => estCreneauLibre($_GET['date'], $_GET['heure'])]);
} elseif (isset($_GET['date'])) {
    echo json_encode(genererCreneaux($_GET['date']));
}
?>