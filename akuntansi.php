<?php
require 'koneksi.php';

// 1. EKSEKUSI STORED PROCEDURE TUTUP BUKU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tutup_buku'])) {
    $id_periode = trim($_POST['id_periode'] ?? '');
    try {
        $stmt = $pdo->prepare("CALL sp_tutup_buku(?)");
        $stmt->execute([$id_periode]);
        $stmt->closeCursor();
        setFlash("Stored Procedure sp_tutup_buku('$id_periode') berhasil dieksekusi! Jurnal Penutup telah diposting ke Buku Besar & periode dikunci.", 'emerald');
    } catch (PDOException $e) {
        setFlash('Error Stored Procedure: ' . $e->getMessage(), 'red');
    }
    header('Location: akuntansi.php?periode=' . urlencode($id_periode));
    exit;
}

// 2. BUKA PERIODE AKUNTANSI BARU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buka_periode'])) {
    $id_baru   = trim($_POST['id_periode_baru'] ?? '');
    $nama_baru = trim($_POST['nama_periode_baru'] ?? '');
    $tgl_mulai = trim($_POST['tgl_mulai_baru'] ?? '');
    $tgl_akhir = trim($_POST['tgl_selesai_baru'] ?? '');

    try {
        $cekAktif = (int) $pdo->query("SELECT COUNT(*) FROM periode_akuntansi WHERE Status = 'Aktif'")->fetchColumn();
        if ($cekAktif > 0) {
            throw new Exception('Masih ada periode akuntansi yang Aktif. Tutup buku periode berjalan terlebih dahulu.');
        }
        if ($id_baru === '' || $nama_baru === '' || $tgl_mulai === '' || $tgl_akhir === '') {
            throw new Exception('Seluruh kolom periode baru wajib diisi.');
        }
        if (strlen($id_baru) > 15) {
            throw new Exception('ID Periode maksimal 15 karakter (contoh: PER-2026-12).');
        }
        if ($tgl_akhir < $tgl_mulai) {
            throw new Exception('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
        }
        $lastEnd = $pdo->query("SELECT MAX(Tgl_selesai) FROM periode_akuntansi")->fetchColumn();
        if ($lastEnd && $tgl_mulai <= $lastEnd) {
            throw new Exception("Tanggal mulai periode baru harus setelah tanggal selesai periode sebelumnya ($lastEnd).");
        }

        $stmt = $pdo->prepare("INSERT INTO periode_akuntansi (ID_periode, Nama_periode, Tgl_mulai, Tgl_selesai, Status) VALUES (?, ?, ?, ?, 'Aktif')");
        $stmt->execute([$id_baru, $nama_baru, $tgl_mulai, $tgl_akhir]);
        setFlash("Periode akuntansi baru $nama_baru ($id_baru) berhasil dibuka!", 'emerald');
        header('Location: akuntansi.php?periode=' . urlencode($id_baru));
        exit;
    } catch (Exception $e) {
        setFlash('Gagal membuka periode: ' . $e->getMessage(), 'red');
        header('Location: akuntansi.php');
        exit;
    }
}

