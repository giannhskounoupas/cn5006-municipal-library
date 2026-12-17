document.addEventListener("DOMContentLoaded", () => {
    // Responsive mobile menu toggle
    const navToggle = document.getElementById("navToggle");
    const mainNav = document.getElementById("mainNav");

    if (navToggle && mainNav) {
        navToggle.addEventListener("click", () => {
            const isOpen = mainNav.classList.toggle("open");
            navToggle.setAttribute("aria-expanded", String(isOpen));
        });
    }

    // Leaflet map initialization with marker
    const mapContainer = document.getElementById("libraryMap");
    if (mapContainer && typeof L !== "undefined") {
        const lat = 37.9838;
        const lng = 23.7275;

        const map = L.map("libraryMap").setView([lat, lng], 15);
        // Esri World Street Map — σταθερά tiles χωρίς API key (το OSM.org δίνει 403 σε file://)
        L.tileLayer("https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}", {
            maxZoom: 19,
            attribution: "Tiles © Esri — Source: Esri, OpenStreetMap"
        }).addTo(map);

        L.marker([lat, lng])
            .addTo(map)
            .bindPopup("<strong>Δημοτική Βιβλιοθήκη</strong><br>Πλατεία Δημαρχείου 12")
            .openPopup();
    }
});
