<?php
session_start();

if (!isset($_SESSION["id_uporabnik"])) {
    header("Location: prijava.php");
    exit;
}

require_once "db.php";

// Preverim vlogo prijavljenega uporabnika
$stmt = $pdo->prepare("SELECT vloga FROM uporabnik WHERE id_uporabnik = ?");
$stmt->execute([$_SESSION["id_uporabnik"]]);

$jeAdmin = $stmt->fetchColumn() === "admin";

if (!$jeAdmin) {
    http_response_code(403);
    exit("Nimaš dovoljenja za dostop.");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// ID izbranega uporabnika iz URL-ja
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if ($id <= 0) {
    http_response_code(400);
    exit("Neveljaven ID uporabnika.");
}

// Podatki izbranega uporabnika
$stmt = $pdo->prepare(
    "SELECT uporabnisko_ime, email, vloga
     FROM uporabnik
     WHERE id_uporabnik = ?"
);
$stmt->execute([$id]);
$uporabnik = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$uporabnik) {
    http_response_code(404);
    exit("Uporabnik ne obstaja.");
}

// Pridobim vaje uporabnika iz baze
$stmt = $pdo->prepare(
    "SELECT id_vaja, ime_vaje, misicna_skupina
     FROM vaja
     WHERE id_uporabnik = ?
     ORDER BY ime_vaje"
);
$stmt->execute([$id]);
$vaje = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pridobim treninge in pripadajoča imena vaj
$stmt = $pdo->prepare(
    "SELECT z.id_zapis, z.id_vaja, v.ime_vaje, v.tip_vaje,
            z.datum, z.teza_kg, z.trajanje_min,
            z.naklon_pct, z.kcal, z.opis
     FROM zapis_vaje z
     JOIN vaja v ON z.id_vaja = v.id_vaja
                AND z.id_uporabnik = v.id_uporabnik
     WHERE z.id_uporabnik = ?
     ORDER BY z.datum DESC, z.id_zapis DESC"
);
$stmt->execute([$id]);
$treningi = $stmt->fetchAll(PDO::FETCH_ASSOC);
$vajeSTreningi = array_column($treningi, "id_vaja");
$zeton = htmlspecialchars($_SESSION["csrf_token"]);
?>

<!DOCTYPE html>
<html lang="sl" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Podrobnosti uporabnika</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <script src="assets/js/tema.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
</head>
<body>

<?php require __DIR__ . "/navbar.php"; ?>