// 3. INPUT JURNAL BEBAN MANUAL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_beban'])) {
    try {
        $nominal  = (float) ($_POST['nominal'] ?? 0);
        $ket      = trim($_POST['keterangan'] ?? '');
        $akunKas  = $_POST['akun_kas'] ?? '101';

        if ($ket === '') {
            throw new Exception('Keterangan pengeluaran wajib diisi.');
        }
        if ($nominal <= 0) {
            throw new Exception('Nominal beban harus lebih besar dari Rp 0.');
        }
        if (!in_array($akunKas, ['101', '102'], true)) {
            throw new Exception('Sumber akun pembayaran tidak valid.');
        }

        $pdo->beginTransaction();

        $periode = $pdo->query("SELECT ID_periode FROM periode_akuntansi WHERE Status = 'Aktif' ORDER BY Tgl_mulai DESC LIMIT 1")->fetchColumn();
        if (!$periode) {
            throw new Exception('Tidak ada periode akuntansi yang aktif. Silakan buka periode baru terlebih dahulu.');
        }

        // Cek saldo kas/bank agar tidak menjadi negatif
        $stmtSaldo = $pdo->prepare("SELECT COALESCE(SUM(Debit - Kredit), 0) FROM detail_jurnal WHERE Kode_akun = ?");
        $stmtSaldo->execute([$akunKas]);
        $saldoTersedia = (float) $stmtSaldo->fetchColumn();
        $labelKas = $akunKas === '101' ? 'Kas Tunai (101)' : 'Kas Bank/QRIS (102)';

        if ($saldoTersedia < $nominal) {
            throw new Exception(
                "Saldo $labelKas tidak mencukupi (Tersedia: Rp " . number_format($saldoTersedia, 0, ',', '.') .
                ", Dibutuhkan: Rp " . number_format($nominal, 0, ',', '.') . ")."
            );
        }

        $kodeUnik  = date('dHis') . random_int(10, 99);
        $id_jurnal = 'JRN-EXP-' . $kodeUnik;
        $no_bukti  = ($akunKas === '101' ? 'BKK-' : 'BBK-') . $kodeUnik;

        $pdo->prepare("INSERT INTO jurnal (ID_jurnal, ID_periode, Tanggal, Keterangan) VALUES (?, ?, CURDATE(), ?)")
            ->execute([$id_jurnal, $periode, $ket]);
        $pdo->prepare("INSERT INTO jurnal_umum (ID_jurnal, ID_transaksi, No_bukti) VALUES (?, NULL, ?)")
            ->execute([$id_jurnal, $no_bukti]);

        // Debit Beban (501), Kredit Kas/Bank (101 atau 102)
        $dj1 = 'DJ-D-' . $kodeUnik;
        $dj2 = 'DJ-K-' . $kodeUnik;
        $pdo->prepare("INSERT INTO detail_jurnal (ID_detail_jurnal, ID_jurnal, Kode_akun, Debit, Kredit) VALUES (?, ?, '501', ?, 0.00)")
            ->execute([$dj1, $id_jurnal, $nominal]);
        $pdo->prepare("INSERT INTO detail_jurnal (ID_detail_jurnal, ID_jurnal, Kode_akun, Debit, Kredit) VALUES (?, ?, ?, 0.00, ?)")
            ->execute([$dj2, $id_jurnal, $akunKas, $nominal]);

        // Posting ke Buku Besar
        $pdo->prepare("INSERT INTO buku_besar (ID_buku_besar, ID_detail_jurnal, Tgl_posting) VALUES (?, ?, NOW())")
            ->execute(['BB-D-' . $kodeUnik, $dj1]);
        $pdo->prepare("INSERT INTO buku_besar (ID_buku_besar, ID_detail_jurnal, Tgl_posting) VALUES (?, ?, NOW())")
            ->execute(['BB-K-' . $kodeUnik, $dj2]);

        $pdo->commit();
        setFlash("Jurnal beban operasional Rp " . number_format($nominal, 0, ',', '.') . " via $labelKas berhasil diposting ke Buku Besar!", 'emerald');
        header('Location: akuntansi.php?periode=' . urlencode($periode));
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('Gagal mencatat beban: ' . $e->getMessage(), 'red');
        header('Location: akuntansi.php');
        exit;
    }
}

// Ambil daftar seluruh periode & periode aktif saat ini
$semuaPeriode = $pdo->query("SELECT * FROM periode_akuntansi ORDER BY Tgl_mulai DESC")->fetchAll();
$periodeAktif = $pdo->query("SELECT * FROM periode_akuntansi WHERE Status = 'Aktif' ORDER BY Tgl_mulai DESC LIMIT 1")->fetch();

// Tentukan periode yang sedang dilihat pada laporan
$pilihPeriodeId = $_GET['periode'] ?? ($periodeAktif['ID_periode'] ?? ($semuaPeriode[0]['ID_periode'] ?? ''));
$periodeTerpilih = null;
foreach ($semuaPeriode as $sp) {
    if ($sp['ID_periode'] === $pilihPeriodeId) {
        $periodeTerpilih = $sp;
        break;
    }
}
if (!$periodeTerpilih && $semuaPeriode) {
    $periodeTerpilih = $semuaPeriode[0];
    $pilihPeriodeId  = $periodeTerpilih['ID_periode'];
}

// Saran otomatis periode berikutnya untuk Modal Buka Periode Baru
$namaBulanId = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
if ($semuaPeriode) {
    $nextStartTs = strtotime($semuaPeriode[0]['Tgl_selesai'] . ' +1 day');
} else {
    $nextStartTs = strtotime(date('Y-m-01'));
}
$saranIdPeriode   = 'PER-' . date('Y-m', $nextStartTs);
$saranNamaPeriode = $namaBulanId[(int) date('n', $nextStartTs)] . ' ' . date('Y', $nextStartTs);
$saranTglMulai    = date('Y-m-01', $nextStartTs);
$saranTglSelesai  = date('Y-m-t', $nextStartTs);

// Saldo kas terkini untuk informasi di Modal Beban
$saldoKas101 = (float) $pdo->query("SELECT COALESCE(SUM(Debit - Kredit), 0) FROM detail_jurnal WHERE Kode_akun = '101'")->fetchColumn();
$saldoKas102 = (float) $pdo->query("SELECT COALESCE(SUM(Debit - Kredit), 0) FROM detail_jurnal WHERE Kode_akun = '102'")->fetchColumn();

$tabAktif   = $_GET['laporan'] ?? 'jurnal';
$filterAkun = $_GET['akun'] ?? '';
$flash      = getFlash();

include 'header.php';
?>

