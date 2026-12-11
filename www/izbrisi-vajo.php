<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["id_uporabnik"])) {
    header("Location: prijava.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Neveljavna zahteva.");
}

// CSRF zaščita
$token = $_POST["csrf_token"] ?? "";

if (
    !is_string($token) ||
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    http_response_code(403);
    exit("Neveljaven varnostni žeton.");
}

$id_vaja = filter_input(INPUT_POST, "id_vaja", FILTER_VALIDATE_INT);

if (!$id_vaja || $id_vaja <= 0) {
    http_response_code(400);
    exit("Neveljaven ID vaje.");
}

// Izbrišemo samo lastno vajo brez treningov
$stmt = $pdo->prepare("
    DELETE FROM vaja
    WHERE id_vaja = ?
      AND id_uporabnik = ?
      AND NOT EXISTS (
          SELECT 1
          FROM zapis_vaje
          WHERE zapis_vaje.id_vaja = vaja.id_vaja
      )
");

$stmt->execute([
    $id_vaja,
    (int)$_SESSION["id_uporabnik"]
]);

if ($stmt->rowCount() !== 1) {
    http_response_code(409);
    exit("Vaje ni mogoče izbrisati. Morda vsebuje treninge ali nimaš dovoljenja.");
}

$_SESSION["uspesno_vaja_izbrisana"] = true;

header("Location: index.php");
exit;
