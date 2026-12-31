import './bootstrap';

window.locationPicker = ({ lat = -7.3881, lng = 109.3639, radius = 100 } = {}) => ({
    map: null,
    marker: null,
    circle: null,
    initializing: false,
    async init() {
        if (this.initializing || this.map || this.$refs.map?._leaflet_id) {
            return;
        }

        this.initializing = true;

        try {
            const [{ default: L }] = await Promise.all([
                import('leaflet'),
                import('leaflet/dist/leaflet.css'),
            ]);

            if (!this.$refs.map || !this.$refs.map.isConnected || this.map || this.$refs.map._leaflet_id) {
                return;
            }

            window.L = L;

            const startLat = Number(lat) || -7.3881;
            const startLng = Number(lng) || 109.3639;
            const startRadius = Math.max(10, Number(radius) || 100);

            this.map = L.map(this.$refs.map).setView([startLat, startLng], 16);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(this.map);

            this.circle = L.circle([startLat, startLng], {
                radius: startRadius,
                color: '#2563eb',
                weight: 1.5,
                fillColor: '#3b82f6',
                fillOpacity: 0.14,
            }).addTo(this.map);

            this.marker = L.circleMarker([startLat, startLng], {
                radius: 8,
                color: '#1d4ed8',
                weight: 3,
                fillColor: '#ffffff',
                fillOpacity: 1,
            }).addTo(this.map);

            this.map.on('click', (event) => {
                const chosenLat = Number(event.latlng.lat.toFixed(8));
                const chosenLng = Number(event.latlng.lng.toFixed(8));

                this.marker.setLatLng([chosenLat, chosenLng]);
                this.circle.setLatLng([chosenLat, chosenLng]);
                this.$wire.set('form.latitude', chosenLat);
                this.$wire.set('form.longitude', chosenLng);
            });

            setTimeout(() => this.map?.invalidateSize(), 120);
        } finally {
            this.initializing = false;
        }
    },
    destroy() {
        this.initializing = false;
        this.map?.remove();
        this.map = null;
        this.marker = null;
        this.circle = null;
    },
});

function labelPanelTables(root = document) {
    if (!root || !root.querySelectorAll) {
        return;
    }

    root.querySelectorAll('table.panel-table').forEach((table) => {
        const wrapper = table.closest('.overflow-x-auto');
        if (wrapper) {
            if (!wrapper.hasAttribute('tabindex')) {
                wrapper.setAttribute('tabindex', '0');
            }
            if (!wrapper.hasAttribute('role')) {
                wrapper.setAttribute('role', 'region');
            }
            if (!wrapper.hasAttribute('aria-label') && !wrapper.hasAttribute('aria-labelledby')) {
                wrapper.setAttribute('aria-label', 'Tabel data');
            }
        }

        const headers = Array.from(table.querySelectorAll('thead th')).map((header) => header.textContent.trim());

        table.querySelectorAll('tbody tr').forEach((row) => {
            Array.from(row.children).forEach((cell, index) => {
                cell.setAttribute('data-label', headers[index] ?? '');
            });
        });
    });
}

let deferredInstallPrompt = null;
let pwaStoreRegistered = false;

function isIosSafari() {
    const ua = window.navigator.userAgent || '';
    const isIos = /iPad|iPhone|iPod/.test(ua) && !window.MSStream;
    return isIos && !isStandaloneDisplay();
}

function isStandaloneDisplay() {
    return (
        window.matchMedia?.('(display-mode: standalone)').matches ||
        window.navigator.standalone === true
    );
}

