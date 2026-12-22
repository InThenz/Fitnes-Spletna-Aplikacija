<?php
session_start();

require_once "google-config.php";

unset($_SESSION["google_povezi_id"]);
unset($_SESSION["google_povezava"]);

// Če uporabnik povezuje obstoječi račun
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!isset($_SESSION["id_uporabnik"], $_SESSION["csrf_token"]) ||
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)) {

        exit("Neveljavna zahteva.");
    }

    $_SESSION["google_povezi_id"] = (int)$_SESSION["id_uporabnik"];

    $client->setPrompt("select_account");
}

// Varnostni žeton
$_SESSION["google_state"] = bin2hex(random_bytes(32));

$client->setState($_SESSION["google_state"]);

$url = $client->createAuthUrl();

header("Location: " . $url);
exit;