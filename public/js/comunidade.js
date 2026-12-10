(() => {
    const layout = document.querySelector(".community-page .question-feed-layout");
    if (!layout) return;

    const widescreen = matchMedia("(min-width: 57.5rem) and (min-height: 36rem)");
    const rails = [...layout.querySelectorAll(":scope > .question-feed-sidebar")];
    const updateScrollMode = () => {
        const layoutTop = layout.getBoundingClientRect().top + window.scrollY;
        const room = document.documentElement.clientHeight - layoutTop - 14;
        const railDoesNotFit = rails.some((rail) => {
            const last = rail.lastElementChild;
            if (!last) return false;
            const contentHeight = last.getBoundingClientRect().bottom - rail.getBoundingClientRect().top;
            return contentHeight + parseFloat(getComputedStyle(rail).paddingBottom) > room;
        });
        document.body.classList.toggle("community-page-flow", widescreen.matches && railDoesNotFit);
    };

    const observer = new ResizeObserver(updateScrollMode);
    rails.forEach((rail) => observer.observe(rail));
    window.addEventListener("resize", updateScrollMode);
    widescreen.addEventListener("change", updateScrollMode);
    updateScrollMode();
})();
