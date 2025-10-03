<?php
// Protección de sesión
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?ruta=login');
    exit;
}

// Cabecera común (fondo, estilos, etc.)
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Botón atrás -->
<div class="page-toolbar">
    <a class="btn-back btn-back--sm" href="index.php?ruta=dashboard" aria-label="Volver al menú">← Atrás</a>
</div>

<!-- Contenedor principal -->
<div class="page page-wide">
    <!-- Barra superior del card -->
    <div class="cardbar">
        <div class="cardbar-left">
            <div class="brand-inline">
                <img src="assets/img/logo.png" class="logo-inline" alt="ECOPUNTOS">
                <div>
                    <div class="brandname">ECOPUNTOS</div>
                    <div class="brandsub">SUMA PUNTOS, RESTA IMPACTO</div>
                </div>
            </div>
        </div>
        <div class="cardbar-center"><span class="link-top muted">Rutas en Tiempo Real</span></div>
        <div class="cardbar-right"><a class="link-top" href="index.php?ruta=perfil">Mi Perfil</a></div>
    </div>

    <hr class="inner-divider">

    <h1 class="dash-title" style="margin-top:0">Rutas en Tiempo Real</h1>

    <!-- Filtros -->
    <div class="prog-form" style="margin-top:6px">
        <div class="form-row">
            <div class="form-col">
                <label class="form-label" for="selEmpresa">Empresa</label>
                <select id="selEmpresa">
                    <option value="all" selected>Todas</option>
                    <option value="EcoExpress">EcoExpress</option>
                    <option value="GreenCycle">GreenCycle</option>
                    <option value="ReciclaYa">ReciclaYa</option>
                    <option value="UrbanRecycle">UrbanRecycle</option>
                </select>
            </div>
            <div class="form-col">
                <label class="form-label" style="visibility:hidden">.</label>
                <div style="display:flex; gap:8px">
                    <button type="button" class="btn btn-outline" id="btnLocate">Mi ubicación</button>
                    <button type="button" class="btn btn-primary" id="btnRefresh">Actualizar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Mapa -->
    <div id="map" style="width:100%; height:58vh; border:1px solid #cfd8cf; border-radius:16px; overflow:hidden;"></div>

    <!-- Leyenda -->
    <div style="margin-top:8px; color:#465">
        <strong>Referencia:</strong>
        🚚 Recolector · 🏁 Punto destino · 🏠 Tu ubicación
    </div>
</div>

<!-- Leaflet CSS/JS (CDN) -->
<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
    crossorigin="" />
<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""
    defer></script>

<script defer>
    // Espera a que Leaflet esté cargado
    window.addEventListener('DOMContentLoaded', () => {
        // Centro inicial (Medellín)
        const INITIAL = {
            lat: 6.2442,
            lng: -75.5812,
            zoom: 12
        };

        // Flotas de ejemplo (reemplaza con datos reales si lo deseas)
        const FLOTAS = [{
                id: 1,
                empresa: 'EcoExpress',
                lat: 6.260,
                lng: -75.579,
                heading: 140
            },
            {
                id: 2,
                empresa: 'EcoExpress',
                lat: 6.255,
                lng: -75.595,
                heading: 210
            },
            {
                id: 3,
                empresa: 'GreenCycle',
                lat: 6.235,
                lng: -75.565,
                heading: 80
            },
            {
                id: 4,
                empresa: 'ReciclaYa',
                lat: 6.270,
                lng: -75.610,
                heading: 55
            },
            {
                id: 5,
                empresa: 'UrbanRecycle',
                lat: 6.220,
                lng: -75.570,
                heading: 300
            },
        ];

        // Destino de referencia
        const DESTINO = {
            lat: 6.247,
            lng: -75.561
        };

        // --- Mapa ---
        const map = L.map('map', {
                zoomControl: true,
                preferCanvas: true
            })
            .setView([INITIAL.lat, INITIAL.lng], INITIAL.zoom);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        // Iconos ligeros con emoji
        function emojiIcon(emoji) {
            return L.divIcon({
                html: `<div style="
          font-size:22px; line-height:22px; width:28px; height:28px;
          display:flex; align-items:center; justify-content:center;
          background:#fff; border:1px solid #cfd8cf; border-radius:50%;
          box-shadow:0 1px 4px rgba(0,0,0,.14)">${emoji}</div>`,
                className: 'emoji-marker',
                iconSize: [28, 28],
                iconAnchor: [14, 14]
            });
        }
        const iconTruck = emojiIcon('🚚');
        const iconTarget = emojiIcon('🏁');
        const iconUser = emojiIcon('🏠');

        const capaVehiculos = L.layerGroup().addTo(map);
        L.marker([DESTINO.lat, DESTINO.lng], {
            icon: iconTarget
        }).addTo(map);

        function renderVehiculos(filtro) {
            capaVehiculos.clearLayers();
            FLOTAS.forEach(v => {
                if (filtro !== 'all' && v.empresa !== filtro) return;
                const mk = L.marker([v.lat, v.lng], {
                        icon: iconTruck
                    })
                    .bindPopup(`<b>${v.empresa}</b><br>Vehículo #${v.id}<br>Rumbo: ${v.heading}°`);
                capaVehiculos.addLayer(mk);
            });
        }
        renderVehiculos('all');

        // Filtro por empresa
        document.getElementById('selEmpresa').addEventListener('change', (e) => {
            renderVehiculos(e.target.value);
        });

        // Actualizar (simula movimiento)
        document.getElementById('btnRefresh').addEventListener('click', () => {
            FLOTAS.forEach(v => {
                v.lat += (Math.random() - .5) * 0.003;
                v.lng += (Math.random() - .5) * 0.003;
            });
            renderVehiculos(document.getElementById('selEmpresa').value);
        });

        // Geolocalización del usuario
        let marcadorUsuario = null;
        document.getElementById('btnLocate').addEventListener('click', () => {
            if (!navigator.geolocation) {
                alert('Geolocalización no soportada por tu navegador.');
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const {
                        latitude,
                        longitude
                    } = pos.coords;
                    if (marcadorUsuario) map.removeLayer(marcadorUsuario);
                    marcadorUsuario = L.marker([latitude, longitude], {
                        icon: iconUser
                    }).bindPopup('Tu ubicación');
                    marcadorUsuario.addTo(map);
                    map.setView([latitude, longitude], 14);
                },
                () => alert('No se pudo obtener tu ubicación.'), {
                    enableHighAccuracy: true,
                    timeout: 8000,
                    maximumAge: 0
                }
            );
        });
    });
</script>

<?php
// Pie común
require_once __DIR__ . '/../includes/footer.php';
?>