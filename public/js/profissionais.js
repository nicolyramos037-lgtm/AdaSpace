const tabs = [...document.querySelectorAll("[data-directory-tab]")];
const areaButtons = [...document.querySelectorAll("[data-directory-area]")];
const cards = [...document.querySelectorAll("[data-directory-group]")];
const search = document.getElementById("diretorio-nome");
const area = document.getElementById("diretorio-area");
const empty = document.querySelector("[data-directory-empty]");

function normalize(value) {
    return value.trim().toLocaleLowerCase("pt-BR").normalize("NFD").replace(/\p{Diacritic}/gu, "");
}

function update() {
    const tab = tabs.find(item => item.hash === window.location.hash) ?? tabs[0];
    const query = normalize(search.value);
    let results = 0;
    tabs.forEach(item => {
        if (item === tab) item.setAttribute("aria-current", "true");
        else item.removeAttribute("aria-current");
    });
    areaButtons.forEach(button => {
        button.setAttribute("aria-pressed", String(button.dataset.directoryArea === area.value));
    });
    cards.forEach(card => {
        const groupMatches = tab === tabs[0] || card.dataset.directoryGroup === tab.id;
        const areaMatches = !area.value || card.dataset.directoryAreas.split("||").includes(area.value);
        card.hidden = !groupMatches || !areaMatches || !normalize(card.dataset.directorySearch).includes(query);
        if (!card.hidden) results++;
    });

    empty.hidden = results > 0;
    empty.querySelector("p").textContent = query || area.value
        ? "Nenhum perfil encontrado com estes filtros."
        : tab.id === "profissionais-recomendadas"
            ? "Ainda não encontramos profissionais nas suas áreas de interesse."
            : "Nenhum perfil disponível nesta seção.";
}

search.form.addEventListener("submit", event => event.preventDefault());
search.addEventListener("input", update);
area.addEventListener("change", update);
window.addEventListener("hashchange", update);

areaButtons.forEach(button => {
    button.addEventListener("click", () => {
        area.value = button.dataset.directoryArea;
        update();
    });
});

document.querySelector("[data-directory-clear]").addEventListener("click", () => {
    search.value = "";
    area.value = "";
    update();
});

document.querySelectorAll(".diretorio-retrato").forEach(photo => {
    const showInitial = () => { photo.hidden = true; };
    photo.addEventListener("error", showInitial);
    if (photo.complete && !photo.naturalWidth) showInitial();
});

const phrase = document.querySelector(".diretorio-balao p");
const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
if (!reducedMotion.matches) {
    const lines = [...phrase.childNodes]
        .filter(node => node.nodeType === Node.TEXT_NODE)
        .map(node => ({ node, text: node.textContent }));
    phrase.dataset.typing = "";
    const letterDelay = 44;
    window.setTimeout(() => {
        delete phrase.dataset.typing;
        let offset = 0;
        lines.forEach(({ node, text }) => {
            node.textContent = "";
            [...text].forEach(letter => {
                window.setTimeout(() => { node.textContent += letter; }, offset);
                offset += letterDelay;
            });
        });
    }, 745);
}

update();
