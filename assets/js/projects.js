document.addEventListener("DOMContentLoaded", () => {

    const filterButtons = document.querySelectorAll(".filter-button");
    const searchInput = document.querySelector("#topbarSearch input");
    const cards = Array.from(document.querySelectorAll(".project-card"));
    const emptyState = document.getElementById("projectsEmpty");

    let activeFilter = "all";


    // filtrovanie a hľadanie projektov

    function updateProjects() {

        const query = (searchInput?.value || "").trim().toLowerCase();

        let visibleCount = 0;

        cards.forEach((card) => {

            const status = card.dataset.status || "";

            const searchableText =
                `${card.dataset.name || ""} ${card.dataset.description || ""}`;

            const matchesFilter =
                activeFilter === "all" || status === activeFilter;

            const matchesSearch =
                searchableText.includes(query);

            const visible = matchesFilter && matchesSearch;

            card.hidden = !visible;

            if (visible) {
                visibleCount++;
            }

        });

        if (emptyState) {
            emptyState.hidden = visibleCount !== 0;
        }

    }


    // tlačidlá filtra

    filterButtons.forEach((button) => {

        button.addEventListener("click", () => {

            activeFilter = button.dataset.filter || "all";

            filterButtons.forEach((item) => {

                const isActive = item === button;

                item.classList.toggle("active", isActive);

                item.setAttribute(
                    "aria-pressed",
                    String(isActive)
                );

            });

            updateProjects();

        });

    });


    // pole vyhľadávania

    searchInput?.addEventListener("input", updateProjects);


    // menu s tromi bodkami na kartách

    document.querySelectorAll(".project-menu-button").forEach((button) => {

        button.addEventListener("click", (event) => {

            event.stopPropagation();

            const menu = button.nextElementSibling;
            const shouldOpen = !menu.classList.contains("open");


            document.querySelectorAll(".project-menu.open").forEach((openMenu) => {

                openMenu.classList.remove("open");

                openMenu.previousElementSibling?.setAttribute(
                    "aria-expanded",
                    "false"
                );

            });


            menu.classList.toggle("open", shouldOpen);

            button.setAttribute(
                "aria-expanded",
                String(shouldOpen)
            );

        });

    });


    // zatvorenie menu kliknutím mimo

    document.addEventListener("click", () => {

        document.querySelectorAll(".project-menu.open").forEach((menu) => {

            menu.classList.remove("open");

            menu.previousElementSibling?.setAttribute(
                "aria-expanded",
                "false"
            );

        });

    });


    // okno na vytvorenie projektu

    const modal = document.getElementById("projectModal");

    const openModalButton =
        document.getElementById("openProjectModal");

    const closeModalButton =
        document.getElementById("closeProjectModal");

    const newProjectForm =
        document.getElementById("newProjectForm");

    const nameInput =
        document.getElementById("newProjectName");


    function openModal() {

        if (!modal) return;

        modal.hidden = false;

        document.body.classList.add("modal-open");

        nameInput?.focus();

    }


    function closeModal() {

        if (!modal) return;

        modal.hidden = true;

        document.body.classList.remove("modal-open");

        openModalButton?.focus();

    }


    openModalButton?.addEventListener("click", openModal);

    closeModalButton?.addEventListener("click", closeModal);


    // zatvorenie okna kliknutím mimo

    modal?.addEventListener("click", (event) => {

        if (event.target === modal) {
            closeModal();
        }

    });


    // zatvorenie okna klávesom Escape

    document.addEventListener("keydown", (event) => {

        if (event.key === "Escape" && modal && !modal.hidden) {
            closeModal();
        }

    });

});