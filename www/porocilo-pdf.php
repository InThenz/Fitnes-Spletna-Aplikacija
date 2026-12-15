<?php
session_start();

if (!isset($_SESSION["id_uporabnik"])) {
    header("Location: prijava.php");
    exit;
}

require_once "db.php";
require_once __DIR__ . "/vendor/autoload.php";

$id_uporabnik = (int)$_SESSION["id_uporabnik"];

// Pridobimo zgodovino treningov uporabnika
$stmt = $pdo->prepare("
    SELECT v.ime_vaje, z.datum, z.teza_kg, z.opis
    FROM zapis_vaje z
    JOIN vaja v ON z.id_vaja = v.id_vaja
    WHERE z.id_uporabnik = ?
      AND v.id_uporabnik = ?
    ORDER BY z.datum DESC, z.id_zapis DESC
");

$stmt->execute([$id_uporabnik, $id_uporabnik]);
$treningi = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistika posameznih vaj
$stmt = $pdo->prepare("
    SELECT
        v.ime_vaje,
        COUNT(z.id_zapis) AS stevilo_treningov,
        MAX(z.teza_kg) AS najvecja_teza
    FROM vaja v
    LEFT JOIN zapis_vaje z
        ON z.id_vaja = v.id_vaja
        AND z.id_uporabnik = v.id_uporabnik
    WHERE v.id_uporabnik = ?
    GROUP BY v.id_vaja, v.ime_vaje
    ORDER BY v.ime_vaje
");

$stmt->execute([$id_uporabnik]);
$vaje = $stmt->fetchAll(PDO::FETCH_ASSOC);

$steviloTreningov = count($treningi);
$steviloVaj = count($vaje);

// Ustvarjanje HTML vsebine za PDF
ob_start();
?>

<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="UTF-8">

    <style>
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            color: #222222;
        }

        h1 {
            color: #0d6efd;
            font-size: 24px;
        }

        h2 {
            font-size: 16px;
            margin-top: 25px;
        }

        .povzetek {
            background-color: #edf2f7;
            padding: 15px;
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        th, td {
            border: 1px solid #dddddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #dce6f2;
        }

        tr {
            page-break-inside: avoid;
        }

        .datum {
            color: #666666;
        }
    </style>
</head>

<body>

    <h1>Fitnes zapisnik</h1>

    <p class="datum">
        Datum poročila: <?= date("d. m. Y") ?>
    </p>

    <div class="povzetek">
        <h2>Povzetek aktivnosti</h2>

        <p>Število vaj: <strong><?= $steviloVaj ?></strong></p>

        <p>Število treningov:
            <strong><?= $steviloTreningov ?></strong>
        </p>
    </div>

    <h2>Statistika po vajah</h2>

    <table>
        <thead>
            <tr>
                <th>Vaja</th>
                <th>Število treningov</th>
                <th>Največja teža</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($vaje as $vaja): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($vaja["ime_vaje"], ENT_QUOTES, "UTF-8") ?>
                    </td>

                    <td>
                        <?= (int)$vaja["stevilo_treningov"] ?>
                    </td>

                    <td>
                        <?php if ($vaja["najvecja_teza"] !== null): ?>
                            <?= number_format((float)$vaja["najvecja_teza"], 1, ",", ".") ?> kg
                        <?php else: ?>
                            Ni podatkov
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Zgodovina treningov</h2>

    <?php if (empty($treningi)): ?>
        <p>Ni zabeleženih treningov.</p>
    <?php else: ?>

        <table>
            <thead>
                <tr>
                    <th>Datum</th>
                    <th>Vaja</th>
                    <th>Teža</th>
                    <th>Opis</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($treningi as $trening): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($trening["datum"], ENT_QUOTES, "UTF-8") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($trening["ime_vaje"], ENT_QUOTES, "UTF-8") ?>
                        </td>

                        <td>
                            <?= number_format((float)$trening["teza_kg"], 1, ",", ".") ?> kg
                        </td>

                        <td>
                            <?= nl2br(htmlspecialchars($trening["opis"] ?? "", ENT_QUOTES, "UTF-8")) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>

</body>
</html>

<?php

$html = ob_get_clean();

// Ustvarimo PDF
$options = new \Dompdf\Options();
$options->set("defaultFont", "DejaVu Sans");
$options->set("isRemoteEnabled", false);

$pdf = new \Dompdf\Dompdf($options);

$pdf->loadHtml($html, "UTF-8");
$pdf->setPaper("A4", "landscape");
$pdf->render();

// Prenos datoteke
header("Cache-Control: no-store");

$pdf->stream(
    "fitnes-porocilo-" . date("Y-m-d") . ".pdf",
    ["Attachment" => true]
);

exit;
