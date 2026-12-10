(() => {
    document.querySelectorAll("[data-comment-toggle]").forEach((button) => {
        const panel = document.getElementById(button.getAttribute("aria-controls"));
        if (!panel) return;

        button.addEventListener("click", () => {
            const opening = panel.hidden;
            panel.hidden = !opening;
            button.setAttribute("aria-expanded", String(opening));
            if (opening) panel.querySelector("textarea")?.focus();
        });
    });

    const tabs = Array.from(document.querySelectorAll('[role="tab"][aria-controls]'));
    const selectTab = (selectedTab, focus = false) => {
        tabs.forEach((tab) => {
            const isSelected = tab === selectedTab;
            tab.setAttribute("aria-selected", String(isSelected));
            tab.tabIndex = isSelected ? 0 : -1;

            const panel = document.getElementById(
                tab.getAttribute("aria-controls")
            );
            if (panel) {
                panel.hidden = !isSelected;
            }
        });

        if (focus) {
            selectedTab.focus();
        }
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener("click", () => selectTab(tab));
        tab.addEventListener("keydown", (event) => {
            let nextIndex = index;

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

    const state = document.querySelector("[data-profile-state]");
    const city = document.querySelector("[data-profile-city]");
    if (state && city) {
        const status = document.querySelector("[data-location-status]");
        let municipalities;
        const cities = async () => {
            const selectedState = state.value;
            city.replaceChildren(new Option("Selecionar cidade", ""));
            city.required = selectedState !== "";
            status.textContent = "";
            if (!selectedState) return;
            try {
                if (!municipalities) {
                    const response = await fetch(state.dataset.locationList);
                    if (!response.ok) throw new Error("Municípios indisponíveis");
                    municipalities = await response.json();
                }
                if (state.value !== selectedState) return;
                city.append(...municipalities[selectedState].cidades.map((name) => new Option(name, name)));
            } catch {
                if (state.value === selectedState) status.textContent = "Não foi possível carregar as cidades. Selecione o estado novamente.";
            }
        };
        city.required = state.value !== "";
        state.addEventListener("change", cities);
    }

    const dialog = document.getElementById("profile-editor");
    const openEditor = document.querySelector("[data-open-profile-editor]");
    const closeButtons = document.querySelectorAll("[data-close-profile-editor]");

    if (dialog && openEditor) {
        const closeDialog = () => {
            if (typeof dialog.close === "function" && dialog.open) {
                dialog.close();
            } else {
                dialog.removeAttribute("open");
            }
        };

        openEditor.addEventListener("click", () => {
            if (typeof dialog.showModal === "function") {
                dialog.showModal();
            } else {
                dialog.setAttribute("open", "");
            }
        });

        closeButtons.forEach((button) => {
            button.addEventListener("click", closeDialog);
        });

        dialog.addEventListener("click", (event) => {
            if (event.target === dialog) {
                closeDialog();
            }
        });

        if (document.body.dataset.profileEditorOpen === "true") {
            if (typeof dialog.showModal === "function") {
                dialog.showModal();
            } else {
                dialog.setAttribute("open", "");
            }
        }
    }

    const skillsInput = document.querySelector("[data-skills-input]");
    const skillList = document.querySelector("[data-skill-chips]");
    const newSkillInput = document.querySelector("[data-new-skill]");
    const addSkillButton = document.querySelector("[data-add-skill]");

    if (skillsInput && skillList) {
        const getSkills = () => {
            const seen = new Set();
            return skillsInput.value
                .split(/[\r\n,;]+/)
                .map((skill) => skill.trim())
                .filter((skill) => {
                    if (!skill) {
                        return false;
                    }

                    const key = skill.toLocaleLowerCase();
                    if (seen.has(key)) {
                        return false;
                    }
                    seen.add(key);
                    return true;
                });
        };

        const updateSkills = (skills) => {
            skillsInput.value = skills.join("\n");
            skillList.replaceChildren();

            skills.forEach((skill) => {
                const item = document.createElement("li");
                const label = document.createElement("span");
                const remove = document.createElement("button");

                label.textContent = skill;
                remove.type = "button";
                remove.textContent = "×";
                remove.setAttribute(
                    "aria-label",
                    `Remover habilidade ${skill}`
                );
                remove.addEventListener("click", () => {
                    updateSkills(
                        getSkills().filter((current) => current !== skill)
                    );
                });

                item.append(label, remove);
                skillList.append(item);
            });
        };

        skillsInput.addEventListener("input", () => updateSkills(getSkills()));

        if (addSkillButton && newSkillInput) {
            const addSkill = () => {
                const skill = newSkillInput.value.trim();
                if (!skill) {
                    newSkillInput.focus();
                    return;
                }

                const current = getSkills();
                if (
                    current.length >= 30 ||
                    skill.length > 80 ||
                    current.some(
                        (item) =>
                            item.toLocaleLowerCase() ===
                            skill.toLocaleLowerCase()
                    )
                ) {
                    newSkillInput.setCustomValidity(
                        "A habilidade já existe ou o limite foi atingido."
                    );
                    newSkillInput.reportValidity();
                    return;
                }

                newSkillInput.setCustomValidity("");
                updateSkills([...current, skill]);
                newSkillInput.value = "";
                newSkillInput.focus();
            };

            addSkillButton.addEventListener("click", addSkill);
            newSkillInput.addEventListener("input", () => {
                newSkillInput.setCustomValidity("");
            });
            newSkillInput.addEventListener("keydown", (event) => {
                if (event.key === "Enter") {
                    event.preventDefault();
                    addSkill();
                }
            });
        }

        updateSkills(getSkills());
    }

    const previewImage = (inputSelector, imageSelector, sizeLimit) => {
        const input = document.querySelector(inputSelector);
        const image = document.querySelector(imageSelector);

        if (!input || !image) {
            return;
        }

        let currentUrl = "";
        input.addEventListener("change", () => {
            const file = input.files && input.files[0];
            if (!file) {
                input.setCustomValidity("");
                return;
            }

            const allowedTypes = ["image/jpeg", "image/png", "image/webp"];
            if (!allowedTypes.includes(file.type) || file.size > sizeLimit) {
                input.setCustomValidity(
                    `Escolha uma imagem JPEG, PNG ou WebP de até ${
                        sizeLimit / 1024 / 1024
                    } MB.`
                );
                input.reportValidity();
                input.value = "";
                return;
            }

            input.setCustomValidity("");
            if (currentUrl) {
                URL.revokeObjectURL(currentUrl);
            }
            currentUrl = URL.createObjectURL(file);
            image.src = currentUrl;
            image.hidden = false;
            const fallback = image.parentElement.querySelector("span");
            if (fallback) {
                fallback.hidden = true;
            }
        });
    };

    previewImage("[data-photo-input]", "[data-photo-preview]", 2 * 1024 * 1024);
    previewImage("[data-cover-input]", "[data-cover-preview]", 5 * 1024 * 1024);

    const profileForm = document.querySelector(".profile-edit-form");
    if (profileForm) {
        profileForm.addEventListener("submit", (event) => {
            const urlFields = profileForm.querySelectorAll(
                'input[type="url"]'
            );
            for (const field of urlFields) {
                if (
                    field.value.trim() !== "" &&
                    !/^https?:\/\//i.test(field.value.trim())
                ) {
                    field.setCustomValidity(
                        "Use um endereço iniciado por http:// ou https://."
                    );
                    field.reportValidity();
                    event.preventDefault();
                    return;
                }
                field.setCustomValidity("");
            }

            const submitButton = profileForm.querySelector(
                "[data-profile-submit]"
            );
            if (submitButton) {
                profileForm.setAttribute("aria-busy", "true");
                const savingStatus = profileForm.querySelector(
                    "[data-profile-saving]"
                );
                if (savingStatus) {
                    savingStatus.hidden = false;
                }
                submitButton.disabled = true;
                submitButton.textContent = "Salvando...";
            }
        });
    }
})();
