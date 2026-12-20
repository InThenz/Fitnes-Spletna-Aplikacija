<?php
session_start();

require_once "google-config.php";

// Ustvarimo varnostni žeton
$_SESSION["google_state"] = bin2hex(random_bytes(32));

$client->setState($_SESSION["google_state"]);

// Ustvarimo povezavo za Google prijavo
$url = $client->createAuthUrl();

// Preusmerimo uporabnika na Google
header("Location: " . $url);
exit;