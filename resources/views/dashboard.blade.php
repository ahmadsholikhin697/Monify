<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard BKM Monitoring</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-gray-100 text-gray-800 flex flex-col items-center p-8">

  <!-- Header -->
  <header class="w-full max-w-5xl mb-8 text-center">
    <h1 class="text-3xl font-bold text-indigo-600">BKM MONITORING</h1>
    <p class="text-gray-500">MONITORING INFORMATION SYSTEM</p>
  </header>

  <!-- Form Section -->
  <section class="w-full max-w-5xl bg-white shadow-lg rounded-xl p-6 mb-10">
    <h2 class="text-xl font-semibold text-gray-700 mb-4">Input Laporan</h2>

    <form id="laporanForm" class="space-y-4">

      <!-- Username -->
      <div class="flex items-start space-x-6">
        <div class="flex-1">
          <label class="block text-sm font-medium text-gray-600 mb-1">Username</label>
          <select id="username" 
            class="w-full border border-gray-300 rounded-lg bg-white px-3 py-2 
                  focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition">
            <option value="">Pilih Username</option>
          </select>
        </div>

        <!-- Estate -->
        <div class="flex flex-col">
          <label class="block text-sm font-medium text-gray-600 mb-1">Estate</label>
          <input id="estate" 
                type="text" 
                class="border rounded-lg bg-white px-3 py-2
                        text-l text-gray-800 font-semibold"
                readonly>
        </div>
      </div>

      <!-- BKM Kategori & Estate -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-3">
        <!-- BKM Kategori -->
        <div class="mt-3">
          <label class="block text-sm font-medium text-gray-600 mb-1">BKM Kategori</label>
          <select id="pekerjaan"
            class="w-full border border-gray-300 rounded-lg bg-white px-3 py-2 
                  focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 
                  outline-none transition"
            required>
            <option value="">Pilih Kategori</option>
          </select>
        </div>

        {{-- <div class="mt-3">
          <label class="block text-sm font-medium text-gray-600 mb-1">Kemandoran</label>
          <select id="kemandoran"
            class="w-full border border-gray-300 rounded-lg bg-white px-3 py-2 
                  focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 
                  outline-none transition"
            required>
            <option value="">Pilih Mandor</option>
          </select>
        </div> --}}

      </div>

      <link rel="stylesheet" href="{{ asset('assets/datepicker/flatpickr.min.css') }}">
      <script src="{{ asset('assets/datepicker/flatpickr.min.js') }}"></script>
      
      <!-- Divisi & Tanggal -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-3">
        <!-- Divisi -->
        <div>
          <label class="block text-sm font-medium text-gray-600 mb-1">Divisi</label>
          <select id="divisi"
            class="w-full border border-gray-300 rounded-lg bg-white px-3 py-2
                  focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500
                  outline-none transition">
            <option value="">Pilih Divisi</option>
          </select>
        </div>


        <div class="flex items-end space-x-2">
          <!-- Tanggal -->
          <div class="flex-1">
              <label class="block text-sm font-medium text-gray-600 mb-1">Tanggal BKM</label>
              <input type="date" 
                    id="tanggal" 
                    class="w-full border border-gray-300 rounded-lg bg-white px-3 py-2
                            focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500
                            outline-none transition">
          </div>

          <!-- indikator status -->
          <div class="w-12 flex items-center justify-center" style="margin-top: 24px;">
            <span id="tanggalStatus" 
                  data-exists="false"
                  title="Status pemeriksaan"
                  style="font-size:20px; display:inline-block;">
              <!-- default neutral icon -->
              <span style="color:gray;">●</span>
            </span>
          </div>
        </div>
      </div>

      <!-- Remise Info -->
      <div id="remiseInfo" class="bg-indigo-50 text-indigo-700 p-3 rounded-lg text-center font-medium mt-3">
        Remise akan muncul otomatis setelah pilih tanggal
      </div>
      
      <!-- Tombol dan Lihat Libur Nasional -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-12 mt-3">
        <div class="flex items-center gap-x-8">
        <button type="button" class="inline-flex items-center px-4 py-2 btn btn-info" id="btnLiburNasional">
          <i class="fas fa-calendar-day mr-2"></i> 📅 Lihat Libur Nasional
        </button>

        {{-- <button id="openKemandoran" 
          class="inline-flex items-center px-4 py-2 btn btn-info">
          ➕ Tambah Kemandoran
        </button> --}}
      </div>

        <div class="flex justify-end items-center">
          <button type="button" id="acceptBtn" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
            Accept
          </button>
        </div>
      </div>


    </form>
  </section>

 <!-- === DAFTAR LAPORAN TERBARU === -->
 <section class="w-full max-w-5xl bg-white shadow-lg rounded-xl p-6">
  <div class="flex justify-between items-center mb-4">
    <h2 class="text-lg font-semibold text-gray-700">Daftar Laporan Terbaru</h2>
    
    <div class="flex items-center gap-4">

      <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-2">
              Tanggal Pengecualian (Libur / Tanggal Merah)
          </label>
          <input type="text"
                id="tanggalPengecualian" 
                class="w-full border border-gray-300 rounded-lg bg-white px-3 py-2
                        focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500
                        outline-none transition" 
                placeholder="Pisahkan dengan koma jika lebih dari satu">
      </div>

      <button id="printBtn" title="Cetak" class="p-2 rounded hover:bg-blue-100 transition">
        <img src="/assets/icons/cetak.png" alt="Cetak" class="w-9 h-9">
      </button>

      {{-- <button id="btnExport" title="Export Excel" class="p-2 rounded hover:bg-green-100 transition">
        <img src="/assets/icons/exel.png" alt="Export Excel" class="w-9 h-9">
      </button> --}}

      <button id="btnHapus" title="Hapus" class="p-2 rounded hover:bg-red-100 transition">
        <img src="/assets/icons/hapus.png" alt="Hapus" class="w-9 h-9">
      </button>
    </div>
  </div>


  <table class="w-full border-collapse">
    <thead class="bg-gray-100 text-gray-700">
      <tr>
        <th class="border p-2 text-center">
          <input type="checkbox" id="selectAll" />
        </th>
        <th class="border p-2 text-left">Username</th>
        <th class="border p-2 text-left">Pekerjaan</th>
        <th class="border p-2 text-left">Divisi</th>
        <th class="border p-2 text-left">Tanggal</th>
        <th class="border p-2 text-left">Terima</th>
        <th class="border p-2 text-left">Remise</th>
      </tr>
    </thead>

    <tbody id="laporanList">
      <!-- Data laporan otomatis muncul di sini -->
    </tbody>
  </table>
