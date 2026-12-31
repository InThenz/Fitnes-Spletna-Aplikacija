<?php
session_start();
require_once "db.php";

// Preverimo, ali je bil obrazec poslan
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    exit("Neveljavna zahteva.");
}

//?? - če na levi strani ne obstaja vrednost ki je zapisana potem uporabim na desni strani vrednosti ki je zapisana kot ""
$token = $_POST["csrf_token"] ?? ""; //shranim žeton ki je nastsal pri registraciji

if (
    !is_string($token) || //preveri da žeton ni string
    !isset($_SESSION["csrf_token"]) || //preveri da žeton obstaja z isset
    !hash_equals($_SESSION["csrf_token"], $token) //Preveri ali se žetona ujemata
) {
    http_response_code(403);
    exit("Neveljaven varnostni žeton.");
}


// Pridobimo podatke iz obrazca, ki jih je oseba vpisala v registracija.php. Trim odstrani odvečne presledke
$uporabnisko_ime = trim($_POST["uporabnisko_ime"] ?? "");
$email = trim($_POST["email"] ?? "");
$geslo = $_POST["geslo"] ?? "";
$ponovi_geslo = $_POST["ponovi_geslo"] ?? "";

// Preverimo vnesene podatke
if (
    strlen($uporabnisko_ime) < 3 ||
    strlen($uporabnisko_ime) > 50 ||
    strlen($email) > 255 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    exit("Vnesi veljavno uporabniško ime in e-pošto.");
}

if (strlen($geslo) < 8) {
    exit("Geslo mora vsebovati vsaj 8 znakov.");
}

if ($geslo !== $ponovi_geslo) {
    exit("Gesli se ne ujemata.");
}






// Geslo varno pretvorimo v hash z uporabo password_default in php 8.4 bcrypt
$geslo_hash = password_hash($geslo, PASSWORD_DEFAULT);

// Shranimo uporabnika v podatkovno bazo
$sql = "INSERT INTO uporabnik
        (uporabnisko_ime, email, geslo_hash)
        VALUES (?, ?, ?)";

$stmt = $pdo->prepare($sql);

try { // testiranje za napake
    $stmt->execute([
        $uporabnisko_ime,
        $email,
        $geslo_hash
    ]);
} catch (PDOException $e) {
    if ($e->getCode() === "23000") {
        header("Location: registracija.php?napaka=obstaja");
        exit;
    }

    throw $e; // e vsebuje info o napakah, ki nastanejo.
}

// Preusmeritev po uspešni registraciji
header("Location: registracija.php?uspeh=1");
exit;
