<?php
session_start();

// Preverimo, ali je uporabnik prijavljen
if (!isset($_SESSION["id_uporabnik"])) {
    header("Location: prijava.php");
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

require_once "db.php";


$stmtAdmin = $pdo->prepare(
    "SELECT vloga FROM uporabnik WHERE id_uporabnik = ?"
);

$stmtAdmin->execute([$_SESSION["id_uporabnik"]]);

$jeAdmin = $stmtAdmin->fetchColumn() === "admin";


// SELECT vse iz VAJA
$id_uporabnik = (int)$_SESSION["id_uporabnik"];


$iskanje = trim(
    is_string($_GET["iskanje"] ?? null) ? $_GET["iskanje"] : ""
);

$razvrsti = $_GET["razvrsti"] ?? "ime_asc";

// Dovoljene možnosti sortiranja
$moznosti = [
    "ime_asc" => "ime_vaje ASC",
    "ime_desc" => "ime_vaje DESC",
    "skupina_asc" => "misicna_skupina ASC",
    "skupina_desc" => "misicna_skupina DESC"
];

$orderBy = $moznosti[$razvrsti] ?? $moznosti["ime_asc"];

// Iskanje po imenu vaje ali mišični skupini
$stmt = $pdo->prepare("
    SELECT *
    FROM vaja
    WHERE id_uporabnik = ?
      AND (ime_vaje LIKE ? OR misicna_skupina LIKE ?)
    ORDER BY $orderBy
");

$stmt->execute([
    $id_uporabnik,
    "%$iskanje%",
    "%$iskanje%"
]);

$vaje = $stmt->fetchAll(PDO::FETCH_ASSOC);





// Število vaj
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM vaja WHERE id_uporabnik = ?"
);
$stmt->execute([$id_uporabnik]);
$steviloVaj = (int)$stmt->fetchColumn();

// Število zabeleženih treningov
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM zapis_vaje WHERE id_uporabnik = ?"
);
$stmt->execute([$id_uporabnik]);
$steviloTreningov = (int)$stmt->fetchColumn();

