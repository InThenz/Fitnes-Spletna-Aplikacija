document.querySelectorAll('input[type="password"]').forEach(polje => {

    const okvir = document.createElement("div");
    okvir.className = "position-relative";

    polje.before(okvir);
    okvir.append(polje);

    polje.classList.add("pe-5");

    const gumb = document.createElement("button");
    gumb.type = "button";
    gumb.className = "btn position-absolute top-50 end-0 translate-middle-y";
    gumb.innerHTML = '<i class="bi bi-eye"></i>';
    gumb.setAttribute("aria-label", "Pokaži geslo");

    gumb.onclick = () => {
        const skrito = polje.type === "password";

        polje.type = skrito ? "text" : "password";
        gumb.innerHTML = skrito
            ? '<i class="bi bi-eye-slash"></i>'
            : '<i class="bi bi-eye"></i>';

        gumb.setAttribute("aria-label", skrito ? "Skrij geslo" : "Pokaži geslo");
    };

    okvir.append(gumb);
});