<!-- Header Halaman & Aksi Periode -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Laporan Akuntansi</h1>
        <p class="text-xs text-slate-500 mt-1">Semua laporan keuangan inti untuk tim akuntansi & audit studio.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
        <!-- Filter Periode Laporan -->
        <?php if ($semuaPeriode): ?>
        <form method="GET" class="flex items-center">
            <input type="hidden" name="laporan" value="<?= htmlspecialchars($tabAktif) ?>">
            <?php if ($filterAkun !== ''): ?>
                <input type="hidden" name="akun" value="<?= htmlspecialchars($filterAkun) ?>">
            <?php endif; ?>
            <select name="periode" onchange="this.form.submit()" class="bg-white border border-slate-200 rounded-full px-4 py-2 text-xs font-semibold text-slate-700 shadow-sm focus:outline-none focus:border-royal">
                <?php foreach ($semuaPeriode as $sp): ?>
                <option value="<?= htmlspecialchars($sp['ID_periode']) ?>" <?= $pilihPeriodeId === $sp['ID_periode'] ? 'selected' : '' ?>>
                    Periode: <?= htmlspecialchars($sp['Nama_periode']) ?> (<?= htmlspecialchars($sp['Status']) ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php endif; ?>

        <!-- Tombol Buka Modal Catat Beban -->
        <?php if ($periodeAktif): ?>
        <button onclick="document.getElementById('modalBeban').classList.remove('hidden')" class="bg-white hover:bg-slate-50 border border-slate-200 text-slate-800 px-4 py-2 rounded-full text-xs font-semibold shadow-sm transition">
            + Catat Beban Manual
        </button>

        <!-- Tombol Tutup Buku -->
        <form method="POST" onsubmit="return confirm('Jalankan Stored Procedure sp_tutup_buku untuk menutup periode <?= htmlspecialchars($periodeAktif['Nama_periode']) ?>?')">
            <input type="hidden" name="id_periode" value="<?= htmlspecialchars($periodeAktif['ID_periode']) ?>">
            <button type="submit" name="tutup_buku" class="bg-emeraldbrand hover:bg-emeraldbrand-dark text-white font-semibold px-5 py-2 rounded-full text-xs shadow-sm transition">
                Tutup Buku (<?= htmlspecialchars($periodeAktif['Nama_periode']) ?>)
            </button>
        </form>
        <?php else: ?>
        <button onclick="document.getElementById('modalPeriode').classList.remove('hidden')" class="bg-emeraldbrand hover:bg-emeraldbrand-dark text-white font-semibold px-5 py-2 rounded-full text-xs shadow-sm transition">
            + Buka Periode Baru
        </button>
        <?php endif; ?>
    </div>
</div>

<?php if ($flash): ?>
<div class="mb-6 p-4 rounded-2xl border <?= $flash['tipe'] === 'red' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?> text-xs font-medium">
    <?= htmlspecialchars($flash['pesan']) ?>
</div>
<?php endif; ?>

<!-- LAYOUT UTAMA: Kiri (Menu 1-5) | Kanan (Preview Laporan) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- KOLOM KIRI (4 Kolom): Daftar 5 Laporan Akuntansi -->
    <div class="lg:col-span-4 space-y-3">
        <?php
        $daftarLaporan = [
            'jurnal' => [
                'judul' => 'Rekapitulasi Jurnal',
                'sub'   => 'Laporan Rekapitulasi Jurnal Umum & Penutup',
                'badge' => 'jurnal',
            ],
            'buku_besar' => [
                'judul' => 'Buku Besar & Arus Kas Akuntansi',
                'sub'   => 'Laporan dalam bentuk Buku Besar per akun',
                'badge' => 'VIEW v_buku_besar',
            ],
            'arus_kas' => [
                'judul' => 'Laporan Arus Kas',
                'sub'   => 'Preview tampilan laporan arus kas masuk & keluar',
                'badge' => 'Akun 101 & 102',
            ],
            'neraca_saldo' => [
                'judul' => 'Neraca Saldo',
                'sub'   => 'Laporan dalam bentuk Neraca Saldo (Trial Balance)',
                'badge' => 'VIEW v_neraca_saldo',
            ],
            'laba_rugi' => [
                'judul' => 'Laporan Laba Rugi',
                'sub'   => 'Laporan dalam bentuk Laba Rugi periode berjalan',
                'badge' => 'Akun 400 & 500',
            ],
        ];

        foreach ($daftarLaporan as $key => $item):
            $isActive = ($tabAktif === $key);
            $urlTab   = '?laporan=' . urlencode($key) . ($pilihPeriodeId !== '' ? '&periode=' . urlencode($pilihPeriodeId) : '');
        ?>
        <a href="<?= $urlTab ?>" class="block p-5 rounded-[22px] transition-all <?= $isActive ? 'bg-white ring-2 ring-emeraldbrand shadow-sm' : 'bg-white/75 hover:bg-white shadow-sm' ?>">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold <?= $isActive ? 'text-emeraldbrand' : 'text-slate-900' ?>">
                        <?= htmlspecialchars($item['judul']) ?>
                    </h3>
                    <p class="text-xs text-slate-400 mt-1"><?= htmlspecialchars($item['sub']) ?></p>
                </div>
                <span class="text-[10px] font-semibold px-2.5 py-1 rounded-full shrink-0 <?= $isActive ? 'bg-emeraldbrand-light text-emeraldbrand' : 'bg-slate-100 text-slate-500' ?>">
                    <?= htmlspecialchars($item['badge']) ?>
                </span>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- KOLOM KANAN (8 Kolom): Konten Detail Laporan Terpilih -->
    <div class="lg:col-span-8 bento-card p-6 overflow-hidden">

        <?php if ($tabAktif === 'jurnal'): ?>
        <!-- =========================================================
             1. REKAPITULASI JURNAL
        ========================================================== -->
        <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-5">
            <div>
                <h2 class="text-base font-bold text-slate-900">1. Rekapitulasi Jurnal</h2>
                <p class="text-xs text-slate-400 mt-0.5">
                    Catatan ayat jurnal kronologis periode <?= htmlspecialchars($periodeTerpilih['Nama_periode'] ?? '-') ?>
                </p>
            </div>
            <span class="text-[11px] font-semibold bg-emeraldbrand-light text-emeraldbrand px-3 py-1 rounded-full">TABEL: jurnal & detail_jurnal</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-slate-400 border-b border-slate-100">
                    <tr>
                        <th class="pb-3 font-medium">Tanggal</th>
                        <th class="pb-3 font-medium">No. Jurnal / Bukti</th>
                        <th class="pb-3 font-medium">Nama Akun</th>
                        <th class="pb-3 font-medium text-right">Debit</th>
                        <th class="pb-3 font-medium text-right">Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php
                    $stmtJurnal = $pdo->prepare("
                        SELECT * FROM v_buku_besar
                        WHERE ID_periode = ?
                        ORDER BY Tanggal DESC, ID_jurnal DESC, Debit DESC, kode_akun ASC
                    ");
                    $stmtJurnal->execute([$pilihPeriodeId]);
                    $jurnalRows = $stmtJurnal->fetchAll();

                    if (!$jurnalRows): ?>
                    <tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada ayat jurnal pada periode ini.</td></tr>
                    <?php endif;

                    foreach ($jurnalRows as $r): ?>
                    <tr class="hover:bg-slate-50/80">
                        <td class="py-3 text-slate-500 tabular-nums"><?= htmlspecialchars($r['Tanggal']) ?></td>
                        <td class="py-3">
                            <span class="font-semibold text-slate-900"><?= htmlspecialchars($r['ID_jurnal']) ?></span>
                            <span class="text-[10px] font-mono text-royal ml-1">(<?= htmlspecialchars($r['No_bukti'] ?? '-') ?>)</span><br>
                            <span class="text-[11px] text-slate-400"><?= htmlspecialchars($r['Keterangan']) ?></span>
                        </td>
                        <td class="py-3 <?= $r['Kredit'] > 0 ? 'pl-6 text-slate-500' : 'font-semibold text-slate-800' ?>">
                            <?= htmlspecialchars($r['kode_akun']) ?> — <?= htmlspecialchars($r['nama_akun']) ?>
                        </td>
                        <td class="py-3 text-right tabular-nums font-medium text-slate-900">
                            <?= $r['Debit'] > 0 ? 'Rp ' . number_format($r['Debit'], 0, ',', '.') : '-' ?>
                        </td>
                        <td class="py-3 text-right tabular-nums font-medium text-emeraldbrand">
                            <?= $r['Kredit'] > 0 ? 'Rp ' . number_format($r['Kredit'], 0, ',', '.') : '-' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php elseif ($tabAktif === 'buku_besar'): ?>
        <!-- =========================================================
             2. BUKU BESAR & ARUS KAS AKUNTANSI
        ========================================================== -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4 mb-5">
            <div>
                <h2 class="text-base font-bold text-slate-900">2. Buku Besar & Arus Kas Akuntansi</h2>
                <p class="text-xs text-slate-400 mt-0.5">Mutasi posting per akun dari <code class="text-emeraldbrand font-semibold">VIEW v_buku_besar</code></p>
            </div>
            <!-- Filter Akun -->
            <form method="GET" class="flex items-center gap-2">
                <input type="hidden" name="laporan" value="buku_besar">
                <input type="hidden" name="periode" value="<?= htmlspecialchars($pilihPeriodeId) ?>">
                <select name="akun" onchange="this.form.submit()" class="bg-[#F5F7F6] border border-slate-200 rounded-full px-3.5 py-1.5 text-xs font-medium text-slate-700">
                    <option value="">Semua Akun (COA)</option>
                    <?php foreach ($pdo->query("SELECT * FROM akun ORDER BY kode_akun") as $ak): ?>
                    <option value="<?= htmlspecialchars($ak['kode_akun']) ?>" <?= $filterAkun === $ak['kode_akun'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ak['kode_akun']) ?> — <?= htmlspecialchars($ak['nama_akun']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-slate-400 border-b border-slate-100">
                    <tr>
                        <th class="pb-3 font-medium">Tanggal</th>
                        <th class="pb-3 font-medium">Akun</th>
                        <th class="pb-3 font-medium">Keterangan</th>
                        <th class="pb-3 font-medium text-right">Debit</th>
                        <th class="pb-3 font-medium text-right">Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php
                    if ($filterAkun !== '') {
                        $stmtBB = $pdo->prepare("SELECT * FROM v_buku_besar WHERE ID_periode = ? AND kode_akun = ? ORDER BY Tanggal ASC, ID_jurnal ASC, Debit DESC");
                        $stmtBB->execute([$pilihPeriodeId, $filterAkun]);
                    } else {
                        $stmtBB = $pdo->prepare("SELECT * FROM v_buku_besar WHERE ID_periode = ? ORDER BY kode_akun ASC, Tanggal ASC, ID_jurnal ASC, Debit DESC");
                        $stmtBB->execute([$pilihPeriodeId]);
                    }
                    $bbRows = $stmtBB->fetchAll();
                    $sumBBDebit  = 0.0;
                    $sumBBKredit = 0.0;

                    if (!$bbRows): ?>
                    <tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada mutasi buku besar untuk filter ini.</td></tr>
                    <?php endif;

                    foreach ($bbRows as $bb):
                        $sumBBDebit  += (float) $bb['Debit'];
                        $sumBBKredit += (float) $bb['Kredit'];
                    ?>
                    <tr class="hover:bg-slate-50/80">
                        <td class="py-3 text-slate-500 tabular-nums"><?= htmlspecialchars($bb['Tanggal']) ?></td>
                        <td class="py-3 font-semibold text-slate-900"><?= htmlspecialchars($bb['kode_akun']) ?> — <?= htmlspecialchars($bb['nama_akun']) ?></td>
                        <td class="py-3 text-slate-500"><?= htmlspecialchars($bb['Keterangan']) ?></td>
                        <td class="py-3 text-right tabular-nums"><?= $bb['Debit'] > 0 ? 'Rp ' . number_format($bb['Debit'], 0, ',', '.') : '-' ?></td>
                        <td class="py-3 text-right tabular-nums text-emeraldbrand"><?= $bb['Kredit'] > 0 ? 'Rp ' . number_format($bb['Kredit'], 0, ',', '.') : '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if ($bbRows): ?>
                <tfoot class="border-t-2 border-slate-200 font-bold text-slate-900">
                    <tr>
                        <td colspan="3" class="py-3.5 text-right">TOTAL MUTASI:</td>
                        <td class="py-3.5 text-right tabular-nums">Rp <?= number_format($sumBBDebit, 0, ',', '.') ?></td>
                        <td class="py-3.5 text-right tabular-nums text-emeraldbrand">Rp <?= number_format($sumBBKredit, 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>

        <?php elseif ($tabAktif === 'arus_kas'): ?>
        <!-- =========================================================
             3. LAPORAN ARUS KAS (CASH FLOW)
        ========================================================== -->
        <?php
        $tglMulaiPeriode = $periodeTerpilih['Tgl_mulai'] ?? '1970-01-01';

        // Saldo Kas Awal dari periode-periode sebelum periode terpilih
        $stmtSaldoAwal = $pdo->prepare("
            SELECT COALESCE(SUM(dj.Debit - dj.Kredit), 0)
            FROM detail_jurnal dj
            JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal
            JOIN periode_akuntansi p ON j.ID_periode = p.ID_periode
            WHERE dj.Kode_akun IN ('101', '102') AND p.Tgl_mulai < ?
        ");
        $stmtSaldoAwal->execute([$tglMulaiPeriode]);
        $saldoKasAwal = (float) $stmtSaldoAwal->fetchColumn();

        $stmtMasuk = $pdo->prepare("
            SELECT j.Tanggal, j.Keterangan, a.nama_akun, dj.Debit AS Nominal
            FROM detail_jurnal dj
            JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal
            JOIN akun a ON dj.Kode_akun = a.kode_akun
            WHERE j.ID_periode = ? AND dj.Kode_akun IN ('101', '102') AND dj.Debit > 0
            ORDER BY j.Tanggal DESC, j.ID_jurnal DESC
        ");
        $stmtMasuk->execute([$pilihPeriodeId]);
        $kasMasuk = $stmtMasuk->fetchAll();

        $stmtKeluar = $pdo->prepare("
            SELECT j.Tanggal, j.Keterangan, a.nama_akun, dj.Kredit AS Nominal
            FROM detail_jurnal dj
            JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal
            JOIN akun a ON dj.Kode_akun = a.kode_akun
            WHERE j.ID_periode = ? AND dj.Kode_akun IN ('101', '102') AND dj.Kredit > 0
            ORDER BY j.Tanggal DESC, j.ID_jurnal DESC
        ");
        $stmtKeluar->execute([$pilihPeriodeId]);
        $kasKeluar = $stmtKeluar->fetchAll();

        $totMasuk      = array_sum(array_column($kasMasuk, 'Nominal'));
        $totKeluar     = array_sum(array_column($kasKeluar, 'Nominal'));
        $arusBersih    = $totMasuk - $totKeluar;
        $saldoKasAkhir = $saldoKasAwal + $arusBersih;
        ?>
        <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-5">
            <div>
                <h2 class="text-base font-bold text-slate-900">3. Laporan Arus Kas (Cash Flow Statement)</h2>
                <p class="text-xs text-slate-400 mt-0.5">Rekap pergerakan kas fisik (101) & kas bank/QRIS (102) — <?= htmlspecialchars($periodeTerpilih['Nama_periode'] ?? '-') ?></p>
            </div>
            <span class="text-[11px] font-semibold bg-emeraldbrand-light text-emeraldbrand px-3 py-1 rounded-full">AKUN KAS: 101 & 102</span>
        </div>

        <div class="space-y-5 text-xs">
            <div class="bg-slate-50 rounded-xl px-4 py-3 flex justify-between items-center font-semibold text-slate-700">
                <span>Saldo Kas & Bank Awal Periode</span>
                <span class="tabular-nums">Rp <?= number_format($saldoKasAwal, 0, ',', '.') ?></span>
            </div>

            <!-- Arus Kas Masuk -->
            <div>
                <h3 class="font-bold text-slate-800 mb-2">A. Arus Kas Masuk (Penerimaan Operasional)</h3>
                <div class="bg-[#F8FAFC] rounded-2xl p-4 space-y-2.5">
                    <?php if (!$kasMasuk): ?><p class="text-slate-400">Belum ada penerimaan kas pada periode ini.</p><?php endif; ?>
                    <?php foreach ($kasMasuk as $km): ?>
                    <div class="flex justify-between items-center">
                        <div>
                            <span class="font-medium text-slate-800"><?= htmlspecialchars($km['Keterangan']) ?></span>
                            <span class="text-[11px] text-slate-400 ml-2">(<?= htmlspecialchars($km['nama_akun']) ?> • <?= htmlspecialchars($km['Tanggal']) ?>)</span>
                        </div>
                        <span class="font-semibold text-emeraldbrand tabular-nums">+ Rp <?= number_format($km['Nominal'], 0, ',', '.') ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="border-t border-slate-200 pt-2.5 flex justify-between font-bold text-slate-900">
                        <span>Total Arus Kas Masuk</span>
                        <span class="tabular-nums">Rp <?= number_format($totMasuk, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>

            <!-- Arus Kas Keluar -->
            <div>
                <h3 class="font-bold text-slate-800 mb-2">B. Arus Kas Keluar (Pengeluaran Operasional)</h3>
                <div class="bg-[#F8FAFC] rounded-2xl p-4 space-y-2.5">
                    <?php if (!$kasKeluar): ?><p class="text-slate-400">Belum ada pengeluaran kas pada periode ini.</p><?php endif; ?>
                    <?php foreach ($kasKeluar as $kk): ?>
                    <div class="flex justify-between items-center">
                        <div>
                            <span class="font-medium text-slate-800"><?= htmlspecialchars($kk['Keterangan']) ?></span>
                            <span class="text-[11px] text-slate-400 ml-2">(<?= htmlspecialchars($kk['nama_akun']) ?> • <?= htmlspecialchars($kk['Tanggal']) ?>)</span>
                        </div>
                        <span class="font-semibold text-rose-600 tabular-nums">- Rp <?= number_format($kk['Nominal'], 0, ',', '.') ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="border-t border-slate-200 pt-2.5 flex justify-between font-bold text-slate-900">
                        <span>Total Arus Kas Keluar</span>
                        <span class="tabular-nums">Rp <?= number_format($totKeluar, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>

            <!-- Saldo Kas Akhir -->
            <div class="bg-emeraldbrand text-white rounded-2xl p-4 flex justify-between items-center">
                <div>
                    <span class="font-bold text-sm block text-white">Saldo Kas & Bank Akhir Periode</span>
                    <span class="text-[11px] text-blue-100">Mutasi Kas Bersih Periode Ini: <?= $arusBersih >= 0 ? '+Rp ' . number_format($arusBersih, 0, ',', '.') : '-Rp ' . number_format(abs($arusBersih), 0, ',', '.') ?></span>
                </div>
                <span class="text-lg font-extrabold tabular-nums text-white">Rp <?= number_format($saldoKasAkhir, 0, ',', '.') ?></span>
            </div>
        </div>

        <?php elseif ($tabAktif === 'neraca_saldo'): ?>
        <!-- =========================================================
             4. NERACA SALDO (TRIAL BALANCE)
        ========================================================== -->
        <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-5">
            <div>
                <h2 class="text-base font-bold text-slate-900">4. Neraca Saldo (Trial Balance)</h2>
                <p class="text-xs text-slate-400 mt-0.5">
                    Keseimbangan saldo akun periode <?= htmlspecialchars($periodeTerpilih['Nama_periode'] ?? '-') ?>
                    (<?= ($periodeTerpilih['Status'] ?? '') === 'Ditutup' ? 'Setelah Penutupan' : 'Periode Berjalan' ?>)
                </p>
            </div>
            <span class="text-[11px] font-semibold bg-emeraldbrand-light text-emeraldbrand px-3 py-1 rounded-full">VIEW v_neraca_saldo</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-slate-400 border-b border-slate-100">
                    <tr>
                        <th class="pb-3 font-medium">Kode</th>
                        <th class="pb-3 font-medium">Nama Akun</th>
                        <th class="pb-3 font-medium">Kategori</th>
                        <th class="pb-3 font-medium text-right">Saldo Debit</th>
                        <th class="pb-3 font-medium text-right">Saldo Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php
                    $totDebit  = 0.0;
                    $totKredit = 0.0;
                    $stmtNS = $pdo->prepare("SELECT * FROM v_neraca_saldo WHERE ID_periode = ? ORDER BY kode_akun ASC");
                    $stmtNS->execute([$pilihPeriodeId]);
                    foreach ($stmtNS->fetchAll() as $ns):
                        $totDebit  += (float) $ns['Saldo_Debit'];
                        $totKredit += (float) $ns['Saldo_Kredit'];
                    ?>
                    <tr class="hover:bg-slate-50/80">
                        <td class="py-3 font-bold text-emeraldbrand font-mono"><?= htmlspecialchars($ns['kode_akun']) ?></td>
                        <td class="py-3 font-semibold text-slate-900"><?= htmlspecialchars($ns['nama_akun']) ?></td>
                        <td class="py-3 text-slate-500"><?= htmlspecialchars($ns['tipe_akun']) ?></td>
                        <td class="py-3 text-right tabular-nums">Rp <?= number_format($ns['Saldo_Debit'], 0, ',', '.') ?></td>
                        <td class="py-3 text-right tabular-nums">Rp <?= number_format($ns['Saldo_Kredit'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="border-t-2 border-slate-200 font-bold text-slate-900">
                    <tr>
                        <td colspan="3" class="py-3.5 text-right">TOTAL NERACA SALDO:</td>
                        <td class="py-3.5 text-right tabular-nums text-emeraldbrand">Rp <?= number_format($totDebit, 0, ',', '.') ?></td>
                        <td class="py-3.5 text-right tabular-nums text-emeraldbrand">Rp <?= number_format($totKredit, 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <?php elseif ($tabAktif === 'laba_rugi'): ?>
        <!-- =========================================================
             5. LAPORAN LABA RUGI (INCOME STATEMENT)
        ========================================================== -->
        <?php
        // Mengecualikan jurnal_penutup agar kinerja laba/rugi periode tetap terlihat meskipun periode sudah ditutup
        $stmtPend = $pdo->prepare("
            SELECT a.kode_akun, a.nama_akun,
                   COALESCE(SUM(CASE WHEN j.ID_periode = ? AND jp.ID_jurnal IS NULL THEN (dj.Kredit - dj.Debit) ELSE 0 END), 0) AS Saldo
            FROM akun a
            LEFT JOIN detail_jurnal dj ON a.kode_akun = dj.Kode_akun
            LEFT JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal
            LEFT JOIN jurnal_penutup jp ON j.ID_jurnal = jp.ID_jurnal
            WHERE a.tipe_akun = 'Pendapatan'
            GROUP BY a.kode_akun, a.nama_akun
            ORDER BY a.kode_akun ASC
        ");
        $stmtPend->execute([$pilihPeriodeId]);
        $pendapatanList = $stmtPend->fetchAll();

        $stmtBeb = $pdo->prepare("
            SELECT a.kode_akun, a.nama_akun,
                   COALESCE(SUM(CASE WHEN j.ID_periode = ? AND jp.ID_jurnal IS NULL THEN (dj.Debit - dj.Kredit) ELSE 0 END), 0) AS Saldo
            FROM akun a
            LEFT JOIN detail_jurnal dj ON a.kode_akun = dj.Kode_akun
            LEFT JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal
            LEFT JOIN jurnal_penutup jp ON j.ID_jurnal = jp.ID_jurnal
            WHERE a.tipe_akun = 'Beban'
            GROUP BY a.kode_akun, a.nama_akun
            ORDER BY a.kode_akun ASC
        ");
        $stmtBeb->execute([$pilihPeriodeId]);
        $bebanList = $stmtBeb->fetchAll();

        $totPendapatan = array_sum(array_column($pendapatanList, 'Saldo'));
        $totBeban      = array_sum(array_column($bebanList, 'Saldo'));
        $labaBersih    = $totPendapatan - $totBeban;
        ?>
        <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-5">
            <div>
                <h2 class="text-base font-bold text-slate-900">5. Laporan Laba Rugi (Income Statement)</h2>
                <p class="text-xs text-slate-400 mt-0.5">
                    Perhitungan kinerja pendapatan dikurangi beban periode <?= htmlspecialchars($periodeTerpilih['Nama_periode'] ?? '-') ?>
                </p>
            </div>
            <span class="text-[11px] font-semibold bg-emeraldbrand-light text-emeraldbrand px-3 py-1 rounded-full">AKUN: PENDAPATAN & BEBAN</span>
        </div>

        <div class="space-y-6 text-xs">
            <!-- Pendapatan -->
            <div>
                <h3 class="font-bold text-slate-800 mb-2">Pendapatan Usaha (Revenue)</h3>
                <div class="bg-[#F8FAFC] rounded-2xl p-4 space-y-2.5">
                    <?php foreach ($pendapatanList as $p): ?>
                    <div class="flex justify-between">
                        <span class="text-slate-700"><?= htmlspecialchars($p['kode_akun']) ?> — <?= htmlspecialchars($p['nama_akun']) ?></span>
                        <span class="font-semibold text-slate-900 tabular-nums">Rp <?= number_format($p['Saldo'], 0, ',', '.') ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="border-t border-slate-200 pt-2.5 flex justify-between font-bold text-slate-900">
                        <span>Total Pendapatan</span>
                        <span class="tabular-nums text-emeraldbrand">Rp <?= number_format($totPendapatan, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>

            <!-- Beban -->
            <div>
                <h3 class="font-bold text-slate-800 mb-2">Beban Operasional (Expenses)</h3>
                <div class="bg-[#F8FAFC] rounded-2xl p-4 space-y-2.5">
                    <?php foreach ($bebanList as $b): ?>
                    <div class="flex justify-between">
                        <span class="text-slate-700"><?= htmlspecialchars($b['kode_akun']) ?> — <?= htmlspecialchars($b['nama_akun']) ?></span>
                        <span class="font-semibold text-slate-900 tabular-nums">Rp <?= number_format($b['Saldo'], 0, ',', '.') ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="border-t border-slate-200 pt-2.5 flex justify-between font-bold text-slate-900">
                        <span>Total Beban Operasional</span>
                        <span class="tabular-nums text-rose-600">(Rp <?= number_format($totBeban, 0, ',', '.') ?>)</span>
                    </div>
                </div>
            </div>

            <!-- Laba / Rugi Bersih -->
            <div class="<?= $labaBersih >= 0 ? 'bg-emeraldbrand' : 'bg-rose-600' ?> text-white rounded-2xl p-4 flex justify-between items-center">
                <div>
                    <span class="font-bold text-sm block text-white"><?= $labaBersih >= 0 ? 'Laba Bersih (Net Profit)' : 'Rugi Bersih (Net Loss)' ?></span>
                    <?php if (($periodeTerpilih['Status'] ?? '') === 'Ditutup'): ?>
                        <span class="text-[11px] text-white/80">Telah ditutup ke Akun 301 — Modal Pemilik Studio</span>
                    <?php endif; ?>
                </div>
                <span class="text-lg font-extrabold tabular-nums text-white">
                    <?= $labaBersih >= 0 ? 'Rp ' . number_format($labaBersih, 0, ',', '.') : '-Rp ' . number_format(abs($labaBersih), 0, ',', '.') ?>
                </span>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<!-- MODAL CATAT BEBAN OPERASIONAL -->
<div id="modalBeban" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-[26px] max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Catat Beban Operasional</h3>
            <button type="button" onclick="document.getElementById('modalBeban').classList.add('hidden')" class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center">✕</button>
        </div>
        <form method="POST" class="space-y-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-700 mb-1.5">Sumber Pembayaran (Kredit)</label>
                <select name="akun_kas" class="w-full bg-[#F5F7F6] border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-800">
                    <option value="101">101 — Kas Tunai (Saldo: Rp <?= number_format($saldoKas101, 0, ',', '.') ?>)</option>
                    <option value="102">102 — Kas Bank / QRIS (Saldo: Rp <?= number_format($saldoKas102, 0, ',', '.') ?>)</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1.5">Keterangan Pengeluaran (Debit 501)</label>
                <input type="text" name="keterangan" required placeholder="Contoh: Gaji Instruktur Yoga" class="w-full bg-[#F5F7F6] border border-slate-200 rounded-xl px-3.5 py-2.5">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1.5">Nominal (Rp)</label>
                <input type="number" name="nominal" min="1" step="any" required placeholder="300000" class="w-full bg-[#F5F7F6] border border-slate-200 rounded-xl px-3.5 py-2.5">
            </div>
            <button type="submit" name="tambah_beban" class="w-full bg-emeraldbrand hover:bg-emeraldbrand-dark text-white font-semibold py-3 rounded-full transition">
                Posting Jurnal & Buku Besar
            </button>
        </form>
    </div>
</div>

<!-- MODAL BUKA PERIODE AKUNTANSI BARU -->
<div id="modalPeriode" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-[26px] max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Buka Periode Akuntansi Baru</h3>
            <button type="button" onclick="document.getElementById('modalPeriode').classList.add('hidden')" class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center">✕</button>
        </div>
        <form method="POST" class="space-y-4 text-xs">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">ID Periode</label>
                    <input type="text" name="id_periode_baru" maxlength="15" required value="<?= htmlspecialchars($saranIdPeriode) ?>" class="w-full bg-[#F5F7F6] border border-slate-200 rounded-xl px-3.5 py-2.5 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Nama Periode</label>
                    <input type="text" name="nama_periode_baru" required value="<?= htmlspecialchars($saranNamaPeriode) ?>" class="w-full bg-[#F5F7F6] border border-slate-200 rounded-xl px-3.5 py-2.5">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Tanggal Mulai</label>
                    <input type="date" name="tgl_mulai_baru" required value="<?= htmlspecialchars($saranTglMulai) ?>" class="w-full bg-[#F5F7F6] border border-slate-200 rounded-xl px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Tanggal Selesai</label>
                    <input type="date" name="tgl_selesai_baru" required value="<?= htmlspecialchars($saranTglSelesai) ?>" class="w-full bg-[#F5F7F6] border border-slate-200 rounded-xl px-3.5 py-2.5">
                </div>
            </div>
            <button type="submit" name="buka_periode" class="w-full bg-emeraldbrand hover:bg-emeraldbrand-dark text-white font-semibold py-3 rounded-full transition">
                Aktifkan Periode Baru
            </button>
        </form>
    </div>
</div>

</main></div></body></html>
