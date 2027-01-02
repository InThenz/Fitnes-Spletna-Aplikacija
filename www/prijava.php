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
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Prijava | Fitnes zapisnik</title>

    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="assets/img/logo512.png">
    <meta name="theme-color" content="#303030">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <script src="assets/js/tema.js"></script>

    <link rel="stylesheet"
          href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>

<body class="auth-page">

    <main class="auth-container">

        <!-- Levi del z logotipom in citatom -->
        <div class="auth-visual">

            <img src="assets/img/logo512.png"
                 alt="Fitnes zapisnik"
                 class="auth-logo">

            <div class="auth-visual-text">

                <h2>Spremljaj svoj<br>napredek.</h2>

                <p class="auth-quote">
                    <?= htmlspecialchars($citat) ?>
                </p>

                <?php if ($avtor !== ""): ?>
                    <small class="auth-author">
                        — <?= htmlspecialchars($avtor) ?>
                    </small>
                <?php endif; ?>

            </div>

        </div>

        <!-- Prijavni obrazec -->
        <div class="auth-content">

            <h1 class="auth-title">Dobrodošel nazaj.</h1>

            <nav class="auth-tabs" aria-label="Dostop do računa">
                <a href="prijava.php"
                   class="active"
                   aria-current="page">
                    Prijava
                </a>

                <a href="registracija.php">
                    Registracija
                </a>
            </nav>

            <?php if (isset($_GET["napaka"])): ?>

                <div class="alert alert-danger" role="alert">
                    Napačna e-pošta ali geslo.
                </div>

            <?php endif; ?>

            <?php if (isset($_GET["napaka_2fa"])): ?>

                <div class="alert alert-danger" role="alert">
                    Varnostne kode ni bilo mogoče poslati.
                    Poskusi ponovno čez 3 minute.
                </div>

            <?php endif; ?>

            <form action="preveri-prijavo.php" method="POST">

                <div class="mb-3">

                    <label for="prijava" class="form-label">
                        Uporabniško ime, e-pošta ali geslo.
                    </label>

                    <input type="text"
                        id="prijava"
                        name="prijava"
                        class="form-control"
                        autocomplete="username"
                        required>

                </div>

                <div class="mb-3">

                    <label for="geslo" class="form-label">
                        Geslo
                    </label>

                    <input type="password"
                           id="geslo"
                           name="geslo"
                           class="form-control"
                           autocomplete="current-password"
                           required>

                </div>

                <button type="submit"
                        class="btn auth-submit">
                    Prijavi se
                </button>

            </form>

            <div class="auth-divider">ali</div>

            <a href="google-prijava.php"
               class="btn btn-outline-secondary auth-google">

                <i class="bi bi-google" aria-hidden="true"></i>
                Nadaljuj z Googlom
            </a>

        </div>

    </main>

</body>
</html>