<main class="container mt-4">
    <a href="admin.php" class="btn btn-outline-primary mb-4">Nazaj na administracijo</a>
    <h1>Podrobnosti uporabnika</h1>
    <div class="card p-3 my-4">
        <h4><?= htmlspecialchars($uporabnik["uporabnisko_ime"]) ?></h4>

        <p>E-pošta: <?= htmlspecialchars($uporabnik["email"]) ?></p>

        <p>Vloga: <?= htmlspecialchars($uporabnik["vloga"]) ?></p>

        <!-- Urejanje uporabnika -->
        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#urediUporabnika">
            <i class="bi bi-pencil"></i>
            Uredi uporabnika
        </button>

        <div class="collapse mt-3" id="urediUporabnika">
            <form action="admin-uredi.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= $zeton ?>">
                <input type="hidden" name="id_uporabnik" value="<?= $id ?>">
                <input type="hidden" name="dejanje" value="uredi_uporabnika">

                <label class="form-label">Uporabniško ime</label>
                <input type="text" name="uporabnisko_ime" class="form-control mb-2" maxlength="50"
                       value="<?= htmlspecialchars($uporabnik['uporabnisko_ime']) ?>" required>

                <label class="form-label">E-pošta</label>
                <input type="email" name="email" class="form-control mb-2"
                       value="<?= htmlspecialchars($uporabnik['email']) ?>" required>

                <label class="form-label">Vloga</label>
                <select name="vloga" class="form-select mb-3">
                    <option value="uporabnik" <?= $uporabnik["vloga"] === "uporabnik" ? "selected" : "" ?>>Uporabnik</option>

                    <option value="admin" <?= $uporabnik["vloga"] === "admin" ? "selected" : "" ?>>Administrator</option>
                </select>

                <button type="submit" class="btn btn-success">Shrani spremembe</button>
            </form>
        </div>
    </div>

    <h3>Vaje uporabnika</h3>

    <?php if (empty($vaje)): ?>
        <p>Uporabnik še nima ustvarjenih vaj.</p>
    <?php else: ?>
        <div class="table-responsive border rounded mb-4">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Ime vaje</th>
                        <th>Mišična skupina</th>
                        <th>Dejanja</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($vaje as $vaja): ?>
                        <?php
                        $idVaje = (int)$vaja["id_vaja"];
                        $imaTreninge = in_array($idVaje, $vajeSTreningi);
                        ?>

                        <tr>
                            <td><?= htmlspecialchars($vaja["ime_vaje"]) ?></td>
                            <td><?= htmlspecialchars($vaja["misicna_skupina"]) ?></td>

                            <td>
                                <!-- Gumb za urejanje vaje -->
                                <button type="button" class="btn btn-outline-primary btn-sm"
                                        data-bs-toggle="collapse" data-bs-target="#urediVajo<?= $idVaje ?>"
                                        title="Uredi vajo" aria-label="Uredi vajo">
                                    <i class="bi bi-pencil"></i>
                                </button>

                                <!-- Brisanje vaje -->
                                <form action="admin-uredi.php" method="POST" class="d-inline"
                                      onsubmit="return confirm('Ali res želiš izbrisati to vajo?');">
                                    <input type="hidden" name="csrf_token" value="<?= $zeton ?>">
                                    <input type="hidden" name="id_uporabnik" value="<?= $id ?>">
                                    <input type="hidden" name="id_vaja" value="<?= $idVaje ?>">
                                    <input type="hidden" name="dejanje" value="izbrisi_vajo">

                                    <button type="submit" class="btn btn-outline-danger btn-sm"
                                            title="Izbriši vajo" aria-label="Izbriši vajo" <?= $imaTreninge ? "disabled" : "" ?>>
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>

                        <!-- Obrazec za urejanje vaje -->
                        <tr>
                            <td colspan="3" class="p-0 border-0">

                                <div class="collapse" id="urediVajo<?= $idVaje ?>">
                                    <form action="admin-uredi.php" method="POST" class="p-3">
                                        <input type="hidden" name="csrf_token" value="<?= $zeton ?>">
                                        <input type="hidden" name="id_uporabnik" value="<?= $id ?>">
                                        <input type="hidden" name="id_vaja" value="<?= $idVaje ?>">
                                        <input type="hidden" name="dejanje" value="uredi_vajo">

                                        <label class="form-label">Ime vaje</label>
                                        <input type="text" name="ime_vaje" class="form-control mb-2" maxlength="100"
                                               value="<?= htmlspecialchars($vaja['ime_vaje']) ?>" required>

                                        <label class="form-label">Mišična skupina</label>
                                        <input type="text" name="misicna_skupina" class="form-control mb-3" maxlength="100"
                                               value="<?= htmlspecialchars($vaja['misicna_skupina']) ?>" required>

                                        <button type="submit" class="btn btn-success btn-sm">Shrani spremembe</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (!empty($treningi)): ?>
            <p class="small text-body-secondary">
                Vajo lahko izbrišeš, ko nima več zabeleženih treningov.
            </p>
        <?php endif; ?>
    <?php endif; ?>

    <h3>Zgodovina treningov</h3>

    <?php if (empty($treningi)): ?>
        <p>Uporabnik še nima zabeleženih treningov.</p>
    <?php else: ?>
        <div class="table-responsive border rounded mb-4">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Vaja</th>
                        <th>Datum</th>
                        <th>Meritev</th>
                        <th>Opis</th>
                        <th>Dejanja</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($treningi as $trening): ?>
                        <?php
                        $idZapisa = (int)$trening["id_zapis"];
                        $kardio = $trening["tip_vaje"] === "kardio";
                        ?>

                        <tr>
                            <td><?= htmlspecialchars($trening["ime_vaje"]) ?></td>

                            <td><?= date("d. m. Y", strtotime($trening["datum"])) ?></td>

                            <td>
                                <?php if ($kardio): ?>
                                    <?= htmlspecialchars($trening["trajanje_min"] ?? "–") ?> min

                                    <?php if ($trening["naklon_pct"] !== null): ?>
                                        <br> Naklon: <?= htmlspecialchars($trening["naklon_pct"]) ?> %
                                    <?php endif; ?>

                                    <?php if ($trening["kcal"] !== null): ?>
                                        <br> <?= htmlspecialchars($trening["kcal"]) ?> kcal
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?= htmlspecialchars($trening["teza_kg"] ?? "–") ?> kg
                                <?php endif; ?>
                            </td>

                            <td><?= htmlspecialchars($trening["opis"] ?? "") ?></td>

                            <td>
                                <!-- Gumb za urejanje treninga -->
                                <button type="button" class="btn btn-outline-primary btn-sm"
                                        data-bs-toggle="collapse" data-bs-target="#urediTrening<?= $idZapisa ?>"
                                        title="Uredi trening" aria-label="Uredi trening">
                                    <i class="bi bi-pencil"></i>
                                </button>

                                <!-- Brisanje treninga -->
                                <form action="admin-uredi.php" method="POST" class="d-inline"
                                      onsubmit="return confirm('Ali res želiš izbrisati ta trening?');">
                                    <input type="hidden" name="csrf_token" value="<?= $zeton ?>">
                                    <input type="hidden" name="id_uporabnik" value="<?= $id ?>">
                                    <input type="hidden" name="id_zapis" value="<?= $idZapisa ?>">
                                    <input type="hidden" name="dejanje" value="izbrisi_trening">

                                    <button type="submit" class="btn btn-outline-danger btn-sm"
                                            title="Izbriši trening" aria-label="Izbriši trening">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>

                        <!-- Obrazec za urejanje treninga -->
                        <tr>
                            <td colspan="5" class="p-0 border-0">

                                <div class="collapse" id="urediTrening<?= $idZapisa ?>">
                                    <form action="admin-uredi.php" method="POST" class="p-3">
                                        <input type="hidden" name="csrf_token" value="<?= $zeton ?>">
                                        <input type="hidden" name="id_uporabnik" value="<?= $id ?>">
                                        <input type="hidden" name="id_zapis" value="<?= $idZapisa ?>">
                                        <input type="hidden" name="dejanje" value="uredi_trening">

                                        <label class="form-label">Datum</label>
                                        <input type="date" name="datum" class="form-control mb-2"
                                               value="<?= htmlspecialchars($trening['datum']) ?>" required>

                                        <?php if ($kardio): ?>
                                            <label class="form-label">Trajanje (min)</label>
                                            <input type="number" name="trajanje_min" class="form-control mb-2" min="1"
                                                   value="<?= htmlspecialchars($trening['trajanje_min'] ?? '') ?>" required>

                                            <label class="form-label">Naklon (%)</label>
                                            <input type="number" name="naklon_pct" class="form-control mb-2" min="0" max="100" step="0.01"
                                                   value="<?= htmlspecialchars($trening['naklon_pct'] ?? '') ?>">

                                            <label class="form-label">Kalorije (kcal)</label>
                                            <input type="number" name="kcal" class="form-control mb-2" min="0"
                                                   value="<?= htmlspecialchars($trening['kcal'] ?? '') ?>">
                                        <?php else: ?>
                                            <label class="form-label">Teža (kg)</label>
                                            <input type="number" name="teza" class="form-control mb-2" min="0" max="9999.99" step="0.01"
                                                   value="<?= htmlspecialchars($trening['teza_kg'] ?? '') ?>" required>
                                        <?php endif; ?>

                                        <label class="form-label">Opis</label>
                                        <textarea name="opis" class="form-control mb-3" rows="2"><?= htmlspecialchars($trening['opis'] ?? '') ?></textarea>

                                        <button type="submit" class="btn btn-success btn-sm">Shrani spremembe</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
