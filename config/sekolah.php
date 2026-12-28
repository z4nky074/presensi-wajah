<?php

return [
    // Identitas laporan: referensi.data.kemendikdasmen.go.id, NPSN 20409903.
    'nama' => 'SMK AR-RAHMAH',
    'npsn' => '20409903',
    'alamat' => 'Kedungbule, Trimurti, Srandakan, Bantul, D.I. Yogyakarta 55762',
    // PhpSpreadsheet menyimpan sel di memori; CSV tetap tersedia untuk ekspor besar.
    'maksimum_baris_excel' => (int) env('REKAP_EXCEL_MAX_ROWS', 5000),
];
