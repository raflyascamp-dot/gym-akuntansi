<?php
require 'koneksi.php';

$periodeAktif = $pdo->query("SELECT * FROM periode_akuntansi WHERE Status = 'Aktif' ORDER BY Tgl_mulai DESC LIMIT 1")->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis_trx  = $_POST['jenis_trx'] ?? ''; // 'membership' atau 'produk'
    $id_staf    = trim($_POST['id_staf'] ?? '');
    $id_anggota = trim($_POST['id_anggota'] ?? '');
    $metode     = $_POST['metode'] ?? '';    // 'Tunai' atau 'Nontunai'

    $kodeUnik = date('dHis') . random_int(10, 99); // 10 digit unik
    $id_trx   = 'TRX-' . $kodeUnik;
    $id_bayar = 'PAY-' . $kodeUnik;

    try {
        if (!$periodeAktif) {
            throw new Exception('Tidak ada periode akuntansi Aktif. Silakan buka periode baru terlebih dahulu di menu Reports.');
        }

        // Validasi resepsionis
        $cekStaf = $pdo->prepare("SELECT COUNT(*) FROM resepsionis WHERE ID_staf = ?");
        $cekStaf->execute([$id_staf]);
        if ((int) $cekStaf->fetchColumn() === 0) {
            throw new Exception('Resepsionis bertugas tidak valid.');
        }

        if (!in_array($metode, ['Tunai', 'Nontunai'], true)) {
            throw new Exception('Metode pembayaran tidak valid.');
        }

        // MULAI DATABASE TRANSACTION (ACID)
        $pdo->beginTransaction();

        if ($jenis_trx === 'membership') {
            $id_paket = trim($_POST['id_paket'] ?? '');

            $cekAnggota = $pdo->prepare("SELECT Nama FROM anggota WHERE ID_anggota = ?");
            $cekAnggota->execute([$id_anggota]);
            $namaAnggota = $cekAnggota->fetchColumn();
            if (!$namaAnggota) {
                throw new Exception('Anggota tidak ditemukan.');
            }

            $paket = $pdo->prepare("SELECT * FROM paket_membership WHERE ID_paket = ?");
            $paket->execute([$id_paket]);
            $dataPaket = $paket->fetch();
            if (!$dataPaket) {
                throw new Exception('Paket membership tidak ditemukan.');
            }

            $totalBayar = (float) $dataPaket['Harga'];

            // 1. Insert ke tabel Membership
            $id_member = 'MBR-' . $kodeUnik;
            $stmtM = $pdo->prepare("INSERT INTO membership (ID_membership, ID_anggota, ID_paket, Tgl_Mulai, Status) VALUES (?, ?, ?, CURDATE(), 'Aktif')");
            $stmtM->execute([$id_member, $id_anggota, $id_paket]);

            // 2. Insert ke tabel Transaksi (terhubung ke ID_membership)
            $stmtT = $pdo->prepare("INSERT INTO transaksi (ID_transaksi, ID_staf, ID_membership, Tgl_transaksi) VALUES (?, ?, ?, NOW())");
            $stmtT->execute([$id_trx, $id_staf, $id_member]);

        } elseif ($jenis_trx === 'produk') {
            $id_produk = trim($_POST['id_produk'] ?? '');
            $jumlah    = (int) ($_POST['jumlah'] ?? 0);

            if ($jumlah < 1) {
                throw new Exception('Jumlah pembelian produk minimal 1 item.');
            }

            // Row-level lock (FOR UPDATE) mencegah race condition stok
            $prod = $pdo->prepare("SELECT * FROM produk WHERE ID_produk = ? FOR UPDATE");
            $prod->execute([$id_produk]);
            $dataProd = $prod->fetch();
            if (!$dataProd) {
                throw new Exception('Produk retail tidak ditemukan.');
            }

            if ((int) $dataProd['Stok'] < $jumlah) {
                throw new Exception("Stok produk tidak mencukupi (Sisa stok: {$dataProd['Stok']}).");
            }

            $totalBayar = (float) $dataProd['Harga_jual'] * $jumlah;

            // 1. Insert ke tabel Transaksi (ID_membership NULL untuk retail)
            $stmtT = $pdo->prepare("INSERT INTO transaksi (ID_transaksi, ID_staf, ID_membership, Tgl_transaksi) VALUES (?, ?, NULL, NOW())");
            $stmtT->execute([$id_trx, $id_staf]);

            // 2. Insert ke Detail_Transaksi -> OTOMATIS MEMICU TRIGGER trg_potong_stok
            $id_detail = 'DTL-' . $kodeUnik;
            $stmtD = $pdo->prepare("INSERT INTO detail_transaksi (ID_detail, ID_transaksi, ID_produk, Jumlah, Harga_satuan) VALUES (?, ?, ?, ?, ?)");
            $stmtD->execute([$id_detail, $id_trx, $id_produk, $jumlah, $dataProd['Harga_jual']]);

        } else {
            throw new Exception('Jenis transaksi tidak dikenali.');
        }

        // Validasi nominal pembayaran tunai sebelum eksekusi pembayaran
        $kembalianInfo = '';
        if ($metode === 'Tunai') {
            $rawUang = trim($_POST['uang_diterima'] ?? '');
            $uang_diterima = ($rawUang === '') ? $totalBayar : (float) $rawUang;
            if ($uang_diterima < $totalBayar) {
                throw new Exception(
                    'Uang diterima (Rp ' . number_format($uang_diterima, 0, ',', '.') .
                    ') kurang dari total tagihan (Rp ' . number_format($totalBayar, 0, ',', '.') . ').'
                );
            }
            $kembalian = $uang_diterima - $totalBayar;
            $kembalianInfo = ' • Kembalian: Rp ' . number_format($kembalian, 0, ',', '.');
        }

        // 3. Insert ke Superclass Pembayaran -> OTOMATIS MEMICU TRIGGER trg_auto_jurnal_pembayaran
        $stmtP = $pdo->prepare("INSERT INTO pembayaran (ID_pembayaran, ID_transaksi, Tgl_bayar, Metode, Jumlah_bayar) VALUES (?, ?, NOW(), ?, ?)");
        $stmtP->execute([$id_bayar, $id_trx, $metode, $totalBayar]);

        // 4. Insert ke Subclass Pembayaran (Hierarki ISA)
        if ($metode === 'Tunai') {
            $stmtSub = $pdo->prepare("INSERT INTO pembayaran_tunai (ID_pembayaran, Uang_diterima) VALUES (?, ?)");
            $stmtSub->execute([$id_bayar, $uang_diterima]);
        } else {
            $nama_bank = trim($_POST['nama_bank'] ?? '') ?: 'QRIS / Transfer Bank';
            $no_ref    = trim($_POST['no_referensi'] ?? '') ?: 'REF-' . $kodeUnik;
            $stmtSub = $pdo->prepare("INSERT INTO pembayaran_nontunai (ID_pembayaran, Nama_bank, No_referensi) VALUES (?, ?, ?)");
            $stmtSub->execute([$id_bayar, $nama_bank, $no_ref]);
        }

        // COMMIT SELURUH PERUBAHAN SECARA ATOMIK
        $pdo->commit();
        setFlash(
            "Transaksi $id_trx (Rp " . number_format($totalBayar, 0, ',', '.') . ") BERHASIL!$kembalianInfo Trigger DBMS telah memposting Jurnal Umum & Buku Besar.",
            'emerald'
        );
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('Transaksi Dibatalkan (ROLLBACK): ' . $e->getMessage(), 'red');
    }

    header('Location: kasir.php');
    exit;
}

