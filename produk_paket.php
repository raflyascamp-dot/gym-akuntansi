<?php
require 'koneksi.php';

$pesan = '';
$tipePesan = '';

// PROSES CRUD PRODUK & PAKET
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entitas = $_POST['entitas'] ?? '';
    try {
        if ($entitas === 'produk') {
            $stmt = $pdo->prepare("INSERT INTO produk (ID_produk, Nama_produk, Harga_jual, Stok) VALUES (?, ?, ?, ?)
                                   ON DUPLICATE KEY UPDATE Nama_produk = VALUES(Nama_produk), Harga_jual = VALUES(Harga_jual), Stok = VALUES(Stok)");
            $stmt->execute([$_POST['id_produk'], $_POST['nama_produk'], $_POST['harga_jual'], $_POST['stok']]);
            $pesan = "Data produk berhasil disimpan!";
            $tipePesan = "emerald";
        } elseif ($entitas === 'paket') {
            $stmt = $pdo->prepare("INSERT INTO paket_membership (ID_paket, Nama_Paket, Durasi_Hari, Harga) VALUES (?, ?, ?, ?)
                                   ON DUPLICATE KEY UPDATE Nama_Paket = VALUES(Nama_Paket), Durasi_Hari = VALUES(Durasi_Hari), Harga = VALUES(Harga)");
            $stmt->execute([$_POST['id_paket'], $_POST['nama_paket'], $_POST['durasi_hari'], $_POST['harga']]);
            $pesan = "Data paket membership berhasil disimpan!";
            $tipePesan = "emerald";
        }
    } catch (PDOException $e) {
        $pesan = "Error DBMS: " . $e->getMessage();
        $tipePesan = "red";
    }
}

if (isset($_GET['hapus_produk'])) {
    try {
        $pdo->prepare("DELETE FROM produk WHERE ID_produk = ?")->execute([$_GET['hapus_produk']]);
        $pesan = "Produk berhasil dihapus.";
        $tipePesan = "emerald";
    } catch (PDOException $e) {
        $pesan = "Gagal hapus produk: Sudah tercatat pada detail transaksi (ON DELETE RESTRICT).";
        $tipePesan = "red";
    }
}

if (isset($_GET['hapus_paket'])) {
    try {
        $pdo->prepare("DELETE FROM paket_membership WHERE ID_paket = ?")->execute([$_GET['hapus_paket']]);
        $pesan = "Paket membership berhasil dihapus.";
        $tipePesan = "emerald";
    } catch (PDOException $e) {
        $pesan = "Gagal hapus paket: Sudah digunakan pada data membership (ON DELETE RESTRICT).";
        $tipePesan = "red";
    }
}

include 'header.php';
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-white">Katalog Paket Membership & Produk Retail</h2>
    <p class="text-slate-400 text-sm mt-1">Stok produk akan otomatis berkurang via <code class="text-sky-400">TRIGGER trg_potong_stok</code> saat transaksi kasir disimpan.</p>
</div>

<?php if ($pesan): ?>
<div class="mb-6 p-4 rounded-xl border <?= $tipePesan === 'red' ? 'bg-red-950/50 border-red-800 text-red-300' : 'bg-emerald-950/50 border-emerald-800 text-emerald-300' ?> text-sm">
    <?= htmlspecialchars($pesan) ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <!-- BAGIAN 1: PAKET MEMBERSHIP -->
    <div class="space-y-4">
        <div class="bg-slate-900 border border-slate-800 p-5 rounded-xl">
            <h3 class="font-semibold text-white mb-3">Tambah / Update Paket Membership</h3>
            <form method="POST" class="grid grid-cols-2 gap-3 text-sm">
                <input type="hidden" name="entitas" value="paket">
                <input type="text" name="id_paket" placeholder="ID (mis: PKT-04)" required class="bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 font-mono">
                <input type="text" name="nama_paket" placeholder="Nama Paket" required class="bg-slate-950 border border-slate-700 rounded-lg px-3 py-2">
                <input type="number" name="durasi_hari" placeholder="Durasi (Hari)" required class="bg-slate-950 border border-slate-700 rounded-lg px-3 py-2">
                <input type="number" name="harga" placeholder="Harga (Rp)" required class="bg-slate-950 border border-slate-700 rounded-lg px-3 py-2">
                <button type="submit" class="col-span-2 bg-sky-500 hover:bg-sky-600 text-slate-950 font-semibold py-2 rounded-lg">Simpan Paket</button>
            </form>
        </div>

        <div class="bg-slate-900 border border-slate-800 rounded-xl overflow-hidden">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-800/60 text-slate-300 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Paket</th>
                        <th class="px-4 py-3">Durasi</th>
                        <th class="px-4 py-3">Harga</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    <?php foreach ($pdo->query("SELECT * FROM paket_membership ORDER BY ID_paket") as $p): ?>
                    <tr>
                        <td class="px-4 py-3 font-mono text-sky-400"><?= htmlspecialchars($p['ID_paket']) ?></td>
                        <td class="px-4 py-3 font-medium"><?= htmlspecialchars($p['Nama_Paket']) ?></td>
                        <td class="px-4 py-3 text-slate-400"><?= $p['Durasi_Hari'] ?> Hari</td>
                        <td class="px-4 py-3 text-emerald-400">Rp <?= number_format($p['Harga'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right">
                            <a href="?hapus_paket=<?= urlencode($p['ID_paket']) ?>" onclick="return confirm('Hapus paket ini?')" class="text-red-400 hover:underline text-xs">Hapus</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- BAGIAN 2: PRODUK RETAIL -->
    <div class="space-y-4">
        <div class="bg-slate-900 border border-slate-800 p-5 rounded-xl">
            <h3 class="font-semibold text-white mb-3">Tambah / Update Produk Retail</h3>
            <form method="POST" class="grid grid-cols-2 gap-3 text-sm">
                <input type="hidden" name="entitas" value="produk">
                <input type="text" name="id_produk" placeholder="ID (mis: PRD-04)" required class="bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 font-mono">
                <input type="text" name="nama_produk" placeholder="Nama Produk" required class="bg-slate-950 border border-slate-700 rounded-lg px-3 py-2">
                <input type="number" name="harga_jual" placeholder="Harga Jual (Rp)" required class="bg-slate-950 border border-slate-700 rounded-lg px-3 py-2">
                <input type="number" name="stok" placeholder="Stok Awal" required class="bg-slate-950 border border-slate-700 rounded-lg px-3 py-2">
                <button type="submit" class="col-span-2 bg-emerald-500 hover:bg-emerald-600 text-slate-950 font-semibold py-2 rounded-lg">Simpan Produk</button>
            </form>
        </div>

        <div class="bg-slate-900 border border-slate-800 rounded-xl overflow-hidden">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-800/60 text-slate-300 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3">Harga</th>
                        <th class="px-4 py-3">Stok</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    <?php foreach ($pdo->query("SELECT * FROM produk ORDER BY ID_produk") as $pr): ?>
                    <tr>
                        <td class="px-4 py-3 font-mono text-sky-400"><?= htmlspecialchars($pr['ID_produk']) ?></td>
                        <td class="px-4 py-3 font-medium"><?= htmlspecialchars($pr['Nama_produk']) ?></td>
                        <td class="px-4 py-3 text-emerald-400">Rp <?= number_format($pr['Harga_jual'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-800 font-mono text-xs"><?= $pr['Stok'] ?></span></td>
                        <td class="px-4 py-3 text-right">
                            <a href="?hapus_produk=<?= urlencode($pr['ID_produk']) ?>" onclick="return confirm('Hapus produk ini?')" class="text-red-400 hover:underline text-xs">Hapus</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</main></div></body></html>
