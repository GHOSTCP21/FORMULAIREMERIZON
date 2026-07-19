<?php
require_once 'config.php';
$count = sauvegarderTousLesRendezVous();
echo date('Y-m-d H:i:s') . " - Sauvegarde automatique : $count formulaires sauvegardés.\n";