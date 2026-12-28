<?php

namespace App\Services;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Laporan Excel dengan detail dan rekapitulasi tanpa formula dari input pengguna. */
class RekapExcel
{
    private const BRAND = '0F766E';
    private const DARK = '115E59';
    private const INK = '1F2937';
    private const LINE = 'DDE6E5';
    private const HEADER = 9;
    private const FIRST = 10;

    public function buat(
        iterable $data,
        string $peran,
        string $dari,
        string $sampai,
        string $kelas,
        string $status,
        string $q,
        int $maksimum
    ): Spreadsheet {
        $book = new Spreadsheet();
        $book->getProperties()->setCreator((string) config('sekolah.nama'))
            ->setTitle('Rekap Presensi '.ucfirst($peran));
        $book->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10)->getColor()->setRGB(self::INK);

        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Detail Presensi');
        $judul = 'REKAP PRESENSI '.strtoupper($peran);
        $periode = Carbon::parse($dari)->format('d-m-Y').' s.d. '.Carbon::parse($sampai)->format('d-m-Y');
        $this->kop($sheet, 'J', $judul, $periode, $kelas, $status, $q);

        $headers = [
            'No.', $peran === 'siswa' ? 'NIS' : 'NIP',
            $peran === 'siswa' ? 'Nama Siswa' : 'Nama Guru',
            'Kelas', 'Tanggal Presensi', 'Jam Masuk', 'Jam Pulang',
            'Status', 'Metode', 'Keterangan',
        ];
        $sheet->fromArray($headers, null, 'A'.self::HEADER);
        $this->kepalaTabel($sheet, 'A'.self::HEADER.':J'.self::HEADER);
        foreach (['A' => 6, 'B' => 21, 'C' => 29, 'D' => 16, 'E' => 18,
            'F' => 13, 'G' => 13, 'H' => 14, 'I' => 21, 'J' => 26] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }
        $sheet->getRowDimension(self::HEADER)->setRowHeight(26);

        $jumlah = ['Hadir' => 0, 'Terlambat' => 0];
        $nomor = 0;

        foreach ($data as $p) {
            // Cek juga selama iterasi, agar perubahan data paralel tidak menembus batas.
            abort_if($nomor >= $maksimum, 422, 'Terlalu banyak data untuk Excel. Gunakan CSV atau persempit periode.');

            $r = self::FIRST + $nomor++;
            $pemilik = $peran === 'siswa' ? $p->siswa : $p->guru;
            $identitas = $peran === 'siswa' ? $pemilik?->nis : $pemilik?->nip;
            $sheet->setCellValue('A'.$r, $nomor);
            // NIS/NIP dan nama selalu bertipe teks: nol di depan tetap utuh,
            // dan teks yang diawali '=' tidak menjadi formula.
            $this->teks($sheet, 'B'.$r, $identitas);
            $this->teks($sheet, 'C'.$r, $p->nama);
            $this->teks($sheet, 'D'.$r, $p->nama_kelas);
            $sheet->setCellValue('E'.$r, Date::PHPToExcel($p->tanggal));
            $this->waktu($sheet, 'F'.$r, $p->jam_masuk);
            $this->waktu($sheet, 'G'.$r, $p->jam_pulang);
            $this->teks($sheet, 'H'.$r, $p->status);
            $this->teks($sheet, 'I'.$r, $p->metode_verifikasi === 'face_recognition'
                ? 'Face Recognition' : $p->metode_verifikasi);
            $this->teks($sheet, 'J'.$r, $p->durasi_keterlambatan);

            if ($nomor % 2 === 0) {
                $this->warna($sheet, "A{$r}:J{$r}", 'F3F8F7');
            }
            $sheet->getRowDimension($r)->setRowHeight(28);
            $this->status($sheet, "H{$r}", $p->status);
            if (isset($jumlah[$p->status])) {
                $jumlah[$p->status]++;
            }
        }

