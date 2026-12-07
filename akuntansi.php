<?php
require 'koneksi.php';

$pesan = '';
$tipePesan = '';

// 1. EKSEKUSI STORED PROCEDURE TUTUP BUKU
if (isset($_POST['tutup_buku'])) {
    $id_periode = $_POST['id_periode'];
    try {
        $stmt = $pdo->prepare("CALL sp_tutup_buku(?)");
        $stmt->execute([$id_periode]);
        $pesan = "Stored Procedure sp_tutup_buku('$id_periode') berhasil dieksekusi! Jurnal Penutup telah dibuat & periode dikunci.";
        $tipePesan = "emerald";
    } catch (PDOException $e) {
        $pesan = "Error Stored Procedure: " . $e->getMessage();
        $tipePesan = "red";
    }
}

// 2. INPUT JURNAL BEBAN MANUAL
if (isset($_POST['tambah_beban'])) {
    try {
        $pdo->beginTransaction();
        $kodeUnik  = date('dHis') . rand(10, 99);
        $id_jurnal = 'JRN-EXP-' . $kodeUnik;
        $nominal   = (float) $_POST['nominal'];
        $ket       = trim($_POST['keterangan']);
        $periode   = $pdo->query("SELECT ID_periode FROM periode_akuntansi WHERE Status = 'Aktif' LIMIT 1")->fetchColumn();

        if (!$periode) {
            throw new Exception("Tidak ada periode akuntansi yang aktif.");
        }

        $pdo->prepare("INSERT INTO jurnal (ID_jurnal, ID_periode, Tanggal, Keterangan) VALUES (?, ?, CURDATE(), ?)")
            ->execute([$id_jurnal, $periode, $ket]);
        $pdo->prepare("INSERT INTO jurnal_umum (ID_jurnal, ID_transaksi, No_bukti) VALUES (?, NULL, ?)")
            ->execute([$id_jurnal, 'BKK-' . $kodeUnik]);
        
        // Debit Beban (501), Kredit Kas Tunai (101)
        $dj1 = 'DJ-D-' . $kodeUnik;
        $dj2 = 'DJ-K-' . $kodeUnik;
        $pdo->prepare("INSERT INTO detail_jurnal VALUES (?, ?, '501', ?, 0.00)")->execute([$dj1, $id_jurnal, $nominal]);
        $pdo->prepare("INSERT INTO detail_jurnal VALUES (?, ?, '101', 0.00, ?)")->execute([$dj2, $id_jurnal, $nominal]);

        // Posting ke Buku Besar
        $pdo->prepare("INSERT INTO buku_besar VALUES (?, ?, NOW())")->execute(['BB-D-' . $kodeUnik, $dj1]);
        $pdo->prepare("INSERT INTO buku_besar VALUES (?, ?, NOW())")->execute(['BB-K-' . $kodeUnik, $dj2]);

        $pdo->commit();
        $pesan = "Jurnal beban operasional berhasil dicatat dan diposting ke Buku Besar!";
        $tipePesan = "emerald";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $pesan = "Gagal mencatat beban: " . $e->getMessage();
        $tipePesan = "red";
    }
}

$periodeAktif = $pdo->query("SELECT * FROM periode_akuntansi LIMIT 1")->fetch();
$tabAktif     = $_GET['laporan'] ?? 'jurnal'; // Default: 1. Rekapitulasi Jurnal
$filterAkun   = $_GET['akun'] ?? '';

include 'header.php';
?>