</section>
<script>

// === Fungsi Load Laporan Terbaru ===
async function loadLaporanTerbaru(username) {
  const laporanList = document.getElementById('laporanList');
  const tanggal = document.getElementById('tanggal')?.value || '';
  const estate = document.getElementById('estate')?.value || '';

  laporanList.innerHTML = `
    <tr>
      <td colspan="7" class="text-center p-3 text-gray-500">Memuat data...</td>
    </tr>
  `;

  try {
    const res = await fetch(`/get-mon-bkm?username=${encodeURIComponent(username)}&tanggal=${encodeURIComponent(tanggal)}`);
    const data = await res.json();

    const laporanArray = Array.isArray(data) ? data : [];

    if (laporanArray.length === 0) {
      laporanList.innerHTML = `
        <tr>
          <td colspan="7" class="text-center p-3 text-gray-400">
            Belum ada laporan untuk tanggal ini
          </td>
        </tr>
      `;
      return;
    }

    // ambil divisi unik dan abaikan kosong
    const kodeDivisiArr = Array.from(
      new Set(laporanArray.map(i => i.divisi).filter(v => v && v.trim() !== ""))
    );

    // fetch nama divisi SECARA SERENTAK dan TUNGGU SELESAI
    const divisiMap = {};
    await Promise.all(
      kodeDivisiArr.map(async (kode) => {
        try {
          const resDiv = await fetch(`/get-nama-divisi/${estate}/${kode}`);
          const d = await resDiv.json();
          divisiMap[kode] = d.nama || "-";
        } catch (err) {
          divisiMap[kode] = "-";
        }
      })
    );

    // setelah divisiMap lengkap → render tabel
    laporanList.innerHTML = "";

    laporanArray.forEach(item => {
      const namaDivisi = divisiMap[item.divisi] || "-";

      const tanggalLaporan = item.tanggal
        ? item.tanggal.split("-").reverse().join("-")
        : "-";

      const tanggalTerima = item.terima
        ? item.terima.split("-").reverse().join("-")
        : "-";

      const row = document.createElement('tr');
      row.innerHTML = `
        <td class="border p-2 text-center">
          <input type="checkbox" class="laporanCheckbox" value="${item.id_auto}" />
        </td>
        <td class="border p-2">${item.nama ?? '-'}</td>
        <td class="border p-2">${item.kategori ?? '-'}</td>
        <td class="border p-2">${namaDivisi}</td>
        <td class="border p-2">${tanggalLaporan}</td>
        <td class="border p-2">${tanggalTerima}</td>
        <td class="border p-2">Remise ${item.remise ?? '-'}</td>
      `;
      laporanList.appendChild(row);
    });

  } catch (err) {
    laporanList.innerHTML = `
      <tr>
        <td colspan="7" class="text-center text-red-500 p-3">
          Gagal memuat data laporan
        </td>
      </tr>
    `;
  }
}

