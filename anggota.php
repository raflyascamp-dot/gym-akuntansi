<?php
require 'koneksi.php';

// PROSES TAMBAH / UPDATE / HAPUS ANGGOTA (POST + PRG)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $id_hapus = trim($_POST['id_anggota'] ?? '');
        try {
            $stmt = $pdo->prepare("DELETE FROM anggota WHERE ID_anggota = ?");
            $stmt->execute([$id_hapus]);
            setFlash("Data anggota $id_hapus berhasil dihapus.", 'emerald');
        } catch (PDOException $e) {
            setFlash("Gagal menghapus: Anggota ini sudah memiliki riwayat membership/booking kelas (ON DELETE RESTRICT).", 'red');
        }
        header('Location: anggota.php');
        exit;
    }

    $id_anggota = trim($_POST['id_anggota'] ?? '');
    $nama       = trim($_POST['nama'] ?? '');
    $no_hp      = trim($_POST['no_hp'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $tgl_daftar = trim($_POST['tgl_daftar'] ?? '');

    try {
        if ($id_anggota === '' || $nama === '' || $no_hp === '' || $tgl_daftar === '') {
            throw new Exception('Seluruh kolom wajib diisi.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format alamat email tidak valid.');
        }

        if ($aksi === 'tambah') {
            $stmt = $pdo->prepare("INSERT INTO anggota (ID_anggota, Nama, No_hp, Email, Tgl_daftar) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$id_anggota, $nama, $no_hp, $email, $tgl_daftar]);
            setFlash("Anggota $nama ($id_anggota) berhasil ditambahkan!", 'emerald');
        } elseif ($aksi === 'edit') {
            $stmt = $pdo->prepare("UPDATE anggota SET Nama = ?, No_hp = ?, Email = ?, Tgl_daftar = ? WHERE ID_anggota = ?");
            $stmt->execute([$nama, $no_hp, $email, $tgl_daftar, $id_anggota]);
            setFlash("Data anggota $nama berhasil diperbarui!", 'sky');
        }
        header('Location: anggota.php');
        exit;
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            setFlash('Gagal menyimpan: ID Anggota atau Email sudah terdaftar.', 'red');
        } else {
            setFlash('Error DBMS: ' . $e->getMessage(), 'red');
        }
        header('Location: anggota.php' . ($aksi === 'edit' ? '?edit=' . urlencode($id_anggota) : ''));
        exit;
    } catch (Exception $e) {
        setFlash($e->getMessage(), 'red');
        header('Location: anggota.php' . ($aksi === 'edit' ? '?edit=' . urlencode($id_anggota) : ''));
        exit;
    }
}

// AMBIL DATA UNTUK MODE EDIT
$editData = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM anggota WHERE ID_anggota = ?");
    $stmt->execute([$_GET['edit']]);
    $editData = $stmt->fetch();
}