<!-- Header Halaman & Aksi Periode -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-zinc-900">Laporan Akuntansi</h1>
        <p class="text-xs text-zinc-500 mt-1">Semua laporan keuangan inti untuk tim akuntansi & audit studio.</p>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <!-- Tombol Buka Modal Catat Beban -->
        <button onclick="document.getElementById('modalBeban').classList.remove('hidden')" class="bg-white hover:bg-zinc-100 text-zinc-800 px-4 py-2.5 rounded-full text-xs font-semibold shadow-sm transition">
            + Catat Beban Manual
        </button>

        <!-- Tombol Tutup Buku -->
        <?php if ($periodeAktif && $periodeAktif['Status'] === 'Aktif'): ?>
        <form method="POST" onsubmit="return confirm('Jalankan Stored Procedure sp_tutup_buku untuk menutup periode ini?')">
            <input type="hidden" name="id_periode" value="<?= $periodeAktif['ID_periode'] ?>">
            <button type="submit" name="tutup_buku" class="bg-emeraldbrand hover:bg-emeraldbrand-dark text-white font-semibold px-5 py-2.5 rounded-full text-xs shadow-sm transition">
                Tutup Buku (<?= htmlspecialchars($periodeAktif['Nama_periode']) ?>)
            </button>
        </form>
        <?php else: ?>
            <span class="px-4 py-2 rounded-full bg-zinc-200 text-zinc-700 text-xs font-semibold">
                Status: <?= htmlspecialchars($periodeAktif['Status'] ?? 'Ditutup') ?>
            </span>
        <?php endif; ?>
    </div>
</div>

<?php if ($pesan): ?>
<div class="mb-6 p-4 rounded-2xl border <?= $tipePesan === 'red' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?> text-xs font-medium">
    <?= htmlspecialchars($pesan) ?>
</div>
<?php endif; ?>

