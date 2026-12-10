const subtitle = document.querySelector("[data-catalog-subtitle]");

if (subtitle && !matchMedia("(prefers-reduced-motion: reduce)").matches) {
    const text = subtitle.textContent.trim();
    const letters = [];
    const words = text.split(" ").flatMap((word, index) => {
        const group = document.createElement("span");
        group.className = "sketch-subtitle-word";
        group.setAttribute("aria-hidden", "true");

        for (const letter of word) {
            const glyph = document.createElement("span");
            glyph.textContent = letter;
            letters.push(glyph);
            group.append(glyph);
        }

        return index === 0 ? [group] : [" ", group];
    });

    const accessibleText = document.createElement("span");
    accessibleText.className = "sketch-subtitle-label";
    accessibleText.textContent = text;
    letters.forEach(letter => { letter.style.visibility = "hidden"; });
    subtitle.replaceChildren(accessibleText, ...words);

    let start;
    let visible = 0;
    function reveal(now) {
        start ??= now;
        const target = Math.min(letters.length, Math.floor((now - start) / 30) + 1);
        while (visible < target) {
            letters[visible++].style.removeProperty("visibility");
        }
        if (visible < letters.length) requestAnimationFrame(reveal);
    }
    requestAnimationFrame(reveal);
}
