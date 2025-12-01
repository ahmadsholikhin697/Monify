<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Carbon\Carbon;

class PrintController extends Controller
{
    // =============================
    // === PRINT MONITORING DATA ===
    // =============================
    public function printMonBkm(Request $request)
    {
        $estate = $request->estate;
        $periode = $request->periode;
        $remise = $request->remise;
        $pengecualianInput = $request->query('pengecualian');

        // Ambil pengecualian dari query (?pengecualian=17,18,21)
        $pengecualian = collect(explode(',', $pengecualianInput ?? ''))
            ->map(fn($t) => (int) trim($t))
            ->filter()
            ->values()
            ->toArray();

        // Ambil data utama
        $data = DB::connection('server_ksk')
            ->table('FIS_MON_BKM')
            ->where('ESTATE', $estate)
            ->where('PERIODE', $periode)
            ->where('REMISE', $remise)
            ->orderBy('DIVISI')
            ->get();

        // Referensi
        $divisiMap = DB::connection('server_ksk')
            ->table('MASTER_DIVISI')
            ->where('ESTATEID', $estate)
            ->pluck('divisi', 'kode');

        $jenisMap = DB::connection('server_ksk')
            ->table('AIS_JENIS')
            ->pluck('jenis', 'id');

        // Nama estate
        $namaEstate = DB::connection('server_ksk')
            ->table('MASTER_ESTATE')
            ->where('ESTATEID', $estate)
            ->value('NAMA') ?? $estate;

        // Ambil tanggal libur nasional (konversi ke YYYY-MM-DD) - unik & terurut
        $liburNasional = DB::connection('server_ksk')
            ->table('HRD_LIBURNASIONAL')
            ->select(DB::raw("TO_CHAR(CAST(TGLLIBUR AS DATE), 'YYYY-MM-DD') AS tanggal"))
            ->pluck('tanggal')
            ->unique()
            ->values()
            ->toArray();

        // Ambil semua penanggung jawab per estate
        $penanggungJawabList = DB::connection('server_ksk')
            ->table('MON_USER')
            ->where('ESTATE', $estate)
            ->select('ttd_ast_nama', 'ttd_adm_nama', 'ttd_adm_nama_2', 'kode')
            ->get()
            ->filter(fn($row) => !empty($row->kode));

        // AST
        $astNama = $penanggungJawabList->pluck('ttd_ast_nama')
            ->filter(fn($v) => $v && $v !== '-')
            ->unique()
            ->implode(' ') ?: '-';

        // ADM 1
        $adm1Nama = $penanggungJawabList->pluck('ttd_adm_nama')
            ->filter(fn($v) => $v && $v !== '-')
            ->unique()
            ->implode(' ') ?: '-';

        // ADM 2
        $adm2Nama = $penanggungJawabList->pluck('ttd_adm_nama_2')
            ->filter(fn($v) => $v && $v !== '-')
            ->unique()
            ->implode(' ') ?: '-';

        $penanggungJawab = (object)[
            'ttd_ast_nama' => $astNama,
            'ttd_adm_nama' => $adm1Nama,
            'ttd_adm_nama_2' => $adm2Nama
        ];

        // Map data & label pekerjaan
        $data = $data->map(function ($row) use ($divisiMap, $jenisMap) {
            $row->divisi_nama = $divisiMap[$row->divisi] ?? $row->divisi;
            $row->pekerjaan_nama = $jenisMap[$row->pekerjaan] ?? $row->pekerjaan;

            if (strtoupper($row->pekerjaan_nama ?? '') === 'RAWAT') {
                $row->pekerjaan_nama = 'PERAWATAN';
            }

            $namaPekerjaan = strtoupper($row->pekerjaan_nama ?? '');
            $row->h_plus = match ($namaPekerjaan) {
                'PANEN' => 2,
                'PERAWATAN' => 1,
                default => 0,
            };

            return $row;
        });

        // Urutan pekerjaan
        $orderMap = [
            'PERAWATAN' => 1,
            'PANEN' => 2,
            'BIBITAN' => 3,
            'UMUM' => 4,
        ];

        $data = $data->sort(function ($a, $b) use ($orderMap) {
            $katA = $orderMap[strtoupper($a->pekerjaan_nama ?? '')] ?? 99;
            $katB = $orderMap[strtoupper($b->pekerjaan_nama ?? '')] ?? 99;
            if ($katA !== $katB) return $katA <=> $katB;
            return strcmp($a->divisi_nama, $b->divisi_nama);
        })->values();

        // periode -> jumlah hari & tgl cetak
        $bulanMap = [
            'JANUARI' => 1, 'FEBRUARI' => 2, 'MARET' => 3, 'APRIL' => 4,
            'MEI' => 5, 'JUNI' => 6, 'JULI' => 7, 'AGUSTUS' => 8,
            'SEPTEMBER' => 9, 'OKTOBER' => 10, 'NOVEMBER' => 11, 'DESEMBER' => 12,
        ];

        $parts = explode(' ', strtoupper(trim($periode)));
        $bulanNama = $parts[0] ?? null;
        $tahun = isset($parts[1]) ? (int) $parts[1] : now()->year;
        $bulanAngka = $bulanMap[$bulanNama] ?? now()->month;

        Carbon::setLocale('id');
        setlocale(LC_TIME, 'id_ID.UTF-8');
        $tanggalCetak = now()->translatedFormat('d F Y');

        // logging
        Log::info("Penanggung jawab untuk estate {$estate}: " . json_encode($penanggungJawab));
        Log::info("Tanggal libur nasional: " . json_encode($liburNasional));

        return view('monitoring.print', compact(
            'data', 'estate', 'namaEstate', 'periode', 'remise',
            'tanggalCetak', 'pengecualian', 'penanggungJawab', 'liburNasional'
        ));
    }

