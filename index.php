<?php
require 'koneksi.php';
include 'header.php';

// Data real-time dari database gym_akuntansi
$jmlAnggota  = $pdo->query("SELECT COUNT(*) FROM anggota")->fetchColumn();
$jmlProduk   = $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
$kasTunai    = $pdo->query("SELECT COALESCE(SUM(Debit - Kredit), 0) FROM detail_jurnal WHERE Kode_akun = '101'")->fetchColumn();
$kasBank     = $pdo->query("SELECT COALESCE(SUM(Debit - Kredit), 0) FROM detail_jurnal WHERE Kode_akun = '102'")->fetchColumn();
$totalKas    = $kasTunai + $kasBank;
$totalPend   = $pdo->query("SELECT COALESCE(SUM(Kredit - Debit), 0) FROM detail_jurnal WHERE Kode_akun IN ('401', '402')")->fetchColumn();
$totalBeban  = $pdo->query("SELECT COALESCE(SUM(Debit - Kredit), 0) FROM detail_jurnal WHERE Kode_akun = '501'")->fetchColumn();
$labaBersih  = $totalPend - $totalBeban;

// Riwayat transaksi terbaru
$riwayat = $pdo->query("
    SELECT p.*, t.ID_membership
    FROM pembayaran p
    JOIN transaksi t ON p.ID_transaksi = t.ID_transaksi
    ORDER BY p.Tgl_bayar DESC LIMIT 4
")->fetchAll();
?>

<!-- Top Page Title & Search Bar -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-7">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Dashboard</h1>
        <p class="text-xs text-slate-400 mt-0.5">Ringkasan operasional studio & siklus akuntansi MySQL</p>
    </div>

    <div class="relative w-full sm:w-64">
        <input type="text" placeholder="Search transaksi / akun..." class="w-full bg-white border border-slate-200/80 rounded-full pl-4 pr-9 py-2 text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:border-royal">
        <svg class="w-3.5 h-3.5 text-slate-400 absolute right-3.5 top-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
    </div>
</div>

<!-- 1. HERO BLUE BANNER CARD -->
<div class="banner-blue bg-royal rounded-2xl p-6 md:p-7 text-white mb-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-6 shadow-sm">
    <div class="max-w-md">
        <h2 class="text-lg font-bold text-white">Total Saldo Kas & Bank Studio</h2>
        <p class="text-xs text-blue-100/85 mt-1.5 leading-relaxed">
            Akumulasi likuiditas kas tunai (Akun 101) dan rekening bank/QRIS (Akun 102) yang tersinkronisasi otomatis melalui trigger database.
        </p>
        <p class="text-[11px] text-blue-200 mt-4 font-medium">
            Periode Aktif: November 2026 • <?= $jmlAnggota ?> Anggota Terdaftar
        </p>
    </div>

    <div class="flex items-center gap-6 w-full md:w-auto justify-between md:justify-end">
        <div>
            <p class="text-2xl md:text-3xl font-bold text-white tabular-nums tracking-tight">
                Rp <?= number_format($totalKas, 0, ',', '.') ?>
            </p>
            <p class="text-xs text-blue-100 mt-0.5 tabular-nums">
                Laba Bersih: +Rp <?= number_format($labaBersih, 0, ',', '.') ?>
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
            <p class="text-xs text-slate-400 mt-0.5">Input paket membership & produk</p>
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
            <h3 class="text-sm font-bold text-slate-900">Transaksi Terbaru</h3>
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
                    <tr><td colspan="4" class="py-6 text-center text-slate-400">Belum ada transaksi tercatat.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($riwayat as $r): ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3.5 px-3 font-semibold text-slate-800">
                            <?= $r['ID_membership'] ? 'Paket Membership' : 'Produk Retail' ?>
                            <span class="block text-[10px] font-normal text-slate-400"><?= $r['ID_transaksi'] ?></span>
                        </td>
                        <td class="py-3.5 px-3 text-slate-500"><?= date('d/m/Y', strtotime($r['Tgl_bayar'])) ?></td>
                        <td class="py-3.5 px-3 text-slate-600"><?= $r['Metode'] ?></td>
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
            <span class="text-slate-400 text-xs">•••</span>
        </div>

        <div class="flex items-end justify-between gap-3 h-36 px-3 pt-4">
            <div class="flex-1 flex flex-col items-center h-full justify-end">
                <div style="height: 45%" class="w-3.5 rounded-t bg-slate-200"></div>
                <span class="text-[10px] text-slate-400 mt-2">Tunai</span>
            </div>
            <div class="flex-1 flex flex-col items-center h-full justify-end">
                <div style="height: 65%" class="w-3.5 rounded-t bg-slate-200"></div>
                <span class="text-[10px] text-slate-400 mt-2">Bank</span>
            </div>
            <div class="flex-1 flex flex-col items-center h-full justify-end">
                <div style="height: 40%" class="w-3.5 rounded-t bg-slate-200"></div>
                <span class="text-[10px] text-slate-400 mt-2">Beban</span>
            </div>
            <div class="flex-1 flex flex-col items-center h-full justify-end">
                <div style="height: 90%" class="w-3.5 rounded-t bg-royal"></div>
                <span class="text-[10px] font-semibold text-royal mt-2">Omzet</span>
            </div>
            <div class="flex-1 flex flex-col items-center h-full justify-end">
                <div style="height: 55%" class="w-3.5 rounded-t bg-slate-200"></div>
                <span class="text-[10px] text-slate-400 mt-2">Laba</span>
            </div>
        </div>

        <div class="flex items-center gap-2 mt-4 pt-3 border-t border-slate-100">
            <span class="bg-rose-500 text-white text-[10px] font-semibold px-2.5 py-0.5 rounded-full">Pendapatan</span>
            <span class="text-[11px] text-slate-500 tabular-nums">Rp <?= number_format($totalPend, 0, ',', '.') ?></span>
        </div>
    </div>
</div>

</main></div></body></html>