<!-- LAYOUT UTAMA: Kiri (Menu 1-5 Bertumpuk Seperti Referensi) | Kanan (Preview Laporan) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- KOLOM KIRI (4 Kolom): Daftar 5 Laporan Akuntansi -->
    <div class="lg:col-span-4 space-y-3">
        <?php
        $daftarLaporan = [
            'jurnal' => [
                'judul' => 'Rekapitulasi Jurnal',
                'sub'   => 'Laporan Rekapitulasi Jurnal Umum & Penutup',
                'badge' => 'jurnal'
            ],
            'buku_besar' => [
                'judul' => 'Buku Besar & Arus Kas Akuntansi',
                'sub'   => 'Laporan dalam bentuk Buku Besar per akun',
                'badge' => 'VIEW v_buku_besar'
            ],
            'arus_kas' => [
                'judul' => 'Laporan Arus Kas',
                'sub'   => 'Preview tampilan laporan arus kas masuk & keluar',
                'badge' => 'Akun 101 & 102'
            ],
            'neraca_saldo' => [
                'judul' => 'Neraca Saldo',
                'sub'   => 'Laporan dalam bentuk Neraca Saldo (Trial Balance)',
                'badge' => 'VIEW v_neraca_saldo'
            ],
            'laba_rugi' => [
                'judul' => 'Laporan Laba Rugi',
                'sub'   => 'Laporan dalam bentuk Laba Rugi periode berjalan',
                'badge' => 'Akun 400 & 500'
            ],
        ];

        foreach ($daftarLaporan as $key => $item):
            $isActive = ($tabAktif === $key);
        ?>
        <a href="?laporan=<?= $key ?>" class="block p-5 rounded-[22px] transition-all <?= $isActive ? 'bg-white ring-2 ring-emeraldbrand shadow-sm' : 'bg-white/75 hover:bg-white shadow-sm' ?>">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold <?= $isActive ? 'text-emeraldbrand' : 'text-zinc-900' ?>">
                        <?= $item['judul'] ?>
                    </h3>
                    <p class="text-xs text-zinc-400 mt-1"><?= $item['sub'] ?></p>
                </div>
                <span class="text-[10px] font-semibold px-2.5 py-1 rounded-full <?= $isActive ? 'bg-emeraldbrand-light text-emeraldbrand' : 'bg-zinc-100 text-zinc-500' ?>">
                    <?= $item['badge'] ?>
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
        <div class="flex items-center justify-between border-b border-zinc-100 pb-4 mb-5">
            <div>
                <h2 class="text-base font-bold text-zinc-900">1. Rekapitulasi Jurnal</h2>
                <p class="text-xs text-zinc-400 mt-0.5">Catatan ayat jurnal kronologis (Debit & Kredit)</p>
            </div>
            <span class="text-[11px] font-semibold bg-emeraldbrand-light text-emeraldbrand px-3 py-1 rounded-full">TABEL: jurnal & detail_jurnal</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-zinc-400 border-b border-zinc-100">
                    <tr>
                        <th class="pb-3 font-medium">Tanggal</th>
                        <th class="pb-3 font-medium">No. Jurnal / Bukti</th>
                        <th class="pb-3 font-medium">Nama Akun</th>
                        <th class="pb-3 font-medium text-right">Debit</th>
                        <th class="pb-3 font-medium text-right">Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <?php
                    $jurnalRows = $pdo->query("SELECT * FROM v_buku_besar ORDER BY Tanggal DESC, ID_jurnal DESC")->fetchAll();
                    foreach ($jurnalRows as $r): ?>
                    <tr class="hover:bg-zinc-50/80">
                        <td class="py-3 text-zinc-500"><?= $r['Tanggal'] ?></td>
                        <td class="py-3">
                            <span class="font-semibold text-zinc-900"><?= $r['ID_jurnal'] ?></span><br>
                            <span class="text-[11px] text-zinc-400"><?= htmlspecialchars($r['Keterangan']) ?></span>
                        </td>
                        <td class="py-3 <?= $r['Kredit'] > 0 ? 'pl-6 text-zinc-500' : 'font-semibold text-zinc-800' ?>">
                            <?= $r['kode_akun'] ?> — <?= htmlspecialchars($r['nama_akun']) ?>
                        </td>
                        <td class="py-3 text-right tabular-nums font-medium text-zinc-900">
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
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 pb-4 mb-5">
            <div>
                <h2 class="text-base font-bold text-zinc-900">2. Buku Besar & Arus Kas Akuntansi</h2>
                <p class="text-xs text-zinc-400 mt-0.5">Mutasi posting per akun dari <code class="text-emeraldbrand">VIEW v_buku_besar</code></p>
            </div>
            <!-- Filter Akun -->
            <form method="GET" class="flex items-center gap-2">
                <input type="hidden" name="laporan" value="buku_besar">
                <select name="akun" onchange="this.form.submit()" class="bg-[#F5F7F6] border border-zinc-200 rounded-full px-3.5 py-1.5 text-xs font-medium text-zinc-700">
                    <option value="">Semua Akun (COA)</option>
                    <?php foreach ($pdo->query("SELECT * FROM akun ORDER BY kode_akun") as $ak): ?>
                    <option value="<?= $ak['kode_akun'] ?>" <?= $filterAkun === $ak['kode_akun'] ? 'selected' : '' ?>>
                        <?= $ak['kode_akun'] ?> — <?= htmlspecialchars($ak['nama_akun']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-zinc-400 border-b border-zinc-100">
                    <tr>
                        <th class="pb-3 font-medium">Tanggal</th>
                        <th class="pb-3 font-medium">Akun</th>
                        <th class="pb-3 font-medium">Keterangan</th>
                        <th class="pb-3 font-medium text-right">Debit</th>
                        <th class="pb-3 font-medium text-right">Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <?php
                    $sqlBB = "SELECT * FROM v_buku_besar";
                    if ($filterAkun !== '') {
                        $stmtBB = $pdo->prepare($sqlBB . " WHERE kode_akun = ? ORDER BY Tanggal ASC");
                        $stmtBB->execute([$filterAkun]);
                        $bbRows = $stmtBB->fetchAll();
                    } else {
                        $bbRows = $pdo->query($sqlBB . " ORDER BY kode_akun ASC, Tanggal ASC")->fetchAll();
                    }
                    foreach ($bbRows as $bb): ?>
                    <tr class="hover:bg-zinc-50/80">
                        <td class="py-3 text-zinc-500"><?= $bb['Tanggal'] ?></td>
                        <td class="py-3 font-semibold text-zinc-900"><?= $bb['kode_akun'] ?> — <?= htmlspecialchars($bb['nama_akun']) ?></td>
                        <td class="py-3 text-zinc-500"><?= htmlspecialchars($bb['Keterangan']) ?></td>
                        <td class="py-3 text-right tabular-nums"><?= $bb['Debit'] > 0 ? 'Rp ' . number_format($bb['Debit'], 0, ',', '.') : '-' ?></td>
                        <td class="py-3 text-right tabular-nums text-emeraldbrand"><?= $bb['Kredit'] > 0 ? 'Rp ' . number_format($bb['Kredit'], 0, ',', '.') : '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php elseif ($tabAktif === 'arus_kas'): ?>
        <!-- =========================================================
             3. LAPORAN ARUS KAS (CASH FLOW)
        ========================================================== -->
        <?php
        $kasMasuk = $pdo->query("
            SELECT j.Tanggal, j.Keterangan, a.nama_akun, dj.Debit AS Nominal
            FROM detail_jurnal dj
            JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal
            JOIN akun a ON dj.Kode_akun = a.kode_akun
            WHERE dj.Kode_akun IN ('101', '102') AND dj.Debit > 0
            ORDER BY j.Tanggal DESC
        ")->fetchAll();

        $kasKeluar = $pdo->query("
            SELECT j.Tanggal, j.Keterangan, a.nama_akun, dj.Kredit AS Nominal
            FROM detail_jurnal dj
            JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal
            JOIN akun a ON dj.Kode_akun = a.kode_akun
            WHERE dj.Kode_akun IN ('101', '102') AND dj.Kredit > 0
            ORDER BY j.Tanggal DESC
        ")->fetchAll();

        $totMasuk  = array_sum(array_column($kasMasuk, 'Nominal'));
        $totKeluar = array_sum(array_column($kasKeluar, 'Nominal'));
        $arusBersih = $totMasuk - $totKeluar;
        ?>
        <div class="flex items-center justify-between border-b border-zinc-100 pb-4 mb-5">
            <div>
                <h2 class="text-base font-bold text-zinc-900">3. Laporan Arus Kas (Cash Flow Statement)</h2>
                <p class="text-xs text-zinc-400 mt-0.5">Rekap pergerakan kas fisik (101) & kas bank/QRIS (102)</p>
            </div>
            <span class="text-[11px] font-semibold bg-emeraldbrand-light text-emeraldbrand px-3 py-1 rounded-full">AKUN KAS: 101 & 102</span>
        </div>

        <div class="space-y-6 text-xs">
            <!-- Arus Kas Masuk -->
            <div>
                <h3 class="font-bold text-zinc-800 mb-2">A. Arus Kas Masuk (Penerimaan Operasional)</h3>
                <div class="bg-[#F8FAFC] rounded-2xl p-4 space-y-2.5">
                    <?php if (!$kasMasuk): ?><p class="text-zinc-400">Belum ada penerimaan kas.</p><?php endif; ?>
                    <?php foreach ($kasMasuk as $km): ?>
                    <div class="flex justify-between items-center">
                        <div>
                            <span class="font-medium text-zinc-800"><?= htmlspecialchars($km['Keterangan']) ?></span>
                            <span class="text-[11px] text-zinc-400 ml-2">(<?= $km['nama_akun'] ?> • <?= $km['Tanggal'] ?>)</span>
                        </div>
                        <span class="font-semibold text-emeraldbrand tabular-nums">+ Rp <?= number_format($km['Nominal'], 0, ',', '.') ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="border-t border-zinc-200 pt-2.5 flex justify-between font-bold text-zinc-900">
                        <span>Total Arus Kas Masuk</span>
                        <span class="tabular-nums">Rp <?= number_format($totMasuk, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>

            <!-- Arus Kas Keluar -->
            <div>
                <h3 class="font-bold text-zinc-800 mb-2">B. Arus Kas Keluar (Pengeluaran Operasional)</h3>
                <div class="bg-[#F8FAFC] rounded-2xl p-4 space-y-2.5">
                    <?php if (!$kasKeluar): ?><p class="text-zinc-400">Belum ada pengeluaran kas.</p><?php endif; ?>
                    <?php foreach ($kasKeluar as $kk): ?>
                    <div class="flex justify-between items-center">
                        <div>
                            <span class="font-medium text-zinc-800"><?= htmlspecialchars($kk['Keterangan']) ?></span>
                            <span class="text-[11px] text-zinc-400 ml-2">(<?= $kk['nama_akun'] ?> • <?= $kk['Tanggal'] ?>)</span>
                        </div>
                        <span class="font-semibold text-rose-600 tabular-nums">- Rp <?= number_format($kk['Nominal'], 0, ',', '.') ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="border-t border-zinc-200 pt-2.5 flex justify-between font-bold text-zinc-900">
                        <span>Total Arus Kas Keluar</span>
                        <span class="tabular-nums">Rp <?= number_format($totKeluar, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>

            <!-- Saldo Kas Akhir -->
            <div class="bg-emeraldbrand text-white rounded-2xl p-4 flex justify-between items-center">
                <span class="font-bold text-sm">Kenaikan / Saldo Kas Bersih Akhir Periode</span>
                <span class="text-lg font-extrabold tabular-nums">Rp <?= number_format($arusBersih, 0, ',', '.') ?></span>
            </div>
        </div>

        <?php elseif ($tabAktif === 'neraca_saldo'): ?>
        <!-- =========================================================
             4. NERACA SALDO (TRIAL BALANCE)
        ========================================================== -->
        <div class="flex items-center justify-between border-b border-zinc-100 pb-4 mb-5">
            <div>
                <h2 class="text-base font-bold text-zinc-900">4. Neraca Saldo (Trial Balance)</h2>
                <p class="text-xs text-zinc-400 mt-0.5">Keseimbangan saldo akhir seluruh akun <code class="text-emeraldbrand">VIEW v_neraca_saldo</code></p>
            </div>
            <span class="text-[11px] font-semibold bg-emeraldbrand-light text-emeraldbrand px-3 py-1 rounded-full">VIEW v_neraca_saldo</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-zinc-400 border-b border-zinc-100">
                    <tr>
                        <th class="pb-3 font-medium">Kode</th>
                        <th class="pb-3 font-medium">Nama Akun</th>
                        <th class="pb-3 font-medium">Kategori</th>
                        <th class="pb-3 font-medium text-right">Saldo Debit</th>
                        <th class="pb-3 font-medium text-right">Saldo Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <?php
                    $totDebit = 0;
                    $totKredit = 0;
                    foreach ($pdo->query("SELECT * FROM v_neraca_saldo") as $ns):
                        $totDebit += $ns['Saldo_Debit'];
                        $totKredit += $ns['Saldo_Kredit'];
                    ?>
                    <tr class="hover:bg-zinc-50/80">
                        <td class="py-3 font-bold text-emeraldbrand"><?= $ns['kode_akun'] ?></td>
                        <td class="py-3 font-semibold text-zinc-900"><?= htmlspecialchars($ns['nama_akun']) ?></td>
                        <td class="py-3 text-zinc-500"><?= $ns['tipe_akun'] ?></td>
                        <td class="py-3 text-right tabular-nums">Rp <?= number_format($ns['Saldo_Debit'], 0, ',', '.') ?></td>
                        <td class="py-3 text-right tabular-nums">Rp <?= number_format($ns['Saldo_Kredit'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="border-t-2 border-zinc-200 font-bold text-zinc-900">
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
        $pendapatanList = $pdo->query("
            SELECT a.kode_akun, a.nama_akun, COALESCE(SUM(dj.Kredit - dj.Debit), 0) AS Saldo
            FROM akun a
            LEFT JOIN detail_jurnal dj ON a.kode_akun = dj.Kode_akun
            WHERE a.tipe_akun = 'Pendapatan'
            GROUP BY a.kode_akun, a.nama_akun
        ")->fetchAll();

        $bebanList = $pdo->query("
            SELECT a.kode_akun, a.nama_akun, COALESCE(SUM(dj.Debit - dj.Kredit), 0) AS Saldo
            FROM akun a
            LEFT JOIN detail_jurnal dj ON a.kode_akun = dj.Kode_akun
            WHERE a.tipe_akun = 'Beban'
            GROUP BY a.kode_akun, a.nama_akun
        ")->fetchAll();

        $totPendapatan = array_sum(array_column($pendapatanList, 'Saldo'));
        $totBeban      = array_sum(array_column($bebanList, 'Saldo'));
        $labaBersih    = $totPendapatan - $totBeban;
        ?>
        <div class="flex items-center justify-between border-b border-zinc-100 pb-4 mb-5">
            <div>
                <h2 class="text-base font-bold text-zinc-900">5. Laporan Laba Rugi (Income Statement)</h2>
                <p class="text-xs text-zinc-400 mt-0.5">Perhitungan kinerja pendapatan dikurangi beban operasional studio</p>
            </div>
            <span class="text-[11px] font-semibold bg-emeraldbrand-light text-emeraldbrand px-3 py-1 rounded-full">AKUN: PENDAPATAN & BEBAN</span>
        </div>

        <div class="space-y-6 text-xs">
            <!-- Pendapatan -->
            <div>
                <h3 class="font-bold text-zinc-800 mb-2">Pendapatan Usaha (Revenue)</h3>
                <div class="bg-[#F8FAFC] rounded-2xl p-4 space-y-2.5">
                    <?php foreach ($pendapatanList as $p): ?>
                    <div class="flex justify-between">
                        <span class="text-zinc-700"><?= $p['kode_akun'] ?> — <?= htmlspecialchars($p['nama_akun']) ?></span>
                        <span class="font-semibold text-zinc-900 tabular-nums">Rp <?= number_format($p['Saldo'], 0, ',', '.') ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="border-t border-zinc-200 pt-2.5 flex justify-between font-bold text-zinc-900">
                        <span>Total Pendapatan</span>
                        <span class="tabular-nums text-emeraldbrand">Rp <?= number_format($totPendapatan, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>

            <!-- Beban -->
            <div>
                <h3 class="font-bold text-zinc-800 mb-2">Beban Operasional (Expenses)</h3>
                <div class="bg-[#F8FAFC] rounded-2xl p-4 space-y-2.5">
                    <?php foreach ($bebanList as $b): ?>
                    <div class="flex justify-between">
                        <span class="text-zinc-700"><?= $b['kode_akun'] ?> — <?= htmlspecialchars($b['nama_akun']) ?></span>
                        <span class="font-semibold text-zinc-900 tabular-nums">Rp <?= number_format($b['Saldo'], 0, ',', '.') ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="border-t border-zinc-200 pt-2.5 flex justify-between font-bold text-zinc-900">
                        <span>Total Beban Operasional</span>
                        <span class="tabular-nums text-rose-600">(Rp <?= number_format($totBeban, 0, ',', '.') ?>)</span>
                    </div>
                </div>
            </div>

            <!-- Laba / Rugi Bersih -->
            <div class="<?= $labaBersih >= 0 ? 'bg-emeraldbrand' : 'bg-rose-600' ?> text-white rounded-2xl p-4 flex justify-between items-center">
                <span class="font-bold text-sm"><?= $labaBersih >= 0 ? 'Laba Bersih (Net Profit)' : 'Rugi Bersih (Net Loss)' ?></span>
                <span class="text-lg font-extrabold tabular-nums">Rp <?= number_format($labaBersih, 0, ',', '.') ?></span>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<!-- MODAL CATAT BEBAN OPERASIONAL -->
<div id="modalBeban" class="hidden fixed inset-0 z-50 bg-zinc-900/40 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-[26px] max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-zinc-900">Catat Beban Operasional</h3>
            <button onclick="document.getElementById('modalBeban').classList.add('hidden')" class="w-8 h-8 rounded-full bg-zinc-100 text-zinc-500 flex items-center justify-center">✕</button>
        </div>
        <form method="POST" class="space-y-4 text-xs">
            <div>
                <label class="block font-semibold text-zinc-700 mb-1.5">Keterangan Pengeluaran</label>
                <input type="text" name="keterangan" required placeholder="Contoh: Gaji Instruktur Yoga" class="w-full bg-[#F5F7F6] border border-zinc-200 rounded-xl px-3.5 py-2.5">
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1.5">Nominal (Rp)</label>
                <input type="number" name="nominal" required placeholder="300000" class="w-full bg-[#F5F7F6] border border-zinc-200 rounded-xl px-3.5 py-2.5">
            </div>
            <button type="submit" name="tambah_beban" class="w-full bg-emeraldbrand hover:bg-emeraldbrand-dark text-white font-semibold py-3 rounded-full transition">
                Posting Jurnal & Buku Besar
            </button>
        </form>
    </div>
</div>

</main></div></div></body></html>