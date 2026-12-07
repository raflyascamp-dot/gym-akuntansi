<?php
require 'koneksi.php';

$pesan = '';
$tipePesan = '';

// PROSES TAMBAH / UPDATE ANGGOTA
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi       = $_POST['aksi'] ?? '';
    $id_anggota = trim($_POST['id_anggota']);
    $nama       = trim($_POST['nama']);
    $no_hp      = trim($_POST['no_hp']);
    $email      = trim($_POST['email']);
    $tgl_daftar = $_POST['tgl_daftar'];

    try {
        if ($aksi === 'tambah') {
            $stmt = $pdo->prepare("INSERT INTO anggota (ID_anggota, Nama, No_hp, Email, Tgl_daftar) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$id_anggota, $nama, $no_hp, $email, $tgl_daftar]);
            $pesan = "Anggota $nama berhasil ditambahkan!";
            $tipePesan = "emerald";
        } elseif ($aksi === 'edit') {
            $stmt = $pdo->prepare("UPDATE anggota SET Nama = ?, No_hp = ?, Email = ?, Tgl_daftar = ? WHERE ID_anggota = ?");
            $stmt->execute([$nama, $no_hp, $email, $tgl_daftar, $id_anggota]);
            $pesan = "Data anggota $nama berhasil diperbarui!";
            $tipePesan = "sky";
        }
    } catch (PDOException $e) {
        $pesan = "Error DBMS: " . $e->getMessage();
        $tipePesan = "red";
    }
}

// PROSES HAPUS ANGGOTA
if (isset($_GET['hapus'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM anggota WHERE ID_anggota = ?");
        $stmt->execute([$_GET['hapus']]);
        $pesan = "Data anggota berhasil dihapus.";
        $tipePesan = "emerald";
    } catch (PDOException $e) {
        // Akan terpicu jika anggota sudah memiliki riwayat membership / booking (ON DELETE RESTRICT)
        $pesan = "Gagal menghapus: Anggota ini memiliki riwayat transaksi/membership (Referential Integrity ON DELETE RESTRICT).";
        $tipePesan = "red";
    }
}

// AMBIL DATA UNTUK MODE EDIT
$editData = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM anggota WHERE ID_anggota = ?");
    $stmt->execute([$_GET['edit']]);
    $editData = $stmt->fetch();
}

// GENERATE ID OTOMATIS JIKA MODE TAMBAH
$lastId = $pdo->query("SELECT ID_anggota FROM anggota ORDER BY ID_anggota DESC LIMIT 1")->fetchColumn();
$nextNum = $lastId ? ((int) substr($lastId, 4)) + 1 : 1;
$autoId = 'ANG-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

include 'header.php';
?>

<div class="mb-6 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-white">Manajemen Data Anggota</h2>
        <p class="text-slate-400 text-sm mt-1">Operasi CRUD penuh pada tabel <code class="text-sky-400">anggota</code> dengan proteksi Foreign Key.</p>
    </div>
</div>

<?php if ($pesan): ?>
<div class="mb-6 p-4 rounded-xl border <?= $tipePesan === 'red' ? 'bg-red-950/50 border-red-800 text-red-300' : 'bg-emerald-950/50 border-emerald-800 text-emerald-300' ?> text-sm">
    <?= htmlspecialchars($pesan) ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Tambah / Edit -->
    <div class="bg-slate-900 border border-slate-800 p-6 rounded-xl h-fit">
        <h3 class="font-semibold text-white mb-4"><?= $editData ? 'Edit Data Anggota' : 'Tambah Anggota Baru' ?></h3>
        <form method="POST" class="space-y-4 text-sm">
            <input type="hidden" name="aksi" value="<?= $editData ? 'edit' : 'tambah' ?>">
            <div>
                <label class="block text-slate-400 mb-1">ID Anggota (PK)</label>
                <input type="text" name="id_anggota" value="<?= htmlspecialchars($editData['ID_anggota'] ?? $autoId) ?>" <?= $editData ? 'readonly' : 'required' ?>
                       class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-200 font-mono">
            </div>
            <div>
                <label class="block text-slate-400 mb-1">Nama Lengkap</label>
                <input type="text" name="nama" value="<?= htmlspecialchars($editData['Nama'] ?? '') ?>" required placeholder="Contoh: Rina Marlina"
                       class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-200">
            </div>
            <div>
                <label class="block text-slate-400 mb-1">Nomor HP</label>
                <input type="text" name="no_hp" value="<?= htmlspecialchars($editData['No_hp'] ?? '') ?>" required placeholder="0812xxxxxxxx"
                       class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-200">
            </div>
            <div>
                <label class="block text-slate-400 mb-1">Email (Unique)</label>
                <input type="email" name="email" value="<?= htmlspecialchars($editData['Email'] ?? '') ?>" required placeholder="rina@email.com"
                       class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-200">
            </div>
            <div>
                <label class="block text-slate-400 mb-1">Tanggal Daftar</label>
                <input type="date" name="tgl_daftar" value="<?= htmlspecialchars($editData['Tgl_daftar'] ?? date('Y-m-d')) ?>" required
                       class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-200">
            </div>
            <div class="flex gap-2 pt-2">
                <button type="submit" class="flex-1 bg-sky-500 hover:bg-sky-600 text-slate-950 font-semibold py-2 rounded-lg transition">
                    <?= $editData ? 'Simpan Perubahan' : 'Simpan Anggota' ?>
                </button>
                <?php if ($editData): ?>
                <a href="anggota.php" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Anggota -->
    <div class="lg:col-span-2 bg-slate-900 border border-slate-800 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-800">
            <h3 class="font-semibold text-white">Daftar Anggota Terdaftar</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-800/60 text-slate-300 uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Nama & Email</th>
                        <th class="px-4 py-3">No. HP</th>
                        <th class="px-4 py-3">Tgl Daftar</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    <?php
                    $anggota = $pdo->query("SELECT * FROM anggota ORDER BY ID_anggota ASC")->fetchAll();
                    foreach ($anggota as $row): ?>
                    <tr class="hover:bg-slate-800/40">
                        <td class="px-4 py-3 font-mono text-sky-400"><?= htmlspecialchars($row['ID_anggota']) ?></td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-white"><?= htmlspecialchars($row['Nama']) ?></div>
                            <div class="text-xs text-slate-400"><?= htmlspecialchars($row['Email']) ?></div>
                        </td>
                        <td class="px-4 py-3 text-slate-300"><?= htmlspecialchars($row['No_hp']) ?></td>
                        <td class="px-4 py-3 text-slate-400"><?= htmlspecialchars($row['Tgl_daftar']) ?></td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <a href="?edit=<?= urlencode($row['ID_anggota']) ?>" class="text-sky-400 hover:underline text-xs font-medium">Edit</a>
                            <a href="?hapus=<?= urlencode($row['ID_anggota']) ?>" onclick="return confirm('Yakin hapus anggota ini?')" class="text-red-400 hover:underline text-xs font-medium">Hapus</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</main></div></body></html>