function registerPwaStore(Alpine) {
    if (pwaStoreRegistered || !Alpine?.store) {
        return;
    }

    pwaStoreRegistered = true;

    Alpine.store('pwa', {
        canInstall: deferredInstallPrompt !== null,
        isIosPromptable: isIosSafari(),
        isStandalone: isStandaloneDisplay(),
        offline: !navigator.onLine,
        updateReady: false,
        showIosGuide: false,
        async promptInstall() {
            if (deferredInstallPrompt) {
                deferredInstallPrompt.prompt();
                try {
                    await deferredInstallPrompt.userChoice;
                } finally {
                    deferredInstallPrompt = null;
                    this.canInstall = false;
                }
                return;
            }

            if (this.isIosPromptable) {
                this.showIosGuide = true;
            }
        },
        closeIosGuide() {
            this.showIosGuide = false;
        },
        applyUpdate() {
            if (navigator.serviceWorker?.controller) {
                navigator.serviceWorker.getRegistration().then((reg) => {
                    reg?.waiting?.postMessage({ type: 'SKIP_WAITING' });
                });
            }
            window.location.reload();
        },
    });
}

function updatePwaStore(patch) {
    const store = window.Alpine?.store?.('pwa');
    if (store) {
        Object.assign(store, patch);
    }
}

async function clearRuntimeCaches() {
    try {
        if (navigator.serviceWorker?.controller) {
            navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_RUNTIME_CACHE' });
        }

        if ('caches' in window) {
            const keys = await window.caches.keys();
            await Promise.all(
                keys
                    .filter((key) => key.startsWith('simpeg-tp-assets-') || key.startsWith('portal-pegawai-'))
                    .map((key) => window.caches.delete(key))
            );
        }
    } catch {
        // Ignore cache API failures on restricted contexts.
    }
}

function initPwa() {
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredInstallPrompt = event;
        updatePwaStore({ canInstall: true });
    });

    window.addEventListener('appinstalled', () => {
        deferredInstallPrompt = null;
        updatePwaStore({ canInstall: false, isStandalone: true, showIosGuide: false });
    });

    window.addEventListener('online', () => updatePwaStore({ offline: false }));
    window.addEventListener('offline', () => updatePwaStore({ offline: true }));

    // Clear runtime asset cache on logout to avoid leaking stale state across accounts.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (form instanceof HTMLFormElement && /\/panel\/logout\/?$/.test(form.getAttribute('action') || '')) {
            clearRuntimeCaches();
        }
    });

    const isSecure = window.isSecureContext
        || location.hostname === 'localhost'
        || location.hostname === '127.0.0.1';

    if ('serviceWorker' in navigator && isSecure) {
        navigator.serviceWorker
            .register('/sw.js', { scope: '/' })
            .then((registration) => {
                if (registration.waiting && navigator.serviceWorker.controller) {
                    updatePwaStore({ updateReady: true });
                }

                registration.addEventListener('updatefound', () => {
                    const worker = registration.installing;
                    if (!worker) {
                        return;
                    }

                    worker.addEventListener('statechange', () => {
                        if (worker.state === 'installed' && navigator.serviceWorker.controller) {
                            updatePwaStore({ updateReady: true });
                        }
                    });
                });
            })
            .catch(() => {
                // Service worker registration failure should not disrupt app usage.
            });

        let refreshing = false;
        navigator.serviceWorker.addEventListener('controllerchange', () => {
            if (refreshing) {
                return;
            }
            refreshing = true;
            updatePwaStore({ updateReady: true });
        });
    }
}

let themeStoreRegistered = false;

function readStoredThemePreference() {
    try {
        const value = window.localStorage.getItem('color-scheme');
        if (value === 'light' || value === 'dark') {
            return value;
        }
    } catch {
        // Storage may be unavailable in restricted browsing modes.
    }
    return 'system';
}

function getSystemDark() {
    return window.matchMedia?.('(prefers-color-scheme: dark)').matches ?? false;
}

