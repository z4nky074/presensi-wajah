@extends('layouts.guest')
@section('title', 'Presensi Wajah')
@section('guest-width', 'wide')
@section('content')
<style>
    .kiosk { background: #0b1f1e; color: #e6fffb; border-radius: 14px; display: flex; flex-direction: column; align-items: center; padding: 1.5rem 1rem; }
    .kiosk .jam { font-size: 2.6rem; font-weight: 700; letter-spacing: .03em; font-variant-numeric: tabular-nums; color: #fff; }
    .kiosk .tgl { opacity: .75; margin-bottom: 1rem; }
    .kiosk .modebar { display: flex; flex-wrap: wrap; justify-content: center; gap: .75rem; margin: .4rem 0 .8rem; }
    .kiosk .modebar button { padding: .65rem 1.6rem; border-radius: 999px; border: 2px solid #14b8a6; background: transparent; color: #99f6e4; font-size: 1.05rem; cursor: pointer; font-family: inherit; }
    .kiosk .modebar button:disabled { opacity: .65; cursor: wait; }
    .kiosk .modebar button.on { background: #14b8a6; color: #04302c; font-weight: 700; }
    .kiosk .camera { position: relative; width: min(640px, 100%); aspect-ratio: 4/3; background: #000; border-radius: 14px; overflow: hidden; border: 4px solid #14b8a6; transition: border-color .2s; margin-top: .4rem; }
    .kiosk .camera.success { border-color: #22c55e; }
    .kiosk .camera.fail { border-color: #ef4444; }
    .kiosk .camera.warn { border-color: #f59e0b; }
    .kiosk .camera video { width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1); }
    .kiosk .overlay { position: absolute; left: 0; right: 0; bottom: 0; padding: 1rem; background: linear-gradient(transparent, rgba(0,0,0,.8)); text-align: center; }
    .kiosk .overlay b { display: block; font-size: clamp(1rem, 3vw, 1.4rem); }
    .kiosk .overlay span { display: block; overflow-wrap: anywhere; }
    .kiosk .timing { font-size: .9rem; color: #99f6e4; }
    .kiosk .statusline { margin-top: 1rem; font-size: 1.1rem; min-height: 1.7rem; text-align: center; }
</style>

<div class="guest-header">
    <div>
        <h1>Presensi Wajah</h1>
        <div class="muted">SMK Ar Rahmah Bantul</div>
    </div>
    <a class="btn sec" href="{{ route('login') }}">Kembali ke Login</a>
</div>
<p class="muted">Pilih datang atau pulang, lalu hadapkan satu wajah ke kamera.</p>

<div class="kiosk">
    <div class="jam" id="jam">--:--:--</div>
    <div class="tgl" id="tgl"></div>

    <div class="modebar">
        <button type="button" id="btn-datang" class="on">Datang</button>
        <button type="button" id="btn-pulang">Pulang</button>
    </div>

    <div class="camera" id="camera">
        <video id="video" autoplay playsinline muted></video>
        <div class="overlay" id="overlay" hidden><b id="ov-nama"></b><span id="ov-info"></span></div>
    </div>
    <canvas id="canvas" hidden></canvas>
    <div class="statusline" id="status" role="status" aria-live="polite">Menyalakan kamera&hellip;</div>
    <div class="timing" id="timing" aria-live="polite"></div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const URL_PROSES = @json(route('presensi.proses'));
    const CSRF = @json(csrf_token());
    const INTERVAL = 1500;   // jeda antar pengambilan gambar (ms)
    const TITIK = '•';  // pemisah info hasil

    const $ = id => document.getElementById(id);
    const video = $('video'), canvas = $('canvas'), cam = $('camera'), status = $('status'), overlay = $('overlay');
    let jenis = 'datang', sibuk = false, jeda = 0, berhenti = false, timerHasil;

    // --- jam ---
    function jamSekolah() {
        const d = new Date();
        $('jam').textContent = d.toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' }).replaceAll('.', ':');
        $('tgl').textContent = d.toLocaleDateString('id-ID', { timeZone: 'Asia/Jakarta', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    }
    jamSekolah();
    setInterval(jamSekolah, 500);

    // Peran dikenali dari dataset, hanya jenis presensi dipilih.
    function segarkan() {
        $('btn-datang').classList.toggle('on', jenis === 'datang');
        $('btn-pulang').classList.toggle('on', jenis === 'pulang');
        $('btn-datang').setAttribute('aria-pressed', jenis === 'datang');
        $('btn-pulang').setAttribute('aria-pressed', jenis === 'pulang');
        $('timing').textContent = '';
        tampil('', 'Arahkan wajah ke kamera untuk presensi ' + jenis + '.');
    }
    function pilih(mode) {
        if (sibuk || berhenti) return;
        clearTimeout(timerHasil);
        jenis = mode;
        jeda = 0;
        segarkan();
    }
    $('btn-datang').onclick = () => pilih('datang');
    $('btn-pulang').onclick = () => pilih('pulang');
    function tombolSibuk(value) {
        $('btn-datang').disabled = value;
        $('btn-pulang').disabled = value;
    }

    function tampil(kelas, teks, hasil) {
        cam.className = 'camera' + (kelas ? ' ' + kelas : '');
        status.textContent = teks || '';
        if (hasil) {
            $('ov-nama').textContent = hasil.nama || '';
            $('ov-info').textContent = hasil.info || '';
            overlay.hidden = false;
        } else {
            overlay.hidden = true;
        }
    }

    // --- kamera ---
    async function mulaiKamera() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            tampil('fail', 'Kamera tidak dapat diakses. Buka halaman lewat HTTPS atau localhost.');
            return false;
        }
        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false,
            });
            video.srcObject = stream;
            await video.play();
            return true;
        } catch (e) {
            tampil('fail', 'Izin kamera ditolak atau kamera tidak ditemukan.');
            return false;
        }
    }

    // matikan kamera saat halaman ditinggalkan
    window.addEventListener('pagehide', () => {
        berhenti = true;
        clearTimeout(timerHasil);
        const s = video.srcObject;
        if (s) s.getTracks().forEach(t => t.stop());
    });

    // --- siklus: ambil gambar -> kirim -> tampilkan hasil ---
    async function siklus() {
        if (berhenti || sibuk || Date.now() < jeda || video.readyState < 2 || !video.videoWidth) return;
        sibuk = true;
        tombolSibuk(true);
        const mulai = performance.now();
        $('timing').textContent = 'Memproses wajah…';
        try {
            const lebar = 480, tinggi = Math.round(480 * video.videoHeight / video.videoWidth);
            canvas.width = lebar;
            canvas.height = tinggi;
            canvas.getContext('2d').drawImage(video, 0, 0, lebar, tinggi);
            const image = canvas.toDataURL('image/jpeg', 0.85);

            const res = await fetch(URL_PROSES, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({ jenis, image }),
            });

            // Token CSRF bisa kedaluwarsa meskipun kiosk tidak membutuhkan login.
            if (res.redirected || res.status === 401 || res.status === 419) {
                berhenti = true;
                video.srcObject?.getTracks().forEach(t => t.stop());
                tampil('fail', 'Token sesi kedaluwarsa. Muat ulang halaman.');
                return;
            }
            if (res.status === 429) {
                $('timing').textContent = '';
                tampil('fail', 'Terlalu banyak permintaan. Tunggu sebentar.');
                jeda = Date.now() + 5000;
                return;
            }

            const d = await res.json().catch(() => ({ status: 'error', message: 'Respons server tidak valid.' }));
            if (berhenti) return;
            const detik = ((performance.now() - mulai) / 1000).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            $('timing').textContent = 'Waktu proses: ' + detik + ' detik (frame–respons)';
            tanggapi(d);
        } catch (e) {
            $('timing').textContent = '';
            tampil('fail', 'Tidak dapat terhubung ke server presensi.');
            jeda = Date.now() + 3000;
        } finally {
            sibuk = false;
            if (berhenti) $('timing').textContent = '';
            tombolSibuk(berhenti);
        }
    }

    function tanggapi(d) {
        const tahan = ms => { jeda = Date.now() + ms; clearTimeout(timerHasil); timerHasil = setTimeout(segarkan, ms); };
        const telat = Number.isInteger(d.keterlambatan_detik) && d.keterlambatan_detik > 0
            ? 'Terlambat ' + Math.floor(d.keterlambatan_detik / 60) + ' menit ' + (d.keterlambatan_detik % 60) + ' detik'
            : null;
        switch (d.status) {
            case 'success':
                tampil('success', d.message, { nama: d.nama, info: [d.peran, d.kelas, d.waktu, telat || d.status_presensi].filter(Boolean).join(' ' + TITIK + ' ') });
                tahan(4500);
                break;
            case 'duplicate': case 'no_arrival': case 'no_schedule':
                tampil('warn', d.message, d.nama ? { nama: d.nama, info: [d.message, telat].filter(Boolean).join(' ' + TITIK + ' ') } : null);
                tahan(4000);
                break;
            case 'unknown':
                tampil('fail', d.message);
                tahan(2500);
                break;
            case 'no_face': case 'multiple_faces':
                tampil('', d.message);
                break;
            default:
                tampil('fail', d.message || 'Terjadi kesalahan.');
                tahan(3000);
        }
    }

    mulaiKamera().then(ok => {
        if (!ok) return;
        segarkan();
        setInterval(siklus, INTERVAL);
    });
})();
</script>
@endpush