        $last = max(self::FIRST, self::FIRST + $nomor - 1);
        if ($nomor === 0) {
            $sheet->mergeCells('A'.self::FIRST.':J'.self::FIRST);
            $this->teks($sheet, 'A'.self::FIRST, 'Tidak ada presensi sesuai filter.');
            $sheet->getStyle('A'.self::FIRST)->getFont()->setItalic(true)->getColor()->setRGB('64748B');
            $sheet->getRowDimension(self::FIRST)->setRowHeight(30);
        } else {
            $sheet->getStyle('E'.self::FIRST.':E'.$last)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            $sheet->getStyle('F'.self::FIRST.':G'.$last)->getNumberFormat()->setFormatCode('hh:mm:ss');
            $sheet->getStyle('A'.self::FIRST.':B'.$last)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('E'.self::FIRST.':H'.$last)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A'.self::FIRST.':J'.$last)->getAlignment()
                ->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $sheet->setAutoFilter('A'.self::HEADER.':J'.$last);
        }
        $this->batas($sheet, 'A'.self::HEADER.':J'.$last);
        $sheet->freezePane('C'.self::FIRST);
        $this->cetak($sheet, "A1:J{$last}", true);

        $summary = $book->createSheet();
        $summary->setTitle('Rekapitulasi');
        $this->kop($summary, 'D', 'RINGKASAN PRESENSI '.strtoupper($peran), $periode, $kelas, $status, $q);
        foreach (['A' => 7, 'B' => 27, 'C' => 23, 'D' => 53] as $col => $width) {
            $summary->getColumnDimension($col)->setWidth($width);
        }
        $summary->fromArray(['No.', 'Status Presensi', 'Jumlah', 'Keterangan'], null, 'A'.self::HEADER);
        $this->kepalaTabel($summary, 'A'.self::HEADER.':D'.self::HEADER);
        $summary->getRowDimension(self::HEADER)->setRowHeight(26);

        $rows = [
            ['Hadir', $jumlah['Hadir'], 'Presensi tercatat'],
            ['Terlambat', $jumlah['Terlambat'], 'Presensi tercatat'],
            ['Izin', 'Tidak tersedia', 'Belum tercakup di database'],
            ['Sakit', 'Tidak tersedia', 'Belum tercakup di database'],
            ['Alfa', 'Tidak tersedia', 'Belum tercakup di database'],
            ['Total tercatat', $nomor, 'Jumlah seluruh baris hasil filter'],
        ];
        foreach ($rows as $i => [$label, $count, $note]) {
            $r = self::FIRST + $i;
            $summary->setCellValue('A'.$r, $i + 1);
            $this->teks($summary, 'B'.$r, $label);
            if (is_int($count)) {
                $summary->setCellValue('C'.$r, $count);
            } else {
                $this->teks($summary, 'C'.$r, $count);
            }
            $this->teks($summary, 'D'.$r, $note);
            if ($i % 2 === 1) {
                $this->warna($summary, "A{$r}:D{$r}", 'F3F8F7');
            }
            if ($label === 'Hadir' || $label === 'Terlambat') {
                $this->status($summary, 'B'.$r, $label);
            }
            $summary->getRowDimension($r)->setRowHeight(28);
        }
        $end = self::FIRST + count($rows) - 1;
        $summary->getStyle('A'.self::FIRST.':D'.$end)->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $summary->getStyle('C'.self::FIRST.':C'.$end)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $this->batas($summary, 'A'.self::HEADER.':D'.$end);
        $this->warna($summary, "A{$end}:D{$end}", 'E0F2F1');
        $summary->getStyle("A{$end}:D{$end}")->getFont()->setBold(true);
        $r = $end + 2;
        $summary->mergeCells("A{$r}:D{$r}");
        $this->teks($summary, "A{$r}", 'Rekapitulasi menghitung catatan presensi, bukan jumlah orang unik.');
        $summary->getStyle("A{$r}:D{$r}")->getAlignment()->setWrapText(true);
        $summary->getStyle("A{$r}")->getFont()->setItalic(true)->getColor()->setRGB('64748B');
        $summary->getRowDimension($r)->setRowHeight(30);
        $this->cetak($summary, "A1:D{$r}", false);