// === Trigger otomatis saat username & tanggal dipilih ===
document.addEventListener('DOMContentLoaded', () => {
  const usernameSelect = document.getElementById('username');
  const tanggalInput = document.getElementById('tanggal');

  async function handleFilterChange() {
    const username = usernameSelect?.value;
    const tanggal = tanggalInput?.value;
    
    // Pastikan dua-duanya sudah diisi
    if (username && tanggal) {
      await loadLaporanTerbaru(username);
    }
  }

  usernameSelect?.addEventListener('change', handleFilterChange);
  tanggalInput?.addEventListener('change', handleFilterChange);
});


/* === Script Utama === */
document.addEventListener('DOMContentLoaded', async () => {
  const usernameSelect = document.getElementById('username');
  const estateInput = document.getElementById('estate');
  const divisiSelect = document.getElementById('divisi');
  const pekerjaanSelect = document.getElementById('pekerjaan');
  const tanggalInput = document.getElementById('tanggal');
  const tanggalTerima = document.getElementById('tanggalTerima');
  const tanggalStatus = document.getElementById('tanggalStatus');
  const remiseInfo = document.getElementById('remiseInfo');
  const acceptBtn = document.getElementById('acceptBtn');
  let currentRemise = '';

  /* === 1. Ambil User === */
  try {
    const resUser = await fetch('/get-users');
    const users = await resUser.json();
    usernameSelect.innerHTML = '<option value="">Pilih Username</option>';
    users.forEach(user => {
      if (user.nama?.trim()) {
        const opt = document.createElement('option');
        opt.value = user.nama;
        opt.textContent = user.nama;
        opt.dataset.estate = user.ESTATE || user.estate || '';
        opt.dataset.ptlokasi = user.PTLOKASI || user.ptlokasi || '';
        usernameSelect.appendChild(opt);
      }
    });
  } catch (e) {
    console.error('Gagal ambil user:', e);
  }

  /* === 2. Ambil Kategori === */
  try {
    const res = await fetch('/get-jenis');
    const data = await res.json();
    pekerjaanSelect.innerHTML = '<option value="">Pilih Kategori</option>';
    data.forEach(item => {
      const id = item.ID ?? item.id;
      const name = item.JENIS ?? item.jenis;
      const opt = document.createElement('option');
      opt.value = id;
      opt.textContent = name;
      pekerjaanSelect.appendChild(opt);
    });
  } catch (err) {
    console.error('Error ambil kategori:', err);
  }

  /* === 3. Saat Username berubah Pilih Divisi === */
  usernameSelect.addEventListener('change', async (e) => {
    const selected = e.target.selectedOptions[0];
    const estate = selected?.dataset.estate || '';
    estateInput.value = estate;
    divisiSelect.innerHTML = '<option value="">Pilih Divisi</option>';

    if (estate) {
      try {
        const resDiv = await fetch(`/get-divisi/${estate}`);
        const divList = await resDiv.json();
        const valid = divList.filter(d => (d.DIVISI ?? d.divisi) && (d.DIVISI ?? d.divisi).trim() !== '--');
        valid.forEach(d => {
          const kode = d.KODE ?? d.kode;
          const namaDiv = d.DIVISI ?? d.divisi;
          const opt = document.createElement('option');
          opt.value = kode;
          opt.textContent = namaDiv;
          divisiSelect.appendChild(opt);
        });
      } catch (err) {
        console.error('Gagal ambil divisi:', err);
      }
    }

    const username = usernameSelect.value;
    if (username) loadLaporanTerbaru(username);
  });


  /* === 4. Hitung Remise Otomatis === */
  tanggalInput.addEventListener('change', function() {
    const tanggal = new Date(this.value);
    if (isNaN(tanggal)) {
      remiseInfo.textContent = 'Remise akan muncul otomatis setelah pilih tanggal';
      currentRemise = '';
      return;
    }
    const info = tanggal.getDate() <= 15 ? 'Remise 1' : 'Remise 2';
    remiseInfo.textContent = info;
    currentRemise = info.replace('Remise ', '');
  });

  /* === 5. Helper Untuk Status === */
  function renderStatus(exists, count) {
    console.log('renderStatus called with:', exists, count, tanggalStatus);
    if (!tanggalStatus) {
      console.error('❌ Elemen tanggalStatus tidak ditemukan di DOM!');
      return;
    }

    tanggalStatus.dataset.exists = exists ? 'true' : 'false';
    if (exists) {
      tanggalStatus.innerHTML = '<span style="color:#dc2626;">❌</span>'; // merah silang
      tanggalStatus.title = `Sudah ada (${count}) record.`;
    } else {
      tanggalStatus.innerHTML = '<span style="color:#16a34a;">✅</span>'; // hijau centang
      tanggalStatus.title = 'Belum ada record (aman untuk disimpan).';
    }
  }

  // fungsi cek ke server
  async function checkExists() {
    const divisi = divisiSelect?.value;
    const pekerjaan = pekerjaanSelect?.value;
    const tanggal = tanggalInput?.value;

    // jika salah satu belum terisi, tampilkan neutral
    if (!divisi || !pekerjaan || !tanggal) {
      tanggalStatus.dataset.exists = 'false';
      tanggalStatus.innerHTML = '<span style="color:gray;">●</span>';
      tanggalStatus.title = 'Lengkapi divisi, kategori, dan tanggal untuk pemeriksaan.';
      return;
    }

    try {
      const estate = document.getElementById('estate').value;
      const divisi = document.getElementById('divisi').value;
      const pekerjaan = document.getElementById('pekerjaan').value;
      const tanggal = document.getElementById('tanggal').value;

      const params = new URLSearchParams({ estate, divisi, pekerjaan, tanggal });
      const res = await fetch(`/check-mon-bkm?${params.toString()}`, {
        method: 'GET',
        headers: { 'Accept': 'application/json' }
      });

      if (!res.ok) {
        // treat as non-exists but log
        console.error('checkExists failed', res.statusText);
        tanggalStatus.innerHTML = '<span style="color:orange;">?</span>';
        tanggalStatus.title = 'Gagal memeriksa status (cek koneksi).';
        return;
      }

      const data = await res.json();
      renderStatus(data.exists, data.count ?? 0);
    } catch (err) {
      console.error(err);
      tanggalStatus.innerHTML = '<span style="color:orange;">?</span>';
      tanggalStatus.title = 'Error saat memeriksa.';
    }
  }

  // panggil check saat salah satu field berubah
  if (divisiSelect) divisiSelect.addEventListener('change', checkExists);
  if (pekerjaanSelect) pekerjaanSelect.addEventListener('change', checkExists);
  if (tanggalInput) tanggalInput.addEventListener('change', checkExists);

  // juga cek sekali saat load (jika sudah ada nilai)
  checkExists();

  /* === 6. Cetak Laporan BKM === */ 
  document.getElementById('printBtn').addEventListener('click', () => {
    const usernameSelect = document.getElementById('username');
    const selectedOption = usernameSelect.options[usernameSelect.selectedIndex];
    const estate = selectedOption?.dataset.estate || '';

    if (!estate) {
      alert('⚠️ Harap pilih username terlebih dahulu.');
      return;
    }

    const tanggalInput = document.getElementById('tanggal').value;
    if (!tanggalInput) {
      alert('⚠️ Harap pilih tanggal terlebih dahulu untuk menentukan remise!');
      return;
    }

    // 🔹 Ambil input pengecualian (misal: 16,17,18)
    const pengecualianInput = document.getElementById('tanggalPengecualian').value.trim();
    const pengecualian = pengecualianInput
      ? pengecualianInput
          .split(',')
          .map(t => t.trim())
          .filter(t => t !== '')
          .join(',')
      : '';

    const tanggal = new Date(tanggalInput);
    const periode = `${tanggal.getFullYear()}${String(tanggal.getMonth() + 1).padStart(2, '0')}`;
    const remise = tanggal.getDate() <= 15 ? 1 : 2;

    // 🔹 Sertakan pengecualian di URL kalau ada
    let url = `/print-mon-bkm?estate=${encodeURIComponent(estate)}&periode=${encodeURIComponent(periode)}&remise=${encodeURIComponent(remise)}`;
    if (pengecualian) {
      url += `&pengecualian=${encodeURIComponent(pengecualian)}`;
    }

    // 🔹 Buka tab baru dengan parameter lengkap
    window.open(url, '_blank');
  });

  /* === 7. Export ke Excel === */
  // document.getElementById('btnExport').addEventListener('click', () => {
  //   const usernameSelect = document.getElementById('username');
  //   const selectedOption = usernameSelect.options[usernameSelect.selectedIndex];
  //   const estate = selectedOption?.dataset.estate || '';

    // if (!estate) {
    //   alert('⚠️ Harap pilih username terlebih dahulu.');
    //   return;
    // }

    // const tanggalInput = document.getElementById('tanggal').value;
    // if (!tanggalInput) {
    //   alert('⚠️ Harap pilih tanggal terlebih dahulu!');
    //   return;
    // }

    //const tanggal = new Date(tanggalInput);
    //const periode = `${tanggal.getFullYear()}${String(tanggal.getMonth() + 1).padStart(2, '0')}`;
    //const remise = tanggal.getDate() <= 15 ? 1 : 2;

    //const pengecualianInput = document.getElementById('tanggalPengecualian').value.trim();

    //const url = `/export-mon-bkm?estate=${encodeURIComponent(estate)}&periode=${encodeURIComponent(periode)}&remise=${encodeURIComponent(remise)}&pengecualian=${encodeURIComponent(pengecualianInput)}`;

    //window.open(url, '_blank');
  });

  /* === Simpan Data === */
  document.addEventListener("DOMContentLoaded", () => {

      const acceptBtn = document.getElementById('acceptBtn');
      const remiseInfo = document.getElementById('remiseInfo'); 
      const tanggalInput = document.getElementById('tanggal');

      let currentRemise = null;

      tanggalInput.addEventListener("change", () => {
          const tanggalVal = tanggalInput.value;
          if (!tanggalVal) {
              remiseInfo.textContent = "Remise -";
              currentRemise = null;
              return;
          }

          const tgl = Number(tanggalVal.substring(8, 10));
          currentRemise = tgl <= 15 ? 1 : 2;
          remiseInfo.textContent = `Remise ${currentRemise}`;
      });

      acceptBtn.addEventListener('click', async () => {
        console.log("✅ Tombol Accept diklik");

        const usernameSelect = document.getElementById('username'); 
        const estateInput = document.getElementById('estate');
        const divisiSelect = document.getElementById('divisi');
        const pekerjaanSelect = document.getElementById('pekerjaan');

        const username = usernameSelect.value;
        const selectedOption = usernameSelect.options[usernameSelect.selectedIndex];
        const ptlokasi = selectedOption?.dataset.ptlokasi || '';
        const estate = estateInput.value.trim();
        const divisi = divisiSelect.value.trim();
        const pekerjaan = pekerjaanSelect.value;
        const tanggal = tanggalInput.value;
        const remise = currentRemise;

        // VALIDASI
        if (!username || !estate || !divisi || !tanggal || !pekerjaan) {
            alert('⚠️ Harap isi Username, Estate, Kategori, Divisi, dan Tanggal terlebih dahulu!');
            return;
        }

        if (!remise) {
            alert('⚠️ Harap pilih tanggal terlebih dahulu agar remise terisi otomatis!');
            return;
        }

        const periode = tanggal.replace(/-/g, '').slice(0, 6);
        const terima_cek = 'Y';
        const input_cek = 'T';

        try {
            // === TANGGAL TERIMA (DARI DEVICE) ===
            const today = new Date();
            const tanggalTerimaDevice = today.toISOString().split('T')[0];

            // === SIMPAN DATA ===
            const res = await fetch('/save-mon-bkm', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    nama: username,
                    ptlokasi,
                    estate,
                    divisi,
                    tanggal,
                    remise: Number(remise),
                    pekerjaan: Number(pekerjaan),
                    periode,
                    terima: tanggalTerimaDevice,
                    input: tanggalTerimaDevice,
                    terima_cek,
                    input_cek
                })
            });

            const result = await res.json();
            console.log("Respon backend:", result);

            if (result.success) {
                alert('✅ Data berhasil disimpan');
                remiseInfo.textContent = `Remise ${currentRemise}`;
                loadLaporanTerbaru(username);
            } else {
                alert('❌ Gagal menyimpan data');
                console.log(result);
            }

        } catch (err) {
            console.error('Error saat menyimpan data:', err);
            alert('❌ Terjadi kesalahan saat menyimpan data.');
        }
    });
  });

  // === FUNGSI SELECT ALL DAN INDIVIDU ===
  document.addEventListener('change', function (e) {
    if (e.target.id === 'selectAll') {
      const checked = e.target.checked;
      document.querySelectorAll('.laporanCheckbox').forEach(cb => cb.checked = checked);
    }

    if (e.target.classList.contains('laporanCheckbox')) {
      const all = document.querySelectorAll('.laporanCheckbox');
      const allChecked = Array.from(all).every(cb => cb.checked);
      document.getElementById('selectAll').checked = allChecked;
    }
  });

  // === HAPUS DATA TERPILIH ===
  document.getElementById('btnHapus').addEventListener('click', async () => {
    const selected = Array.from(document.querySelectorAll('.laporanCheckbox:checked')).map(cb => cb.value.toString());

    if (selected.length === 0) {
      alert('⚠️ Pilih data yang ingin dihapus terlebih dahulu!');
      return;
    }

    if (!confirm(`Yakin ingin menghapus ${selected.length} laporan?`)) return;

    try {
      const res = await fetch('/delete-mon-bkm', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ ids: selected })
      });

      const result = await res.json();
      console.log('Response hapus:', result);

      if (result.success) {
        alert('✅ Data berhasil dihapus!');
        loadLaporanTerbaru(document.getElementById('username').value);
      } else {
        alert('❌ Gagal menghapus data: ' + (result.message || ''));
      }
    } catch (err) {
      console.error('Error saat hapus data:', err);
      alert('❌ Terjadi kesalahan saat menghapus data.');
    }
  });
