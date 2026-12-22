@once
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin="" defer></script>
@endonce

<div class="grid grid-cols-2 gap-3">
  <div>
    <label class="block font-semibold uppercase tracking-wider text-[#A0AAB9] mb-1">Kecamatan</label>
    <input type="text"
           name="kecamatan"
           list="tp-kecamatan-padang-list"
           required
           placeholder="Contoh: Koto Tangah"
           class="tp-addr-kecamatan w-full bg-[#151B2C] border border-white/10 rounded-sm px-3 py-2 text-white focus:outline-none focus:border-[#C9A227]">
  </div>
  <div>
    <label class="block font-semibold uppercase tracking-wider text-[#A0AAB9] mb-1">Kota</label>
    <input type="text"
           name="kota"
           required
           value="Padang"
           class="tp-addr-kota w-full bg-[#151B2C] border border-white/10 rounded-sm px-3 py-2 text-white focus:outline-none focus:border-[#C9A227]">
  </div>
</div>

<div class="grid grid-cols-2 gap-3">
  <div>
    <label class="block font-semibold uppercase tracking-wider text-[#A0AAB9] mb-1">Patokan Rumah</label>
    <input type="text" name="patokan" placeholder="Depan masjid / pagar hitam" class="w-full bg-[#151B2C] border border-white/10 rounded-sm px-3 py-2 text-white focus:outline-none focus:border-[#C9A227]">
  </div>
  <div>
    <label class="block font-semibold uppercase tracking-wider text-[#A0AAB9] mb-1">Kode Pos</label>
    <input type="text" name="kode_pos" placeholder="25175" class="w-full bg-[#151B2C] border border-white/10 rounded-sm px-3 py-2 text-white focus:outline-none focus:border-[#C9A227]">
  </div>
</div>

<!-- Set Lokasi di Peta (Maps) -->
<div class="space-y-2 p-3 rounded-sm bg-[#0E1320] border border-white/10">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <label class="font-semibold uppercase tracking-wider text-[#A0AAB9] flex items-center gap-1.5">
      <i class="bi bi-pin-map text-[#C9A227]"></i>
      <span>Pin Lokasi Maps (Untuk Kurir)</span>
    </label>
    <div class="flex items-center gap-1.5">
      <button type="button"
              class="tp-addr-gps-btn px-2.5 py-1 rounded-sm bg-[#C9A227]/15 border border-[#C9A227]/40 hover:bg-[#C9A227]/25 text-[#C9A227] text-[10px] font-semibold uppercase tracking-wider inline-flex items-center gap-1 cursor-pointer">
        <i class="bi bi-crosshair"></i> Lokasi Saya
      </button>
      <a href="https://www.google.com/maps/search/?api=1&query={{ \App\Models\Address::STORE_LAT }},{{ \App\Models\Address::STORE_LNG }}"
         target="_blank"
         class="tp-addr-open-gmaps px-2.5 py-1 rounded-sm bg-white/5 border border-white/15 hover:border-[#C9A227] text-[#E6E9EF] text-[10px] font-semibold uppercase tracking-wider inline-flex items-center gap-1">
        <i class="bi bi-box-arrow-up-right"></i> Buka Maps
      </a>
    </div>
  </div>

  <!-- Peta Interaktif Leaflet -->
  <div class="tp-addr-map w-full h-44 rounded-sm border border-white/15 bg-[#151B2C] overflow-hidden relative z-10"></div>
  <p class="tp-addr-coords-label text-[10px] text-[#9AA3B2]">
    Klik peta atau geser pin untuk menandai lokasi persis rumah/kantor Anda. Jarak &amp; ongkir otomatis dihitung dari toko.
  </p>

  <input type="hidden" name="latitude" class="tp-addr-lat">
  <input type="hidden" name="longitude" class="tp-addr-lng">

  <div>
    <input type="text"
           name="maps_url"
           placeholder="Link Google Maps (otomatis terisi saat pin peta atau tempel link Google Maps)"
           class="tp-addr-maps-url w-full bg-[#151B2C] border border-white/10 rounded-sm px-3 py-1.5 text-[11px] text-white placeholder-[#6E7889] focus:outline-none focus:border-[#C9A227]">
  </div>
</div>