        $book->setActiveSheetIndex(0);
        return $book;
    }

    private function kop(Worksheet $s, string $akhir, string $judul, string $periode,
        string $kelas, string $status, string $q): void
    {
        $s->setShowGridlines(false);
        $s->getSheetView()->setZoomScale(90);
        $s->getTabColor()->setRGB(self::BRAND);

        // Sisakan blok logo tersendiri agar gambar tidak menimpa teks kop.
        $logo = public_path('images/logo-sekolah.png');
        $awal = is_file($logo) ? 'C' : 'A';

        foreach ([
            1 => $judul,
            2 => (string) config('sekolah.nama'),
            3 => 'NPSN: '.config('sekolah.npsn').' | '.config('sekolah.alamat'),
            5 => 'Periode: '.$periode,
            6 => 'Kelas: '.$kelas.'  |  Status: '.$status,
            7 => 'Pencarian: '.($q !== '' ? $q : 'Semua').'  |  Dicetak: '.Carbon::now()->format('d-m-Y H:i').' WIB',
        ] as $r => $isi) {
            $mulai = $r <= 3 ? $awal : 'A';
            $s->mergeCells("{$mulai}{$r}:{$akhir}{$r}");
            $this->teks($s, "{$mulai}{$r}", $isi);
        }

        $this->warna($s, "{$awal}1:{$akhir}2", self::DARK);
        $s->getStyle("{$awal}1:{$akhir}2")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $s->getStyle("{$awal}1")->getFont()->setSize(17);
        $s->getStyle("{$awal}2")->getFont()->setSize(12);
        $s->getStyle("{$awal}1:{$akhir}3")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $s->getStyle("{$awal}3:{$akhir}3")->getFont()->getColor()->setRGB('64748B');
        $s->getRowDimension(1)->setRowHeight(32);
        $s->getRowDimension(2)->setRowHeight(24);
        $s->getRowDimension(3)->setRowHeight(35);

        if (is_file($logo)) {
            $s->mergeCells('A1:B3');
            $this->warna($s, 'A1:B3', 'FFFFFF');
            $drawing = new Drawing();
            $drawing->setName('Logo SMK Ar-Rahmah');
            $drawing->setDescription('Logo sekolah yang digunakan dalam laporan SPPS');
            $drawing->setPath($logo);
            $drawing->setCoordinates('A1');
            $drawing->setHeight(94);
            // Lebar A+B berbeda antara detail dan ringkasan.
            $drawing->setOffsetX($akhir === 'J' ? 50 : 73);
            $drawing->setOffsetY(10);
            $drawing->setWorksheet($s);
        }

        foreach ([5, 6, 7] as $r) {
            $this->warna($s, "A{$r}:{$akhir}{$r}", 'EAF5F3');
            $s->getStyle("A{$r}:{$akhir}{$r}")->getAlignment()
                ->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $s->getRowDimension($r)->setRowHeight($r === 7 ? 32 : 24);
        }
    }

    private function teks(Worksheet $s, string $cell, ?string $isi): void
    {
        $s->setCellValueExplicit($cell, $isi === null || $isi === '' ? '-' : $isi, DataType::TYPE_STRING);
    }

    private function waktu(Worksheet $s, string $cell, ?string $jam): void
    {
        if (! $jam || ! preg_match('/^(\d{2}):(\d{2})(?::(\d{2}))?$/', $jam, $m)) {
            $this->teks($s, $cell, '-');
            return;
        }
        $s->setCellValue($cell, ((int) $m[1] * 3600 + (int) $m[2] * 60 + (int) ($m[3] ?? 0)) / 86400);
    }

    private function warna(Worksheet $s, string $range, string $rgb): void
    {
        $s->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($rgb);
    }

    private function kepalaTabel(Worksheet $s, string $range): void
    {
        $this->warna($s, $range, self::BRAND);
        $s->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $s->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
    }

    private function batas(Worksheet $s, string $range): void
    {
        $s->getStyle($range)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::LINE);
    }

    private function status(Worksheet $s, string $cell, string $status): void
    {
        $warna = match ($status) {
            'Hadir' => ['DCFCE7', '166534'],
            'Terlambat' => ['FEF3C7', '92400E'],
            default => ['F1F5F9', '475569'],
        };
        $this->warna($s, $cell, $warna[0]);
        $s->getStyle($cell)->getFont()->setBold(true)->getColor()->setRGB($warna[1]);
    }

    private function cetak(Worksheet $s, string $area, bool $landscape): void
    {
        $s->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation($landscape ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT)
            ->setFitToWidth(1)->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd(1, self::HEADER)
            ->setPrintArea($area);
        $s->getPageMargins()->setTop(0.35)->setBottom(0.35)->setLeft(0.25)->setRight(0.25);
        $s->getHeaderFooter()->setOddFooter('&LSPPS - SMK Ar-Rahmah&RHalaman &P / &N');
        $s->setPrintGridlines(false);
    }
}