</script>


<!----POP UP LIBUR NASIONAL---->
<script>
  document.addEventListener("DOMContentLoaded", function () {

      const modalLibur = document.getElementById("modalLiburnas");
      const btnOpen = document.getElementById("btnLiburNasional");
      const btnClose = document.getElementById("closeLiburnas");
      const filterTahun = document.getElementById("filterTahun");

      if (!modalLibur || !btnOpen || !btnClose) return;

      // Open modal → load semua data
      btnOpen.addEventListener("click", () => {
          modalLibur.classList.remove("hidden");
          loadLiburnas();   // Load tanpa filter
      });

      // Close modal
      btnClose.addEventListener("click", () => modalLibur.classList.add("hidden"));

      // Reload data saat filter tahun berubah
      filterTahun.addEventListener("change", () => {
          loadLiburnas(filterTahun.value);
      });

      // LOAD DATA
      function loadLiburnas(tahun = "") {
          let url = "/liburnasional";
          if (tahun) url += `?tahun=${tahun}`;

          fetch(url)
              .then(res => res.json())
              .then(data => {
                  const tbody = document.getElementById("tbodyLiburnas");
                  tbody.innerHTML = "";

                  // Isi dropdown tahun (sekali saja)
                  fillTahunDropdown(data);

                  data.forEach((item, index) => {
                      tbody.innerHTML += `
                          <tr class="border-b">
                              <td class="p-2 border text-center">${index + 1}</td>
                              <td class="p-2 border text-center">${item.tanggal}</td>
                              <td class="p-2 border">${item.info}</td>
                          </tr>
                      `;
                  });
              })
              .catch(err => console.error(err));
      }

      // ISI DROPDOWN TAHUN (tanpa duplicate)
      function fillTahunDropdown(data) {
          let tahunSet = new Set();

          data.forEach(item => {
              tahunSet.add(item.tahun);
          });

          // Hanya tambah tahun jika dropdown masih default
          if (filterTahun.options.length === 1) {
              Array.from(tahunSet)
                  .sort((a, b) => b - a) // descending
                  .forEach(tahun => {
                      filterTahun.innerHTML += `<option value="${tahun}">${tahun}</option>`;
                  });
          }
      }
  });
