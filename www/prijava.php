<?php
    $datoteka = sys_get_temp_dir() . "/citat-" . gmdate("Y-m-d") . ".json";

    if (!file_exists($datoteka)) {
        $odgovor = @file_get_contents("https://zenquotes.io/api/today");

        $preveri = json_decode($odgovor ?: "[]", true);

        if (isset($preveri[0]["q"], $preveri[0]["a"])) {
            file_put_contents($datoteka, $odgovor);
        }
    }

    $podatki = json_decode(
        file_exists($datoteka) ? file_get_contents($datoteka) : "[]",
        true
    );

    $citat = $podatki[0]["q"] ?? "Vsak korak šteje.";
    $avtor = $podatki[0]["a"] ?? "";
?>

<!DOCTYPE html>
<html lang="sl" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prijava | Fitnes zapisnik</title>

    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="assets/img/logo512.png">
    <meta name="theme-color" content="#303030">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="assets/js/tema.js"></script>
<link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>"></head>
    <body>
        <main class="container mt-5" style="max-width: 500px;">

            <h2 class="mb-4">Prijava</h2>

            <?php if (isset($_GET["napaka"])): ?>
                <div class="alert alert-danger" role="alert">
                    Napačna e-pošta ali geslo.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET["napaka_2fa"])): ?>

                <div class="alert alert-danger" role="alert">
                    Varnostne kode ni bilo mogoče poslati.
                    Poskusi ponovno čez minuto.
                </div>

            <?php endif; ?>

            <form action="preveri-prijavo.php" method="POST">

                <div class="mb-3">
                    <label for="email" class="form-label">E-pošta</label>
                    <input type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        autocomplete="email"
                        required>
                </div>

                <div class="mb-3">
                    <label for="geslo" class="form-label">Geslo</label>
                    <input type="password"
                        id="geslo"
                        name="geslo"
                        class="form-control"
                        autocomplete="current-password"
                        required>
                </div>

                <button type="submit" class="btn btn-primary">
                    Prijavi se
                </button>

            </form>

            <div class="mt-3">
                <a href="google-prijava.php" class="btn btn-outline-secondary">
                    Nadaljuj z Googlom
                </a>
            </div>

            <p class="mt-3">
                Še nimaš računa?
                <a href="registracija.php">Registriraj se</a>
            </p>


            <div class="card mt-4">
                <div class="card-body text-center">
                    <p class="quote-api"><?= htmlspecialchars($citat) ?></p>
                    <small class="quote-api"><?= htmlspecialchars($avtor) ?></small>
                    </div>
                </div>
            </div>
        </main>
    </body>
</html>
