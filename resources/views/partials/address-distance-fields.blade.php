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
         placeholder="Otomatis dari kecamatan atau isi manual (km)"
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

    function estimateKm(alamat, kecamatan, kota) {
      const text = `${alamat || ''} ${kecamatan || ''}`.toLowerCase();
      const city = (kota || '').toLowerCase();
      for (const [area, km] of AREA_DISTANCES) {
        if (text.includes(area)) return km;
      }
      return (!city || city.includes('padang')) ? 10 : 20;
    }

    document.querySelectorAll('.tp-addr-jarak').forEach((jarakInput) => {
      const form = jarakInput.closest('form');
      if (!form) return;

      const kecInput = form.querySelector('.tp-addr-kecamatan');
      const kotaInput = form.querySelector('.tp-addr-kota');
      const alamatInput = form.querySelector('textarea[name="alamat_lengkap"]');
      const previewEl = form.querySelector('.tp-addr-ongkir-preview');
      let manualEdited = false;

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

      function recalcFromArea() {
        const hasArea = (kecInput && kecInput.value.trim() !== '') || (alamatInput && alamatInput.value.trim() !== '');
        if (!hasArea) return;
        const km = estimateKm(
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
