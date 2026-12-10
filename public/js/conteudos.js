(() => {
    "use strict";

    const searchInput = document.getElementById("conteudos-search");
    const categoryFilter = document.getElementById("conteudos-category");
    const tabs = Array.from(document.querySelectorAll(".conteudos-tab"));
    const cards = Array.from(document.querySelectorAll(".conteudos-card"));
    const grid = document.getElementById("conteudos-grid");
    const emptyState = document.getElementById("conteudos-empty");
    const resultCount = document.getElementById("conteudos-result-count");
    const clearButton = document.getElementById("conteudos-clear-filters");

    if (!searchInput || !categoryFilter || !grid || !emptyState || !resultCount) {
        return;
    }

    let activeType = "all";

    const normalize = (value) => value
        .toLocaleLowerCase("pt-BR")
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .trim();

    const applyFilters = () => {
        const query = normalize(searchInput.value);
        const category = normalize(categoryFilter.value);
        let visibleCount = 0;

        cards.forEach((card) => {
            const cardCategories = Array.from(
                card.querySelectorAll(".conteudos-card__category")
            ).map((item) => normalize(item.textContent || ""));
            const matchesType = activeType === "all" || card.dataset.type === activeType;
            const matchesCategory = category === "all"
                || cardCategories.includes(category);
            const matchesSearch = !query
                || normalize(card.textContent || "").includes(query);
            const visible = matchesType && matchesCategory && matchesSearch;

            card.hidden = !visible;
            if (visible) {
                visibleCount += 1;
            }
        });

        resultCount.textContent = `${visibleCount} ${visibleCount === 1 ? "conteúdo" : "conteúdos"}`;
        emptyState.hidden = visibleCount > 0;
        grid.hidden = visibleCount === 0;
    };

    const selectTab = (selectedTab, moveFocus) => {
        activeType = selectedTab.dataset.type || "all";

        tabs.forEach((tab) => {
            const selected = tab === selectedTab;
            tab.classList.toggle("is-active", selected);
            tab.setAttribute("aria-selected", String(selected));
            tab.tabIndex = selected ? 0 : -1;
        });

        grid.setAttribute("aria-labelledby", selectedTab.id);
        if (moveFocus) {
            selectedTab.focus();
        }
        applyFilters();
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener("click", () => selectTab(tab, false));
        tab.addEventListener("keydown", (event) => {
            let nextIndex;

            if (event.key === "ArrowRight") {
                nextIndex = (index + 1) % tabs.length;
            } else if (event.key === "ArrowLeft") {
                nextIndex = (index - 1 + tabs.length) % tabs.length;
            } else if (event.key === "Home") {
                nextIndex = 0;
            } else if (event.key === "End") {
                nextIndex = tabs.length - 1;
            } else {
                return;
            }

            event.preventDefault();
            selectTab(tabs[nextIndex], true);
        });
    });

    searchInput.addEventListener("input", applyFilters);
    categoryFilter.addEventListener("change", applyFilters);

    if (clearButton) {
        clearButton.addEventListener("click", () => {
            searchInput.value = "";
            categoryFilter.value = "all";
            const allTab = tabs.find((tab) => tab.dataset.type === "all");

            if (allTab) {
                selectTab(allTab, false);
            } else {
                activeType = "all";
                applyFilters();
            }

            searchInput.focus();
        });
    }

    const initialTab = tabs.find((tab) => tab.dataset.type === "all");
    if (initialTab) {
        grid.setAttribute("aria-labelledby", initialTab.id);
    }
    applyFilters();
})();