    // ====================================
    // === EXPORT EXCEL MONITORING DATA ===
    // ====================================
    public function exportMonBkm(Request $request)
    {
        $estate = $request->estate;
        $periode = $request->periode;
        $remise = $request->remise;
        $pengecualianInput = $request->query('pengecualian');

        $namaEstate = DB::connection('server_ksk')
            ->table('MASTER_ESTATE')
            ->where('ESTATEID', $estate)
            ->value('NAMA') ?? $estate;

        // === Ambil tanggal libur nasional (konversi dari TIMESTAMP ke YYYY-MM-DD) ===
        $liburNasional = DB::connection('server_ksk')
            ->table('HRD_LIBURNASIONAL')
            ->select(DB::raw("TO_CHAR(CAST(TGLLIBUR AS DATE), 'YYYY-MM-DD') AS tanggal"))
            ->pluck('tanggal')
            ->toArray();

        $penanggungJawabList = DB::connection('server_ksk')
            ->table('MON_USER')
            ->where('ESTATE', $estate)
            ->select(
                'ttd_ast_nama', 'ttd_adm_nama', 'ttd_adm_nama_2',
                'ttd_ast_jab', 'ttd_adm_jab', 'ttd_adm_jab_2'
                )
            ->get();

        // Ambil nama unik & valid
        $ttd_ast = $penanggungJawabList->pluck('ttd_ast_nama')->filter(fn($v) => $v && $v !== '-')->unique()->values();
        $ttd_adm = $penanggungJawabList->pluck('ttd_adm_nama')->filter(fn($v) => $v && $v !== '-')->unique()->values();
        $ttd_adm2 = $penanggungJawabList->pluck('ttd_adm_nama_2')->filter(fn($v) => $v && $v !== '-')->unique()->values();

        // Ambil jabatan sesuai nama
        $jab_ast = $penanggungJawabList->pluck('ttd_ast_jab')->filter(fn($v) => $v && $v !== '-')->unique()->values();
        $jab_adm = $penanggungJawabList->pluck('ttd_adm_jab')->filter(fn($v) => $v && $v !== '-')->unique()->values();
        $jab_adm2 = $penanggungJawabList->pluck('ttd_adm_jab_2')->filter(fn($v) => $v && $v !== '-')->unique()->values();

        // Ubah jadi string
        $namaAst = $ttd_ast->implode(' ') ?: '—';
        $namaAdm1 = $ttd_adm->implode(' ') ?: '—';
        $namaAdm2 = $ttd_adm2->implode(' ') ?: '—';

        $jabAst = $penanggungJawabList->pluck('ttd_ast_jab')->filter(fn($v) => $v && $v !== '-')->first();
        $jabAdm1 = $penanggungJawabList->pluck('ttd_adm_jab')->filter(fn($v) => $v && $v !== '-')->first();
        $jabAdm2 = $penanggungJawabList->pluck('ttd_adm_jab_2')->filter(fn($v) => $v && $v !== '-')->first();

        $pengecualian = collect(explode(',', $pengecualianInput ?? ''))
            ->map(fn($t) => (int) trim($t))
            ->filter()
            ->values()
            ->toArray();

        $data = DB::connection('server_ksk')
            ->table('FIS_MON_BKM')
            ->where('ESTATE', $estate)
            ->where('PERIODE', $periode)
            ->where('REMISE', $remise)
            ->get();

        $divisiMap = DB::connection('server_ksk')
            ->table('MASTER_DIVISI')
            ->where('ESTATEID', $estate)
            ->pluck('divisi', 'kode');

        $jenisMap = DB::connection('server_ksk')
            ->table('AIS_JENIS')
            ->pluck('jenis', 'id');

        $data = $data->map(function ($row) use ($divisiMap, $jenisMap) {
            $row->divisi_nama = $divisiMap[$row->divisi] ?? $row->divisi;
            $row->pekerjaan_nama = $jenisMap[$row->pekerjaan] ?? $row->pekerjaan;
            if (strtoupper($row->pekerjaan_nama ?? '') === 'RAWAT') {
                $row->pekerjaan_nama = 'PERAWATAN';
            }
            return $row;
        });

        $orderMap = [
            'PERAWATAN' => 1,
            'PANEN' => 2,
            'BIBITAN' => 3,
            'UMUM' => 4,
        ];

        $data = $data->sort(function ($a, $b) use ($orderMap) {
            $katA = $orderMap[strtoupper($a->pekerjaan_nama ?? '')] ?? 99;
            $katB = $orderMap[strtoupper($b->pekerjaan_nama ?? '')] ?? 99;
            if ($katA !== $katB) return $katA <=> $katB;
            return strcmp($a->divisi_nama, $b->divisi_nama);
        })->values();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // === Header
        $sheet->mergeCells('A1:C1')->setCellValue('A1', 'PT. Kalimantan Sawit Kusuma');
        $sheet->mergeCells('A2:B2')->setCellValue('A2', $namaEstate);
        $sheet->getStyle('A3')->getAlignment()->setHorizontal('left')->setVertical('left');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(10)->setItalic(true);

        $sheet->mergeCells('A3:U3')->setCellValue('A3', 'MONITORING PENERIMAAN BKM DARI DIVISI');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal('center')->setVertical('center');
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(16);

        
        $sheet->mergeCells('A5:B5')->setCellValue('A5', "Periode: $periode");
        $sheet->setCellValue('C5', "Remise: $remise");

        // === Header tabel
        $start = $remise == 1 ? 1 : 16;
        $end = $remise == 1 ? 15 : 31;
        $col = 'D';

        $sheet->mergeCells('A7:A8')->setCellValue('A7', 'No');
        $sheet->mergeCells('B7:B8')->setCellValue('B7', 'Divisi');
        $sheet->mergeCells('C7:C8')->setCellValue('C7', 'Pekerjaan');

        $startCol = $col;
        for ($i = $start; $i <= $end; $i++) $col++;
        $endCol = chr(ord($col) - 1);

        // Merge & judul kolom tanggal
        $sheet->mergeCells("{$startCol}7:{$endCol}7")->setCellValue("{$startCol}7", 'Tanggal Deadline');
        $col = $startCol;
        for ($i = $start; $i <= $end; $i++) {
            $sheet->setCellValue($col . '8', $i);
            // 🔹 Perlebar kolom tanggal biar proporsional di A4 landscape
            $sheet->getColumnDimension($col)->setWidth(5.2);
            $col++;
        }

        // Kolom "Jlh BKM Terlambat"
        $sheet->mergeCells("{$col}7:{$col}8");
        $sheet->setCellValue($col . '7', "Jlh BKM\nTerlambat");
        $sheet->getStyle($col . '7')->applyFromArray([
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'font' => [
                'bold' => true,
                'size' => 10,
            ],
        ]);
        $sheet->getColumnDimension($col)->setWidth(10); // biar sama lebar dgn kolom terakhir
        $col++;

        // Kolom "Tgl Terlambat BKM"
        $sheet->mergeCells("{$col}7:{$col}8")
            ->setCellValue($col . '7', 'Tgl Terlambat BKM');
        $sheet->getStyle($col . '7')->applyFromArray([
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'font' => [
                'bold' => true,
                'size' => 10,
            ],
        ]);
        // 🔹 Perlebar kolom terakhir biar sejajar sama header
        $sheet->getColumnDimension($col)->setWidth(18);

        // Samain tinggi baris header
        $sheet->getRowDimension(7)->setRowHeight(28);
        $sheet->getRowDimension(8)->setRowHeight(28);

        // 🔹 Pengaturan halaman biar pas kertas A4 landscape
        $sheet->getPageSetup()
            ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        // 🔹 Margin tipis biar tabel lebar maksimal
        $sheet->getPageMargins()->setTop(0.3);
        $sheet->getPageMargins()->setBottom(0.3);
        $sheet->getPageMargins()->setLeft(0.3);
        $sheet->getPageMargins()->setRight(0.3);

        // === Isi data
        $rowNum = 9;

        // --- Ambil bulan & tahun dari periode ---
        $parts = explode(' ', strtoupper(trim($periode))); // contoh: "NOVEMBER 2025"
        $bulanNama = $parts[0] ?? null;
        $tahun = isset($parts[1]) ? (int)$parts[1] : now()->year;

        $bulanMap = [
            'JANUARI' => 1, 'FEBRUARI' => 2, 'MARET' => 3, 'APRIL' => 4,
            'MEI' => 5, 'JUNI' => 6, 'JULI' => 7, 'AGUSTUS' => 8,
            'SEPTEMBER' => 9, 'OKTOBER' => 10, 'NOVEMBER' => 11, 'DESEMBER' => 12
        ];

        $bulanAngka = $bulanMap[$bulanNama] ?? now()->month;

        foreach ($data as $index => $row) {
            $sheet->setCellValue('A' . $rowNum, $index + 1);
            $sheet->setCellValue('B' . $rowNum, $row->divisi_nama);
            $sheet->setCellValue('C' . $rowNum, $row->pekerjaan_nama);

            $tglBkmTerlambat = [];
            $col = $startCol;
            $jenisPekerjaan = strtoupper(trim($row->pekerjaan_nama));

            for ($i = $start; $i <= $end; $i++) {
                $field = 'terima_' . sprintf('%02d', $i);
                $val = $row->$field ?? '';
                $sheet->setCellValue($col . $rowNum, $val);

                // 🔹 Cek apakah tanggal ini hari libur nasional atau Minggu
                $tanggalSekarang = Carbon::createFromFormat('d-m-Y', sprintf('%02d-%02d-%04d', $i, $bulanAngka, $tahun));
                $isSunday = $tanggalSekarang->isSunday();

                $isHoliday = DB::connection('server_ksk')
                    ->table('HRD_LIBURNASIONAL')
                    ->whereDate('TGLLIBUR', $tanggalSekarang->format('Y-m-d'))
                    ->exists();

                if (!in_array($i, $pengecualian) && !$isSunday && !$isHoliday && $val) {
                    $valInt = (int) $val;
                    if ($jenisPekerjaan === 'PERAWATAN' && $valInt > ($i + 1)) {
                        $tglBkmTerlambat[] = $i;
                    } elseif ($jenisPekerjaan === 'PANEN' && $valInt > ($i + 2)) {
                        $tglBkmTerlambat[] = $i;
                    } elseif (!in_array($jenisPekerjaan, ['PERAWATAN', 'PANEN']) && $valInt > $i) {
                        $tglBkmTerlambat[] = $i;
                    }
                }

                $col++;
            }

            $sheet->setCellValue($col . $rowNum, count($tglBkmTerlambat) ?: '-');
            $col++;
            $sheet->setCellValue($col . $rowNum, count($tglBkmTerlambat) ? implode(', ', $tglBkmTerlambat) : '-');

            $rowNum++;
        }

        $lastCol = $col;
        $lastRow = $rowNum - 1;
        $footerStart = $lastRow + 3;

        // barulah lanjut bagian footer
        $sheet->mergeCells("A" . ($footerStart + 5) . ":H" . ($footerStart + 5))
            ->setCellValue("A" . ($footerStart + 5), $namaAst);

        // === Styling
        $sheet->getStyle("A7:{$lastCol}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getStyle("A7:{$lastCol}8")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'BDD7EE']],
            'font' => ['bold' => true],
        ]);