<div>
  <div class="flex items-center justify-between mb-1">
    <label class="block font-semibold uppercase tracking-wider text-[#A0AAB9]">Perkiraan Jarak dari Toko (km)</label>
    <span class="tp-addr-ongkir-preview text-[11px] font-semibold text-[#C9A227] tabular-nums">Rp {{ number_format(\App\Models\Address::SHIPPING_RATE_PER_KM, 0, ',', '.') }} / km</span>
  </div>
  <input type="number"
         name="jarak_km"
         min="1"
         max="500"
         step="1"
         placeholder="Otomatis dari peta/kecamatan atau isi manual (km)"
         class="tp-addr-jarak w-full bg-[#151B2C] border border-white/10 rounded-sm px-3 py-2 text-white focus:outline-none focus:border-[#C9A227] tabular-nums">
  <p class="text-[10px] text-[#9AA3B2] mt-1">
    * Dihitung dari Toko Sungai Bangek, Koto Tangah. Tarif kurir toko: <strong class="text-white">Rp {{ number_format(\App\Models\Address::SHIPPING_RATE_PER_KM, 0, ',', '.') }} / km</strong>.
  </p>
</div>

<datalist id="tp-kecamatan-padang-list">
  <option value="Koto Tangah">
  <option value="Nanggalo">
  <option value="Kuranji">
  <option value="Padang Utara">
  <option value="Pauh">
  <option value="Padang Barat">
  <option value="Padang Timur">
  <option value="Padang Selatan">
  <option value="Lubuk Begalung">
  <option value="Lubuk Kilangan">
  <option value="Bungus Teluk Kabung">
