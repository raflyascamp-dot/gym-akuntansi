<?php
require 'koneksi.php';

$pesan = '';
$tipePesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis_trx   = $_POST['jenis_trx']; // 'membership' atau 'produk'
    $id_staf     = $_POST['id_staf'];
    $id_anggota  = $_POST['id_anggota'];
    $metode      = $_POST['metode']; // 'Tunai' atau 'Nontunai'
    
    $kodeUnik    = date('dHis') . rand(10, 99); // Menghasilkan 8 digit unik (total ID: 12 karakter, aman di bawah VARCHAR(15))
    $id_trx      = 'TRX-' . $kodeUnik;
    $id_bayar    = 'PAY-' . $kodeUnik;

    try {
        // MULAI DATABASE TRANSACTION (ACID)
        $pdo->beginTransaction();

        if ($jenis_trx === 'membership') {
            $id_paket = $_POST['id_paket'];
            $paket = $pdo->prepare("SELECT * FROM paket_membership WHERE ID_paket = ?");
            $paket->execute([$id_paket]);
            $dataPaket = $paket->fetch();
            $totalBayar = $dataPaket['Harga'];

            // 1. Insert ke tabel Membership
            $id_member = 'MBR-' . $kodeUnik;
            $stmtM = $pdo->prepare("INSERT INTO membership (ID_membership, ID_anggota, ID_paket, Tgl_Mulai, Status) VALUES (?, ?, ?, CURDATE(), 'Aktif')");
            $stmtM->execute([$id_member, $id_anggota, $id_paket]);

            // 2. Insert ke tabel Transaksi (terhubung ke ID_membership)
            $stmtT = $pdo->prepare("INSERT INTO transaksi (ID_transaksi, ID_staf, ID_membership, Tgl_transaksi) VALUES (?, ?, ?, NOW())");
            $stmtT->execute([$id_trx, $id_staf, $id_member]);

        } else {
            $id_produk = $_POST['id_produk'];
            $jumlah    = (int) $_POST['jumlah'];
            $prod = $pdo->prepare("SELECT * FROM produk WHERE ID_produk = ?");
            $prod->execute([$id_produk]);
            $dataProd = $prod->fetch();

            if ($dataProd['Stok'] < $jumlah) {
                throw new Exception("Stok produk tidak mencukupi (Sisa stok: {$dataProd['Stok']}).");
            }

            $totalBayar = $dataProd['Harga_jual'] * $jumlah;

            // 1. Insert ke tabel Transaksi (ID_membership NULL)
            $stmtT = $pdo->prepare("INSERT INTO transaksi (ID_transaksi, ID_staf, ID_membership, Tgl_transaksi) VALUES (?, ?, NULL, NOW())");
            $stmtT->execute([$id_trx, $id_staf]);

            // 2. Insert ke Detail_Transaksi -> OTOMATIS MEMICU TRIGGER trg_potong_stok
            $id_detail = 'DTL-' . $kodeUnik;
            $stmtD = $pdo->prepare("INSERT INTO detail_transaksi (ID_detail, ID_transaksi, ID_produk, Jumlah, Harga_satuan) VALUES (?, ?, ?, ?, ?)");
            $stmtD->execute([$id_detail, $id_trx, $id_produk, $jumlah, $dataProd['Harga_jual']]);
        }

        // 3. Insert ke Superclass Pembayaran -> OTOMATIS MEMICU TRIGGER trg_auto_jurnal_pembayaran
        $stmtP = $pdo->prepare("INSERT INTO pembayaran (ID_pembayaran, ID_transaksi, Tgl_bayar, Metode, Jumlah_bayar) VALUES (?, ?, NOW(), ?, ?)");
        $stmtP->execute([$id_bayar, $id_trx, $metode, $totalBayar]);

        // 4. Insert ke Subclass Pembayaran (Hierarki ISA)
        if ($metode === 'Tunai') {
            $uang_diterima = (float) ($_POST['uang_diterima'] ?: $totalBayar);
            $stmtSub = $pdo->prepare("INSERT INTO pembayaran_tunai (ID_pembayaran, Uang_diterima) VALUES (?, ?)");
            $stmtSub->execute([$id_bayar, $uang_diterima]);
        } else {
            $nama_bank = trim($_POST['nama_bank'] ?: 'QRIS / Transfer BCA');
            $no_ref    = trim($_POST['no_referensi'] ?: 'REF-' . $kodeUnik);
            $stmtSub = $pdo->prepare("INSERT INTO pembayaran_nontunai (ID_pembayaran, Nama_bank, No_referensi) VALUES (?, ?, ?)");
            $stmtSub->execute([$id_bayar, $nama_bank, $no_ref]);
        }

        // COMMIT SELURUH PERUBAHAN SECARA ATOMIK
        $pdo->commit();
        $pesan = "Transaksi $id_trx (Rp " . number_format($totalBayar, 0, ',', '.') . ") BERHASIL! Trigger DBMS otomatis memotong stok & memposting Jurnal Umum + Buku Besar.";
        $tipePesan = "emerald";

    } catch (Exception $e) {
        // BATALKAN SEMUA JIKA TERJADI ERROR
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pesan = "Transaksi Dibatalkan (ROLLBACK): " . $e->getMessage();
        $tipePesan = "red";
    }
}