        // === Ukuran kolom
        $sheet->getColumnDimension('A')->setWidth(5);  // No
        $sheet->getColumnDimension('B')->setWidth(15); // Divisi
        $sheet->getColumnDimension('C')->setWidth(18); // Pekerjaan
        $sheet->getColumnDimension('T')->setWidth(15); // Jlh BKM Terlambat

        for ($c = 'D'; $c <= 'S'; $c++) {
            $sheet->getColumnDimension($c)->setWidth(6); // tanggal deadline dilebarin
        }

        $sheet->getColumnDimension($lastCol)->setWidth(20);

        // === Print setup
        $sheet->getPageSetup()
            ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        $sheet->getPageMargins()->setTop(0.4)->setBottom(0.4)->setLeft(0.4)->setRight(0.4);
        $sheet->getPageSetup()->setPrintArea("A1:{$lastCol}" . max($lastRow, $footerStart + 6));

        // === Footer
        $footerStart = $lastRow + 3;
        \Carbon\Carbon::setLocale('id');
        setlocale(LC_TIME, 'id_ID.UTF-8');
        $tanggalCetak = now()->translatedFormat('d F Y');

        $sheet->mergeCells("A" . ($footerStart + 1) . ":H" . ($footerStart + 1))->setCellValue("A" . ($footerStart + 1), "Diperiksa,");
        $sheet->mergeCells("N{$footerStart}:U{$footerStart}")->setCellValue("N{$footerStart}", "Balai Riam, $tanggalCetak");
        $sheet->mergeCells("N" . ($footerStart + 1) . ":U" . ($footerStart + 1))->setCellValue("N" . ($footerStart + 1), "Dibuat,");