</datalist>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const RATE_PER_KM = {{ \App\Models\Address::SHIPPING_RATE_PER_KM }};
    const STORE_LAT = {{ \App\Models\Address::STORE_LAT }};
    const STORE_LNG = {{ \App\Models\Address::STORE_LNG }};
    const AREA_DISTANCES = [
      ['sungai bangek', 1],
      ['balai gadang', 1],
      ['koto tangah', 3],
      ['nanggalo', 7],
      ['kuranji', 8],
      ['padang utara', 9],
      ['pauh', 11],
      ['padang barat', 12],
      ['padang timur', 13],
      ['padang selatan', 15],
      ['lubuk begalung', 16],
      ['lubuk kilangan', 18],
      ['bungus', 28],
    ];

    function estimateKmFromArea(alamat, kecamatan, kota) {
      const text = `${alamat || ''} ${kecamatan || ''}`.toLowerCase();
      const city = (kota || '').toLowerCase();
      for (const [area, km] of AREA_DISTANCES) {
        if (text.includes(area)) return km;
      }
      return (!city || city.includes('padang')) ? 10 : 20;
    }

    function haversineRoadKm(lat1, lon1, lat2, lon2) {
      const toRad = (d) => (d * Math.PI) / 180;
      const R = 6371;
      const dLat = toRad(lat2 - lat1);
      const dLon = toRad(lon2 - lon1);
      const a = Math.sin(dLat / 2) ** 2 +
                Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
      const straightKm = R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
      return Math.max(1, Math.ceil(straightKm * 1.3));
    }

    function parseCoordsFromMapsUrl(url) {
      if (!url) return null;
      const patterns = [
        /@(-?\d+\.\d+),(-?\d+\.\d+)/,
        /[?&](?:q|query|ll)=(-?\d+\.\d+),(-?\d+\.\d+)/,
        /!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/,
      ];
      for (const regex of patterns) {
        const match = url.match(regex);
        if (match) {
          const lat = parseFloat(match[1]);
          const lng = parseFloat(match[2]);
          if (lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
            return { lat, lng };
          }
        }
      }
      return null;
    }

    document.querySelectorAll('.tp-addr-jarak').forEach((jarakInput) => {
      const form = jarakInput.closest('form');
      if (!form) return;

      const kecInput = form.querySelector('.tp-addr-kecamatan');
      const kotaInput = form.querySelector('.tp-addr-kota');
      const alamatInput = form.querySelector('textarea[name="alamat_lengkap"]');
      const previewEl = form.querySelector('.tp-addr-ongkir-preview');
      const mapEl = form.querySelector('.tp-addr-map');
      const latInput = form.querySelector('.tp-addr-lat');
      const lngInput = form.querySelector('.tp-addr-lng');
      const mapsUrlInput = form.querySelector('.tp-addr-maps-url');
      const coordsLabel = form.querySelector('.tp-addr-coords-label');
      const gpsBtn = form.querySelector('.tp-addr-gps-btn');
      const openGmapsLink = form.querySelector('.tp-addr-open-gmaps');

      let manualEdited = false;
      let mapInstance = null;
      let customerMarker = null;

      function updatePreview(km) {
        if (!previewEl) return;
        const validKm = Math.max(1, parseInt(km || '0', 10) || 0);
        if (!validKm) {
          previewEl.textContent = `Rp ${RATE_PER_KM.toLocaleString('id-ID')} / km`;
          return;
        }
        const fee = validKm * RATE_PER_KM;
        previewEl.textContent = `Estimasi Ongkir: Rp ${fee.toLocaleString('id-ID')} (${validKm} km)`;
      }

      function setPinnedLocation(lat, lng, options = {}) {
        const fixedLat = Number(lat).toFixed(6);
        const fixedLng = Number(lng).toFixed(6);
        const gmapsUrl = `https://www.google.com/maps/search/?api=1&query=${fixedLat},${fixedLng}`;

        if (latInput) latInput.value = fixedLat;
        if (lngInput) lngInput.value = fixedLng;
        if (mapsUrlInput && !options.preserveUrl) mapsUrlInput.value = gmapsUrl;
        if (openGmapsLink) openGmapsLink.href = gmapsUrl;
        if (coordsLabel) {
          coordsLabel.innerHTML = `<span class="text-[#34D399] font-semibold">Lokasi dipin:</span> <span class="font-mono text-white">${fixedLat}, ${fixedLng}</span>`;
        }

        if (!options.skipDistance) {
          const km = haversineRoadKm(STORE_LAT, STORE_LNG, parseFloat(fixedLat), parseFloat(fixedLng));
          jarakInput.value = String(km);
          manualEdited = false;
          updatePreview(km);
        }

        if (mapInstance && window.L) {
          if (!customerMarker) {
            customerMarker = window.L.marker([lat, lng], { draggable: true }).addTo(mapInstance);
            customerMarker.on('dragend', () => {
              const pos = customerMarker.getLatLng();
              setPinnedLocation(pos.lat, pos.lng);
            });
          } else {
            customerMarker.setLatLng([lat, lng]);
          }
          if (options.pan !== false) {
            mapInstance.setView([lat, lng], Math.max(mapInstance.getZoom(), 14));
          }
        }
      }

      function clearPinnedLocation() {
        if (latInput) latInput.value = '';
        if (lngInput) lngInput.value = '';
        if (mapsUrlInput) mapsUrlInput.value = '';
        if (openGmapsLink) {
          openGmapsLink.href = `https://www.google.com/maps/search/?api=1&query=${STORE_LAT},${STORE_LNG}`;
        }
        if (coordsLabel) {
          coordsLabel.textContent = 'Klik peta atau geser pin untuk menandai lokasi persis rumah/kantor Anda. Jarak & ongkir otomatis dihitung dari toko.';
        }
        if (customerMarker && mapInstance) {
          mapInstance.removeLayer(customerMarker);
          customerMarker = null;
        }
      }

      form.__tpSyncAddressMap = ({ lat, lng, mapsUrl, jarakKm }) => {
        if (jarakKm) {
          jarakInput.value = String(jarakKm);
          updatePreview(jarakKm);
        } else {
          jarakInput.value = '';
          updatePreview(0);
        }

        if (lat && lng) {
          setPinnedLocation(parseFloat(lat), parseFloat(lng), {
            skipDistance: Boolean(jarakKm),
            preserveUrl: Boolean(mapsUrl),
          });
          if (mapsUrl && mapsUrlInput) mapsUrlInput.value = mapsUrl;
        } else {
          clearPinnedLocation();
          if (mapsUrl && mapsUrlInput) mapsUrlInput.value = mapsUrl;
        }
      };

      function initMapIfNeeded() {
        if (!mapEl || mapInstance) return;
        if (!window.L) {
          mapEl.innerHTML = '<div class="h-full flex items-center justify-center p-4 text-center text-[11px] text-[#A0AAB9]">Peta interaktif tidak tersedia saat offline. Gunakan tombol <strong class="text-white mx-1">Lokasi Saya</strong> atau tempel link Google Maps di bawah.</div>';
          return;
        }

        const initialLat = latInput && latInput.value ? parseFloat(latInput.value) : STORE_LAT;
        const initialLng = lngInput && lngInput.value ? parseFloat(lngInput.value) : STORE_LNG;

        mapInstance = window.L.map(mapEl, { zoomControl: true }).setView([initialLat, initialLng], 13);
        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
          maxZoom: 19,
          attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors',
        }).addTo(mapInstance);

        // Pin Toko Tuan Parfum
        window.L.circleMarker([STORE_LAT, STORE_LNG], {
          radius: 7,
          color: '#0A0E17',
          weight: 2,
          fillColor: '#C9A227',
          fillOpacity: 1,
        }).addTo(mapInstance).bindPopup('Toko Tuan Parfum (Sungai Bangek)');

        if (latInput && latInput.value && lngInput && lngInput.value) {
          setPinnedLocation(parseFloat(latInput.value), parseFloat(lngInput.value), { skipDistance: Boolean(jarakInput.value), pan: false });
        }

        mapInstance.on('click', (e) => {
          setPinnedLocation(e.latlng.lat, e.latlng.lng, { pan: false });
        });
      }

      // Observe modal visibility so Leaflet resizes properly when opened
      const modalRoot = form.closest('.fixed');
      if (modalRoot) {
        const observer = new MutationObserver(() => {
          if (!modalRoot.classList.contains('hidden')) {
            setTimeout(() => {
              initMapIfNeeded();
              if (mapInstance) mapInstance.invalidateSize();
            }, 120);
          }
        });
        observer.observe(modalRoot, { attributes: true, attributeFilter: ['class'] });
      } else {
        setTimeout(initMapIfNeeded, 120);
      }

      if (gpsBtn) {
        gpsBtn.addEventListener('click', () => {
          if (!navigator.geolocation) {
            if (coordsLabel) coordsLabel.innerHTML = '<span class="text-[#F87171]">Browser tidak mendukung akses lokasi GPS.</span>';
            return;
          }
          gpsBtn.disabled = true;
          const prevHtml = gpsBtn.innerHTML;
          gpsBtn.innerHTML = '<span>Mencari...</span>';
          navigator.geolocation.getCurrentPosition(
            (pos) => {
              gpsBtn.disabled = false;
              gpsBtn.innerHTML = prevHtml;
              initMapIfNeeded();
              setPinnedLocation(pos.coords.latitude, pos.coords.longitude);
            },
            () => {
              gpsBtn.disabled = false;
              gpsBtn.innerHTML = prevHtml;
              if (coordsLabel) coordsLabel.innerHTML = '<span class="text-[#FBBF24]">Izin lokasi ditolak atau gagal. Klik langsung pada peta untuk menentukan lokasi.</span>';
            },
            { enableHighAccuracy: true, timeout: 8000 }
          );
        });
      }

      if (mapsUrlInput) {
        mapsUrlInput.addEventListener('input', () => {
          const val = mapsUrlInput.value.trim();
          const coords = parseCoordsFromMapsUrl(val);
          if (coords) {
            initMapIfNeeded();
            setPinnedLocation(coords.lat, coords.lng, { preserveUrl: true });
          } else if (val && openGmapsLink) {
            openGmapsLink.href = val;
          }
        });
      }

      function recalcFromArea() {
        if (latInput && latInput.value && lngInput && lngInput.value) return;
        const hasArea = (kecInput && kecInput.value.trim() !== '') || (alamatInput && alamatInput.value.trim() !== '');
        if (!hasArea) return;
        const km = estimateKmFromArea(
          alamatInput ? alamatInput.value : '',
          kecInput ? kecInput.value : '',
          kotaInput ? kotaInput.value : ''
        );
        if (!manualEdited || !jarakInput.value) {
          jarakInput.value = String(km);
        }
        updatePreview(jarakInput.value);
      }

      jarakInput.addEventListener('input', () => {
        manualEdited = jarakInput.value.trim() !== '';
        updatePreview(jarakInput.value);
      });

      [kecInput, kotaInput, alamatInput].forEach((el) => {
        if (el) el.addEventListener('input', recalcFromArea);
      });
    });
  });
</script>
