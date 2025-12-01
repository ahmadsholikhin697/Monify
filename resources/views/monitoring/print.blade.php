<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Print Monitoring BKM</title>
  <style>
    @page {
      size: A4 landscape;
      margin: 8px;
    }

    body {
      font-family: "Times New Roman", serif;
      margin: 8px;
      font-size: 11px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 6px;
      table-layout: auto;
    }

    th, td {
      border: 1px solid #000;
      padding: 2px 4px;
      text-align: center;
      word-wrap: break-word;
    }

    th {
      background: #d6eefc;
      font-size: 11px;
    }

    td {
      font-size: 11px;
    }

    @media print {
      * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
      }

      html, body {
        zoom: 1.03;
      }

      table {
        margin-top: 4px;
      }
    }

    .no-border {
      border: none !important;
    }
  </style>

</head>
<body>
@php
  // Gunakan nilai dari controller langsung
  $start = $start ?? ($remise == 1 ? 1 : 16);
  $end = $end ?? ($remise == 1 ? 15 : 31);
  $totalTanggal = $end - $start + 1;

  // Pisahkan nama ADM kalau lebih dari satu
  $admList = explode(' ', $penanggungJawab->ttd_adm_nama ?? '');
  $adm1 = trim($admList[0] ?? '-');
  $adm2 = trim($admList[1] ?? ($penanggungJawab->ttd_adm_nama_2 ?? '-'));
@endphp


  <div style="display:flex; align-items:center; gap:10px; font-weight:bold; font-size:10px;">
    <!-- LOGO -->
    <img src="/assets/icons/KSKgroup.png" style="width:50px;"
         style="width:50px; height:auto;">

    <!-- TEKS NAMA PT & ESTATE -->
    <div style="text-align:left;">
        <p style="font-size:15px; font-weight:bold; margin:0;">
            PT. Kalimantan Sawit Kusuma
        </p>
        <span style="font-style:italic;">
            {{ $namaEstate }}
        </span>
    </div>
