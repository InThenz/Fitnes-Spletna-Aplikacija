document.addEventListener("DOMContentLoaded", function () {

    const seznam = document.getElementById("dinamicneVaje");

    if (!seznam) return;

    async function naloziGraf(collapse) {

        const canvas = collapse.querySelector('canvas[id^="grafVaja"]');
        const status = collapse.querySelector(".graf-status");
        const meritev = collapse.querySelector(".graf-meritev");

        if (!canvas) return;

        if (Chart.getChart(canvas)) return;

        if (canvas.dataset.loading === "true") return;

        canvas.dataset.loading = "true";

        const idVaja = canvas.dataset.idVaja;

        if (status) {
            status.textContent = "Nalaganje grafa...";
        }

        try {

            // Lazy loading podatkov
            const odgovor = await fetch(
                "graf-podatki.php?id_vaja=" + encodeURIComponent(idVaja),
                { cache: "no-store" }
            );

            if (!odgovor.ok) {
                throw new Error("Napaka HTTP: " + odgovor.status);
            }

            const podatki = await odgovor.json();

            if (!collapse.classList.contains("show")) return;

            if (podatki.datumi.length === 0) {
                if (status) {
                    status.textContent = "Za to vajo še ni podatkov.";
                }
                return;
            }

            // Oznake posameznih meritev
            const oznake = {
                teze: "Teža (kg)",
                trajanja: "Trajanje (min)",
                hitrosti: "Hitrost (km/h)",
                nakloni: "Naklon (%)",
                kalorije: "Kalorije (kcal)"
            };

            const kljuc = meritev ? meritev.value : "teze";

            // Pretvorimo podatke v številke, NULL pa ohranimo
            function vrednosti(izbira) {

                if (!Array.isArray(podatki[izbira])) {
                    throw new Error("Manjkajo podatki: " + izbira);
                }

                return podatki[izbira].map(vrednost =>
                    vrednost === null ? null : Number(vrednost)
                );
            }

            // Prilagoditev trenutni temi
            const temnaTema =
                document.documentElement.getAttribute("data-bs-theme") === "dark";

            const barvaBesedila = temnaTema ? "#dee2e6" : "#495057";
            const barvaMreze = temnaTema
                ? "rgba(255,255,255,0.15)"
                : "rgba(0,0,0,0.1)";

            // Ustvarimo graf
            const graf = new Chart(canvas, {

                type: "line",

                data: {
                    labels: podatki.datumi,
                    datasets: [{
                        label: oznake[kljuc],
                        data: vrednosti(kljuc),
                        borderColor: temnaTema ? "#e88796" : "#0d6efd",
                        backgroundColor: temnaTema
                            ? "rgba(232,135,150,0.1)"
                            : "rgba(13,110,253,0.1)",
                        borderWidth: 2,
                        tension: 0.3,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        fill: true
                    }]
                },

                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    scales: {
                    x: {
                        ticks: {
                            color: barvaBesedila,
                            maxTicksLimit: 5,
                            maxRotation: 0,
                            autoSkip: true
                        },
                        grid: {
                            display: false,
                            color: barvaMreze
                        }
                    },

                    y: {
                        beginAtZero: false,
                        ticks: {
                            color: barvaBesedila,
                            maxTicksLimit: 6
                        },
                        grid: {
                            color: barvaMreze
                        }
                    }
                },

                    plugins: {
                        legend: {
                            labels: {
                                color: barvaBesedila
                            }
                        }
                    }
                }
            });

            // Spreminjanje meritve pri kardio vajah
            if (meritev) {

                meritev.addEventListener("change", function () {

                    const izbira = meritev.value;

                    graf.data.datasets[0].label = oznake[izbira];
                    graf.data.datasets[0].data = vrednosti(izbira);

                    graf.update();

                    if (status) {
                        status.textContent = podatki[izbira].every(v => v === null)
                            ? "Za to meritev še ni podatkov."
                            : "";
                    }
                });
            }

            if (status) {
                status.textContent = "";
            }

        } catch (napaka) {

            console.error(napaka);

            if (status) {
                status.textContent = "Grafa ni bilo mogoče naložiti.";
            }

        } finally {
            canvas.dataset.loading = "false";
        }
    }

    // Nalaganje grafa ob odprtju vaje
    seznam.addEventListener("shown.bs.collapse", function (dogodek) {

        const collapse = dogodek.target;

        if (!collapse.id.startsWith("vaja")) {            
            return;
        }

        naloziGraf(collapse);
    });

    // Če je vaja že odprta ob nalaganju strani
    seznam.querySelectorAll('.accordion-collapse.show[id^="vaja"]').forEach(
        collapse => naloziGraf(collapse)
    );

});