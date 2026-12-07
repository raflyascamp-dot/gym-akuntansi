<?php
require 'koneksi.php';
include 'header.php';

// Ambil periode aktif (atau periode terbaru jika semua sudah ditutup)
$periodeInfo = $pdo->query("
    SELECT * FROM periode_akuntansi
    ORDER BY (Status = 'Aktif') DESC, Tgl_mulai DESC
    LIMIT 1
")->fetch();
$idPeriode   = $periodeInfo['ID_periode'] ?? null;
$namaPeriode = $periodeInfo ? $periodeInfo['Nama_periode'] . ' (' . $periodeInfo['Status'] . ')' : 'Belum Ada Periode';

// Data real-time dari database gym_akuntansi
$jmlAnggota = (int) $pdo->query("SELECT COUNT(*) FROM anggota")->fetchColumn();
$jmlProduk  = (int) $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
$kasTunai   = (float) $pdo->query("SELECT COALESCE(SUM(Debit - Kredit), 0) FROM detail_jurnal WHERE Kode_akun = '101'")->fetchColumn();
$kasBank    = (float) $pdo->query("SELECT COALESCE(SUM(Debit - Kredit), 0) FROM detail_jurnal WHERE Kode_akun = '102'")->fetchColumn();
$totalKas   = $kasTunai + $kasBank;

// Pendapatan & beban dihitung di luar jurnal_penutup agar tidak menjadi 0 setelah Tutup Buku
if ($idPeriode) {
    $stmtPend = $pdo->prepare("
        SELECT COALESCE(SUM(dj.Kredit - dj.Debit), 0)
        FROM detail_jurnal dj
        JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal
        LEFT JOIN jurnal_penutup jp ON j.ID_jurnal = jp.ID_jurnal
        JOIN akun a ON dj.Kode_akun = a.kode_akun
        WHERE j.ID_periode = ? AND a.tipe_akun = 'Pendapatan' AND jp.ID_jurnal IS NULL
    ");
    $stmtPend->execute([$idPeriode]);
    $totalPend = (float) $stmtPend->fetchColumn();

    $stmtBeban = $pdo->prepare("
        SELECT COALESCE(SUM(dj.Debit - dj.Kredit), 0)
        FROM detail_jurnal dj
        JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal
        LEFT JOIN jurnal_penutup jp ON j.ID_jurnal = jp.ID_jurnal
        JOIN akun a ON dj.Kode_akun = a.kode_akun
        WHERE j.ID_periode = ? AND a.tipe_akun = 'Beban' AND jp.ID_jurnal IS NULL
    ");
    $stmtBeban->execute([$idPeriode]);
    $totalBeban = (float) $stmtBeban->fetchColumn();
} else {
    $totalPend  = 0.0;
    $totalBeban = 0.0;
}
$labaBersih = $totalPend - $totalBeban;

// Pencarian transaksi
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmtRiwayat = $pdo->prepare("
        SELECT p.*, t.ID_membership, a.Nama AS Nama_anggota
        FROM pembayaran p
        JOIN transaksi t ON p.ID_transaksi = t.ID_transaksi
        LEFT JOIN membership m ON t.ID_membership = m.ID_membership
        LEFT JOIN anggota a ON m.ID_anggota = a.ID_anggota
        WHERE p.ID_transaksi LIKE ?
           OR p.Metode LIKE ?
           OR a.Nama LIKE ?
           OR (CASE WHEN t.ID_membership IS NOT NULL THEN 'Paket Membership' ELSE 'Produk Retail' END) LIKE ?
        ORDER BY p.Tgl_bayar DESC
        LIMIT 10
    ");
    $like = '%' . $q . '%';
    $stmtRiwayat->execute([$like, $like, $like, $like]);
    $riwayat = $stmtRiwayat->fetchAll();
} else {
    $riwayat = $pdo->query("
        SELECT p.*, t.ID_membership, a.Nama AS Nama_anggota
        FROM pembayaran p
        JOIN transaksi t ON p.ID_transaksi = t.ID_transaksi
        LEFT JOIN membership m ON t.ID_membership = m.ID_membership
        LEFT JOIN anggota a ON m.ID_anggota = a.ID_anggota
        ORDER BY p.Tgl_bayar DESC
        LIMIT 5
    ")->fetchAll();
}

// Skala tinggi grafik batang dinamis (min 10% agar tetap terlihat proporsional)
$nilaiGrafik = [
    'Tunai' => max(0, $kasTunai),
    'Bank'  => max(0, $kasBank),
    'Beban' => max(0, $totalBeban),
    'Omzet' => max(0, $totalPend),
    'Laba'  => abs($labaBersih),
];
$maxGrafik = max(max($nilaiGrafik), 1);
$pctGrafik = [];
foreach ($nilaiGrafik as $label => $val) {
    $pctGrafik[$label] = $val > 0 ? max(12, (int) round(($val / $maxGrafik) * 95)) : 8;
}
?>

<!-- Top Page Title & Search Bar -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-7">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Dashboard</h1>
        <p class="text-xs text-slate-400 mt-0.5">Ringkasan operasional studio & siklus akuntansi MySQL</p>
    </div>

    <form method="GET" class="relative w-full sm:w-72">
        <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari ID transaksi, metode, anggota..."
               class="w-full bg-white border border-slate-200/80 rounded-full pl-4 pr-9 py-2 text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:border-royal">
        <?php if ($q !== ''): ?>
            <a href="index.php" title="Reset pencarian" class="text-slate-400 hover:text-slate-600 absolute right-3.5 top-2 text-xs font-bold">✕</a>
        <?php else: ?>
            <button type="submit" aria-label="Cari" class="text-slate-400 hover:text-royal absolute right-3.5 top-2.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </button>
        <?php endif; ?>
    </form>
</div>

<!-- 1. HERO BLUE BANNER CARD -->
<div class="banner-blue bg-royal rounded-2xl p-6 md:p-7 text-white mb-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-6 shadow-sm">
    <div class="max-w-md">
        <h2 class="text-lg font-bold text-white">Total Saldo Kas & Bank Studio</h2>
        <p class="text-xs text-blue-100/85 mt-1.5 leading-relaxed">
            Akumulasi likuiditas kas tunai (Akun 101: Rp <?= number_format($kasTunai, 0, ',', '.') ?>) dan rekening bank/QRIS (Akun 102: Rp <?= number_format($kasBank, 0, ',', '.') ?>) yang tersinkronisasi otomatis melalui trigger database.
        </p>
        <p class="text-[11px] text-blue-200 mt-4 font-medium">
            Periode: <?= htmlspecialchars($namaPeriode) ?> • <?= $jmlAnggota ?> Anggota Terdaftar
        </p>
    </div>

    <div class="flex items-center gap-6 w-full md:w-auto justify-between md:justify-end">
        <div>
            <p class="text-2xl md:text-3xl font-bold text-white tabular-nums tracking-tight">
                <?= $totalKas < 0 ? '-Rp ' . number_format(abs($totalKas), 0, ',', '.') : 'Rp ' . number_format($totalKas, 0, ',', '.') ?>
            </p>
            <p class="text-xs text-blue-100 mt-0.5 tabular-nums">
                <?= $labaBersih >= 0
                    ? 'Laba Bersih: +Rp ' . number_format($labaBersih, 0, ',', '.')
                    : 'Rugi Bersih: -Rp ' . number_format(abs($labaBersih), 0, ',', '.') ?>
            </p>
        </div>

        <!-- Mini Wave Line Chart SVG -->
        <div class="w-36 h-16">
            <svg viewBox="0 0 160 60" class="w-full h-full overflow-visible">
                <path d="M0,48 Q22,32 45,38 T90,22 T130,30 T160,12" fill="none" stroke="#FB7185" stroke-width="2.5" stroke-linecap="round"/>
                <circle cx="160" cy="12" r="3.5" fill="#FFFFFF"/>
            </svg>
        </div>
    </div>
</div>

<!-- 2. DUA KARTU AKSI TENGAH -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    <div class="clean-card p-5 flex items-center gap-4">
        <div class="w-20 h-20 rounded-xl bg-royal-light text-royal flex flex-col items-center justify-center shrink-0">
            <span class="text-lg font-bold tabular-nums"><?= $jmlAnggota ?></span>
            <span class="text-[10px] font-medium">Member</span>
        </div>
        <div class="flex-1 min-w-0">
            <h3 class="text-sm font-bold text-slate-900">Terminal Kasir (POS)</h3>
            <p class="text-xs text-slate-400 mt-0.5">Input paket membership & produk retail</p>
            <a href="kasir.php" class="inline-block mt-3 bg-royal hover:bg-royal-dark text-white text-xs font-semibold px-5 py-2 rounded-lg transition">
                Buka Kasir
            </a>
        </div>
    </div>

    <div class="clean-card p-5 flex items-center gap-4">
        <div class="w-20 h-20 rounded-xl bg-royal-light text-royal flex flex-col items-center justify-center shrink-0">
            <span class="text-lg font-bold tabular-nums"><?= $jmlProduk ?></span>
            <span class="text-[10px] font-medium">Produk</span>
        </div>
        <div class="flex-1 min-w-0">
            <h3 class="text-sm font-bold text-slate-900">Laporan Akuntansi</h3>
            <p class="text-xs text-slate-400 mt-0.5">Jurnal, Buku Besar, Arus Kas & Laba Rugi</p>
            <a href="akuntansi.php" class="inline-block mt-3 bg-royal hover:bg-royal-dark text-white text-xs font-semibold px-5 py-2 rounded-lg transition">
                Lihat Laporan
            </a>
        </div>
    </div>
</div>

<!-- 3. BAGIAN BAWAH: TABEL RIWAYAT KIRI + GRAFIK BATANG KANAN -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-8 clean-card p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold text-slate-900">
                <?= $q !== '' ? 'Hasil Pencarian Transaksi ("' . htmlspecialchars($q) . '")' : 'Transaksi Terbaru' ?>
            </h3>
            <a href="akuntansi.php?laporan=jurnal" class="text-xs text-slate-400 hover:text-royal font-medium">See all</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-400">
                    <tr>
                        <th class="py-2.5 px-3 rounded-l-lg font-medium">Jenis Transaksi</th>
                        <th class="py-2.5 px-3 font-medium">Tanggal</th>
                        <th class="py-2.5 px-3 font-medium">Metode</th>
                        <th class="py-2.5 px-3 rounded-r-lg font-medium text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!$riwayat): ?>
                    <tr><td colspan="4" class="py-6 text-center text-slate-400">Tidak ada transaksi yang cocok.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($riwayat as $r): ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3.5 px-3 font-semibold text-slate-800">
                            <?= $r['ID_membership'] ? 'Paket Membership' : 'Produk Retail' ?>
                            <span class="block text-[10px] font-normal text-slate-400">
                                <?= htmlspecialchars($r['ID_transaksi']) ?><?= $r['Nama_anggota'] ? ' • ' . htmlspecialchars($r['Nama_anggota']) : '' ?>
                            </span>
                        </td>
                        <td class="py-3.5 px-3 text-slate-500"><?= date('d/m/Y H:i', strtotime($r['Tgl_bayar'])) ?></td>
                        <td class="py-3.5 px-3 text-slate-600"><?= htmlspecialchars($r['Metode']) ?></td>
                        <td class="py-3.5 px-3 text-right font-semibold text-emerald-600 tabular-nums">
                            +Rp <?= number_format($r['Jumlah_bayar'], 0, ',', '.') ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="lg:col-span-4 clean-card p-6 flex flex-col justify-between">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold text-slate-900">Ringkasan Keuangan</h3>
            <span class="text-slate-400 text-[11px]"><?= htmlspecialchars($periodeInfo['ID_periode'] ?? '-') ?></span>
        </div>

        <div class="flex items-end justify-between gap-3 h-36 px-3 pt-4">
            <div class="flex-1 flex flex-col items-center h-full justify-end" title="Kas Tunai: Rp <?= number_format($kasTunai, 0, ',', '.') ?>">
                <div style="height: <?= $pctGrafik['Tunai'] ?>%" class="w-4 rounded-t bg-slate-200 transition-all"></div>
                <span class="text-[10px] text-slate-400 mt-2">Tunai</span>
            </div>
            <div class="flex-1 flex flex-col items-center h-full justify-end" title="Kas Bank: Rp <?= number_format($kasBank, 0, ',', '.') ?>">
                <div style="height: <?= $pctGrafik['Bank'] ?>%" class="w-4 rounded-t bg-slate-300 transition-all"></div>
                <span class="text-[10px] text-slate-400 mt-2">Bank</span>
            </div>
            <div class="flex-1 flex flex-col items-center h-full justify-end" title="Total Beban: Rp <?= number_format($totalBeban, 0, ',', '.') ?>">
                <div style="height: <?= $pctGrafik['Beban'] ?>%" class="w-4 rounded-t bg-rose-300 transition-all"></div>
                <span class="text-[10px] text-slate-400 mt-2">Beban</span>
            </div>
            <div class="flex-1 flex flex-col items-center h-full justify-end" title="Total Omzet: Rp <?= number_format($totalPend, 0, ',', '.') ?>">
                <div style="height: <?= $pctGrafik['Omzet'] ?>%" class="w-4 rounded-t bg-royal transition-all"></div>
                <span class="text-[10px] font-semibold text-royal mt-2">Omzet</span>
            </div>
            <div class="flex-1 flex flex-col items-center h-full justify-end" title="Laba/Rugi Bersih: Rp <?= number_format($labaBersih, 0, ',', '.') ?>">
                <div style="height: <?= $pctGrafik['Laba'] ?>%" class="w-4 rounded-t <?= $labaBersih >= 0 ? 'bg-emerald-400' : 'bg-rose-500' ?> transition-all"></div>
                <span class="text-[10px] text-slate-400 mt-2"><?= $labaBersih >= 0 ? 'Laba' : 'Rugi' ?></span>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2 mt-4 pt-3 border-t border-slate-100">
            <span class="bg-rose-500 text-white text-[10px] font-semibold px-2.5 py-0.5 rounded-full">Pendapatan</span>
            <span class="text-[11px] font-semibold text-slate-700 tabular-nums">Rp <?= number_format($totalPend, 0, ',', '.') ?></span>
        </div>
    </div>
</div>

</main></div></body></html>
