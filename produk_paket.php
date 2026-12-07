<?php
require 'koneksi.php';

// PROSES CRUD PRODUK & PAKET (POST + PRG)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi    = $_POST['aksi'] ?? 'simpan';
    $entitas = $_POST['entitas'] ?? '';

    if ($aksi === 'hapus_produk') {
        $id = trim($_POST['id_produk'] ?? '');
        try {
            $pdo->prepare("DELETE FROM produk WHERE ID_produk = ?")->execute([$id]);
            setFlash("Produk $id berhasil dihapus.", 'emerald');
        } catch (PDOException $e) {
            setFlash("Gagal hapus produk: Sudah tercatat pada detail transaksi (ON DELETE RESTRICT).", 'red');
        }
        header('Location: produk_paket.php');
        exit;
    }

    if ($aksi === 'hapus_paket') {
        $id = trim($_POST['id_paket'] ?? '');
        try {
            $pdo->prepare("DELETE FROM paket_membership WHERE ID_paket = ?")->execute([$id]);
            setFlash("Paket membership $id berhasil dihapus.", 'emerald');
        } catch (PDOException $e) {
            setFlash("Gagal hapus paket: Sudah digunakan pada data membership (ON DELETE RESTRICT).", 'red');
        }
        header('Location: produk_paket.php');
        exit;
    }

    try {
        if ($entitas === 'produk') {
            $id_produk   = trim($_POST['id_produk'] ?? '');
            $nama_produk = trim($_POST['nama_produk'] ?? '');
            $harga_jual  = (float) ($_POST['harga_jual'] ?? -1);
            $stok        = (int) ($_POST['stok'] ?? -1);

            if ($id_produk === '' || $nama_produk === '') {
                throw new Exception('ID dan Nama Produk wajib diisi.');
            }
            if ($harga_jual <= 0) {
                throw new Exception('Harga jual produk harus lebih besar dari Rp 0.');
            }
            if ($stok < 0) {
                throw new Exception('Stok produk tidak boleh bernilai negatif.');
            }

            $stmt = $pdo->prepare("
                INSERT INTO produk (ID_produk, Nama_produk, Harga_jual, Stok)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    Nama_produk = VALUES(Nama_produk),
                    Harga_jual  = VALUES(Harga_jual),
                    Stok        = VALUES(Stok)
            ");
            $stmt->execute([$id_produk, $nama_produk, $harga_jual, $stok]);
            setFlash("Data produk $nama_produk ($id_produk) berhasil disimpan!", 'emerald');

        } elseif ($entitas === 'paket') {
            $id_paket    = trim($_POST['id_paket'] ?? '');
            $nama_paket  = trim($_POST['nama_paket'] ?? '');
            $durasi_hari = (int) ($_POST['durasi_hari'] ?? 0);
            $harga       = (float) ($_POST['harga'] ?? -1);

            if ($id_paket === '' || $nama_paket === '') {
                throw new Exception('ID dan Nama Paket wajib diisi.');
            }
            if ($durasi_hari < 1) {
                throw new Exception('Durasi paket minimal 1 hari.');
            }
            if ($harga <= 0) {
                throw new Exception('Harga paket harus lebih besar dari Rp 0.');
            }

            $stmt = $pdo->prepare("
                INSERT INTO paket_membership (ID_paket, Nama_Paket, Durasi_Hari, Harga)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    Nama_Paket  = VALUES(Nama_Paket),
                    Durasi_Hari = VALUES(Durasi_Hari),
                    Harga       = VALUES(Harga)
            ");
            $stmt->execute([$id_paket, $nama_paket, $durasi_hari, $harga]);
            setFlash("Data paket $nama_paket ($id_paket) berhasil disimpan!", 'emerald');
        }
    } catch (PDOException $e) {
        setFlash('Error DBMS: ' . $e->getMessage(), 'red');
    } catch (Exception $e) {
        setFlash($e->getMessage(), 'red');
    }

    header('Location: produk_paket.php');
    exit;
}

// MODE EDIT PAKET / PRODUK
$editPaket = null;
if (isset($_GET['edit_paket'])) {
    $stmt = $pdo->prepare("SELECT * FROM paket_membership WHERE ID_paket = ?");
    $stmt->execute([$_GET['edit_paket']]);
    $editPaket = $stmt->fetch();
}

$editProduk = null;
if (isset($_GET['edit_produk'])) {
    $stmt = $pdo->prepare("SELECT * FROM produk WHERE ID_produk = ?");
    $stmt->execute([$_GET['edit_produk']]);
    $editProduk = $stmt->fetch();
}

// Auto-ID saran untuk tambah baru
$maxPaketNum = (int) $pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(ID_paket, 5) AS UNSIGNED)), 0) FROM paket_membership WHERE ID_paket REGEXP '^PKT-[0-9]+$'")->fetchColumn();
$autoPaketId = 'PKT-' . str_pad((string) ($maxPaketNum + 1), 2, '0', STR_PAD_LEFT);

