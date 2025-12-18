@extends('layouts.app')

@section('title', 'Peta Risiko - SAFETRACK')

@push('styles')
    {{-- Leaflet CSS --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css">
    {{-- DataTables CSS --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    {{-- File CSS lokal --}}
    @vite(['resources/css/peta-cluster.css'])

    {{-- Geocoder --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />
@endpush

@section('content')
    <section class="peta-section page-peta">
        <div class="container-fluid p-0">

            <h2 class="map-title text-center fw-bold">
                Peta Daerah Rawan Kecelakaan di Kabupaten Lumajang
            </h2>

            {{-- ========== CONTROL BAR ========== --}}
            <div class="map-controls container-fluid">
                <div class="controls-inner">

                    {{-- ========== CONTROLS: Filter + Dropdown ========== --}}
                    <div class="controls-wrapper">

                        <div class="filter-cluster-row d-flex align-items-center gap-3">
                            <label class="d-flex align-items-center gap-1">
                                <input type="checkbox" class="filter-check" value="2" checked>
                                <span class="dot dot-red"></span> Berat
                            </label>
                            <label class="d-flex align-items-center gap-1">
                                <input type="checkbox" class="filter-check" value="1" checked>
                                <span class="dot dot-yellow"></span> Sedang
                            </label>
                            <label class="d-flex align-items-center gap-1">
                                <input type="checkbox" class="filter-check" value="0" checked>
                                <span class="dot dot-green"></span> Ringan
                            </label>
                        </div>

                        <div class="dropdown-reset-row d-flex align-items-center gap-2 ms-3">
                            <select id="selectKecamatan" class="form-select form-select-sm w-auto">
                                <option value="" selected hidden>Pilih Kecamatan</option>
                            </select>

                            <button id="btn-reset" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-arrow-repeat"></i>
                            </button>
                        </div>

                    </div>



                </div>
            </div>
        </div>

        {{-- ========== MAP + SIDE PANEL ========== --}}
        <div class="map-flex-layout">
            <div id="map" class="map-container"></div>

            <div class="side-panel" id="sidePanel">
                <h5 class="side-title">Informasi Zona Risiko</h5>

                <div class="zone-item zone-red">
                    <strong>Cluster-2 / Zona Berat:</strong> <span id="panel-red">0</span>
                    <ul id="list-red" class="zone-list"></ul>
                </div>

                <div class="zone-item zone-yellow">
                    <strong>Cluster-1 / Zona Sedang:</strong> <span id="panel-yellow">0</span>
                    <ul id="list-yellow" class="zone-list"></ul>
                </div>

                <div class="zone-item zone-green">
                    <strong>Cluster-0 / Zona Ringan:</strong> <span id="panel-green">0</span>
                    <ul id="list-green" class="zone-list"></ul>
                </div>


                <div class="warning-box">
                    ⚠️ <strong>Catatan:</strong>
                    <p>Zona merah memerlukan perhatian ekstra terutama saat musim liburan dan arus mudik.</p>
                </div>
            </div>
        </div>

        {{-- ========== TABLE DESKRIPSI ========== --}}
        <div class="container-fluid mt-4">
            <h4 class="text-center fw-bold mb-3">Tabel Deskripsi Daerah Rawan Kecelakaan per Kecamatan</h4>
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="tabel-deskripsi">
                    <thead class="table-dark text-center">
                        <tr>
                            <th>No</th>
                            <th>Kecamatan</th>
                            <th>Meninggal Dunia</th>
                            <th>Luka Berat</th>
                            <th>Luka Ringan</th>
                            <th>Total Korban</th>
                            <th>Jumlah Kejadian</th>
                            <th>Tingkat Kecelakaan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tabelData as $index => $row)
                            <tr class="text-center">
                                <td>{{ $index + 1 }}</td>
                                <td class="text-start">{{ $row['kecamatan'] }}</td>
                                <td>{{ $row['jumlah_meninggal_dunia'] }}</td>
                                <td>{{ $row['jumlah_luka_berat'] }}</td>
                                <td>{{ $row['jumlah_luka_ringan'] }}</td>
                                <td>{{ $row['total_korban'] }}</td>
                                <td>{{ $row['jumlah_kejadian'] }}</td>
                                <td>{{ $row['tingkat_kecelakaan'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    {{-- Dependencies --}}
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>
    {{-- Turf.js (harus sebelum pemakaian turf.union) --}}
    <script src="https://cdn.jsdelivr.net/npm/@turf/turf@6/turf.min.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", () => {

            // 1. Ambil data cluster GeoJSON dari server (dikirim dari controller)
            const geojsonData = {!! $geojson !!};

            // 2. Inisialisasi Peta
            const initialCenter = [-8.133, 113.226];
            const map = L.map('map', {
                zoomControl: false
            }).setView(initialCenter, 10);

            // 3. Tile layer + controls
            L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
                minZoom: 10.5,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            L.control.zoom({
                position: 'topright'
            }).addTo(map);
            L.control.scale({
                position: 'bottomleft',
                imperial: false
            }).addTo(map);

            // 4. Boundary Kabupaten (Union) — safe guard jika kabupatenPolygons kosong
            let kabupaten = @json($kabupatenPolygons ?? []);
            if (!Array.isArray(kabupaten) || kabupaten.length === 0) {
                console.warn('kabupatenPolygons kosong atau tidak tersedia — outline kabupaten tidak dibuat.');
            } else {
                try {
                    const unionPolygons = kabupaten.map(poly => turf.polygon(poly));
                    let union = unionPolygons[0];
                    for (let i = 1; i < unionPolygons.length; i++) {
                        union = turf.union(union, unionPolygons[i]);
                    }

                    const unionLayer = L.geoJSON(union, {
                        style: {
                            color: "grey",
                            weight: 3,
                            fillOpacity: 0
                        }
                    }).addTo(map);

                    // fit map ke batas kabupaten supaya pas
                    try {
                        map.fitBounds(unionLayer.getBounds().pad(0.08));
                    } catch (e) {}
                } catch (err) {
                    console.error("Gagal membuat union boundary:", err);
                }
            }

            // 5. Boundary Kecamatan (fetch dari public/data/hasil_klaster.geojson)
            fetch('/data/hasil_klaster.geojson')
                .then(res => {
                    if (!res.ok) throw new Error('HTTP status ' + res.status);
                    return res.json();
                })
                .then(geo => {
                    L.geoJSON(geo, {
                        style: () => ({
                            color: "#555",
                            weight: 1.2,
                            opacity: 0.9,
                            fillOpacity: 0
                        }),
                        onEachFeature: (feature, layer) => {
                            const p = feature.properties ?? {};
                            const rank = Number(p.cluster_ranked ?? 0);

                            // Popup saat klik
                            layer.bindPopup(popupTemplate(p), {
                                maxWidth: 320
                            });
                            (clusters[rank] || clusters[0]).addLayer(layer);

                            // Tooltip / info saat hover
                            layer.on('mouseover', e => {
                                const content = `
            <strong>${p.kecamatan ?? p.KECAMATAN ?? 'Nama tidak ada'}</strong><br>
            Cluster: ${p.cluster_ranked ?? '-'}<br>
            Jumlah Kejadian: ${p.jumlah_kejadian ?? '-'}<br>
            Total Korban: ${p.total_korban ?? '-'}<br>
            Meninggal: ${p.jumlah_meninggal_dunia ?? '-'}<br>
            Luka Berat: ${p.jumlah_luka_berat ?? '-'}<br>
            Luka Ringan: ${p.jumlah_luka_ringan ?? '-'}
        `;
                                layer.bindTooltip(content, {
                                    sticky: true,
                                    className: 'hover-tooltip'
                                }).openTooltip();
                            });

                            layer.on('mouseout', e => {
                                layer.closeTooltip();
                            });

                            // label center seperti semula
                            let bounds = null;
                            try {
                                bounds = typeof layer.getBounds === 'function' ? layer.getBounds() :
                                    null;
                            } catch {}
                            const name = (p.kecamatan ?? p.KECAMATAN ?? 'Unknown').toString();
                            featuresIndex.push({
                                name,
                                bounds,
                                rank,
                                properties: p,
                                layer
                            });

                            if (bounds) {
                                const center = bounds.getCenter();
                                const label = L.marker(center, {
                                    interactive: false,
                                    icon: L.divIcon({
                                        className: "kec-label",
                                        html: `<div>${name}</div>`,
                                        iconSize: [120, 22]
                                    })
                                });
                                labelLayer.addLayer(label);
                            }
                        }

                    }).addTo(map);
                })
                .catch(err => console.warn('Gagal memuat batas kecamatan (hasil_klaster.geojson):', err));

            // 6. Geocoder
            if (L.Control && L.Control.geocoder) {
                L.Control.geocoder({
                        defaultMarkGeocode: false
                    })
                    .on('markgeocode', e => map.fitBounds(e.geocode.bbox))
                    .addTo(map);
            }

            // 7. Layer Group per Cluster
            const clusters = {
                0: L.layerGroup().addTo(map),
                1: L.layerGroup().addTo(map),
                2: L.layerGroup().addTo(map)
            };
            const labelLayer = L.layerGroup().addTo(map);

            const colorByRank = r => ({
                2: '#ff3b30',
                1: '#ffcc00',
                0: '#34c759'
            } [r] || '#999999');

            const popupTemplate = p => `
                <div class="popup-content">
                    <h6 class="m-0">${(p.kecamatan ?? p.KECAMATAN ?? 'Nama tidak ada')}</h6>
                    <table class="popup-table">
                        <tr><td>Cluster</td><td>:</td><td>${p.cluster_ranked ?? '-'}</td></tr>
                        <tr><td>Jumlah Kejadian</td><td>:</td><td>${p.jumlah_kejadian ?? '-'}</td></tr>
                        <tr><td>Total Korban</td><td>:</td><td>${p.total_korban ?? '-'}</td></tr>
                        <tr><td>Meninggal</td><td>:</td><td>${p.jumlah_meninggal_dunia ?? '-'}</td></tr>
                        <tr><td>Luka Berat</td><td>:</td><td>${p.jumlah_luka_berat ?? '-'}</td></tr>
                        <tr><td>Luka Ringan</td><td>:</td><td>${p.jumlah_luka_ringan ?? '-'}</td></tr>
                    </table>
                </div>
            `;

            // 8. Generate Layer untuk setiap kecamatan cluster
            const selectKec = document.getElementById('selectKecamatan');
            const featuresIndex = [];

            L.geoJson(geojsonData, {
                style: f => ({
                    color: "#444",
                    weight: 1,
                    fillColor: colorByRank(Number(f.properties.cluster_ranked ?? 0)),
                    fillOpacity: 0.72
                }),
                onEachFeature: (feature, layer) => {
                    const p = feature.properties ?? {};
                    const rank = Number(p.cluster_ranked ?? 0);

                    layer.bindPopup(popupTemplate(p), {
                        maxWidth: 320
                    });
                    (clusters[rank] || clusters[0]).addLayer(layer);

                    let bounds = null;
                    try {
                        bounds = typeof layer.getBounds === 'function' ? layer.getBounds() : null;
                    } catch {}

                    const name = (p.kecamatan ?? p.KECAMATAN ?? 'Unknown').toString();

                    featuresIndex.push({
                        name,
                        bounds,
                        rank,
                        properties: p,
                        layer
                    });

                    if (bounds) {
                        const center = bounds.getCenter();
                        const label = L.marker(center, {
                            interactive: false,
                            icon: L.divIcon({
                                className: "kec-label",
                                html: `<div>${name}</div>`,
                                iconSize: [120, 22]
                            })
                        });
                        labelLayer.addLayer(label);
                    }
                }
            }).addTo(map);

            // 9. Dropdown Kecamatan (safety: pastikan element ada)
            if (selectKec) {
                featuresIndex.sort((a, b) => a.name.localeCompare(b.name, 'id'));
                featuresIndex.forEach((f, i) => {
                    const opt = document.createElement('option');
                    opt.value = i;
                    opt.textContent = f.name;
                    selectKec.appendChild(opt);
                });

                selectKec.addEventListener('change', e => {
                    const idx = e.target.value;
                    if (idx === '') return map.setView(initialCenter, 10);
                    const item = featuresIndex[idx];
                    if (item && item.bounds) {
                        map.fitBounds(item.bounds.pad(0.8));
                        try {
                            item.layer.openPopup();
                        } catch (err) {}
                    }
                });
            }

            // 10. Filter Cluster
            document.querySelectorAll('.filter-check').forEach(cb => {
                cb.addEventListener('change', e => {
                    const val = Number(e.target.value);
                    if (e.target.checked) clusters[val].addTo(map);
                    else map.removeLayer(clusters[val]);
                });
            });

            // 11. Reset Button
            const btnReset = document.getElementById('btn-reset');
            if (btnReset) {
                btnReset.addEventListener('click', () => {
                    if (selectKec) selectKec.value = '';
                    map.setView(initialCenter, 10);
                });
            }

            // 12. Legend Modern
            const legend = L.control({
                position: "bottomright"
            });
            legend.onAdd = () => {
                const div = L.DomUtil.create("div", "legend");
                div.innerHTML = `
                    <div class="legend-title">Kategori Zona</div>
                    <div class="legend-row"><i class="i-red"></i> Zona Berat</div>
                    <div class="legend-row"><i class="i-yellow"></i> Zona Sedang</div>
                    <div class="legend-row"><i class="i-green"></i> Zona Ringan</div>
                `;
                return div;
            };
            legend.addTo(map);

            // 13. Kompas Utara (correct pattern)
            const northControl = L.control({
                position: 'topright'
            });
            northControl.onAdd = function() {
                const div = L.DomUtil.create('div', 'north-indicator');
                div.innerHTML = '<span class="ni">N</span>';
                return div;
            };
            northControl.addTo(map);

            document.getElementById('panel-red').innerText = {{ $zonaBerat ?? 0 }};
            document.getElementById('panel-yellow').innerText = {{ $zonaSedang ?? 0 }};
            document.getElementById('panel-green').innerText = {{ $zonaRingan ?? 0 }};

            // Generate daftar kecamatan per zona
            const zonaList = {
                2: document.getElementById("list-red"),
                1: document.getElementById("list-yellow"),
                0: document.getElementById("list-green"),
            };

            featuresIndex.forEach(item => {
                const rank = item.rank ?? 0;
                const name = item.name;

                if (zonaList[rank]) {
                    const li = document.createElement("li");
                    li.textContent = name;
                    zonaList[rank].appendChild(li);
                }
            });

            // 14. DataTables init
            $('#tabel-deskripsi').DataTable({
                paging: true,
                pageLength: 10,
                lengthChange: false,
                searching: true,
                ordering: true,
                info: false,
                autoWidth: false
            });

            // terakhir: pastikan peta render dengan benar setelah elemen muncul
            setTimeout(() => map.invalidateSize(), 300);
        });
    </script>
@endpush
