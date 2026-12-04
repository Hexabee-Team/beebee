document.addEventListener("DOMContentLoaded", () => {

    const panels = ["#sidebar", "#rightPanel"];

    const hexagons = [
        { x: 2,  y: 5,  size: 27 },
        { x: 38, y: 2,  size: 34 },
        { x: 76, y: 9,  size: 25 },

        { x: 17, y: 24, size: 38 },
        { x: 57, y: 22, size: 27 },
        { x: 91, y: 30, size: 32 },

        { x: 0,  y: 45, size: 34 },
        { x: 34, y: 43, size: 25 },
        { x: 70, y: 48, size: 37 },

        { x: 17, y: 66, size: 29 },
        { x: 49, y: 65, size: 39 },
        { x: 88, y: 69, size: 27 },

        { x: 1,  y: 84, size: 38 },
        { x: 39, y: 86, size: 27 },
        { x: 75, y: 87, size: 34 }
    ];

    panels.forEach(selector => {
        const panel = document.querySelector(selector);
        if (!panel) return;

        panel.querySelector(".honeycomb-decoration")?.remove();

        const decoration = document.createElement("div");
        decoration.className = "honeycomb-decoration";

        hexagons.forEach((item, index) => {
            const hex = document.createElement("span");

            hex.className = "hex";
            hex.style.width = `${item.size}px`;
            hex.style.height = `${item.size * 1.15}px`;
            hex.style.left = `${item.x}%`;
            hex.style.top = `${item.y}%`;

            hex.style.opacity = 0.35 + (index % 3) * 0.06;

            decoration.appendChild(hex);
        });

        panel.appendChild(decoration);
    });

});


// PROFILOVÉ MENU
document.addEventListener("DOMContentLoaded", () => {

    const profileButton = document.getElementById("profilebutton");
    const profileMenu = document.getElementById("profilemenu");

    if (!profileButton || !profileMenu) return;

    profileButton.addEventListener("click", (event) => {
        event.stopPropagation();

        const isOpen = !profileMenu.hidden;

        profileMenu.hidden = isOpen;
        profileButton.setAttribute("aria-expanded", String(!isOpen));
    });

    profileMenu.addEventListener("click", (event) => {
        event.stopPropagation();
    });

    document.addEventListener("click", () => {
        profileMenu.hidden = true;
        profileButton.setAttribute("aria-expanded", "false");
    });

});