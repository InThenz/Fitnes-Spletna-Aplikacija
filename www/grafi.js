document.addEventListener("DOMContentLoaded", function () {

    const seznam = document.getElementById("dinamicneVaje");

    if (!seznam) return;

    async function naloziGraf(collapse) {

        const canvas = collapse.querySelector('canvas[id^="grafVaja"]');
        const status = collapse.querySelector(".graf-status");

        if (!canvas) return;

        // Preprečimo ponovno nalaganje istega grafa
        if (Chart.getChart(canvas)) return;

        if (canvas.dataset.loading === "true") return;

        canvas.dataset.loading = "true";

        const idVaja = canvas.dataset.idVaja;

        if (status) {
            status.textContent = "Nalaganje grafa...";
        }

        try {

            // Pridobimo podatke šele ob odprtju vaje
            const odgovor = await fetch(
                "graf-podatki.php?id_vaja=" + encodeURIComponent(idVaja),
                { cache: "no-store" }
            );

            if (!odgovor.ok) {
                throw new Error("Napaka pri nalaganju podatkov.");
            }

            const podatki = await odgovor.json();

            // Če je uporabnik vmes zaprl vajo,
            // graf ustvarimo ob naslednjem odprtju
            if (!collapse.classList.contains("show")) return;

            if (podatki.datumi.length === 0) {
                if (status) {
                    status.textContent = "Za to vajo še ni podatkov.";
                }
                return;
            }

            // Preverimo trenutno temo
            const temnaTema =
                document.documentElement.getAttribute("data-bs-theme") === "dark";

            const barvaBesedila = temnaTema ? "#dee2e6" : "#495057";
            const barvaMreze = temnaTema
                ? "rgba(255,255,255,0.15)"
                : "rgba(0,0,0,0.1)";

            // Ustvarimo Chart.js graf
            new Chart(canvas, {
                type: "line",

                data: {
                    labels: podatki.datumi,
                    datasets: [{
                        label: "Teža (kg)",
                        data: podatki.teze,
                        borderColor: "#0d6efd",
                        backgroundColor: "rgba(13,110,253,0.1)",
                        borderWidth: 2,
                        tension: 0.3,
                        pointRadius: 5,
                        fill: true
                    }]
                },

                options: {
                    responsive: true,

                    scales: {
                        x: {
                            ticks: { color: barvaBesedila },
                            grid: { color: barvaMreze }
                        },

                        y: {
                            beginAtZero: false,
                            ticks: { color: barvaBesedila },
                            grid: { color: barvaMreze }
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

    // Ko uporabnik odpre posamezno vajo
    seznam.addEventListener("shown.bs.collapse", (dogodek) => {

        const collapse = dogodek.target;

        if (!collapse.classList.contains("accordion-collapse")) {
            return;
        }

        naloziGraf(collapse);
    });

    // Če je vaja že odprta ob nalaganju strani
    seznam.querySelectorAll(".accordion-collapse.show").forEach(
        collapse => naloziGraf(collapse)
    );

});
