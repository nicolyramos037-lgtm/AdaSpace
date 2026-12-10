document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.querySelector("[data-home-search]");
    const searchEmpty = document.querySelector("[data-search-empty]");
    const searchItems = Array.from(
        document.querySelectorAll("[data-search-item]")
    );
    const searchSections = Array.from(
        document.querySelectorAll("[data-search-section]")
    );

    if (searchInput && searchEmpty) {
        searchInput.addEventListener("input", function () {
            const query = searchInput.value.trim().toLocaleLowerCase("pt-BR");
            let visibleItems = 0;

            searchItems.forEach(function (item) {
                const matches = item.textContent
                    .toLocaleLowerCase("pt-BR")
                    .includes(query);

                item.hidden = query !== "" && !matches;

                if (!item.hidden) {
                    visibleItems += 1;
                }
            });

            searchSections.forEach(function (section) {
                const items = section.querySelectorAll("[data-search-item]");
                const hasVisibleItem = Array.from(items).some(function (item) {
                    return !item.hidden;
                });

                section.hidden = query !== "" && !hasVisibleItem;
            });

            searchEmpty.hidden = query === "" || visibleItems > 0;
        });
    }

    const shellSearchInput = document.querySelector("[data-shell-search]");
    const shellSearchEmpty = document.querySelector("[data-shell-search-empty]");

    if (shellSearchInput && shellSearchEmpty) {
        const shellSearchItems = Array.from(
            document.querySelectorAll("[data-shell-search-item]")
        );
        const shellSearchSections = Array.from(
            document.querySelectorAll("[data-shell-search-section]")
        );

        shellSearchInput.addEventListener("input", function () {
            const query = shellSearchInput.value.trim().toLocaleLowerCase("pt-BR");
            let visibleItems = 0;

            shellSearchItems.forEach(function (item) {
                const matches = item.textContent
                    .toLocaleLowerCase("pt-BR")
                    .includes(query);

                item.hidden = query !== "" && !matches;

                if (!item.hidden) {
                    visibleItems += 1;
                }
            });

            shellSearchSections.forEach(function (section) {
                const items = section.querySelectorAll("[data-shell-search-item]");
                const hasVisibleItem = Array.from(items).some(function (item) {
                    return !item.hidden;
                });

                section.hidden = query !== "" && !hasVisibleItem;
            });

            shellSearchEmpty.hidden = query === "" || visibleItems > 0;
        });
    }

    const accountMenu = document.querySelector("[data-account-menu]");

    if (accountMenu) {
        document.addEventListener("click", function (event) {
            if (accountMenu.open && !accountMenu.contains(event.target)) {
                accountMenu.open = false;
            }
        });

        accountMenu.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && accountMenu.open) {
                accountMenu.open = false;
                accountMenu.querySelector("summary").focus();
            }
        });
    }

    const eventTrack = document.querySelector("[data-events-track]");
    const carouselButtons = document.querySelectorAll(
        "[data-carousel-direction]"
    );

    if (eventTrack) {
        carouselButtons.forEach(function (button) {
            button.addEventListener("click", function () {
                const direction = Number(
                    button.getAttribute("data-carousel-direction")
                );
                const reducedMotion = window.matchMedia(
                    "(prefers-reduced-motion: reduce)"
                ).matches;

                eventTrack.scrollBy({
                    left: direction * Math.max(eventTrack.clientWidth * 0.8, 240),
                    behavior: reducedMotion ? "auto" : "smooth"
                });
            });
        });
    }
});
