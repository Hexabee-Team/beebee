document.addEventListener("DOMContentLoaded", () => {

    const filterButtons = document.querySelectorAll(".filter-button");
    const searchInput = document.querySelector("#topbarSearch input");
    const cards = Array.from(document.querySelectorAll(".project-card"));
    const emptyState = document.getElementById("projectsEmpty");

    let activeFilter = "all";


    // filter and search projects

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


    // filter buttons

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


    // search field

    searchInput?.addEventListener("input", updateProjects);


    // card three dot menus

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


    // close menus when clicking outside

    document.addEventListener("click", () => {
        document.querySelectorAll(".project-menu.open").forEach((menu) => {
            menu.classList.remove("open");
            menu.previousElementSibling?.setAttribute(
                "aria-expanded",
                "false"
            );
        });
    });


    // menu actions

    document.querySelectorAll(".project-menu button").forEach((actionButton) => {
        actionButton.addEventListener("click", () => {
            const action = actionButton.dataset.menuAction;
            const card = actionButton.closest(".project-card");
            const projectName =
                card?.querySelector("h2")?.textContent || "Project";
            if (action === "open") {
                alert(
                    `${projectName} — project details page is not connected yet.`
                );
            } else if (action === "edit") {
                alert(
                    `${projectName} — editing will be connected when the database is added.`
                );
            } else if (action === "archive") {
                alert(
                    `${projectName} — archiving will be connected when the database is added.`
                );
            }
        });
    });


    // new project modal
    const modal = document.getElementById("projectModal");
    const openModalButton =
        document.getElementById("openProjectModal");
    const closeModalButton =
        document.getElementById("closeProjectModal");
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


    // close modal when clicking outside

    modal?.addEventListener("click", (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });


    // close modal with sscape key

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && modal && !modal.hidden) {
            closeModal();
        }
    });
});