// Zadnji zabeleženi trening
$stmt = $pdo->prepare("
    SELECT v.ime_vaje, z.datum
    FROM zapis_vaje z
    JOIN vaja v ON z.id_vaja = v.id_vaja
    WHERE z.id_uporabnik = ?
    ORDER BY z.datum DESC, z.id_zapis DESC
    LIMIT 1
");
$stmt->execute([$id_uporabnik]);
$zadnjiTrening = $stmt->fetch(PDO::FETCH_ASSOC);


?>

<!DOCTYPE html>
<html lang="sl" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fitnes zapisnik</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="tema.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
</head>
<body>

<?php require __DIR__ . "/navbar.php"; ?>

    <main class="container mt-4">
        <?php if (!empty($_SESSION["uspesno_shranjeno"])): ?>
            <div class="alert alert-success" role="alert">
                Trening je bil uspešno shranjen!
            </div>

            <?php unset($_SESSION["uspesno_shranjeno"]); ?>
        <?php endif; ?>

        <?php if (!empty($_SESSION["uspesno_izbrisano"])): ?>
            <div class="alert alert-success" role="alert">
                Trening je bil uspešno izbrisan!
            </div>

            <?php unset($_SESSION["uspesno_izbrisano"]); ?>
        <?php endif; ?>

        <?php if (isset($_GET["dodano"])): ?>
            <div class="alert alert-success" role="alert">
                Nova vaja je bila uspešno dodana!
            </div>
        <?php endif; ?>

        <?php if (!empty($_SESSION["uspesno_urejeno"])): ?>
            <div class="alert alert-success" role="alert">
                Trening je bil uspešno posodobljen!
            </div>

            <?php unset($_SESSION["uspesno_urejeno"]); ?>
        <?php endif; ?>

        
<h4 class="mb-4">Pregled aktivnosti</h4>

<div class="row g-3 mb-4">

    <!-- Število vaj -->
    <div class="col-12 col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <p class="text-body-secondary mb-2">Moje vaje</p>
                <h2 class="mb-0"><?= $steviloVaj ?></h2>
            </div>
        </div>
    </div>

    <!-- Število treningov -->
    <div class="col-12 col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <p class="text-body-secondary mb-2">Treningi</p>
                <h2 class="mb-0"><?= $steviloTreningov ?></h2>
            </div>
        </div>
    </div>

    <!-- Zadnji trening -->
    <div class="col-12 col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <p class="text-body-secondary mb-2">Zadnji trening</p>

                <?php if ($zadnjiTrening): ?>
                    <h5>
                        <?= htmlspecialchars($zadnjiTrening["ime_vaje"]) ?>
                    </h5>
                    <small class="text-body-secondary">
                        <?= date("d. m. Y", strtotime($zadnjiTrening["datum"])) ?>
                    </small>
                <?php else: ?>
                    <p class="mb-0">Še ni zabeleženih treningov.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>


        <section>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2>Moje vaje</h2>

                <button class="btn" type="button" data-bs-toggle="collapse" data-bs-target="#dodajVajo">
                    + Dodaj vajo
                </button>
            </div>

            
            <div class="collapse mb-4" id="dodajVajo">
                <div class="card card-body">

                    <h4>Ustvari novo vajo</h4>

                    <form action="dodaj-vajo.php" method="POST">

                        <input type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                        <div class="mb-3">
                            <label for="ime_vaje" class="form-label">
                                Ime vaje
                            </label>
                            <input type="text"
                                class="form-control"
                                id="ime_vaje"
                                name="ime_vaje"
                                placeholder="Npr. Squat"
                                maxlength="100"
                                required>
                        </div>

                        <div class="mb-3">
                            <label for="misicna_skupina" class="form-label">
                                Mišična skupina
                            </label>

                            <select class="form-select"
                                    id="misicna_skupina"
                                    name="misicna_skupina"
                                    required>
                                <option value="">Izberi mišično skupino</option>
                                <option value="Prsa">Prsa</option>
                                <option value="Hrbet">Hrbet</option>
                                <option value="Noge">Noge</option>
                                <option value="Ramena">Ramena</option>
                                <option value="Roke">Roke</option>
                                <option value="Trebušne mišice">Trebušne mišice</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="opis_vaje" class="form-label">
                                Opis (neobvezno)
                            </label>
                            <textarea class="form-control"
                                    id="opis_vaje"
                                    name="opis_vaje"
                                    rows="3"
                                    placeholder="Kratek opis vaje"></textarea>
                        </div>

                        <button type="submit" class="btn btn-success">
                            Ustvari vajo
                        </button>

                    </form>
                </div>
            </div>



<form id="obrazecIskanje" method="GET" action="index.php" class="row g-2 mb-4">
    <div class="col-md-8">
        <input
            type="search"
            name="iskanje"
            class="form-control"
            placeholder="Išči po vaji ali mišični skupini..."
            aria-label="Iskanje vaj"
            value="<?= htmlspecialchars($iskanje, ENT_QUOTES, 'UTF-8') ?>"
        >
    </div>

    <div class="col-md-3">
        <select name="razvrsti" class="form-select" aria-label="Razvrščanje vaj">
            <option value="ime_asc" <?= $razvrsti === "ime_asc" ? "selected" : "" ?>>
                Ime A–Ž
            </option>

            <option value="ime_desc" <?= $razvrsti === "ime_desc" ? "selected" : "" ?>>
                Ime Ž–A
            </option>

            <option value="skupina_asc" <?= $razvrsti === "skupina_asc" ? "selected" : "" ?>>
                Skupina A–Ž
            </option>

            <option value="skupina_desc" <?= $razvrsti === "skupina_desc" ? "selected" : "" ?>>
                Skupina Ž–A
            </option>
        </select>
    </div>

    <div class="col-md-1">
        <button type="submit" class="btn btn-primary w-100">
            Išči
        </button>
    </div>

</form>
   <         
            
<div class="accordion mb-4" id="dinamicneVaje">

    <?php foreach ($vaje as $vaja): ?>

        <?php
        $stmtZapisi = $pdo->prepare(
            "SELECT id_zapis, datum, teza_kg, opis
            FROM zapis_vaje
            WHERE id_uporabnik = ? AND id_vaja = ?
            ORDER BY datum DESC, id_zapis DESC"
);

$stmtZapisi->execute([$id_uporabnik, $vaja["id_vaja"]]);
$zgodovina = $stmtZapisi->fetchAll(PDO::FETCH_ASSOC);
$grafZgodovina = array_reverse($zgodovina);
$grafDatumi = array_column($grafZgodovina, "datum");
$grafTeze = array_map(
    "floatval",
    array_column($grafZgodovina, "teza_kg")
);

?>

                <div class="accordion-item" data-id-vaja="<?= (int)$vaja['id_vaja'] ?>">

                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#vaja<?= (int)$vaja['id_vaja'] ?>">

                            <?= htmlspecialchars($vaja["ime_vaje"]) ?>

                        </button>
                    </h3>

                    
                    <div id="vaja<?= (int)$vaja['id_vaja'] ?>"
                        class="accordion-collapse collapse <?= (isset($_GET['id_vaja']) && (int)$_GET['id_vaja'] === (int)$vaja['id_vaja']) ? 'show' : '' ?>"
                        data-bs-parent="#dinamicneVaje">


                        
        <div class="accordion-body">

            <p>
                <strong>Mišična skupina:</strong>
                <?= htmlspecialchars($vaja["misicna_skupina"]) ?>
            </p>

            <p>
                <?= htmlspecialchars($vaja["opis_vaje"] ?? "") ?>
            </p>

            <h5 class="mt-4">Dodaj trening</h5>

            <form action="shrani-vajo.php" method="POST">

                <input type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden"
                    name="id_vaja"
                    value="<?= (int)$vaja['id_vaja'] ?>">

                <div class="mb-3">
                    <label class="form-label">Datum treninga</label>
                    <input type="date"
                        name="datum"
                        class="form-control"
                        required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Teža (kg)</label>
                    <input type="number"
                        name="teza"
                        class="form-control"
                        min="0"
                        step="0.5"
                        required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Opis (neobvezno)</label>
                    <textarea name="opis"
                            class="form-control"
                            rows="3"></textarea>
                </div>

                <button type="submit" class="btn">
                    Shrani trening
                </button>

            </form>

            
        <h5 class="mt-4">Zgodovina treningov</h5>

        <?php if (empty($zgodovina)): ?>

            <p class="text-muted">
                Za to vajo še ni shranjenih treningov.
            </p>

        <?php else: ?>
            <div class="table-responsive align-middle">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Datum</th>
                            <th>Teža (kg)</th>
                            <th>Opis</th>
                            <th>Dejanje</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($zgodovina as $zapis): ?>
                            <tr>
                                <td><?= htmlspecialchars($zapis["datum"]) ?></td>
                                <td><?= htmlspecialchars($zapis["teza_kg"]) ?> kg</td>
                                <td><?= htmlspecialchars($zapis["opis"] ?? "") ?></td>
                                
                                <td>
                                    
                                <button type="button"
                                        class="btn btn-outline-primary btn-sm mb-2"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#uredi<?= (int)$zapis['id_zapis'] ?>">
                                    Uredi
                                </button>

                                <div class="collapse mt-2 mb-3"
                                    id="uredi<?= (int)$zapis['id_zapis'] ?>">

                                    <form action="uredi-zapis.php" method="POST">

                                        <input type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                        <input type="hidden"
                                            name="id_zapis"
                                            value="<?= (int)$zapis['id_zapis'] ?>">

                                        <input type="hidden"
                                            name="id_vaja"
                                            value="<?= (int)$vaja['id_vaja'] ?>">

                                        <label class="form-label">Datum</label>
                                        <input type="date"
                                            name="datum"
                                            class="form-control mb-2"
                                            value="<?= htmlspecialchars($zapis['datum']) ?>"
                                            required>

                                        <label class="form-label">Teža (kg)</label>
                                        <input type="number"
                                            name="teza"
                                            class="form-control mb-2"
                                            min="0"
                                            step="0.5"
                                            value="<?= htmlspecialchars($zapis['teza_kg']) ?>"
                                            required>

                                        <label class="form-label">Opis</label>
                                        <textarea name="opis"
                                                class="form-control mb-2"
                                                rows="2"><?= htmlspecialchars($zapis['opis'] ?? '') ?></textarea>

                                        <button type="submit" class="btn btn-success btn-sm">
                                            Shrani spremembe
                                        </button>

                                    </form>

                                </div>

                                    <form action="izbrisi-zapis.php" method="POST">

                                        <input type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                        <input type="hidden"
                                            name="id_zapis"
                                            value="<?= (int)$zapis['id_zapis'] ?>">

                                        <input type="hidden"
                                            name="id_vaja"
                                            value="<?= (int)$vaja['id_vaja'] ?>">

                        <!-- Funkcija return vsebuje vso kodo, da te še enkrat vpraša če želiš potrditi kar počneš. -->
                                        <button type="submit"
                                                class="btn btn-danger btn-sm"
                                                onclick="return confirm('Ali res želiš izbrisati ta trening?');">
                                            Izbriši
                                        </button>
                                    </form>
                                </td>

                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

        <?php if (!empty($zgodovina)): ?>

            <h5 class="mt-4">Graf napredka</h5>

            <div class="card p-3 mb-4">
                <canvas id="grafVaja<?= (int)$vaja['id_vaja'] ?>"></canvas>
            </div>

            <script>
                new Chart(
                    document.getElementById("grafVaja<?= (int)$vaja['id_vaja'] ?>"),
                    {
                        type: "line",
                        data: {
                            labels: <?= json_encode($grafDatumi) ?>,
                            datasets: [{
                                label: "Teža (kg)",
                                data: <?= json_encode($grafTeze) ?>,
                                borderColor: "#0d6efd",
                                backgroundColor: "rgba(13, 110, 253, 0.1)",
                                borderWidth: 2,
                                tension: 0.3,
                                pointRadius: 5,
                                fill: true
                            }]
                        },
                        options: {
                            responsive: true,
                            scales: {
                                y: {
                                    beginAtZero: false
                                }
                            }
                        }
                    }
                );
            </script>

        <?php endif; ?>
        </div>


            </div>

        </div>

    <?php endforeach; ?>

</div>

</section>
</main>

    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="iskanje.js"></script>
</body>
</html>