<?php

/*
 * Nastavenia pripojenia k databáze.
 *
 * Ak chceš vlastné hodnoty, skopíruj tento súbor ako config/config.php
 * (ten sa NEcommituje, je v .gitignore). Ak config.php neexistuje, použije sa
 * tento súbor, čo na XAMPPe (root bez hesla) stačí.
 */

return [
    'db_host'    => 'localhost',
    'db_port'    => 3306,
    'db_name'    => 'tim_projekt_hexabee2',
    'db_user'    => 'root',
    'db_pass'    => '',
    'db_charset' => 'utf8mb4',
];
