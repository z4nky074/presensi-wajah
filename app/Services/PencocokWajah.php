<?php

namespace App\Services;

use App\Models\DatasetWajah;

/**
 * Mencocokkan face encoding dari kamera dengan dataset.
 * Jarak Euclidean terkecil <= threshold dianggap cocok.
 */
class PencocokWajah
{
    /**
     * @param  string|null  $peran  'siswa' atau 'guru' membatasi pencarian ke dataset peran itu;
     *                              null berarti seluruh dataset.
     * @return array{peran:string,id:int,nama:string,jarak:float,confidence:float}|null
     */
    public function cocokkan(array $encoding, ?string $peran = null): ?array
    {
        $kandidat = [];
        if (count($encoding) !== 128 || ! array_is_list($encoding)) {
            return null;
        }

        $query = DatasetWajah::with(['siswa', 'guru']);
        if ($peran === 'siswa') {
            $query->whereNotNull('id_siswa');
        } elseif ($peran === 'guru') {
            $query->whereNotNull('id_guru');
        }

        foreach ($query->get() as $d) {
            $ref = json_decode($d->face_encoding, true);
            if (! is_array($ref) || ! array_is_list($ref) || count($ref) !== 128 || $d->pemilik === null) {
                continue;
            }

            $jarak = $this->jarak($encoding, $ref);

            if (! is_finite($jarak) || $jarak > config('face.threshold')) {
                continue;
            }

            $kunci = $d->peran.':'.($d->id_siswa ?? $d->id_guru);
            if (! isset($kandidat[$kunci]) || $jarak < $kandidat[$kunci]['jarak']) {
                $kandidat[$kunci] = [
                    'peran' => $d->peran,
                    'id'    => $d->id_siswa ?? $d->id_guru,
                    'nama'  => $d->pemilik ?? '-',
                    'jarak' => $jarak,
                ];
            }
        }

        // Banyak foto milik satu orang tetap dihitung sebagai satu kandidat.
        // Jika dua identitas memenuhi threshold, jangan mencatat ke orang yang salah.
        if (count($kandidat) !== 1) {
            return null;
        }

        $terbaik = reset($kandidat);
        $terbaik['confidence'] = round(max(0, 1 - $terbaik['jarak']) * 100, 2);

        return $terbaik;
    }

    /**
     * Cari pemilik LAIN (bukan orang yang sedang didaftarkan) yang wajahnya
     * terlalu mirip dengan encoding ini. Dipakai saat unggah dataset agar
     * satu wajah tidak terdaftar atas dua orang.
     *
     * @return array{nama:string,peran:string,jarak:float}|null
     */
    public function cariDuplikat(array $encoding, string $peran, int $idPemilik): ?array
    {
        $batas   = (float) config('face.duplicate_threshold', 0.4);
        $terbaik = null;

        foreach (DatasetWajah::with(['siswa', 'guru'])->get() as $d) {
            $idDataset = $d->id_siswa ?? $d->id_guru;

            // lewati foto milik orang yang sedang didaftarkan
            if ($d->peran === $peran && (int) $idDataset === $idPemilik) {
                continue;
            }

            $ref = json_decode($d->face_encoding, true);
            if (! is_array($ref) || count($ref) !== 128) {
                continue;
            }

            $jarak = $this->jarak($encoding, $ref);

            if ($jarak <= $batas && ($terbaik === null || $jarak < $terbaik['jarak'])) {
                $terbaik = [
                    'nama'  => $d->pemilik ?? '-',
                    'peran' => $d->peran,
                    'jarak' => $jarak,
                ];
            }
        }

        return $terbaik;
    }

    private function jarak(array $a, array $b): float
    {
        $jumlah = 0.0;
        for ($i = 0; $i < 128; $i++) {
            if (! is_numeric($a[$i]) || ! is_numeric($b[$i])) {
                return INF;
            }
            $selisih = $a[$i] - $b[$i];
            $jumlah += $selisih * $selisih;
        }

        return sqrt($jumlah);
    }
}