$maxProdNum = (int) $pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(ID_produk, 5) AS UNSIGNED)), 0) FROM produk WHERE ID_produk REGEXP '^PRD-[0-9]+$'")->fetchColumn();
$autoProdId = 'PRD-' . str_pad((string) ($maxProdNum + 1), 2, '0', STR_PAD_LEFT);

$flash = getFlash();
include 'header.php';
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-900">Katalog Paket Membership & Produk Retail</h2>
    <p class="text-slate-500 text-xs mt-1">Stok produk otomatis berkurang via <code class="text-royal font-semibold">TRIGGER trg_potong_stok</code> saat transaksi kasir disimpan.</p>
</div>

<?php if ($flash): ?>
<div class="mb-6 p-4 rounded-xl border text-xs font-medium <?= $flash['tipe'] === 'red' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?>">
    <?= htmlspecialchars($flash['pesan']) ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <!-- BAGIAN 1: PAKET MEMBERSHIP -->
    <div class="space-y-4">
        <div class="clean-card p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-slate-900 text-sm"><?= $editPaket ? 'Edit Paket Membership' : 'Tambah Paket Membership' ?></h3>
                <?php if ($editPaket): ?>
                    <a href="produk_paket.php" class="text-xs text-slate-400 hover:text-slate-700">Batal Edit</a>
                <?php endif; ?>
            </div>
            <form method="POST" class="grid grid-cols-2 gap-3 text-xs">
                <input type="hidden" name="entitas" value="paket">
                <div>
                    <label class="block text-slate-500 mb-1">ID Paket</label>
                    <input type="text" name="id_paket" value="<?= htmlspecialchars($editPaket['ID_paket'] ?? $autoPaketId) ?>" <?= $editPaket ? 'readonly' : 'required' ?>
                           class="w-full <?= $editPaket ? 'bg-slate-100 cursor-not-allowed' : 'bg-[#F7F8FA]' ?> border border-slate-200 rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-slate-500 mb-1">Nama Paket</label>
                    <input type="text" name="nama_paket" value="<?= htmlspecialchars($editPaket['Nama_Paket'] ?? '') ?>" placeholder="Nama Paket" required
                           class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-slate-500 mb-1">Durasi (Hari)</label>
                    <input type="number" name="durasi_hari" min="1" value="<?= htmlspecialchars((string) ($editPaket['Durasi_Hari'] ?? '')) ?>" placeholder="Contoh: 30" required
                           class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-slate-500 mb-1">Harga (Rp)</label>
                    <input type="number" name="harga" min="1" step="any" value="<?= htmlspecialchars(isset($editPaket['Harga']) ? (string) (float) $editPaket['Harga'] : '') ?>" placeholder="Contoh: 350000" required
                           class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2">
                </div>
                <button type="submit" class="col-span-2 bg-royal hover:bg-royal-dark text-white font-semibold py-2.5 rounded-lg transition">
                    <?= $editPaket ? 'Perbarui Paket' : 'Simpan Paket' ?>
                </button>
            </form>
        </div>

        <div class="clean-card overflow-hidden">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Paket</th>
                        <th class="px-4 py-3">Durasi</th>
                        <th class="px-4 py-3">Harga</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($pdo->query("SELECT * FROM paket_membership ORDER BY CAST(SUBSTRING(ID_paket, 5) AS UNSIGNED), ID_paket") as $p): ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 font-mono font-semibold text-royal"><?= htmlspecialchars($p['ID_paket']) ?></td>
                        <td class="px-4 py-3 font-semibold text-slate-800"><?= htmlspecialchars($p['Nama_Paket']) ?></td>
                        <td class="px-4 py-3 text-slate-500"><?= (int) $p['Durasi_Hari'] ?> Hari</td>
                        <td class="px-4 py-3 font-semibold text-emerald-600 tabular-nums">Rp <?= number_format($p['Harga'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="?edit_paket=<?= urlencode($p['ID_paket']) ?>" class="text-royal hover:underline font-medium mr-2">Edit</a>
                            <form method="POST" class="inline" onsubmit="return confirm('Hapus paket ini?')">
                                <input type="hidden" name="aksi" value="hapus_paket">
                                <input type="hidden" name="id_paket" value="<?= htmlspecialchars($p['ID_paket']) ?>">
                                <button type="submit" class="text-rose-500 hover:underline font-medium">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- BAGIAN 2: PRODUK RETAIL -->
    <div class="space-y-4">
        <div class="clean-card p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-slate-900 text-sm"><?= $editProduk ? 'Edit Produk Retail' : 'Tambah Produk Retail' ?></h3>
                <?php if ($editProduk): ?>
                    <a href="produk_paket.php" class="text-xs text-slate-400 hover:text-slate-700">Batal Edit</a>
                <?php endif; ?>
            </div>
            <form method="POST" class="grid grid-cols-2 gap-3 text-xs">
                <input type="hidden" name="entitas" value="produk">
                <div>
                    <label class="block text-slate-500 mb-1">ID Produk</label>
                    <input type="text" name="id_produk" value="<?= htmlspecialchars($editProduk['ID_produk'] ?? $autoProdId) ?>" <?= $editProduk ? 'readonly' : 'required' ?>
                           class="w-full <?= $editProduk ? 'bg-slate-100 cursor-not-allowed' : 'bg-[#F7F8FA]' ?> border border-slate-200 rounded-lg px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-slate-500 mb-1">Nama Produk</label>
                    <input type="text" name="nama_produk" value="<?= htmlspecialchars($editProduk['Nama_produk'] ?? '') ?>" placeholder="Nama Produk" required
                           class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-slate-500 mb-1">Harga Jual (Rp)</label>
                    <input type="number" name="harga_jual" min="1" step="any" value="<?= htmlspecialchars(isset($editProduk['Harga_jual']) ? (string) (float) $editProduk['Harga_jual'] : '') ?>" placeholder="Contoh: 450000" required
                           class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-slate-500 mb-1">Stok</label>
                    <input type="number" name="stok" min="0" value="<?= htmlspecialchars((string) ($editProduk['Stok'] ?? '')) ?>" placeholder="Contoh: 25" required
                           class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2">
                </div>
                <button type="submit" class="col-span-2 bg-royal hover:bg-royal-dark text-white font-semibold py-2.5 rounded-lg transition">
                    <?= $editProduk ? 'Perbarui Produk' : 'Simpan Produk' ?>
                </button>
            </form>
        </div>

        <div class="clean-card overflow-hidden">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3">Harga</th>
                        <th class="px-4 py-3">Stok</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($pdo->query("SELECT * FROM produk ORDER BY CAST(SUBSTRING(ID_produk, 5) AS UNSIGNED), ID_produk") as $pr): ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 font-mono font-semibold text-royal"><?= htmlspecialchars($pr['ID_produk']) ?></td>
                        <td class="px-4 py-3 font-semibold text-slate-800"><?= htmlspecialchars($pr['Nama_produk']) ?></td>
                        <td class="px-4 py-3 font-semibold text-emerald-600 tabular-nums">Rp <?= number_format($pr['Harga_jual'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold <?= (int) $pr['Stok'] <= 5 ? 'bg-rose-50 text-rose-600' : 'bg-royal-light text-royal' ?>">
                                <?= (int) $pr['Stok'] ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="?edit_produk=<?= urlencode($pr['ID_produk']) ?>" class="text-royal hover:underline font-medium mr-2">Edit</a>
                            <form method="POST" class="inline" onsubmit="return confirm('Hapus produk ini?')">
                                <input type="hidden" name="aksi" value="hapus_produk">
                                <input type="hidden" name="id_produk" value="<?= htmlspecialchars($pr['ID_produk']) ?>">
                                <button type="submit" class="text-rose-500 hover:underline font-medium">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</main></div></body></html>