</script>

<div id="modalLiburnas"
    class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">

    <div class="bg-white rounded-xl shadow-xl p-6 w-full max-w-2xl">
        <h2 class="text-xl font-bold mb-4">Daftar Libur Nasional</h2>

        <div class="overflow-y-auto max-h-96 border rounded">
          <!-- FILTER TAHUN -->
          <div class="mb-3">
              <select id="filterTahun" class="border p-2 rounded w-full">
                  <option value="">Pilih Tahun</option>
              </select>
          </div>

            <!-- TABLE -->
            <table class="w-full border-collapse">
                <thead>
                    <tr class="bg-gray-100 border-b">
                        <th class="p-2 border">No</th>
                        <th class="p-2 border">Tanggal Libur Nasional</th>
                        <th class="p-2 border">Keterangan</th>
                    </tr>
                </thead>
                <tbody id="tbodyLiburnas"></tbody>
            </table>
        </div>

        <div class="flex justify-end mt-5">
            <button id="closeLiburnas" class="px-4 py-2 bg-gray-300 rounded">Tutup</button>
        </div>
    </div>

</div>

{{-- <!--====DropDown Kemandoran-->
<script>
// 1. Fungsi untuk load kemandoran berdasarkan estate
function loadKemandoran() {
    let estate = document.getElementById("estate").value;

    // jika estate kosong tidak usah query
    if (!estate) return;

    fetch(`/api/kemandoran?estate=${estate}`)
        .then(res => res.json())
        .then(data => {
            let select = document.getElementById("kemandoran");
            select.innerHTML = `<option value="">Pilih Mandor</option>`;

            data.forEach(item => {
                select.innerHTML += `
                    <option value="${item.kode}">${item.nama}</option>
                `;
            });
        })
        .catch(err => console.error("Gagal memuat kemandoran:", err));
}


// 2. Jalankan loadKemandoran() ketika ESTATE berubah
document.getElementById("estate").addEventListener("change", loadKemandoran);


// 3. ESTATE biasanya diisi otomatis saat username berubah
//    Maka loadKemandoran() harus dipanggil dari sini juga
document.getElementById("username").addEventListener("change", function () {
    // Ambil attribute estate dari option
    const selected = this.selectedOptions[0];
    const estate = selected.dataset.estate || "";

    // Isi nilai estate ke textbox
    document.getElementById("estate").value = estate;

    // Setelah estate terisi → panggil loadKemandoran()
    loadKemandoran();
});

  </script>

  <!-- MODAL TAMBAH KEMANDORAN — SEMUA SUDAH BENAR -->
  <div id="modalKemandoran"
      class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">

    <div class="bg-white rounded-xl shadow-xl p-6 w-full max-w-lg">
      <h2 class="text-xl font-bold mb-4">Tambah Kemandoran</h2>

      <div class="space-y-3">
        <input id="modal_kode" class="w-full border p-2 rounded" placeholder="Kode">
        <input id="modal_nama" class="w-full border p-2 rounded" placeholder="Nama">
        <input id="modal_divisi" class="w-full border p-2 rounded" placeholder="Divisi">
        <input id="modal_jenis" class="w-full border p-2 rounded" placeholder="Jenis">
        <input id="modal_ptlokasi" class="w-full border p-2 rounded" placeholder="PT Lokasi">
        <input id="modal_estate" class="w-full border p-2 rounded" placeholder="Estate">
      </div>

      <div class="flex justify-end gap-3 mt-5">
        <button id="closeModal" class="px-4 py-2 bg-gray-300 rounded">Tutup</button>
        <button id="saveKemandoran" class="px-4 py-2 bg-blue-600 text-white rounded">Simpan</button>
      </div>
    </div>

  </div>


  <script>
  // BUTTON OPEN
  const modal = document.getElementById("modalKemandoran");

document.getElementById("openKemandoran").addEventListener("click", () => {
    modal.classList.remove("hidden");
});

document.getElementById("closeModal").addEventListener("click", () => {
    modal.classList.add("hidden");
});

  // BUTTON SAVE
  document.getElementById("saveKemandoran").addEventListener("click", async function () {
      const data = {
          kode: document.getElementById("modal_kode").value.trim(),
          nama: document.getElementById("modal_nama").value.trim(),
          divisi: document.getElementById("modal_divisi").value.trim(),
          jenis: document.getElementById("modal_jenis").value.trim(),
          ptlokasi: document.getElementById("modal_ptlokasi").value.trim(),
          estate: document.getElementById("modal_estate").value.trim(),
      };

      if (!data.kode || !data.nama) {
          alert("Kode dan Nama wajib diisi!");
          return;
      }

      const res = await fetch("/insert-kemandoran", {
          method: "POST",
          headers: {
              "Content-Type": "application/json",
              "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
          },
          body: JSON.stringify(data)
      });

      const result = await res.json();

      if (result.success) {
          alert("Berhasil disimpan!");
          document.getElementById("modalKemandoran").classList.add("hidden");
      } else {
          alert("Gagal menyimpan!");
      }
  });
  </script> --}}

  <!-- Footer -->
  <div class="flex items-center mt-6">
      <h6 class="text-sm font-medium text-gray-600 mr-2">Created by Ahmad Sholikhin</h6>
  </div>

</body>
</html>