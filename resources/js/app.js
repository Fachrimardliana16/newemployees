import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

import './bootstrap';

window.L = L;

window.locationPicker = ({ lat = -6.2, lng = 106.8 } = {}) => ({
    map: null,
    marker: null,
    init() {
        if (this.map || this.$refs.map?._leaflet_id) {
            return;
        }

        const startLat = Number(lat) || -6.2;
        const startLng = Number(lng) || 106.8;

        this.map = L.map(this.$refs.map).setView([startLat, startLng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(this.map);

        this.marker = L.circleMarker([startLat, startLng], {
            radius: 9,
            color: '#2563eb',
            weight: 3,
            fillColor: '#3b82f6',
            fillOpacity: 0.35,
        }).addTo(this.map);

        this.map.on('click', (event) => {
            const chosenLat = Number(event.latlng.lat.toFixed(8));
            const chosenLng = Number(event.latlng.lng.toFixed(8));

            this.marker.setLatLng([chosenLat, chosenLng]);
            this.$wire.set('form.latitude', chosenLat);
            this.$wire.set('form.longitude', chosenLng);
        });

        setTimeout(() => this.map?.invalidateSize(), 120);
    },
    destroy() {
        this.map?.remove();
        this.map = null;
        this.marker = null;
    },
});
import './bootstrap';

function labelPanelTables(root = document) {
    if (!root || !root.querySelectorAll) {
        return;
    }

    root.querySelectorAll('table.panel-table').forEach((table) => {
        const headers = Array.from(table.querySelectorAll('thead th')).map((header) => header.textContent.trim());

        table.querySelectorAll('tbody tr').forEach((row) => {
            Array.from(row.children).forEach((cell, index) => {
                cell.setAttribute('data-label', headers[index] ?? '');
            });
        });
    });
}

document.addEventListener('DOMContentLoaded', () => labelPanelTables());
document.addEventListener('livewire:navigated', () => labelPanelTables());

document.addEventListener('livewire:init', () => {
    if (window.Livewire?.hook) {
        Livewire.hook('morphed', ({ el }) => labelPanelTables(el));
    }
});
