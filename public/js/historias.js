const storyFilters = document.querySelector(".stories-filters");

if (storyFilters) {
    const buttons = storyFilters.querySelectorAll("[data-story-filter]");
    const cards = document.querySelectorAll("[data-story-category]");
    const status = document.querySelector(".stories-status");

    storyFilters.hidden = false;

    for (const button of buttons) {
        button.addEventListener("click", () => {
            const category = button.dataset.storyFilter;
            let count = 0;

            for (const filter of buttons) {
                filter.setAttribute("aria-pressed", String(filter === button));
            }

            for (const card of cards) {
                const matches = category === "todas" || card.dataset.storyCategory === category;
                card.hidden = !matches;
                count += Number(matches);
            }

            status.textContent = count === 1 ? "1 história encontrada." : count + " histórias encontradas.";
        });
    }
}

if ("IntersectionObserver" in window && !matchMedia("(prefers-reduced-motion: reduce)").matches) {
    const reveal = new IntersectionObserver((entries) => {
        const arriving = entries.filter((entry) => entry.isIntersecting && !entry.target.hidden);
        arriving.forEach(({ target }, index) => {
            target.style.setProperty("--portrait-delay", Math.min(index, 3) * 75 + "ms");
            target.setAttribute("data-reveal", "");
            reveal.unobserve(target);
        });
    }, { threshold: 0.07 });

    document.querySelectorAll(".story-card").forEach((card) => reveal.observe(card));
}


const title = document.querySelector("[data-type-title]");
if (title && !matchMedia("(prefers-reduced-motion: reduce)").matches) {
    const characters = [...title.textContent.trim()];
    title.replaceChildren(...characters.map((character) => {
        const span = document.createElement("span");
        span.textContent = character;
        return span;
    }));
    title.setAttribute("data-typing", "");

    let index = 0;
    const caret = document.createElement("i");
    caret.className = "code-caret";
    const letterSpans = [...title.children];
    function showNextLetter() {
        const letter = letterSpans[index++];
        letter.classList.add("is-typed");
        letter.after(caret);

        if (index < letterSpans.length) {
            window.setTimeout(showNextLetter, letter.textContent === " " ? 92 : 48);
        } else {
            window.setTimeout(() => {
                title.removeAttribute("data-typing");
                caret.remove();
            }, 340);
        }
    }

    title.prepend(caret);
    window.setTimeout(showNextLetter, 240);
}
