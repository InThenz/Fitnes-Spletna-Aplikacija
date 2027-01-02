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
    SELECT v.id_vaja, v.ime_vaje, v.tip_vaje,
           z.datum, z.teza_kg, z.trajanje_min,
           z.naklon_pct, z.hitrost_kmh, z.kcal, z.opis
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
        v.tip_vaje,
        COUNT(z.id_zapis) AS stevilo_treningov,
        MAX(z.teza_kg) AS najvecja_teza,
        MAX(z.hitrost_kmh) AS najvecja_hitrost
    FROM vaja v
    LEFT JOIN zapis_vaje z
        ON z.id_vaja = v.id_vaja
        AND z.id_uporabnik = v.id_uporabnik
    WHERE v.id_uporabnik = ?
    GROUP BY v.id_vaja, v.ime_vaje, v.tip_vaje
    ORDER BY v.ime_vaje
");

$stmt->execute([$id_uporabnik]);
$vaje = $stmt->fetchAll(PDO::FETCH_ASSOC);

$steviloTreningov = count($treningi);
$steviloVaj = count($vaje);


function ustvariGraf(array $zapisi, string $enota): string
{
    // Prikažemo zadnjih 8 zapisov
    $zapisi = array_slice($zapisi, -8);

    $vrednosti = array_column($zapisi, "vrednost");
    $min = max(0, min($vrednosti) - 5);
    $max = max($vrednosti) + 5;

    $tocke = [];
    $oznake = "";

    foreach ($zapisi as $i => $zapis) {
        $x = 50 + $i * 600 / (count($zapisi) - 1);
        $y = 175 - ($zapis["vrednost"] - $min) * 140 / ($max - $min);

        $tocke[] = sprintf("%.1F,%.1F", $x, $y);

        $datum = date("d.m.", strtotime($zapis["datum"]));

        $oznake .= sprintf(
            '<circle cx="%.1F" cy="%.1F" r="4" fill="#e88796"/>',
            $x, $y
        );

        $oznake .= sprintf(
            '<text x="%.1F" y="%.1F" text-anchor="middle" font-size="12">%s %s</text>',
            $x, $y - 10,
            number_format($zapis["vrednost"], $enota === "kg" ? 1 : 2, ",", "."),
            $enota
        );

        $oznake .= sprintf(
            '<text x="%.1F" y="205" text-anchor="middle" font-size="11">%s</text>',
            $x, $datum
        );
    }

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="700" height="225">';
    $svg .= '<rect width="700" height="225" fill="white"/>';
    $svg .= '<line x1="50" y1="175" x2="650" y2="175" stroke="#cccccc"/>';
    $svg .= '<polyline points="' . implode(" ", $tocke) . '"
             fill="none" stroke="#e88796" stroke-width="3"/>';
    $svg .= $oznake;
    $svg .= '</svg>';

    return "data:image/svg+xml;base64," . base64_encode($svg);
}


$grafi = [];

// Zapise uredimo kronološko in združimo po vajah
foreach (array_reverse($treningi) as $trening) {

    $id = $trening["id_vaja"];
    $kardio = $trening["tip_vaje"] === "kardio";

    $vrednost = $kardio
        ? $trening["hitrost_kmh"]
        : $trening["teza_kg"];

    if ($vrednost === null) continue;

    $grafi[$id]["ime"] = $trening["ime_vaje"];
    $grafi[$id]["enota"] = $kardio ? "km/h" : "kg";

    $grafi[$id]["zapisi"][] = [
        "datum" => $trening["datum"],
        "vrednost" => (float)$vrednost
    ];
}


$urlAplikacije = "https://kreacijskipravokotnik.tail69edf7.ts.net";

$qrCode = new \Endroid\QrCode\QrCode(
    data: $urlAplikacije,
    size: 200
);

$writer = new \Endroid\QrCode\Writer\SvgWriter();
$rezultat = $writer->write($qrCode);

$qrSlika = "data:image/svg+xml;base64," .
    base64_encode($rezultat->getString());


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
                <th>Največja teža / Hitrost</th>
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
                        <?php
                            $kardio = $vaja["tip_vaje"] === "kardio";
                            $vrednost = $kardio
                                ? $vaja["najvecja_hitrost"]
                                : $vaja["najvecja_teza"];
                        ?>

                        <?php if ($vrednost !== null): ?>
                            <?= number_format((float)$vrednost, $kardio ? 2 : 1, ",", ".") ?>
                            <?= $kardio ? "km/h" : "kg" ?>
                        <?php else: ?>
                            Ni podatkov
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>


<h2>Grafi napredka</h2>

<?php foreach ($grafi as $graf): ?>

    <?php if (count($graf["zapisi"]) < 2) continue; ?>

    <div style="page-break-inside: avoid; margin-bottom: 25px;">

        <h3>
            <?= htmlspecialchars($graf["ime"], ENT_QUOTES, "UTF-8") ?>
        </h3>

        <img src="<?= ustvariGraf($graf["zapisi"], $graf["enota"]) ?>"
        width="650"
        alt="Graf napredka">
    </div>

<?php endforeach; ?>


    <h2>Zgodovina treningov</h2>

    <?php if (empty($treningi)): ?>
        <p>Ni zabeleženih treningov.</p>
    <?php else: ?>

        <table>
            <thead>
                <tr>
                    <th>Datum</th>
                    <th>Vaja</th>
                    <th>Meritve</th>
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
                            <?php if ($trening["tip_vaje"] === "kardio"): ?>

                                Trajanje: <?= htmlspecialchars($trening["trajanje_min"] ?? "–") ?> min<br>
                                Naklon: <?= htmlspecialchars($trening["naklon_pct"] ?? "–") ?> %<br>
                                Hitrost: <?= htmlspecialchars($trening["hitrost_kmh"] ?? "–") ?> km/h<br>
                                Kalorije: <?= htmlspecialchars($trening["kcal"] ?? "–") ?> kcal

                            <?php else: ?>

                                <?= number_format((float)$trening["teza_kg"], 1, ",", ".") ?> kg

                            <?php endif; ?>
                        </td>

                        <td>
                            <?= nl2br(htmlspecialchars($trening["opis"] ?? "", ENT_QUOTES, "UTF-8")) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>



<div style="margin-top: 30px; text-align: center; page-break-inside: avoid;">
    <h2>Odpri Fitnes zapisnik</h2>

    <p>Skeniraj QR kodo za dostop do aplikacije.</p>

    <img src="<?= $qrSlika ?>" width="140" height="140">

    <p>
        <a href="<?= htmlspecialchars($urlAplikacije, ENT_QUOTES, 'UTF-8') ?>">
            Odpri aplikacijo
        </a>
    </p>
</div>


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
