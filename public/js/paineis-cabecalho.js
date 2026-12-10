for (const panel of document.querySelectorAll("[data-topbar-panel]")) {
    if (typeof panel.showPopover !== "function") continue;

    const name = panel.dataset.topbarPanel;
    const triggerSelector = `[data-topbar-open="${name}"]`;
    const trigger = document.querySelector(triggerSelector);
    const body = panel.querySelector("[data-panel-body]");
    const close = panel.querySelector("[data-panel-close]");
    const error = panel.querySelector("[role=alert]");
    const badge = trigger.querySelector(".home-notifications__count");
    let opener = trigger;
    let pending = false;

    document.querySelectorAll(triggerSelector).forEach(link => {
        link.setAttribute("aria-controls", panel.id);
        link.setAttribute("aria-expanded", "false");
        link.setAttribute("aria-haspopup", "dialog");
    });

    function positionPanel() {
        const header = trigger.closest(".home-topbar");
        panel.style.setProperty("--notifications-top", Math.max(8, header.getBoundingClientRect().bottom + 8) + "px");
    }

    function closePanel() {
        panel.hidePopover();
        opener.focus({ preventScroll: true });
    }

    async function load(url, formData) {
        if (pending) return;
        pending = true;
        const endpoint = new URL(url);
        endpoint.searchParams.set("painel", "1");
        body.setAttribute("aria-busy", "true");
        error.hidden = true;
        try {
            const response = await fetch(endpoint, formData ? { method: "POST", body: formData } : {});
            const destination = response.headers.get("X-Notification-Location");
            if (response.status === 204 && destination) {
                location.assign(destination);
                return;
            }

            const fragment = new DOMParser().parseFromString(await response.text(), "text/html");
            const content = fragment.querySelector(`[data-panel-content="${name}"]`);
            if (!content) {
                if (response.redirected && new URL(response.url).pathname.endsWith("/login/login.php")) {
                    location.assign(response.url);
                    return;
                }
                throw new Error("Painel indisponível.");
            }

            const scrollTop = formData ? body.scrollTop : 0;
            const active = document.activeElement;
            const hadFocus = body.contains(active);
            body.replaceChildren(content);
            body.scrollTop = scrollTop;
            if (hadFocus) {
                const focusTarget = active.name === "busca" ? body.querySelector("input[name=busca]") : close;
                (focusTarget ?? close).focus({ preventScroll: true });
            }

            if (badge) {
                const count = Number(content.dataset.notificationsCount);
                badge.hidden = count === 0;
                badge.textContent = count > 9 ? "9+" : count;
                trigger.setAttribute("aria-label", `Notificações, ${count} não lidas`);
            }
        } catch {
            error.textContent = "Não foi possível atualizar este painel. Feche e abra novamente para tentar.";
            error.hidden = false;
            if (!body.querySelector("[data-panel-content]")) body.replaceChildren();
        } finally {
            body.removeAttribute("aria-busy");
            pending = false;
        }
    }

    function openPanel(link, url = link.href) {
        opener = link;
        positionPanel();
        panel.showPopover();
        close.focus({ preventScroll: true });
        load(url);
    }

    document.addEventListener("click", event => {
        if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
        const link = event.target.closest("a");
        if (link?.matches(triggerSelector)) {
            event.preventDefault();
            if (panel.matches(":popover-open")) closePanel();
            else openPanel(link);
        } else if (link?.matches("[data-panel-link]") && body.contains(link)) {
            event.preventDefault();
            load(link.href);
        }
    });

    panel.addEventListener("toggle", event => {
        const expanded = String(event.newState === "open");
        trigger.setAttribute("aria-expanded", expanded);
        opener.setAttribute("aria-expanded", expanded);
    });
    panel.addEventListener("keydown", event => {
        if (event.key === "Escape") {
            event.preventDefault();
            closePanel();
        }
    });
    close.addEventListener("click", closePanel);
    window.addEventListener("resize", () => {
        if (panel.matches(":popover-open")) positionPanel();
    });

    body.addEventListener("submit", event => {
        event.preventDefault();
        const form = event.target;
        const formData = new FormData(form, event.submitter);
        if (form.method === "get") {
            const url = new URL(form.action);
            url.search = new URLSearchParams(formData);
            load(url);
        } else {
            load(form.action, formData);
        }
    });

    if (name === "connections" && location.hash === "#conexoes") {
        const url = new URL(trigger.href);
        url.search = location.search;
        history.replaceState(history.state, "", location.pathname + location.search);
        openPanel(trigger, url);
    }
}
