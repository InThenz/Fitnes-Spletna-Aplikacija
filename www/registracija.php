<?php
session_start(); //da si zapomne, če se je uporabnik že prijavil prej enkrat, da se ne rabi še enkrat.

if (empty($_SESSION["csrf_token"])) { //ustvarjanje varnostnega žetona oziroma preverjanje, ali ta že obstaja.
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));  //32 Bytov dolg varnostni ključ, ki se shrani v token
}
?>

<!DOCTYPE html>
<html lang="sl" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Registracija | Fitnes zapisnik</title>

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

        <!-- Levi del z logotipom - za lepši izgled -->
        <div class="auth-visual">
            <img src="assets/img/logo512.png"
                 alt="Fitnes zapisnik"
                 class="auth-logo">
            <div class="auth-visual-text">
                <h2>Začni svojo<br>pot.</h2>
                <p class="auth-quote">
                    Beleži treninge, spremljaj napredek
                    in dosegaj svoje cilje.
                </p>
            </div>
        </div>

        <!-- Desna stran kjer vpišeš podatke -->
        <div class="auth-content">
            <h1 class="auth-title">Ustvari račun.</h1>
            <nav class="auth-tabs" aria-label="Dostop do računa">
                <a href="prijava.php">
                    Prijava
                </a>
                <a href="registracija.php"
                   class="active"
                   aria-current="page">
                    Registracija
                </a>
            </nav>
            <?php if (isset($_GET["uspeh"])): ?> <!-- // Preko get metode dobim spooročilo če je prijava uspela -->
                <div class="alert alert-success" role="status">
                    Registracija je bila uspešna!
                    <div class="mt-3">
                        <a href="prijava.php"
                           class="btn btn-success">
                            Nadaljuj na prijavo
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (($_GET["napaka"] ?? "") === "obstaja"): ?> <!-- //Če parameter obstaja in ni null, potem se izpiše sporočilo, čene uporabi prazen niz. -->
                <div class="alert alert-danger" role="alert">
                    Uporabniško ime ali e-pošta je že zasedena.
                </div>
            <?php endif; ?>

            <form action="shrani-registracijo.php" method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <div class="mb-3">

                    <label for="uporabnisko_ime" class="form-label">
                        Uporabniško ime
                    </label>

                    <input type="text"
                           id="uporabnisko_ime"
                           name="uporabnisko_ime"
                           class="form-control"
                           maxlength="50"
                           autocomplete="username"
                           required>

                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">
                        E-pošta
                    </label>
                    <input type="email"
                           id="email"
                           name="email"
                           class="form-control"
                           autocomplete="email"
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
                           minlength="8"
                           autocomplete="new-password"
                           required>

                    <small class="text-body-secondary">
                        Najmanj 8 znakov.
                    </small>
                </div>

                <div class="mb-3">
                    <label for="ponovi_geslo" class="form-label">
                        Ponovi geslo
                    </label>
                    <input type="password"
                           id="ponovi_geslo"
                           name="ponovi_geslo"
                           class="form-control"
                           minlength="8"
                           autocomplete="new-password"
                           required>
                </div>
                <button type="submit"
                        class="btn auth-submit">
                    Registriraj se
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
    <script src="assets/js/geslo.js"></script>
</body>
</html>