include 'header.php';
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-white">Kasir & Point of Sale (POS)</h2>
    <p class="text-slate-400 text-sm mt-1">Menggunakan <code class="text-sky-400">PDO Transaction (COMMIT/ROLLBACK)</code> + <code class="text-emerald-400">Database Triggers</code> otomatis.</p>
</div>

<?php if ($pesan): ?>
<div class="mb-6 p-4 rounded-xl border <?= $tipePesan === 'red' ? 'bg-red-950/50 border-red-800 text-red-300' : 'bg-emerald-950/50 border-emerald-800 text-emerald-300' ?> text-sm">
    <?= htmlspecialchars($pesan) ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Transaksi -->
    <div class="lg:col-span-2 bg-slate-900 border border-slate-800 p-6 rounded-xl">
        <form method="POST" class="space-y-4 text-sm">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-slate-400 mb-1">Resepsionis Bertugas (FK)</label>
                    <select name="id_staf" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-200">
                        <?php
                        $staf = $pdo->query("SELECT r.ID_staf, s.Nama, r.Shift FROM resepsionis r JOIN staf s ON r.ID_staf = s.ID_staf");
                        foreach ($staf as $s): ?>
                        <option value="<?= $s['ID_staf'] ?>"><?= $s['ID_staf'] ?> — <?= htmlspecialchars($s['Nama']) ?> (Shift <?= $s['Shift'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-slate-400 mb-1">Pilih Anggota (FK)</label>
                    <select name="id_anggota" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-200">
                        <?php foreach ($pdo->query("SELECT * FROM anggota") as $a): ?>
                        <option value="<?= $a['ID_anggota'] ?>"><?= $a['ID_anggota'] ?> — <?= htmlspecialchars($a['Nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-slate-400 mb-1">Jenis Transaksi</label>
                <select name="jenis_trx" id="jenis_trx" onchange="toggleJenis()" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-sky-400 font-semibold">
                    <option value="membership">Aktivasi Paket Membership (Akun Kredit: 401)</option>
                    <option value="produk">Pembelian Produk Retail (Akun Kredit: 402 + Potong Stok)</option>
                </select>
            </div>

            <!-- Pilihan Paket Membership -->
            <div id="box_membership">
                <label class="block text-slate-400 mb-1">Pilih Paket Membership</label>
                <select name="id_paket" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-200">
                    <?php foreach ($pdo->query("SELECT * FROM paket_membership") as $pm): ?>
                    <option value="<?= $pm['ID_paket'] ?>"><?= htmlspecialchars($pm['Nama_Paket']) ?> (<?= $pm['Durasi_Hari'] ?> Hari) — Rp <?= number_format($pm['Harga'], 0, ',', '.') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Pilihan Produk Retail -->
            <div id="box_produk" class="hidden grid grid-cols-3 gap-4">
                <div class="col-span-2">
                    <label class="block text-slate-400 mb-1">Pilih Produk Retail</label>
                    <select name="id_produk" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-200">
                        <?php foreach ($pdo->query("SELECT * FROM produk") as $pr): ?>
                        <option value="<?= $pr['ID_produk'] ?>"><?= htmlspecialchars($pr['Nama_produk']) ?> (Stok: <?= $pr['Stok'] ?>) — Rp <?= number_format($pr['Harga_jual'], 0, ',', '.') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-slate-400 mb-1">Jumlah Beli</label>
                    <input type="number" name="jumlah" value="1" min="1" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-200">
                </div>
            </div>

            <div class="border-t border-slate-800 pt-4">
                <label class="block text-slate-400 mb-1">Metode Pembayaran (Spesialisasi ISA Pembayaran)</label>
                <select name="metode" id="metode" onchange="toggleMetode()" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-emerald-400 font-semibold">
                    <option value="Tunai">Tunai (Tabel: pembayaran_tunai | Akun Debit: 101 Kas Tunai)</option>
                    <option value="Nontunai">Nontunai (Tabel: pembayaran_nontunai | Akun Debit: 102 Kas Bank/QRIS)</option>
                </select>
            </div>

            <div id="box_tunai">
                <label class="block text-slate-400 mb-1">Uang Diterima (Opsional - kosongkan jika uang pas)</label>
                <input type="number" name="uang_diterima" placeholder="Masukkan nominal uang tunai..." class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-200">
            </div>

            <div id="box_nontunai" class="hidden grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-slate-400 mb-1">Nama Bank / E-Wallet</label>
                    <input type="text" name="nama_bank" placeholder="Contoh: BCA / QRIS" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-200">
                </div>
                <div>
                    <label class="block text-slate-400 mb-1">Nomor Referensi</label>
                    <input type="text" name="no_referensi" placeholder="Contoh: REF-99812" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-200">
                </div>
            </div>

            <button type="submit" class="w-full bg-sky-500 hover:bg-sky-600 text-slate-950 font-bold py-3 rounded-lg transition mt-2">
                Proses Pembayaran & Jalankan Trigger Akuntansi
            </button>
        </form>
    </div>

    <!-- Riwayat Transaksi Terakhir -->
    <div class="bg-slate-900 border border-slate-800 rounded-xl overflow-hidden h-fit">
        <div class="px-5 py-4 border-b border-slate-800">
            <h3 class="font-semibold text-white">Transaksi Terakhir</h3>
        </div>
        <div class="divide-y divide-slate-800 text-xs">
            <?php
            $riwayat = $pdo->query("SELECT p.*, t.ID_membership FROM pembayaran p JOIN transaksi t ON p.ID_transaksi = t.ID_transaksi ORDER BY p.Tgl_bayar DESC LIMIT 6")->fetchAll();
            if (!$riwayat): ?>
                <p class="p-5 text-slate-500">Belum ada transaksi tercatat.</p>
            <?php endif;
            foreach ($riwayat as $r): ?>
            <div class="p-4 flex justify-between items-center">
                <div>
                    <p class="font-mono text-sky-400 font-semibold"><?= $r['ID_transaksi'] ?></p>
                    <p class="text-slate-400 mt-0.5"><?= $r['ID_membership'] ? 'Membership' : 'Produk Retail' ?> • <?= $r['Metode'] ?></p>
                </div>
                <div class="text-right">
                    <p class="font-bold text-emerald-400">Rp <?= number_format($r['Jumlah_bayar'], 0, ',', '.') ?></p>
                    <p class="text-slate-500 mt-0.5"><?= date('H:i', strtotime($r['Tgl_bayar'])) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
function toggleJenis() {
    const val = document.getElementById('jenis_trx').value;
    document.getElementById('box_membership').classList.toggle('hidden', val !== 'membership');
    document.getElementById('box_produk').classList.toggle('hidden', val !== 'produk');
}
function toggleMetode() {
    const val = document.getElementById('metode').value;
    document.getElementById('box_tunai').classList.toggle('hidden', val !== 'Tunai');
    document.getElementById('box_nontunai').classList.toggle('hidden', val !== 'Nontunai');
}
</script>

</main></div></body></html>