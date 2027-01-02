<?php
session_start();

// Preverimo, ali je uporabnik prijavljen in shranimo njegov ID in username v sejo
if (!isset($_SESSION["id_uporabnik"])) {
    header("Location: prijava.php");
    exit;
}


//Ustvarim žeton če ga uporabnik še nima
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

require_once "db.php";





// Preverim ali je uporabnik administrator preko phpmyadmin stolpca vloga
$stmtAdmin = $pdo->prepare(
    "SELECT vloga FROM uporabnik WHERE id_uporabnik = ?"
);

$stmtAdmin->execute([$_SESSION["id_uporabnik"]]);

$jeAdmin = $stmtAdmin->fetchColumn() === "admin";




// Uporabnika shranim v spremenljivko
$id_uporabnik = (int)$_SESSION["id_uporabnik"];




//Iskalni niz, ki ga je uporabnik vpisal v iskalnik. To spodaj je basically if else stavek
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

$stmt->execute([ //poiščem glede na poljubno število znakov levo in desno od besede npr "press"
    $id_uporabnik,
    "%$iskanje%",
    "%$iskanje%"
]);

$vaje = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pridobimo mape uporabnika
$stmt = $pdo->prepare(
    "SELECT id_mapa, ime_mape
     FROM mapa
     WHERE id_uporabnik = ?
     ORDER BY ime_mape"
);

$stmt->execute([$id_uporabnik]);
$mape = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Dodamo skupino za vaje brez mape
$mape[] = [
    "id_mapa" => 0,
    "ime_mape" => "Brez mape"
];

// Razvrstimo vaje po mapah
$vajePoMapah = [];

foreach ($vaje as $vaja) {
    $vajePoMapah[$vaja["id_mapa"] ?? 0][] = $vaja;
}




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
    SELECT v.ime_vaje, v.misicna_skupina, v.tip_vaje, z.datum
    FROM zapis_vaje z
    JOIN vaja v ON z.id_vaja = v.id_vaja
               AND z.id_uporabnik = v.id_uporabnik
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
    
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="assets/img/logo512.png">
    <meta name="theme-color" content="#303030">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">    
    <script src="assets/js/tema.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
</head>

<!-- Service worker za javascript brez interneta, local storage shranjevanje, potisna obvestila... -->
<script>
    if ("serviceWorker" in navigator) { //JavaScript navigator preveri ali brskalnik podpira service worker
        navigator.serviceWorker.register("service-worker.js");
    }
</script>

<body>

