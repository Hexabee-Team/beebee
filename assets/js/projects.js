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


    // close modal when clicking outside

    modal?.addEventListener("click", (event) => {

        if (event.target === modal) {
            closeModal();
        }

    });


    // close modal with Escape key

    document.addEventListener("keydown", (event) => {

        if (event.key === "Escape" && modal && !modal.hidden) {
            closeModal();
        }

    });


    // create new project card (front-end demo only)

    newProjectForm?.addEventListener("submit", (event) => {

        event.preventDefault();

        const name = nameInput?.value.trim();

        const description =
            document.getElementById("newProjectDescription")?.value.trim()
            || "New project";


        if (!name) return;


        const card = document.createElement("article");

        card.className = "project-card";

        card.dataset.status = "ongoing";

        card.dataset.name = name.toLowerCase();

        card.dataset.description = description.toLowerCase();


        // project illustration

        const art = document.createElement("div");

        art.className = "project-art project-art--smartlab";

        art.innerHTML = `
            <svg viewBox="0 0 600 180" aria-hidden="true">
                <rect width="600" height="180" fill="#eadfcf"/>
                <path
                    d="M0 150 Q150 30 300 110 T600 70 V180 H0Z"
                    fill="#d7c3a8"
                />
                <circle cx="450" cy="70" r="35" fill="#f7eddd"/>
            </svg>
        `;


        const content = document.createElement("div");

        content.className = "project-card-content";


        // project heading

        const heading = document.createElement("div");

        heading.className = "project-card-heading";


        const details = document.createElement("div");


        const title = document.createElement("h2");

        title.textContent = name;


        const descriptionText = document.createElement("p");

        descriptionText.textContent = description;


        details.append(title, descriptionText);


        // project menu

        const menuWrap = document.createElement("div");

        menuWrap.className = "project-menu-wrap";


        const menuButton = document.createElement("button");

        menuButton.className = "project-menu-button";

        menuButton.type = "button";

        menuButton.textContent = "•••";

        menuButton.setAttribute(
            "aria-label",
            `More options for ${name}`
        );

        menuButton.setAttribute("aria-expanded", "false");


        const menu = document.createElement("div");

        menu.className = "project-menu";


        ["Open project", "Edit project", "Archive"].forEach((label, index) => {

            const item = document.createElement("button");

            item.type = "button";

            item.dataset.menuAction = [
                "open",
                "edit",
                "archive"
            ][index];

            item.textContent = label;

            menu.appendChild(item);

        });


        menuWrap.append(menuButton, menu);

        heading.append(details, menuWrap);


        // progress bar

        const progressRow = document.createElement("div");

        progressRow.className = "project-progress-row";


        const track = document.createElement("div");

        track.className = "project-progress-track";

        track.setAttribute("role", "progressbar");

        track.setAttribute("aria-valuemin", "0");

        track.setAttribute("aria-valuemax", "100");

        track.setAttribute("aria-valuenow", "0");


        const fill = document.createElement("span");

        fill.style.width = "0%";

        track.appendChild(fill);


        const percent = document.createElement("span");

        percent.className = "project-progress-percent";

        percent.textContent = "0%";


        const tasks = document.createElement("span");

        tasks.className = "project-task-count";

        tasks.textContent = "0/0 tasks";


        progressRow.append(track, percent, tasks);


        // put everything together

        content.append(heading, progressRow);

        card.append(art, content);


        document.getElementById("projectsGrid")?.prepend(card);

        cards.push(card);


        // reset form

        newProjectForm.reset();

        closeModal();


        // show all projects again

        activeFilter = "all";

        filterButtons.forEach((button) => {

            const isActive = button.dataset.filter === "all";

            button.classList.toggle("active", isActive);

            button.setAttribute(
                "aria-pressed",
                String(isActive)
            );

        });


        if (searchInput) {
            searchInput.value = "";
        }


        updateProjects();

    });

});