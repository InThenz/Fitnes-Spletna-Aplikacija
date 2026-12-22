<?php

require_once __DIR__ . "/vendor/autoload.php";

// Ustvarimo Google odjemalca
$client = new Google\Client();

// Pridobimo podatke iz okoljskih spremenljivk
$client->setClientId(getenv("GOOGLE_CLIENT_ID"));
$client->setClientSecret(getenv("GOOGLE_CLIENT_SECRET"));

// Naslov za vrnitev po uspešni prijavi
if ($_SERVER["HTTP_HOST"] === "localhost:8000") {
    $client->setRedirectUri("http://localhost:8000/google-callback.php");
} else {
    $client->setRedirectUri("https://kreacijskipravokotnik.tail69edf7.ts.net/google-callback.php");
}
// Podatki, ki jih želimo pridobiti od Googla
$client->addScope("openid");
$client->addScope("email");
$client->addScope("profile");