function applyThemeToDocument(preference, systemDark) {
    const metaContent = preference === 'system' ? 'light dark' : preference;
    const resolved = preference === 'dark' || (preference === 'system' && systemDark) ? 'dark' : 'light';

    let colorSchemeMeta = document.querySelector('meta[name="color-scheme"]');
    if (!colorSchemeMeta) {
        colorSchemeMeta = document.createElement('meta');
        colorSchemeMeta.setAttribute('name', 'color-scheme');
        document.head?.appendChild(colorSchemeMeta);
    }
    colorSchemeMeta.setAttribute('content', metaContent);

    const themeColorMeta = document.querySelector('meta[name="theme-color"]');
    if (themeColorMeta) {
        themeColorMeta.setAttribute('content', resolved === 'dark' ? '#0B1324' : '#1D4ED8');
    }

    document.documentElement.dataset.theme = preference;
    document.documentElement.dataset.resolvedTheme = resolved;
}

function registerThemeStore(Alpine) {
    if (themeStoreRegistered || !Alpine?.store) {
        return;
    }

    themeStoreRegistered = true;

    const initialPreference = readStoredThemePreference();
    const initialSystemDark = getSystemDark();
    applyThemeToDocument(initialPreference, initialSystemDark);

    Alpine.store('theme', {
        preference: initialPreference,
        systemDark: initialSystemDark,
        get resolved() {
            if (this.preference === 'dark') {
                return 'dark';
            }
            if (this.preference === 'light') {
                return 'light';
            }
            return this.systemDark ? 'dark' : 'light';
        },
        set(mode) {
            const next = mode === 'light' || mode === 'dark' ? mode : 'system';
            this.preference = next;
            try {
                if (next === 'system') {
                    window.localStorage.removeItem('color-scheme');
                } else {
                    window.localStorage.setItem('color-scheme', next);
                }
            } catch {
                // Ignore storage errors; theme still applies for this tab.
            }
            applyThemeToDocument(this.preference, this.systemDark);
        },
        // Modern Web Guidance two-state comfort toggle:
        // If target matches current OS preference, revert to system tracking.
        toggle() {
            const target = this.resolved === 'dark' ? 'light' : 'dark';
            const systemMode = this.systemDark ? 'dark' : 'light';
            this.set(target === systemMode ? 'system' : target);
        },
    });

    const mediaQuery = window.matchMedia?.('(prefers-color-scheme: dark)');
    if (mediaQuery?.addEventListener) {
        mediaQuery.addEventListener('change', (event) => {
            const store = window.Alpine?.store?.('theme');
            if (store) {
                store.systemDark = event.matches;
                applyThemeToDocument(store.preference, store.systemDark);
            }
        });
    }

    window.addEventListener('storage', (event) => {
        if (event.key === 'color-scheme') {
            const store = window.Alpine?.store?.('theme');
            if (store) {
                store.preference = readStoredThemePreference();
                applyThemeToDocument(store.preference, store.systemDark);
            }
        }
    });
}

document.addEventListener('alpine:init', () => {
    registerThemeStore(window.Alpine);
    registerPwaStore(window.Alpine);
});

document.addEventListener('DOMContentLoaded', () => {
    labelPanelTables();
    if (window.Alpine) {
        registerThemeStore(window.Alpine);
        registerPwaStore(window.Alpine);
    }
    initPwa();
});

document.addEventListener('livewire:navigated', () => {
    labelPanelTables();

    const themeStore = window.Alpine?.store?.('theme');
    if (themeStore) {
        applyThemeToDocument(themeStore.preference, themeStore.systemDark);
    }

    try {
        document.documentElement.dataset.panelSidebar = window.localStorage.getItem('panelSidebarCollapsed') === '1'
            ? 'collapsed'
            : 'expanded';
    } catch {
        // Ignore storage errors on restricted contexts.
    }
});

document.addEventListener('livewire:init', () => {
    if (window.Alpine) {
        registerThemeStore(window.Alpine);
        registerPwaStore(window.Alpine);
    }
    if (window.Livewire?.hook) {
        Livewire.hook('morphed', ({ el }) => labelPanelTables(el));
    }
});
