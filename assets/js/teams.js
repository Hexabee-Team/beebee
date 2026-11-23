document.addEventListener("DOMContentLoaded", () => {
    const modal = document.getElementById("teamModal");
    const openButton = document.getElementById("openTeamModal");
    const closeButton = document.getElementById("closeTeamModal");
    const nameInput = document.getElementById("teamName");

    const openModal = () => {
        if (!modal) return;
        modal.hidden = false;
        nameInput?.focus();
    };

    const closeModal = () => {
        if (modal) modal.hidden = true;
    };

    openButton?.addEventListener("click", openModal);
    closeButton?.addEventListener("click", closeModal);
    modal?.addEventListener("click", (event) => {
        if (event.target === modal) closeModal();
    });
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && modal && !modal.hidden) closeModal();
    });

    const searchInput = document.querySelector("#topbarSearch input");
    const cards = document.querySelectorAll(".team-card");
    const noResults = document.getElementById("teamsNoSearchResults");

    searchInput?.addEventListener("input", () => {
        const query = searchInput.value.trim().toLocaleLowerCase();
        let visible = 0;
        cards.forEach((card) => {
            const text = `${card.dataset.name || ""} ${card.dataset.description || ""}`;
            const matches = text.includes(query);
            card.hidden = !matches;
            if (matches) visible++;
        });
        if (noResults) noResults.hidden = visible !== 0;
    });
});