        // === Footer tanda tangan ===

        // AST (selalu di kiri)
        $sheet->mergeCells("A" . ($footerStart + 5) . ":H" . ($footerStart + 5))
            ->setCellValue("A" . ($footerStart + 5), $namaAst);
        $sheet->mergeCells("A" . ($footerStart + 6) . ":H" . ($footerStart + 6))
            ->setCellValue("A" . ($footerStart + 6), $jabAst);
        $sheet->getStyle("A" . ($footerStart + 5))->getFont()->setBold(true);

        // ADM1 & ADM2
        if (trim(strtoupper($estate)) === 'BBL' && trim($namaAdm1) === 'Ritawati') {
            $sheet->mergeCells("N" . ($footerStart + 5) . ":U" . ($footerStart + 5))
                ->setCellValue("N" . ($footerStart + 5), $namaAdm1);
            $sheet->mergeCells("N" . ($footerStart + 6) . ":U" . ($footerStart + 6))
                ->setCellValue("N" . ($footerStart + 6), $jabAdm1);
            $sheet->getStyle("N" . ($footerStart + 5))->getFont()->setBold(true);
        } else {
            // 🔹 Default layout (ADM1 dan ADM2 seperti biasa)
            $sheet->mergeCells("N" . ($footerStart + 5) . ":S" . ($footerStart + 5))
                ->setCellValue("N" . ($footerStart + 5), $namaAdm1);
            $sheet->mergeCells("N" . ($footerStart + 6) . ":S" . ($footerStart + 6))
                ->setCellValue("N" . ($footerStart + 6), $jabAdm1);
            $sheet->getStyle("N" . ($footerStart + 5))->getFont()->setBold(true);

            $sheet->mergeCells("U" . ($footerStart + 5) . ":U" . ($footerStart + 5))
                ->setCellValue("U" . ($footerStart + 5), $namaAdm2);
            $sheet->mergeCells("U" . ($footerStart + 6) . ":U" . ($footerStart + 6))
                ->setCellValue("U" . ($footerStart + 6), $jabAdm2);
            $sheet->getStyle("U" . ($footerStart + 5))->getFont()->setBold(true);
        }

        // Rata tengah semua blok footer
        $sheet->getStyle("A{$footerStart}:U" . ($footerStart + 6))
            ->getAlignment()
            ->setHorizontal('center');

        // === Output
        $filename = "Monitoring_BKM_{$estate}_{$periode}_R{$remise}.xlsx";
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"$filename\"");
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}