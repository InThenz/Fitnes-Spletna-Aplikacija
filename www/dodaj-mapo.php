<?php
session_start();

if (!isset($_SESSION["id_uporabnik"])) {
    header("Location: prijava.php");
    exit;
}

require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    exit("Neveljavna zahteva.");
}

// Preverimo varnostni žeton
$token = $_POST["csrf_token"] ?? "";

if (
    !is_string($token) ||
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    http_response_code(403);
    exit("Neveljaven varnostni žeton.");
}

// Pridobimo ime mape
$ime_mape = $_POST["ime_mape"] ?? "";

if (!is_string($ime_mape)) {
    exit("Neveljavno ime mape.");
}

$ime_mape = trim($ime_mape);

if ($ime_mape === "" || mb_strlen($ime_mape) > 100) {
    exit("Vnesi veljavno ime mape.");
}

// Shranimo mapo
$stmt = $pdo->prepare(
    "INSERT INTO mapa (id_uporabnik, ime_mape)
     VALUES (?, ?)"
);

$stmt->execute([$_SESSION["id_uporabnik"], $ime_mape]);

header("Location: index.php");
exit;