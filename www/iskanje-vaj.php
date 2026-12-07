<?php
session_start();
header("Content-Type: application/json; charset=utf-8");

// Preverimo prijavo
if (!isset($_SESSION["id_uporabnik"])) {
    http_response_code(401);
    echo json_encode(["napaka" => "Uporabnik ni prijavljen."]);
    exit;
}

require_once "db.php";

$id_uporabnik = (int)$_SESSION["id_uporabnik"];

// Podatki iz iskalnika
$iskanje = $_GET["iskanje"] ?? "";
$razvrsti = $_GET["razvrsti"] ?? "ime_asc";

$iskanje = is_string($iskanje) ? trim($iskanje) : "";
$razvrsti = is_string($razvrsti) ? $razvrsti : "ime_asc";

// Dovoljene možnosti sortiranja
$moznosti = [
    "ime_asc" => "ime_vaje ASC",
    "ime_desc" => "ime_vaje DESC",
    "skupina_asc" => "misicna_skupina ASC",
    "skupina_desc" => "misicna_skupina DESC"
];

$orderBy = $moznosti[$razvrsti] ?? $moznosti["ime_asc"];

// Poiščemo ustrezne vaje
$stmt = $pdo->prepare("
    SELECT id_vaja
    FROM vaja
    WHERE id_uporabnik = ?
      AND (ime_vaje LIKE ? OR misicna_skupina LIKE ?)
    ORDER BY $orderBy, id_vaja ASC
");

$stmt->execute([
    $id_uporabnik,
    "%$iskanje%",
    "%$iskanje%"
]);

$ids = array_map(
    "intval",
    $stmt->fetchAll(PDO::FETCH_COLUMN)
);

// Vrnemo rezultat v JSON obliki
echo json_encode(["ids" => $ids]);