</div>

  <p style="text-align:center; font-size:20px; font-weight:bold; margin:0;">MONITORING PENERIMAAN BKM DARI DIVISI</p>
  <p style="font-size:12px; margin:0;">Periode: {{ $periode }} &nbsp;&nbsp; Remise: {{ $remise }}</p>

  <table>
    <thead>
      <tr>
        <th rowspan="2">No.</th>
        <th rowspan="2">Divisi</th>
        <th rowspan="2">Pekerjaan</th>
        <th colspan="{{ $totalTanggal }}">Tanggal Deadline</th>
        <th rowspan="2" style="width:70px; text-align:center;">Jumlah BKM</th>
        <th rowspan="2">Jlh BKM<br>Terlambat</th>
        <th rowspan="2">Tgl Terlambat BKM</th>
      </tr>
      <tr>
        @for ($i = $start; $i <= $end; $i++)
          <th>{{ sprintf('%02d', $i) }}</th>
        @endfor
      </tr>
    </thead>

    <tbody>
      @foreach ($data as $index => $row)
          @php
          $jumlahBkm = 0; // Counter Jumlah BKM
          $tglBkmTerlambat = [];
          @endphp
          <tr>
              <td>{{ $index + 1 }}</td>
              <td>{{ $row->divisi_nama ?? $row->divisi }}</td>
              <td>{{ $row->pekerjaan_nama ?? $row->pekerjaan }}</td>

              @for ($i = $start; $i <= $end; $i++)
                  @php
                      // nama kolom dinamis & nilai input
                      $field = 'terima_' . sprintf('%02d', $i);
                      $val = $row->$field ?? null;

                        if (!empty($val)) {
                          $jumlahBkm++;
                        }

                      // ================================
                      // PARSE PERIODE (FIX FORMAT YYYYMM)
                      // ================================
                      $periodeRaw = trim($periode);

                      // Jika formatnya YYYYMM (contoh: 202510)
                      if (preg_match('/^\d{6}$/', $periodeRaw)) {
                          $tahun = (int) substr($periodeRaw, 0, 4);
                          $bulanAngka = (int) substr($periodeRaw, 4, 2);

                      } else {
                          // Jika formatnya "NOVEMBER 2025"
                          $parts = explode(' ', strtoupper($periodeRaw));
                          $bulanNama = $parts[0] ?? '';
                          $tahun = isset($parts[1]) ? (int)$parts[1] : now()->year;

                          $bulanMap = [
                              'JANUARI'=>1,'FEBRUARI'=>2,'MARET'=>3,'APRIL'=>4,'MEI'=>5,'JUNI'=>6,
                              'JULI'=>7,'AGUSTUS'=>8,'SEPTEMBER'=>9,'OKTOBER'=>10,'NOVEMBER'=>11,'DESEMBER'=>12,
                          ];

                          $bulanAngka = $bulanMap[$bulanNama] ?? now()->month;
                      }

                      // tanggal kerja (deadline base)
                      $tglKerja = new DateTime("{$tahun}-{$bulanAngka}-{$i}");
                      $tglKerjaStr = $tglKerja->format('Y-m-d');

                      // helper closures
                      $isMinggu = fn($d) => $d->format('w') == 0; // 0 = Sunday
                      $isLibur = fn($d) => in_array($d->format('Y-m-d'), $liburNasional ?? []);
                      $isLiburOrMinggu = fn($d) => $isMinggu($d) || $isLibur($d);
                  @endphp

                  <td>{{ $val ?? ' ' }}</td>

                  @if (!in_array($i, $pengecualian ?? []))
                      @if ($val)
                          @php
                              // ================================
                              // 0) TANGGAL PEKERJAAN (TIDAK DIGESER)
                              // ================================
                              $tglPekerjaan = new DateTime("{$tahun}-{$bulanAngka}-{$i}");

                              // Libur list
                              $liburList = $liburNasional ?? [];

                              // Fungsi hari libur / minggu
                              $isLiburOrMinggu = function ($d) use ($liburList) {
                                  return $d->format('N') == 7 || in_array($d->format('Y-m-d'), $liburList);
                              };

                              // ================================
                              // 1) TGL INPUT
                              // ================================
                              $hariInput = (int) ltrim((string)$val, '0');

                              try {
                                  $tglInput = new DateTime("{$tahun}-{$bulanAngka}-{$hariInput}");

                                  // Jika input lebih kecil → masuk bulan selanjutnya
                                  if ($hariInput < (int)$tglPekerjaan->format('d')) {
                                      $tglInput->modify('+1 month');
                                  }

                              } catch (\Exception $e) {
                                  $tglInput = clone $tglPekerjaan;
                              }

                              // ================================
                              // 2) TENTUKAN H+
                              // ================================
                              $pekerjaan = strtoupper($row->pekerjaan_nama ?? $row->pekerjaan ?? '');

                              if ($pekerjaan === 'PERAWATAN') {
                                  $hPlus = 1;
                              } elseif ($pekerjaan === 'PANEN') {
                                  $hPlus = 2;
                              } else {
                                  $hPlus = 1;
                              }

                              // ================================
                              // 3) HITUNG DEADLINE (HARI KERJA)
                              // ================================
                              $tglDeadline = clone $tglPekerjaan;
                              $count = 0;
                              $maxIter = 120;
                              $iter = 0;

                              while ($count < $hPlus && $iter < $maxIter) {
                                  $iter++;
                                  $tglDeadline->modify('+1 day');

                                  if (!$isLiburOrMinggu($tglDeadline)) {
                                      $count++;
                                  }
                              }

                              // Pastikan deadline final bukan hari libur/minggu
                              while ($isLiburOrMinggu($tglDeadline)) {
                                  $tglDeadline->modify('+1 day');
                              }

                              // ================================
                              // 4) TOLERANSI:
                              // INPUT DI TGL LIBUR / MINGGU = TIDAK TERLAMBAT
                              // ================================
                              if ($isLiburOrMinggu($tglInput)) {
                                  $isLate = false;
                              } else {
                                  $isLate = $tglInput > $tglDeadline;
                              }

                              if ($isLiburOrMinggu($tglInput)) {
                                  $isLate = false;
                              } else {
                                  $isLate = $tglInput > $tglDeadline;
                              }


                              // ================================
                              // 5) SIMPAN TGL TERLAMBAT
                              // ================================
                              if ($isLate) {
                                  $tglBkmTerlambat[] = $i;
                              }
                          @endphp
                      @endif
                  @endif
              @endfor

              <td style="width:70px; text-align:center;">{{ $jumlahBkm ?: '-' }}</td>
              <td>{{ count($tglBkmTerlambat) ?: '-' }}</td>
              <td>{{ count($tglBkmTerlambat) ? implode(', ', $tglBkmTerlambat) : '-' }}</td>
          </tr>
      @endforeach
    </tbody>
  </table>


  <table class="no-border" style="width:100%; text-align:center; margin: 0;">
    <div style="text-align:right; padding-top:20px; padding-right:160px; margin: 0;">
      Balai Riam, {{ $tanggalCetak }}
    </div>

    <tr class="no-border">
      <td class="no-border" style="width:20%;">Diperiksa,</td>
      <td class="no-border" colspan="2" style="width:13%;">Dibuat,</td>
    </tr>

    <tr class="no-border" style="height:75px;"></tr>

    @php
        $estateCode = strtoupper(trim($namaEstate ?? ''));

        // Ambil dari controller (sudah benar karena kamu ambil yang spesifik per estate)
        $astNama  = trim($penanggungJawab->ttd_ast_nama ?? '-');
        $astJab   = trim($penanggungJawab->ttd_ast_jab ?? 'Finance Div. Head');

        $adm1Nama = trim($penanggungJawab->ttd_adm_nama ?? '-');
        $adm1Jab  = trim($penanggungJawab->ttd_adm_jab ?? 'Finance Opr. Div. Staff');

        $adm2Nama = trim($penanggungJawab->ttd_adm_nama_2 ?? '-');
        $adm2Jab  = trim($penanggungJawab->ttd_adm_jab_2 ?? 'Finance Opr. Div. Staff');
    @endphp

    {{-- 🟦 KHUSUS BBL → cuma 1 ADM --}}
    @if ($estateCode === 'BBL')
        <tr class="no-border">
            @if ($astNama !== '-' && $astNama !== '')
                <td class="no-border" style="width:20%; text-align:center;">
                    <b>{{ $astNama }}</b><br>
                    {{ $astJab }}
                </td>
            @endif

            <td class="no-border" colspan="2" style="width:20%; text-align:center;">
                <b>{{ $adm1Nama }}</b><br>
                {{ $adm1Jab }}
            </td>
        </tr>
    @else
    {{-- 🟩 ESTATE LAIN (selalu 2 ADM) --}}
        <tr class="no-border">
            {{-- AST --}}
            @if ($astNama !== '-' && $astNama !== '')
                <td class="no-border" style="width:40%; text-align:center;">
                    <b>{{ $astNama }}</b><br>
                    {{ $astJab }}
                </td>
            @endif

            {{-- ADM 1 --}}
            <td class="no-border" style="width:15%; text-align:center;">
                <b>{{ $adm1Nama }}</b><br>
                {{ $adm1Jab }}
            </td>

            {{-- ADM 2 --}}
            <td class="no-border" style="width:15%; text-align:center;">
                <b>{{ $adm2Nama }}</b><br>
                {{ $adm2Jab }}
            </td>
        </tr>
    @endif
  </table>

  <script>window.print();</script>
</body>
</html>