for (const card of document.querySelectorAll(".story-card")) {
    const front = card.querySelector(".story-front");
    const back = card.querySelector(".story-back");
    const open = card.querySelector("[data-story-open]");
    const heading = back.querySelector("h3");

    function showFace(flipped) {
        const active = flipped ? back : front;
        const inactive = flipped ? front : back;

        active.inert = false;
        card.toggleAttribute("data-flipped", flipped);
        open.setAttribute("aria-expanded", String(flipped));
        (flipped ? heading : open).focus({ preventScroll: true });
        inactive.inert = true;

        if (flipped && heading.getBoundingClientRect().top < (document.querySelector(".home-topbar")?.getBoundingClientRect().bottom ?? 0)) {
            heading.scrollIntoView({ block: "start", behavior: "instant" });
        }
    }

    heading.setAttribute("aria-description", "Pressione Enter, Espaço ou Escape para voltar ao retrato.");
    back.inert = true;
    card.setAttribute("data-flip-ready", "");
    open.disabled = false;

    open.addEventListener("click", () => showFace(true));
    back.addEventListener("click", (event) => {
        if (event.target.closest("a") || !window.getSelection().isCollapsed) return;
        showFace(false);
    });
    back.addEventListener("keydown", (event) => {
        const activateHeading = event.target === heading && (event.key === "Enter" || event.key === " ");
        if (event.key === "Escape" || activateHeading) {
            event.preventDefault();
            showFace(false);
        }
    });
}