<?php require __DIR__ . "/navbar.php"; //Navigacijska vrstica ?> 

    <main class="container dashboard mt-4">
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

        <?php if (!empty($_SESSION["uspesno_dodano"])): ?>
            <div class="alert alert-success" role="alert">
            Nova vaja je bila uspešno dodana!
            </div>

            <?php unset($_SESSION["uspesno_dodano"]); ?>
        <?php endif; ?>

        <?php if (!empty($_SESSION["uspesno_urejeno"])): ?>
            <div class="alert alert-success" role="alert">
                Trening je bil uspešno posodobljen!
            </div>

            <?php unset($_SESSION["uspesno_urejeno"]); ?>
        <?php endif; ?>


        <?php if (!empty($_SESSION["uspesno_vaja_urejena"])): ?>
            <div class="alert alert-success" role="alert">
                Vaja je bila uspešno posodobljena!
            </div>
            <?php unset($_SESSION["uspesno_vaja_urejena"]); ?>
        <?php endif; ?>

        <?php if (!empty($_SESSION["uspesno_vaja_izbrisana"])): ?>
            <div class="alert alert-success" role="alert">
                Vaja je bila uspešno izbrisana!
            </div>
            <?php unset($_SESSION["uspesno_vaja_izbrisana"]); ?>
        <?php endif; ?>

        <div class="mb-4">
            <h1 class="naslov-pregled-aktivnosti">Pregled aktivnosti</h1>
        </div>

        <div class="row g-3 mb-4">

            <!-- Število vaj -->
            <div class="col-6 col-md-4">
                <div class="card kartice-podatki h-100">
                    <div class="kartice-vsebina">

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="kartica-label">Moje vaje</span>
                            <i class="bi bi-activity kartica-icon" aria-hidden="true"></i>
                        </div>

                        <p class="kartica-php-vrednost"><?= $steviloVaj ?></p>

                    </div>
                </div>
            </div>

            <!-- Število treningov -->
            <div class="col-6 col-md-4">
                <div class="card kartice-podatki h-100">
                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="kartica-label">Treningi</span>
                            <i class="bi bi-clipboard-data kartica-icon" aria-hidden="true"></i>
                        </div>

                        <p class="kartica-php-vrednost"><?= $steviloTreningov ?></p>

                    </div>
                </div>
            </div>

            <!-- Zadnji trening -->
            <div class="col-12 col-md-4">
                <div class="card kartice-podatki h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="kartica-label">Zadnji trening</span>
                            <i class="bi bi-calendar-check kartica-icon" aria-hidden="true"></i>
                        </div>
                        <?php if ($zadnjiTrening): ?>
                            <p class="kartica-zadnji-trening">
                                <?= $zadnjiTrening["tip_vaje"] === "kardio"
                                    ? "Kardio"
                                    : htmlspecialchars($zadnjiTrening["misicna_skupina"]) ?>
                            </p>

                            <small class="text-body-secondary">
                                <?= htmlspecialchars($zadnjiTrening["ime_vaje"]) ?> ·
                                <?= date("d. m. Y", strtotime($zadnjiTrening["datum"])) ?>
                            </small>
                        <?php else: ?>
                            <p class="mb-0">Še ni zabeleženih treningov.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        <section>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="mb-0">Moje vaje</h2>
                <div class="d-flex gap-2">
                    <!-- Iskanje vaj -->
                    <button class="btn btn-outline-secondary"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#iskanjeVaj"
                            aria-expanded="false"
                            aria-controls="iskanjeVaj"
                            aria-label="Iskanje vaj">

                        <i class="bi bi-search" aria-hidden="true"></i>
                    </button>

                    <button class="btn btn-outline-primary"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#dodajMapo"
                            aria-label="Ustvari novo mapo">

                        <i class="bi bi-folder-plus me-1"></i>
                        Nova mapa

                    </button>

            </div>
        </div>

            <div class="collapse mb-4" id="dodajMapo">
                <div class="card card-body">

                    <h4>Ustvari novo mapo</h4>

                    <form action="dodaj-mapo.php" method="POST">

                        <input type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                        <label for="ime_mape" class="form-label">Ime mape</label>

                        <input type="text"
                            id="ime_mape"
                            name="ime_mape"
                            class="form-control mb-3"
                            placeholder="Npr. Noge"
                            maxlength="100"
                            required>

                        <button type="submit" class="btn btn-success">
                            Ustvari mapo
                        </button>

                    </form>

                </div>
            </div>


            <form id="obrazecIskanje" method="GET" action="index.php" class="row g-2 mb-4">
                <div class="collapse" id="iskanjeVaj">

                    <form id="obrazecIskanje" method="GET" 
                        action="index.php" class="mb-4"> <!-- Uporabim get saj iščem glede na iskalni niz -->

                        <input type="search"
                            name="iskanje"
                            class="form-control"
                            placeholder="Išči po vaji ali mišični skupini..."
                            aria-label="Iskanje vaj"
                            value="<?= htmlspecialchars($iskanje) ?>">
                    </form>
                </div>
            </form>        
            
            <div class="accordion mb-4" id="dinamicneVaje">

    <?php foreach ($mape as $mapa): ?>

        <?php
            $idMape = (int)$mapa["id_mapa"];
            $vajeMape = $vajePoMapah[$idMape] ?? [];

            if ($iskanje !== "" && empty($vajeMape)) continue;

            $odprtaMapa = $iskanje !== "" ||
                in_array((int)($_GET["id_vaja"] ?? 0), array_column($vajeMape, "id_vaja")) ||
                ($idMape === 0 && count($mape) === 1);
        ?>

        <div class="accordion-item">

            <h3 class="accordion-header">
                <button type="button"
                        class="accordion-button <?= $odprtaMapa ? '' : 'collapsed' ?>"
                        data-bs-toggle="collapse"
                        data-bs-target="#mapa<?= $idMape ?>">

                    <span class="vaja-ikona">
                        <i class="bi bi-folder"></i>
                    </span>

                    <span class="vaja-glava">
                        <span class="vaja-ime">
                            <?= htmlspecialchars($mapa["ime_mape"]) ?>
                        </span>

                        <span class="vaja-skupina">
                            Število vaj: <?= count($vajeMape) ?>
                        </span>
                    </span>

                </button>
            </h3>

            <div id="mapa<?= $idMape ?>"
                 class="accordion-collapse collapse <?= $odprtaMapa ? 'show' : '' ?>">

                <div class="accordion-body">

                    <?php if ($idMape > 0): ?>

                        <div class="d-flex gap-2 mb-3">

                            <button type="button"
                                    class="btn btn-outline-secondary btn-sm"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#urediMapo<?= $idMape ?>">
                                Uredi mapo
                            </button>

                            <form action="uredi-mapo.php" method="POST"
                                onsubmit="return confirm('Izbrišem mapo? Vaje se bodo prestavile pod Brez mape.');">

                                <input type="hidden" name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                <input type="hidden" name="id_mapa" value="<?= $idMape ?>">
                                <input type="hidden" name="dejanje" value="izbrisi">

                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    Izbriši mapo
                                </button>

                            </form>

                        </div>

                        <div class="collapse mb-3" id="urediMapo<?= $idMape ?>">

                            <form action="uredi-mapo.php" method="POST">

                                <input type="hidden" name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                <input type="hidden" name="id_mapa" value="<?= $idMape ?>">
                                <input type="hidden" name="dejanje" value="uredi">

                                <label class="form-label">Ime mape</label>

                                <input type="text" name="ime_mape"
                                    class="form-control mb-3"
                                    value="<?= htmlspecialchars($mapa['ime_mape']) ?>"
                                    maxlength="100" required>

                                <button type="submit" class="btn btn-primary">
                                    Shrani spremembe
                                </button>

                            </form>

                        </div>

                    <?php endif; ?>

                    <?php if (empty($vajeMape)): ?>
                        <p class="text-body-secondary">
                            V tej mapi še ni vaj.
                        </p>
                    <?php endif; ?>

                    <div class="accordion vaje-mape" id="vajeMape<?= $idMape ?>">

                        <?php foreach ($vajeMape as $vaja): ?>
                    <?php
                        $stmtZapisi = $pdo->prepare( //pridobim podatke vsake vaje da lahko dam v zgodovino
                        "SELECT id_zapis, datum, teza_kg, trajanje_min, naklon_pct, hitrost_kmh, kcal, opis                        
                        FROM zapis_vaje
                        WHERE id_uporabnik = ? AND id_vaja = ?
                        ORDER BY datum DESC, id_zapis DESC"
                    );

                        $stmtZapisi->execute([
                        $id_uporabnik,
                        $vaja["id_vaja"]
                    ]);
                        $zgodovina = $stmtZapisi->fetchAll(PDO::FETCH_ASSOC);

                        // Statistika posamezne vaje
                        $zadnjaVrednost = null;
                        $najboljsaVrednost = null;

                        if (!empty($zgodovina)) {

                            if ($vaja["tip_vaje"] === "kardio") {

                                $zadnjaVrednost = $zgodovina[0]["trajanje_min"];
                                $najboljsaVrednost = max(array_column($zgodovina, "trajanje_min"));

                            } else {

                                $zadnjaVrednost = $zgodovina[0]["teza_kg"];
                                $najboljsaVrednost = max(array_column($zgodovina, "teza_kg"));

                            }
                        }
                        $enota = $vaja["tip_vaje"] === "kardio" ? "min" : "kg";
                    ?>
                    
                            <!-- Tukaj je posamezen dropdown meni na katerega kliknem in se mi prikaže vaja -->
                            <div class="accordion-item" data-id-vaja="<?= (int)$vaja['id_vaja'] ?>">

                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed"
                                            type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#vaja<?= (int)$vaja['id_vaja'] ?>">

                                        <span class="vaja-ikona" aria-hidden="true">
                                            <?php if ($vaja["tip_vaje"] === "kardio"): ?>
                                                <i class="bi bi-heart-pulse"></i>
                                            <?php else: ?>
                                                <i class="bi bi-lightning-charge"></i>
                                            <?php endif; ?>
                                        </span>

                                        <span class="vaja-glava">
                                            <span class="vaja-ime">
                                                <?= htmlspecialchars($vaja["ime_vaje"]) ?>
                                            </span>

                                            <span class="vaja-skupina">
                                                <?= htmlspecialchars($vaja["misicna_skupina"]) ?>
                                            </span>
                                        </span>
                                    </button>
                                </h3>
                                <div id="vaja<?= (int)$vaja['id_vaja'] ?>"
                                    class="accordion-collapse collapse <?= (isset($_GET['id_vaja']) && (int)$_GET['id_vaja'] === (int)$vaja['id_vaja']) ? 'show' : '' ?>"
                                    data-bs-parent="#vajeMape<?= $idMape ?>">
                                    <div class="accordion-body">
                                                    <!-- Upravljanje posamezne vaje -->
                                                    <div class="d-flex gap-2 flex-wrap mb-3">

                                                        <button type="button"
                                                                class="btn btn-outline-secondary btn-sm"
                                                                data-bs-toggle="collapse"
                                                                data-bs-target="#urediVajo<?= (int)$vaja['id_vaja'] ?>">
                                                            Uredi vajo
                                                        </button>

                                                        <form action="izbrisi-vajo.php"
                                                            method="POST"
                                                            onsubmit="return confirm('Ali res želiš izbrisati to vajo?');">

                                                            <input type="hidden"
                                                                name="csrf_token"
                                                                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                                            <input type="hidden"
                                                                name="id_vaja"
                                                                value="<?= (int)$vaja['id_vaja'] ?>">

                                                            <button type="submit"
                                                                    class="btn btn-outline-danger btn-sm"
                                                                    <?= !empty($zgodovina) ? "disabled" : "" ?>>
                                                                Izbriši vajo
                                                            </button>
                                                        </form>

                                        </div>

                                        <?php if (!empty($zgodovina)): ?>
                                            <p class="text-body-secondary small">
                                                Vajo lahko izbrišeš, ko nima več zabeleženih treningov.
                                            </p>
                                        <?php endif; ?>

                                        <!-- Obrazec za urejanje vaje -->
                                        <div class="collapse mb-3"
                                            id="urediVajo<?= (int)$vaja['id_vaja'] ?>">

                                            <form action="uredi-vajo.php" method="POST"
                                                class="border rounded p-3">

                                                <div class="mb-3">
                                                    <label class="form-label">Mapa</label>

                                                    <select name="id_mapa" class="form-select">

                                                        <?php foreach ($mape as $moznaMapa): ?>

                                                            <option value="<?= (int)$moznaMapa["id_mapa"] ?>"
                                                                <?= (int)($vaja["id_mapa"] ?? 0) === (int)$moznaMapa["id_mapa"]
                                                                    ? "selected" : "" ?>>

                                                                <?= htmlspecialchars($moznaMapa["ime_mape"]) ?>

                                                            </option>

                                                        <?php endforeach; ?>

                                                    </select>
                                                </div>

                                                <input type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                                <input type="hidden"
                                                    name="id_vaja"
                                                    value="<?= (int)$vaja['id_vaja'] ?>">

                                                <div class="mb-3">
                                                    <label class="form-label">Ime vaje</label>
                                                    <input type="text"
                                                        name="ime_vaje"
                                                        class="form-control"
                                                        value="<?= htmlspecialchars($vaja['ime_vaje'], ENT_QUOTES, 'UTF-8') ?>"
                                                        required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Mišična skupina</label>
                                                    <input type="text"
                                                        name="misicna_skupina"
                                                        class="form-control"
                                                        value="<?= htmlspecialchars($vaja['misicna_skupina'], ENT_QUOTES, 'UTF-8') ?>"
                                                        required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Opis</label>
                                                    <textarea name="opis_vaje"
                                                            class="form-control"
                                                            rows="3"><?= htmlspecialchars($vaja['opis_vaje'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                                </div>

                                                <button type="submit" class="btn btn-primary">
                                                    Shrani spremembe
                                                </button>

                                            </form>
                                        </div>


                                        <p>
                                            <strong>Mišična skupina:</strong>
                                            <?= htmlspecialchars($vaja["misicna_skupina"]) ?>
                                        </p>

                                        <p>
                                            <?= htmlspecialchars($vaja["opis_vaje"] ?? "") ?>
                                        </p>

                                        <button class="btn btn-primary w-100 mt-4"
                                                type="button"
                                                data-bs-toggle="collapse"
                                                data-bs-target="#dodajTrening<?= (int)$vaja['id_vaja'] ?>"
                                                aria-expanded="false"
                                                aria-controls="dodajTrening<?= (int)$vaja['id_vaja'] ?>">

                                            <i class="bi bi-plus-lg me-2" aria-hidden="true"></i>
                                            Dodaj trening

                                        </button>

                                        <div class="collapse mt-3" id="dodajTrening<?= (int)$vaja['id_vaja'] ?>">

                                        <form action="shrani-vajo.php" method="POST">

                                            <input type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                            <input type="hidden"
                                                name="id_vaja"
                                                value="<?= (int)$vaja['id_vaja'] ?>">

                                            <div class="mb-3">
                                                <label for="datumVaja<?= (int)$vaja['id_vaja'] ?>"
                                                    class="form-label">
                                                    Datum treninga
                                                </label>

                                                <input type="date"
                                                    id="datumVaja<?= (int)$vaja['id_vaja'] ?>"
                                                    name="datum"
                                                    class="form-control"
                                                    required>
                                            </div>

                                            <?php if ($vaja["tip_vaje"] === "kardio"): ?>
                                                <!-- Trajanje -->
                                                <div class="mb-3">
                                                    <label for="trajanje<?= (int)$vaja['id_vaja'] ?>" class="form-label">
                                                        Trajanje (min)
                                                    </label>

                                                    <input type="number"
                                                        id="trajanje<?= (int)$vaja['id_vaja'] ?>"
                                                        name="trajanje_min"
                                                        class="form-control"
                                                        min="1"
                                                        required>
                                                </div>

                                                <!-- Hitrost -->
                                                <div class="mb-3">
                                                    <label for="hitrost<?= (int)$vaja['id_vaja'] ?>" class="form-label">
                                                        Hitrost (km/h) – neobvezno
                                                    </label>

                                                    <input type="number"
                                                        id="hitrost<?= (int)$vaja['id_vaja'] ?>"
                                                        name="hitrost_kmh"
                                                        class="form-control"
                                                        min="0"
                                                        max="999.99"
                                                        step="0.01">
                                                </div>

                                                <!-- Naklon -->
                                                <div class="mb-3">
                                                    <label for="naklon<?= (int)$vaja['id_vaja'] ?>" class="form-label">
                                                        Naklon (%) – neobvezno
                                                    </label>

                                                    <input type="number"
                                                        id="naklon<?= (int)$vaja['id_vaja'] ?>"
                                                        name="naklon_pct"
                                                        class="form-control"
                                                        min="0"
                                                        max="100"
                                                        step="0.1">
                                                </div>

                                                <!-- Kalorije -->
                                                <div class="mb-3">
                                                    <label for="kcal<?= (int)$vaja['id_vaja'] ?>" class="form-label">
                                                        Kalorije (kcal) – neobvezno
                                                    </label>

                                                    <input type="number"
                                                        id="kcal<?= (int)$vaja['id_vaja'] ?>"
                                                        name="kcal"
                                                        class="form-control"
                                                        min="0">
                                                </div>

                                            <?php else: ?>

                                                <!-- Teža -->
                                                <div class="mb-3">
                                                    <label for="tezaVaja<?= (int)$vaja['id_vaja'] ?>" class="form-label">
                                                        Teža (kg)
                                                    </label>

                                                    <input type="number"
                                                        id="tezaVaja<?= (int)$vaja['id_vaja'] ?>"
                                                        name="teza"
                                                        class="form-control"
                                                        min="0"
                                                        step="0.5"
                                                        required>
                                                </div>

                                            <?php endif; ?>

                                            <!-- Opis -->
                                            <div class="mb-3">
                                                <label for="opisVaja<?= (int)$vaja['id_vaja'] ?>"
                                                    class="form-label">
                                                    Opis (neobvezno)
                                                </label>

                                                <textarea id="opisVaja<?= (int)$vaja['id_vaja'] ?>"
                                                        name="opis"
                                                        class="form-control"
                                                        rows="3"></textarea>
                                            </div>

                                            <button type="submit" class="btn btn-outline-primary">
                                                Shrani trening
                                            </button>
                                        </form>
                                        </div> <!-- Konec collapse za dodajanje treninga -->

                                                <div class="row g-3 mt-2 mb-4">

                                                    <div class="col-6">
                                                        <div class="card vaja-statistika h-100">
                                                            <div class="card-body">

                                                                <p class="text-body-secondary mb-2">
                                                                    <?= $vaja["tip_vaje"] === "kardio"
                                                                        ? "Zadnje trajanje" : "Zadnja teža" ?>
                                                                </p>

                                                                <h4 class="mb-0">
                                                                    <?= $zadnjaVrednost !== null
                                                                        ? htmlspecialchars($zadnjaVrednost) . " " . $enota
                                                                        : "–" ?>
                                                                </h4>

                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-6">
                                                        <div class="card vaja-statistika h-100">
                                                            <div class="card-body">

                                                                <p class="text-body-secondary mb-2">
                                                                    <i class="bi bi-trophy me-1" aria-hidden="true"></i>

                                                                    <?= $vaja["tip_vaje"] === "kardio"
                                                                        ? "Najdaljše trajanje" : "Osebni rekord" ?>
                                                                </p>

                                                                <h4 class="mb-0">
                                                                    <?= $najboljsaVrednost !== null
                                                                        ? htmlspecialchars($najboljsaVrednost) . " " . $enota
                                                                        : "–" ?>
                                                                </h4>

                                                            </div>
                                                        </div>
                                                    </div>

                                                </div>
                                                    
                                                <h5 class="mt-4">Zgodovina treningov</h5>

                                                <?php if (empty($zgodovina)): ?>

                                                    <p class="text-muted">
                                                        Za to vajo še ni shranjenih treningov.
                                                    </p>

                                                <?php else: ?>
                                                    <div class="table-responsive border rounded-1 zgodovina-okvir">
                                                        <table class="table table-striped align-middle mb-0 zgodovina-tabela">
                                                            <thead>
                                                                <tr>
                                                                    <th>Datum</th>

                                                                    <?php if ($vaja["tip_vaje"] === "kardio"): ?>

                                                                        <th>Trajanje (min)</th>
                                                                        <th>Hitrost (km/h)</th>
                                                                        <th>Naklon (%)</th>
                                                                        <th>Kcal</th>

                                                                    <?php else: ?>

                                                                        <th>Teža (kg)</th>

                                                                    <?php endif; ?>

                                                                    <th>Opis</th>
                                                                    <th>Dejanje</th>
                                                                </tr>
                                                            </thead>

                                                            <tbody>
                                                                <?php foreach ($zgodovina as $zapis): ?>
                                                                    <tr class="<?= $vaja["tip_vaje"] === "kardio" ? "trening-kardio" : "" ?>">
                                                                        <!-- Datum -->
                                                                        <td class="trening-datum">
                                                                            <?= date("d. m. Y", strtotime($zapis["datum"])) ?>
                                                                        </td>

                                                                        <?php if ($vaja["tip_vaje"] === "kardio"): ?>

                                                                            <td class="trening-vrednost">
                                                                                <?= htmlspecialchars($zapis["trajanje_min"] ?? "–") ?> min
                                                                                <small class="trening-oznaka">Trajanje</small>
                                                                            </td>

                                                                            <td class="trening-vrednost">
                                                                                <?= htmlspecialchars($zapis["hitrost_kmh"] ?? "–") ?>

                                                                                <?php if ($zapis["hitrost_kmh"] !== null): ?>
                                                                                    <span class="d-md-none">km/h</span>
                                                                                <?php endif; ?>

                                                                                <small class="trening-oznaka">Hitrost</small>
                                                                            </td>

                                                                            <td class="trening-vrednost">
                                                                                <?= htmlspecialchars($zapis["naklon_pct"] ?? "–") ?>

                                                                                <?php if ($zapis["naklon_pct"] !== null): ?>
                                                                                    <span class="d-md-none">%</span>
                                                                                <?php endif; ?>

                                                                                <small class="trening-oznaka">Naklon</small>
                                                                            </td>

                                                                            <td class="trening-vrednost">
                                                                                <?= htmlspecialchars($zapis["kcal"] ?? "–") ?>

                                                                                <?php if ($zapis["kcal"] !== null): ?>
                                                                                    <span class="d-md-none">kcal</span>
                                                                                <?php endif; ?>

                                                                                <small class="trening-oznaka">Kalorije</small>
                                                                            </td>

                                                                        <?php else: ?>

                                                                            <td class="trening-vrednost trening-teza">
                                                                                <?= htmlspecialchars($zapis["teza_kg"] ?? "–") ?> kg
                                                                            </td>

                                                                        <?php endif; ?>

                                                                        <!-- Opis -->
                                                                        <td class="trening-opis"><?= htmlspecialchars($zapis["opis"] ?? "") ?></td>

                                                                        <!-- Gumbi -->
                                                                        <td class="trening-dejanja">
                                                                            
                                                                        <button type="button"
                                                                                class="btn btn-outline-primary btn-sm"
                                                                                data-bs-toggle="collapse"
                                                                                data-bs-target="#uredi<?= (int)$zapis['id_zapis'] ?>"
                                                                                aria-label="Uredi trening"
                                                                                title="Uredi trening">

                                                                            <i class="bi bi-pencil" aria-hidden="true"></i>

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

                                                                                <?php if ($vaja["tip_vaje"] === "kardio"): ?>

                                                                                <!-- Trajanje -->
                                                                                <label class="form-label"
                                                                                    for="trajanje<?= (int)$zapis['id_zapis'] ?>">
                                                                                    Trajanje (min)
                                                                                </label>

                                                                                <input type="number"
                                                                                    id="trajanje<?= (int)$zapis['id_zapis'] ?>"
                                                                                    name="trajanje_min"
                                                                                    class="form-control mb-2"
                                                                                    min="1"
                                                                                    max="1440"
                                                                                    step="any"
                                                                                    value="<?= htmlspecialchars($zapis['trajanje_min'] ?? '') ?>"
                                                                                    required>

                                                                                    <!-- Hitrost -->
                                                                                    <label class="form-label"
                                                                                        for="hitrostZapis<?= (int)$zapis['id_zapis'] ?>">
                                                                                        Hitrost (km/h) – neobvezno
                                                                                    </label>

                                                                                    <input type="number"
                                                                                        id="hitrostZapis<?= (int)$zapis['id_zapis'] ?>"
                                                                                        name="hitrost_kmh"
                                                                                        class="form-control mb-2"
                                                                                        min="0"
                                                                                        max="999.99"
                                                                                        step="0.01"
                                                                                        value="<?= htmlspecialchars($zapis['hitrost_kmh'] ?? '') ?>">
                                                                                        
                                                                                <!-- Naklon -->
                                                                                <label class="form-label"
                                                                                    for="naklon<?= (int)$zapis['id_zapis'] ?>">
                                                                                    Naklon (%) – neobvezno
                                                                                </label>

                                                                                <input type="number"
                                                                                    id="naklon<?= (int)$zapis['id_zapis'] ?>"
                                                                                    name="naklon_pct"
                                                                                    class="form-control mb-2"
                                                                                    min="0"
                                                                                    max="100"
                                                                                    step="0.01"
                                                                                    value="<?= htmlspecialchars($zapis['naklon_pct'] ?? '') ?>">

                                                                                <!-- Kalorije -->
                                                                                <label class="form-label"
                                                                                    for="kcal<?= (int)$zapis['id_zapis'] ?>">
                                                                                    Kalorije (kcal) – neobvezno
                                                                                </label>

                                                                                <input type="number"
                                                                                    id="kcal<?= (int)$zapis['id_zapis'] ?>"
                                                                                    name="kcal"
                                                                                    class="form-control mb-2"
                                                                                    min="0"
                                                                                    max="99999"
                                                                                    step="1"
                                                                                    value="<?= htmlspecialchars($zapis['kcal'] ?? '') ?>">

                                                                            <?php else: ?>

                                                                                <!-- Teža -->
                                                                                <label class="form-label"
                                                                                    for="teza<?= (int)$zapis['id_zapis'] ?>">
                                                                                    Teža (kg)
                                                                                </label>

                                                                                <input type="number"
                                                                                    id="teza<?= (int)$zapis['id_zapis'] ?>"
                                                                                    name="teza"
                                                                                    class="form-control mb-2"
                                                                                    min="0"
                                                                                    max="9999.99"
                                                                                    step="0.5"
                                                                                    value="<?= htmlspecialchars($zapis['teza_kg'] ?? '') ?>"
                                                                                    required>

                                                                            <?php endif; ?>

                                                                                <label class="form-label">Opis</label>
                                                                                <textarea name="opis"
                                                                                        class="form-control mb-2"
                                                                                        rows="2"><?= htmlspecialchars($zapis['opis'] ?? '') ?></textarea>

                                                                                <button type="submit" class="btn btn-success btn-sm">
                                                                                    Shrani spremembe
                                                                                </button>

                                                                            </form>

                                                                        </div>

                                                                            <form action="izbrisi-zapis.php" method="POST" class="d-inline">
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
                                                                                        class="btn btn-outline-danger btn-sm"
                                                                                        onclick="return confirm('Ali res želiš izbrisati ta trening?');"
                                                                                        aria-label="Izbriši trening"
                                                                                        title="Izbriši trening">

                                                                                    <i class="bi bi-trash" aria-hidden="true"></i>

                                                                                </button>
                                                                            </form>
                                                                        </td>

                                                                    </tr>
                                                                <?php endforeach; ?>
                                                            </tbody>
                                                        </table>
                                                    </div>

                                                <?php endif; ?>

                                                    <?php if (!empty($zgodovina)): ?> <!-- Preverim ali ima vaja vsaj en zabeležen trening -->
                                                        <h5 class="mt-4">Graf napredka</h5>

                                                        <div class="card p-3 mb-4">

                                                            <?php if ($vaja["tip_vaje"] === "kardio"): ?>

                                                                <label for="meritevGraf<?= (int)$vaja['id_vaja'] ?>"
                                                                    class="form-label">
                                                                    Prikaz meritve
                                                                </label>

                                                                <select id="meritevGraf<?= (int)$vaja['id_vaja'] ?>"
                                                                        class="form-select graf-meritev mb-3">

                                                                    <option value="trajanja">Trajanje (min)</option>
                                                                    <option value="hitrosti">Hitrost (km/h)</option>
                                                                    <option value="nakloni">Naklon (%)</option>
                                                                    <option value="kalorije">Kalorije (kcal)</option>

                                                                </select>

                                                            <?php endif; ?> 
                                                            <div class="graf-container">
                                                                <canvas
                                                                    id="grafVaja<?= (int)$vaja['id_vaja'] ?>"
                                                                    data-id-vaja="<?= (int)$vaja['id_vaja'] ?>"
                                                                    role="img"
                                                                    aria-label="Graf napredka pri vaji <?= htmlspecialchars($vaja['ime_vaje'], ENT_QUOTES, 'UTF-8') ?>">
                                                                </canvas>
                                                            </div>
                                                                

                                                                <p class="graf-status small text-body-secondary"
                                                                role="status"
                                                                aria-live="polite">
                                                                </p>

                                                        </div> <!-- Konec kartice z grafom -->
                                                    <?php endif; ?>
                                    </div> <!-- Konec accordion-body -->
                                </div> <!-- Konec accordion-collapse -->
                            </div> <!-- Konec accordion-item -->
                        <?php endforeach; ?>
                    </div> 
                    <button type="button"
                            class="btn btn-primary w-100 mt-3"
                            data-bs-toggle="collapse"
                            data-bs-target="#dodajVajo<?= $idMape ?>">
                        <i class="bi bi-plus-lg me-1"></i>
                        Dodaj vajo
                    </button>

                    <div class="collapse mt-3" id="dodajVajo<?= $idMape ?>">

                        <form action="dodaj-vajo.php" method="POST" class="obrazec-nova-vaja">

                            <input type="hidden" name="csrf_token"
                                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="id_mapa" value="<?= $idMape ?>">

                            <label class="form-label">Ime vaje</label>
                            <input type="text" name="ime_vaje"
                                class="form-control mb-3"
                                maxlength="100" required>

                            <label class="form-label">Tip vaje</label>
                            <select name="tip_vaje" class="form-select mb-3" required>
                                <option value="moc">Trening moči</option>
                                <option value="kardio">Kardio</option>
                            </select>

                            <div class="mb-3 izbira-skupine">
                                <label class="form-label">Mišična skupina</label>
                                <select name="misicna_skupina" class="form-select" required>
                                    <option value="">Izberi mišično skupino</option>
                                    <option value="Prsa">Prsa</option>
                                    <option value="Hrbet">Hrbet</option>
                                    <option value="Noge">Noge</option>
                                    <option value="Ramena">Ramena</option>
                                    <option value="Roke">Roke</option>
                                    <option value="Trebušne mišice">Trebušne mišice</option>
                                </select>
                            </div>

                            <label class="form-label">Opis (neobvezno)</label>
                            <textarea name="opis_vaje" class="form-control mb-3" rows="3"></textarea>

                            <button type="submit" class="btn btn-success">
                                Ustvari vajo
                            </button>

                        </form>

                    </div>
                    <!-- Konec vaj v mapi -->
                </div> <!-- Konec vsebine mape -->
            </div> <!-- Konec collapse mape -->
        </div> <!-- Konec kartice mape -->

    <?php endforeach; ?>

</div> <!-- Konec dinamicneVaje -->
        </div>
    </section>
</main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/iskanje.js"></script>
    <script src="assets/js/grafi.js?v=<?= filemtime(__DIR__ . '/assets/js/grafi.js') ?>"></script>

    <script>
    document.addEventListener("change", function (dogodek) {

        const tip = dogodek.target;

        if (!tip.matches('.obrazec-nova-vaja select[name="tip_vaje"]')) return;

        const obrazec = tip.closest("form");
        const kardio = tip.value === "kardio";

        obrazec.querySelector(".izbira-skupine").hidden = kardio;
        obrazec.elements["misicna_skupina"].disabled = kardio;
    });
    </script>                                

</body>
</html>