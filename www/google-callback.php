<?php
session_start();

require_once "google-config.php";
require_once "db.php";

// Preverimo varnostni žeton
if (!isset($_SESSION["google_state"], $_GET["state"]) ||
    $_SESSION["google_state"] !== $_GET["state"]) {
    exit("Neveljavna zahteva.");
}

unset($_SESSION["google_state"]);

$idPovezave = $_SESSION["google_povezi_id"] ?? null;
unset($_SESSION["google_povezi_id"]);

// Preverimo, ali je Google vrnil prijavno kodo
if (empty($_GET["code"])) {
    header("Location: prijava.php");
    exit;
}

// Pridobimo in preverimo Googlov žeton
try {
    $token = $client->fetchAccessTokenWithAuthCode($_GET["code"]);

    if (!isset($token["id_token"])) {
        exit("Google prijava ni uspela.");
    }

    $podatki = $client->verifyIdToken($token["id_token"]);

} catch (Exception $e) {
    exit("Napaka pri Google prijavi.");
}

if (!$podatki || empty($podatki["email_verified"])) {
    exit("Google računa ni mogoče potrditi.");
}

// Pridobimo podatke uporabnika
$google_id = $podatki["sub"];
$email = $podatki["email"];

// Povezovanje obstoječega računa
if ($idPovezave !== null) {

    if ((int)($_SESSION["id_uporabnik"] ?? 0) !== $idPovezave) {
        exit("Neveljavna seja.");
    }

    $_SESSION["google_povezava"] = [
        "id_uporabnik" => $idPovezave,
        "google_id" => $google_id,
        "email" => $email,
        "velja_do" => time() + 300
    ];

    header("Location: povezi-google.php");
    exit;
}

// Preverimo, ali uporabnik že obstaja
$stmt = $pdo->prepare(
    "SELECT id_uporabnik, uporabnisko_ime
     FROM uporabnik
     WHERE BINARY google_id = ?"
);

$stmt->execute([$google_id]);
$uporabnik = $stmt->fetch(PDO::FETCH_ASSOC);

// Če uporabnik še ne obstaja, ga registriramo
if (!$uporabnik) {

    // Preverimo, ali je e-pošta že uporabljena
    $stmt = $pdo->prepare(
        "SELECT id_uporabnik FROM uporabnik WHERE email = ?"
    );

    $stmt->execute([$email]);

    if ($stmt->fetchColumn()) {
        exit("Ta e-pošta je že registrirana. Prijavi se z geslom.");
    }

    // Ustvarimo uporabniško ime
    $ime = "Google_" . bin2hex(random_bytes(6));

    $stmt = $pdo->prepare(
        "INSERT INTO uporabnik (uporabnisko_ime, email, google_id)
         VALUES (?, ?, ?)"
    );

    $stmt->execute([$ime, $email, $google_id]);

    $uporabnik = [
        "id_uporabnik" => $pdo->lastInsertId(),
        "uporabnisko_ime" => $ime
    ];
}

// Prijavimo uporabnika
session_regenerate_id(true);

$_SESSION["id_uporabnik"] = (int)$uporabnik["id_uporabnik"];
$_SESSION["uporabnisko_ime"] = $uporabnik["uporabnisko_ime"];

// Preusmeritev na zapisnik
header("Location: index.php");
exit;