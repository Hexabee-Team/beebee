document.addEventListener("DOMContentLoaded", () => {

    const modal = document.getElementById("teamModal");
    const openButton = document.getElementById("openTeamModal");
    const closeButton = document.getElementById("closeTeamModal");
    const nameInput = document.getElementById("teamName");

    /* okno (modál) */

    const openModal = () => {
        if (!modal) return;
        modal.hidden = false;
        document.body.style.overflow = "hidden";
        nameInput?.focus();
    };

    const closeModal = () => {
        if (!modal) return;
        modal.hidden = true;
        document.body.style.overflow = "";
        openButton?.focus();
    };

    openButton?.addEventListener("click", openModal);
    closeButton?.addEventListener("click", closeModal);

    modal?.addEventListener("click", (event) => {
        if (event.target === modal) closeModal();
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && modal && !modal.hidden) closeModal();
    });

    /* hľadanie v hornej lište filtruje karty tímov na tejto stránke */

    const searchForm = document.getElementById("topbarSearch");
    const searchInput = searchForm?.querySelector("input");
    const cards = Array.from(document.querySelectorAll(".team-card"));
    const noResults = document.getElementById("teamsNoSearchResults");

    if (!searchForm || !searchInput) return;

    searchForm.addEventListener("submit", (event) => event.preventDefault());

    searchInput.addEventListener("input", () => {

        const query = searchInput.value.trim().toLowerCase();
        let visible = 0;

        cards.forEach((card) => {
            const text = (card.dataset.name || "") + " " + (card.dataset.description || "");
            const show = query === "" || text.includes(query);

            card.hidden = !show;
            if (show) visible++;
        });

        if (noResults) noResults.hidden = cards.length === 0 || visible > 0;
    });
});
