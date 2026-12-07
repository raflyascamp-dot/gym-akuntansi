# FitLedger — Studio Gym Operations & Accounting System

Sistem manajemen operasional studio gym terintegrasi dengan siklus akuntansi otomatis (*double-entry bookkeeping*) berbasis **PHP (PDO)** dan **MySQL (InnoDB)**.

## Fitur Utama & Implementasi DBMS
- **23 Tabel Terrelasi (3NF & EERD `ISA`)**: Implementasi *Class Table Inheritance* pada entitas Staf (`instruktur`, `resepsionis`), Pembayaran (`pembayaran_tunai`, `pembayaran_nontunai`), dan Jurnal (`jurnal_umum`, `jurnal_penutup`).
- **Referential Integrity**: Penerapan konstrain `FOREIGN KEY` dengan kebijakan `ON UPDATE CASCADE`, `ON DELETE CASCADE`, dan `ON DELETE RESTRICT` untuk menjaga jejak audit keuangan.
- **Database Transaction (ACID)**: Proses transaksi kasir POS (`SELECT ... FOR UPDATE`) dan pencatatan beban manual dibungkus dengan `beginTransaction()`, `commit()`, dan `rollBack()`.
- **Database Triggers**:
  - `trg_potong_stok`: Memvalidasi dan mengurangi stok produk secara otomatis saat terjadi penjualan retail.
  - `trg_auto_jurnal_pembayaran`: Otomatis menjurnal debit-kredit dan memposting ke Buku Besar setiap kali pembayaran masuk pada periode aktif.
- **Database Views**:
  - `v_buku_besar`: Menyajikan mutasi buku besar lengkap untuk Jurnal Umum maupun Jurnal Penutup.
  - `v_neraca_saldo`: Menyajikan Neraca Saldo lintas periode secara dinamis (saldo akun riil terbawa ke periode berikutnya).
- **Stored Procedure & Function**:
  - `sp_tutup_buku`: Menyimpan *snapshot* neraca saldo ke tabel `neraca_saldo`, menutup seluruh akun nominal (`Pendapatan` & `Beban`) ke `Modal Pemilik Studio` (`301`), memposting ayat penutup ke `buku_besar`, dan mengunci periode akuntansi.
  - `fn_sisa_hari_membership`: Menghitung sisa masa aktif paket membership setiap anggota secara real-time.

## Cara Menjalankan di Lokal (Laragon)
1. Clone atau unduh repository ini ke folder `C:\laragon\www\gym-akuntansi`.
2. Jalankan servis **Apache** dan **MySQL** pada Laragon.
3. Buat database baru bernama `gym_akuntansi` di phpMyAdmin (atau MySQL CLI), lalu *import* file `gym_akuntansi.sql`.
4. Sesuaikan kredensial koneksi database di file `koneksi.php` (default: host `localhost`, user `root`, password kosong).
5. Akses aplikasi melalui browser di `http://localhost/gym-akuntansi/index.php`.
