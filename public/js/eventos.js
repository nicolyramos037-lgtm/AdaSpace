(() => {
    const filterForm = document.querySelector("[data-event-filters]");
    const eventRows = Array.from(document.querySelectorAll("[data-event-item]"));
    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    const transitions = new WeakMap();
    const noResults = document.querySelector("[data-no-results]");
    const intro = document.querySelector("[data-event-intro]");
    const finishIntro = () => intro?.removeAttribute("data-event-intro");
    eventRows.at(-1)?.addEventListener("animationend", event => {
        if (event.target === event.currentTarget && event.animationName === "event-card-hop") finishIntro();
    });

    if (filterForm) {
        const searchField = filterForm.querySelector("[data-event-search]");
        const categoryButtons = Array.from(document.querySelectorAll("[data-event-category]"));
        let category = "";
        const modalityField = filterForm.querySelector("[data-event-modality]");
        const periodField = filterForm.querySelector("[data-event-period]");

        const matchesFilters = (eventItem, filters) => {
            const eventDate = eventItem.dataset.date
                ? new Date(`${eventItem.dataset.date}T00:00:00`)
                : null;
            const eventEnd = eventItem.dataset.endDate
                ? new Date(`${eventItem.dataset.endDate}T00:00:00`) : eventDate;
            const matchesSearch = !filters.search
                || eventItem.dataset.search.toLocaleLowerCase("pt-BR").includes(filters.search);
            const matchesCategory = !filters.category
                || eventItem.dataset.category === filters.category;
            const matchesModality = !filters.modality
                || eventItem.dataset.modality === filters.modality;
            let matchesPeriod = true;

            if (filters.period === "30") {
                matchesPeriod = eventDate !== null
                    && !Number.isNaN(eventDate.getTime())
                    && eventEnd >= filters.today
                    && eventDate <= filters.nextThirtyDays;
            } else if (filters.period === "month") {
                matchesPeriod = eventDate !== null
                    && !Number.isNaN(eventDate.getTime())
                    && eventEnd >= filters.monthStart
                    && eventDate < filters.monthEnd;
            }

            return matchesSearch && matchesCategory && matchesModality && matchesPeriod;
        };

        const applyFilters = (animate = false) => {
            finishIntro();
            const now = new Date();
            const nextThirtyDays = new Date(now);
            nextThirtyDays.setDate(nextThirtyDays.getDate() + 30);
            const filters = {
                search: searchField.value.trim().toLocaleLowerCase("pt-BR"),
                category,
                modality: modalityField.value,
                period: periodField.value,
                today: new Date(now.getFullYear(), now.getMonth(), now.getDate()),
                monthStart: new Date(now.getFullYear(), now.getMonth(), 1),
                monthEnd: new Date(now.getFullYear(), now.getMonth() + 1, 1),
                nextThirtyDays,
            };
            let visibleCount = 0;

            eventRows.forEach((row) => {
                const visible = matchesFilters(row, filters);
                transitions.get(row)?.cancel();
                row.hidden = !visible;
                if (visible && animate && !reducedMotion.matches) {
                    transitions.set(row, row.animate(
                        [{ opacity: .35, translate: "0 12px" }, { opacity: 1, translate: "0 0" }],
                        { duration: 310, delay: Math.min(visibleCount, 7) * 28, easing: "ease-out", fill: "backwards" }
                    ));
                }
                if (visible) {
                    visibleCount += 1;
                }
            });

            if (noResults) noResults.hidden = visibleCount > 0;
        };

        filterForm.addEventListener("input", () => applyFilters());
        filterForm.addEventListener("change", () => applyFilters());
        filterForm.addEventListener("submit", (event) => event.preventDefault());
        categoryButtons.forEach((button) => {
            button.addEventListener("click", () => {
                category = button.dataset.eventCategory;
                categoryButtons.forEach((item) => item.setAttribute("aria-pressed", String(item === button)));
                applyFilters(true);
                const tabs = button.parentElement;
                const behavior = reducedMotion.matches ? "instant" : "smooth";
                const tabBox = tabs.getBoundingClientRect();
                const buttonBox = button.getBoundingClientRect();
                if (tabs.scrollWidth > tabs.clientWidth) {
                    tabs.scrollTo({
                        left: tabs.scrollLeft + buttonBox.left - tabBox.left - (tabBox.width - buttonBox.width) / 2,
                        behavior
                    });
                }
                (noResults.hidden ? document.getElementById("eventos-resultados") : noResults)
                    .scrollIntoView({ behavior, block: "start" });
            });
        });
    }

    document.querySelectorAll("[data-event-photo]").forEach((photo) => {
        const display = () => {
            if (photo.naturalWidth > 0) photo.classList.add("has-loaded");
        };
        photo.addEventListener("load", display);
        if (photo.complete) display();
    });

    document.querySelectorAll("[data-curated-save]").forEach((button) => {
        const key = "adaspace-curadoria-evento-" + button.dataset.curatedSave;
        try {
            button.setAttribute("aria-pressed", String(localStorage.getItem(key) === "1"));
        } catch {}
        button.addEventListener("click", () => {
            const pressed = button.getAttribute("aria-pressed") !== "true";
            button.setAttribute("aria-pressed", String(pressed));
            try {
                if (pressed) localStorage.setItem(key, "1");
                else localStorage.removeItem(key);
            } catch {}
        });
    });

    const dialog = document.querySelector("[data-event-dialog]");
    if (!dialog) {
        return;
    }

    const dialogFields = {
        situation: dialog.querySelector("[data-dialog-situation]"),
        photoNote: dialog.querySelector("[data-dialog-photo-note]"),
        photoSource: dialog.querySelector("[data-dialog-photo-source]"),
        category: dialog.querySelector("[data-dialog-category]"),
        title: dialog.querySelector("[data-dialog-title]"),
        description: dialog.querySelector("[data-dialog-description]"),
        date: dialog.querySelector("[data-dialog-date]"),
        time: dialog.querySelector("[data-dialog-time]"),
        modality: dialog.querySelector("[data-dialog-modality]"),
        location: dialog.querySelector("[data-dialog-location]"),
        organizer: dialog.querySelector("[data-dialog-organizer]"),
        freeStatus: dialog.querySelector("[data-dialog-free-status]"),
        eventId: dialog.querySelector("[data-dialog-event-id]"),
        link: dialog.querySelector("[data-dialog-link]"),
    };

    document.querySelectorAll("[data-event-details]").forEach((button) => {
        button.addEventListener("click", () => {
            dialogFields.category.textContent = button.dataset.category || "Evento da comunidade";
            dialogFields.title.textContent = button.dataset.title || "Evento";
            dialogFields.description.textContent = button.dataset.description || "Mais informações serão divulgadas em breve.";
            dialogFields.date.textContent = button.dataset.date || "A confirmar";
            dialogFields.time.textContent = button.dataset.time || "A confirmar";
            dialogFields.modality.textContent = button.dataset.modality || "A confirmar";
            dialogFields.location.textContent = button.dataset.location || "A confirmar";
            dialogFields.organizer.textContent = button.dataset.organizer || "AdaSpace";
            dialogFields.freeStatus.textContent = button.dataset.freeStatus || "A confirmar";
            dialogFields.situation.textContent = button.dataset.situation;
            dialogFields.situation.closest("[data-dialog-situation-row]").hidden = !button.dataset.situation;
            const cover = button.closest("article").querySelector("[data-event-photo].has-loaded");
            dialogFields.photoSource.hidden = !cover || !button.dataset.photoSource;
            dialogFields.photoNote.hidden = !!cover || !button.dataset.situation;
            dialogFields.photoNote.textContent = "Capa ilustrativa.";
            dialogFields.photoSource.textContent = "Foto: " + button.dataset.photoCredit;
            if (cover && button.dataset.photoSource) dialogFields.photoSource.href = button.dataset.photoSource;
            else dialogFields.photoSource.removeAttribute("href");
            dialogFields.eventId.value = button.dataset.eventId || "";
            dialogFields.eventId.form.hidden = Number(button.dataset.eventId) <= 0;

            if (button.dataset.link) {
                dialogFields.link.href = button.dataset.link;
                dialogFields.link.textContent = button.dataset.curated === "true"
                    ? "Consultar fonte oficial ↗" : "Abrir link do evento ↗";
                dialogFields.link.hidden = false;
            } else {
                dialogFields.link.removeAttribute("href");
                dialogFields.link.hidden = true;
            }

            if (typeof dialog.showModal === "function") {
                dialog.showModal();
            } else {
                dialog.setAttribute("open", "");
            }
        });
    });

    dialog.addEventListener("keydown", (event) => {
        if (event.key !== "Escape" || !dialog.open) {
            return;
        }

        event.preventDefault();
        if (typeof dialog.close === "function") {
            dialog.close();
        } else {
            dialog.removeAttribute("open");
        }
    });

    dialog.addEventListener("click", (event) => {
        if (event.target === dialog) {
            if (typeof dialog.close === "function") {
                dialog.close();
            } else {
                dialog.removeAttribute("open");
            }
        }
    });
})();
