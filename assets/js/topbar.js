document.addEventListener("DOMContentLoaded", () => {

    const button = document.getElementById("profilebutton");
    const menu = document.getElementById("profilemenu");

    if (!button || !menu) return;

    const setOpen = (open) => {
        menu.hidden = !open;
        button.setAttribute("aria-expanded", open ? "true" : "false");
    };

    button.addEventListener("click", (event) => {
        event.stopPropagation();
        setOpen(menu.hidden);
    });

    document.addEventListener("click", (event) => {
        if (!menu.hidden && !menu.contains(event.target)) setOpen(false);
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && !menu.hidden) {
            setOpen(false);
            button.focus();
        }
    });
});