$flash       = getFlash();
$daftarStaf  = $pdo->query("SELECT r.ID_staf, s.Nama, r.Shift FROM resepsionis r JOIN staf s ON r.ID_staf = s.ID_staf ORDER BY r.ID_staf")->fetchAll();
$daftarAng   = $pdo->query("SELECT * FROM anggota ORDER BY Nama ASC")->fetchAll();
$daftarPaket = $pdo->query("SELECT * FROM paket_membership ORDER BY Harga ASC")->fetchAll();
$daftarProd  = $pdo->query("SELECT * FROM produk ORDER BY Nama_produk ASC")->fetchAll();

include 'header.php';
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-900">Kasir & Point of Sale (POS)</h2>
    <p class="text-slate-500 text-xs mt-1">Menggunakan <code class="text-royal font-semibold">PDO Transaction (COMMIT/ROLLBACK)</code> + <code class="text-royal font-semibold">Database Triggers</code> otomatis.</p>
</div>

<?php if (!$periodeAktif): ?>
<div class="mb-6 p-4 rounded-xl border bg-amber-50 border-amber-200 text-amber-800 text-xs flex items-center justify-between gap-4">
    <span><strong>Perhatian:</strong> Saat ini tidak ada periode akuntansi yang berstatus <strong>Aktif</strong>. Buka periode baru terlebih dahulu sebelum memproses transaksi kasir.</span>
    <a href="akuntansi.php" class="shrink-0 bg-amber-600 hover:bg-amber-700 text-white font-semibold px-4 py-2 rounded-lg">Buka Periode</a>
</div>
<?php endif; ?>