// GENERATE ID OTOMATIS SECARA NUMERIK (AMAN DI ATAS ANG-999)
$maxNum = (int) $pdo->query("
    SELECT COALESCE(MAX(CAST(SUBSTRING(ID_anggota, 5) AS UNSIGNED)), 0)
    FROM anggota
    WHERE ID_anggota REGEXP '^ANG-[0-9]+$'
")->fetchColumn();
$nextNum = $maxNum + 1;
$autoId  = 'ANG-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);

// Sinkronkan status membership yang masa aktifnya sudah habis
$pdo->exec("
    UPDATE membership m
    JOIN paket_membership pm ON m.ID_paket = pm.ID_paket
    SET m.Status = 'Kadaluarsa'
    WHERE m.Status = 'Aktif'
      AND DATEDIFF(DATE_ADD(m.Tgl_Mulai, INTERVAL pm.Durasi_Hari DAY), CURDATE()) < 0
");

$flash = getFlash();
include 'header.php';
?>

<div class="mb-6 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-slate-900">Manajemen Data Anggota</h2>
        <p class="text-slate-500 text-xs mt-1">Operasi CRUD pada tabel <code class="text-royal font-semibold">anggota</code> terintegrasi fungsi SQL <code class="text-royal font-semibold">fn_sisa_hari_membership()</code>.</p>
    </div>
</div>

<?php if ($flash): ?>
<div class="mb-6 p-4 rounded-xl border text-xs font-medium <?= $flash['tipe'] === 'red' ? 'bg-red-50 border-red-200 text-red-700' : ($flash['tipe'] === 'sky' ? 'bg-blue-50 border-blue-200 text-blue-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800') ?>">
    <?= htmlspecialchars($flash['pesan']) ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Tambah / Edit -->
    <div class="clean-card p-6 h-fit">
        <h3 class="font-bold text-slate-900 mb-4"><?= $editData ? 'Edit Data Anggota' : 'Tambah Anggota Baru' ?></h3>
        <form method="POST" class="space-y-4 text-xs">
            <input type="hidden" name="aksi" value="<?= $editData ? 'edit' : 'tambah' ?>">
            <div>
                <label class="block text-slate-500 font-medium mb-1">ID Anggota (PK)</label>
                <input type="text" name="id_anggota" value="<?= htmlspecialchars($editData['ID_anggota'] ?? $autoId) ?>" readonly
                       class="w-full bg-slate-100 border border-slate-200 rounded-lg px-3 py-2 text-slate-700 font-mono cursor-not-allowed">
            </div>
            <div>
                <label class="block text-slate-500 font-medium mb-1">Nama Lengkap</label>
                <input type="text" name="nama" value="<?= htmlspecialchars($editData['Nama'] ?? '') ?>" required placeholder="Contoh: Rina Marlina"
                       class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2 text-slate-800 focus:outline-none focus:border-royal">
            </div>
            <div>
                <label class="block text-slate-500 font-medium mb-1">Nomor HP</label>
                <input type="text" name="no_hp" value="<?= htmlspecialchars($editData['No_hp'] ?? '') ?>" required placeholder="0812xxxxxxxx"
                       class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2 text-slate-800 focus:outline-none focus:border-royal">
            </div>
            <div>
                <label class="block text-slate-500 font-medium mb-1">Email (Unique)</label>
                <input type="email" name="email" value="<?= htmlspecialchars($editData['Email'] ?? '') ?>" required placeholder="rina@email.com"
                       class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2 text-slate-800 focus:outline-none focus:border-royal">
            </div>
            <div>
                <label class="block text-slate-500 font-medium mb-1">Tanggal Daftar</label>
                <input type="date" name="tgl_daftar" value="<?= htmlspecialchars($editData['Tgl_daftar'] ?? date('Y-m-d')) ?>" required
                       class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2 text-slate-800 focus:outline-none focus:border-royal">
            </div>
            <div class="flex gap-2 pt-2">
                <button type="submit" class="flex-1 bg-royal hover:bg-royal-dark text-white font-semibold py-2.5 rounded-lg transition">
                    <?= $editData ? 'Simpan Perubahan' : 'Simpan Anggota' ?>
                </button>
                <?php if ($editData): ?>
                <a href="anggota.php" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 font-medium rounded-lg">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Anggota -->
    <div class="lg:col-span-2 clean-card overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-900 text-sm">Daftar Anggota Terdaftar</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Nama & Kontak</th>
                        <th class="px-4 py-3">Status Membership</th>
                        <th class="px-4 py-3">Tgl Daftar</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php
                    $anggota = $pdo->query("
                        SELECT a.*,
                               m.ID_membership,
                               pm.Nama_Paket,
                               CASE WHEN m.ID_membership IS NOT NULL THEN fn_sisa_hari_membership(m.ID_membership) ELSE NULL END AS Sisa_hari
                        FROM anggota a
                        LEFT JOIN membership m
                          ON m.ID_membership = (
                              SELECT m2.ID_membership
                              FROM membership m2
                              JOIN paket_membership pm2 ON m2.ID_paket = pm2.ID_paket
                              WHERE m2.ID_anggota = a.ID_anggota
                              ORDER BY DATE_ADD(m2.Tgl_Mulai, INTERVAL pm2.Durasi_Hari DAY) DESC, m2.ID_membership DESC
                              LIMIT 1
                          )
                        LEFT JOIN paket_membership pm ON m.ID_paket = pm.ID_paket
                        ORDER BY CAST(SUBSTRING(a.ID_anggota, 5) AS UNSIGNED) ASC, a.ID_anggota ASC
                    ")->fetchAll();

                    if (!$anggota): ?>
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">Belum ada anggota terdaftar.</td></tr>
                    <?php endif;

                    foreach ($anggota as $row): ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3.5 font-mono font-semibold text-royal"><?= htmlspecialchars($row['ID_anggota']) ?></td>
                        <td class="px-4 py-3.5">
                            <div class="font-semibold text-slate-900"><?= htmlspecialchars($row['Nama']) ?></div>
                            <div class="text-[11px] text-slate-400"><?= htmlspecialchars($row['Email']) ?> • <?= htmlspecialchars($row['No_hp']) ?></div>
                        </td>
                        <td class="px-4 py-3.5">
                            <?php if ($row['ID_membership'] === null): ?>
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 text-[11px] font-medium">Belum Aktif</span>
                            <?php elseif ((int) $row['Sisa_hari'] >= 0): ?>
                                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-semibold">
                                    Aktif • <?= (int) $row['Sisa_hari'] ?> hari
                                </span>
                                <div class="text-[10px] text-slate-400 mt-0.5"><?= htmlspecialchars($row['Nama_Paket']) ?></div>
                            <?php else: ?>
                                <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-600 text-[11px] font-semibold">
                                    Kadaluarsa
                                </span>
                                <div class="text-[10px] text-slate-400 mt-0.5"><?= htmlspecialchars($row['Nama_Paket']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3.5 text-slate-500 tabular-nums"><?= htmlspecialchars($row['Tgl_daftar']) ?></td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <a href="?edit=<?= urlencode($row['ID_anggota']) ?>" class="text-royal hover:underline font-medium mr-2">Edit</a>
                            <form method="POST" class="inline" onsubmit="return confirm('Yakin hapus anggota ini?')">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id_anggota" value="<?= htmlspecialchars($row['ID_anggota']) ?>">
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
