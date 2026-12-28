<?php

/**
 * Compatibilite : l'application est servie depuis public/.
 * Les anciens favoris (index.php?page=...) y sont rediriges.
 */
$query = $_SERVER['QUERY_STRING'] ?? '';
header('Location: public/index.php' . ($query !== '' ? '?' . $query : ''), true, 302);