<?php if ($flash): ?>
<div class="mb-6 p-4 rounded-xl border text-xs font-medium <?= $flash['tipe'] === 'red' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?>">
    <?= htmlspecialchars($flash['pesan']) ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Transaksi -->
    <div class="lg:col-span-2 clean-card p-6">
        <form method="POST" class="space-y-4 text-xs">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-slate-500 font-medium mb-1">Resepsionis Bertugas (FK)</label>
                    <select name="id_staf" class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2.5 text-slate-800">
                        <?php foreach ($daftarStaf as $s): ?>
                        <option value="<?= htmlspecialchars($s['ID_staf']) ?>">
                            <?= htmlspecialchars($s['ID_staf']) ?> — <?= htmlspecialchars($s['Nama']) ?> (Shift <?= htmlspecialchars($s['Shift']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-slate-500 font-medium mb-1">Jenis Transaksi</label>
                    <select name="jenis_trx" id="jenis_trx" onchange="toggleJenis()" class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2.5 text-royal font-semibold">
                        <option value="membership">Aktivasi Paket Membership (Akun Kredit: 401)</option>
                        <option value="produk">Pembelian Produk Retail (Akun Kredit: 402 + Potong Stok)</option>
                    </select>
                </div>
            </div>

            <!-- Pilihan Anggota & Paket Membership -->
            <div id="box_membership" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-slate-500 font-medium mb-1">Pilih Anggota (FK)</label>
                    <select name="id_anggota" class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2.5 text-slate-800">
                        <?php foreach ($daftarAng as $a): ?>
                        <option value="<?= htmlspecialchars($a['ID_anggota']) ?>">
                            <?= htmlspecialchars($a['ID_anggota']) ?> — <?= htmlspecialchars($a['Nama']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-slate-500 font-medium mb-1">Pilih Paket Membership</label>
                    <select name="id_paket" id="id_paket" onchange="hitungTagihan()" class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2.5 text-slate-800">
                        <?php foreach ($daftarPaket as $pm): ?>
                        <option value="<?= htmlspecialchars($pm['ID_paket']) ?>" data-harga="<?= (float) $pm['Harga'] ?>">
                            <?= htmlspecialchars($pm['Nama_Paket']) ?> (<?= (int) $pm['Durasi_Hari'] ?> Hari) — Rp <?= number_format($pm['Harga'], 0, ',', '.') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Pilihan Produk Retail -->
            <div id="box_produk" class="hidden grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-slate-500 font-medium mb-1">Pilih Produk Retail</label>
                    <select name="id_produk" id="id_produk" onchange="hitungTagihan()" class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2.5 text-slate-800">
                        <?php foreach ($daftarProd as $pr): ?>
                        <option value="<?= htmlspecialchars($pr['ID_produk']) ?>" data-harga="<?= (float) $pr['Harga_jual'] ?>" data-stok="<?= (int) $pr['Stok'] ?>">
                            <?= htmlspecialchars($pr['Nama_produk']) ?> (Stok: <?= (int) $pr['Stok'] ?>) — Rp <?= number_format($pr['Harga_jual'], 0, ',', '.') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-slate-500 font-medium mb-1">Jumlah Beli</label>
                    <input type="number" name="jumlah" id="jumlah" value="1" min="1" oninput="hitungTagihan()"
                           class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2.5 text-slate-800">
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <label class="block text-slate-500 font-medium mb-1">Metode Pembayaran (Spesialisasi ISA Pembayaran)</label>
                <select name="metode" id="metode" onchange="toggleMetode()" class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2.5 text-slate-800 font-semibold">
                    <option value="Tunai">Tunai (Tabel: pembayaran_tunai | Akun Debit: 101 Kas Tunai)</option>
                    <option value="Nontunai">Nontunai (Tabel: pembayaran_nontunai | Akun Debit: 102 Kas Bank/QRIS)</option>
                </select>
            </div>

            <div id="box_tunai">
                <label class="block text-slate-500 font-medium mb-1">Uang Diterima (Opsional — kosongkan jika uang pas)</label>
                <input type="number" name="uang_diterima" id="uang_diterima" min="0" step="any" oninput="hitungTagihan()" placeholder="Masukkan nominal uang tunai..."
                       class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2.5 text-slate-800">
            </div>

            <div id="box_nontunai" class="hidden grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-slate-500 font-medium mb-1">Nama Bank / E-Wallet</label>
                    <input type="text" name="nama_bank" placeholder="Contoh: BCA / QRIS" class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2.5 text-slate-800">
                </div>
                <div>
                    <label class="block text-slate-500 font-medium mb-1">Nomor Referensi</label>
                    <input type="text" name="no_referensi" placeholder="Contoh: REF-99812" class="w-full bg-[#F7F8FA] border border-slate-200 rounded-lg px-3 py-2.5 text-slate-800">
                </div>
            </div>

            <!-- Ringkasan Tagihan & Kembalian Real-Time -->
            <div class="bg-royal-light/70 border border-blue-100 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] text-slate-500 block">Total Tagihan</span>
                    <span id="label_total" class="text-base font-bold text-royal tabular-nums">Rp 0</span>
                </div>
                <div id="wrap_kembalian" class="text-right">
                    <span class="text-[11px] text-slate-500 block">Estimasi Kembalian</span>
                    <span id="label_kembalian" class="text-sm font-bold text-slate-700 tabular-nums">Rp 0 (Uang Pas)</span>
                </div>
            </div>

            <button type="submit" <?= !$periodeAktif ? 'disabled' : '' ?>
                    class="w-full <?= $periodeAktif ? 'bg-royal hover:bg-royal-dark' : 'bg-slate-300 cursor-not-allowed' ?> text-white font-bold py-3 rounded-xl transition">
                Proses Pembayaran & Jalankan Trigger Akuntansi
            </button>
        </form>
    </div>

    <!-- Riwayat Transaksi Terakhir -->
    <div class="clean-card overflow-hidden h-fit">
        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-900 text-sm">Transaksi Terakhir</h3>
        </div>
        <div class="divide-y divide-slate-100 text-xs">
            <?php
            $riwayat = $pdo->query("
                SELECT p.*, t.ID_membership
                FROM pembayaran p
                JOIN transaksi t ON p.ID_transaksi = t.ID_transaksi
                ORDER BY p.Tgl_bayar DESC
                LIMIT 6
            ")->fetchAll();
            if (!$riwayat): ?>
                <p class="p-5 text-slate-400">Belum ada transaksi tercatat.</p>
            <?php endif;
            foreach ($riwayat as $r): ?>
            <div class="p-4 flex justify-between items-center hover:bg-slate-50/70">
                <div>
                    <p class="font-mono text-royal font-semibold"><?= htmlspecialchars($r['ID_transaksi']) ?></p>
                    <p class="text-slate-400 mt-0.5"><?= $r['ID_membership'] ? 'Membership' : 'Produk Retail' ?> • <?= htmlspecialchars($r['Metode']) ?></p>
                </div>
                <div class="text-right">
                    <p class="font-bold text-emerald-600 tabular-nums">Rp <?= number_format($r['Jumlah_bayar'], 0, ',', '.') ?></p>
                    <p class="text-slate-400 mt-0.5"><?= date('d/m H:i', strtotime($r['Tgl_bayar'])) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
function formatRupiah(angka) {
    return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
}

function toggleJenis() {
    const val = document.getElementById('jenis_trx').value;
    document.getElementById('box_membership').classList.toggle('hidden', val !== 'membership');
    document.getElementById('box_produk').classList.toggle('hidden', val !== 'produk');
    hitungTagihan();
}

function toggleMetode() {
    const val = document.getElementById('metode').value;
    document.getElementById('box_tunai').classList.toggle('hidden', val !== 'Tunai');
    document.getElementById('wrap_kembalian').classList.toggle('hidden', val !== 'Tunai');
    document.getElementById('box_nontunai').classList.toggle('hidden', val !== 'Nontunai');
    hitungTagihan();
}

function hitungTagihan() {
    const jenis = document.getElementById('jenis_trx').value;
    let total = 0;

    if (jenis === 'membership') {
        const opt = document.getElementById('id_paket').selectedOptions[0];
        total = opt ? parseFloat(opt.dataset.harga || '0') : 0;
    } else {
        const opt = document.getElementById('id_produk').selectedOptions[0];
        const harga = opt ? parseFloat(opt.dataset.harga || '0') : 0;
        const qty = Math.max(0, parseInt(document.getElementById('jumlah').value || '0', 10));
        total = harga * qty;
    }

    document.getElementById('label_total').textContent = formatRupiah(total);

    const rawUang = document.getElementById('uang_diterima').value.trim();
    const labelKembali = document.getElementById('label_kembalian');
    if (rawUang === '') {
        labelKembali.textContent = 'Rp 0 (Uang Pas)';
        labelKembali.className = 'text-sm font-bold text-slate-700 tabular-nums';
    } else {
        const selisih = parseFloat(rawUang) - total;
        if (selisih < 0) {
            labelKembali.textContent = 'Kurang ' + formatRupiah(Math.abs(selisih));
            labelKembali.className = 'text-sm font-bold text-rose-600 tabular-nums';
        } else {
            labelKembali.textContent = formatRupiah(selisih);
            labelKembali.className = 'text-sm font-bold text-emerald-600 tabular-nums';
        }
    }
}

document.addEventListener('DOMContentLoaded', hitungTagihan);
</script>

</main></div></body></html>
