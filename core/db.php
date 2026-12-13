<?php
// Koneksi PDO SQLite + pembuatan skema & seed awal (otomatis bila DB kosong).
function db() {
    static $pdo = null;
    if ($pdo) return $pdo;
    $path = dirname(__DIR__) . '/database/app.sqlite';
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0777, true);
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $schema = ['CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, name TEXT NOT NULL, role TEXT NOT NULL, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS login_attempts (username TEXT PRIMARY KEY, attempts INTEGER NOT NULL DEFAULT 0, locked_until TEXT)', 'CREATE TABLE IF NOT EXISTS kategori_tiket (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, sla_hari REAL, keterangan TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS tiket (id INTEGER PRIMARY KEY AUTOINCREMENT, judul TEXT, pelapor TEXT, kontak TEXT, kategori_tiket_id INTEGER REFERENCES kategori_tiket(id), prioritas TEXT, status TEXT, teknisi TEXT, deskripsi TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS tanggapan (id INTEGER PRIMARY KEY AUTOINCREMENT, tiket_id INTEGER REFERENCES tiket(id), penulis TEXT, isi TEXT, tanggal TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))'];
    foreach ($schema as $sql) $pdo->exec($sql);
    $ada = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($ada === 0) {
        $users = [['username' => 'admin', 'password' => 'admin123', 'name' => 'Admin IT', 'role' => 'admin'], ['username' => 'staff', 'password' => 'staff123', 'name' => 'Andi Teknisi', 'role' => 'teknisi']];
        $st = $pdo->prepare('INSERT INTO users (username, password_hash, name, role) VALUES (?, ?, ?, ?)');
        foreach ($users as $u) $st->execute([$u['username'], password_hash($u['password'], PASSWORD_DEFAULT), $u['name'], $u['role']]);
        $seed = ['kategori_tiket' => [['nama' => 'Jaringan & Internet', 'sla_hari' => 1, 'keterangan' => 'WiFi, LAN, dan koneksi internet'], ['nama' => 'Hardware', 'sla_hari' => 3, 'keterangan' => 'Komputer, printer, dan perangkat fisik'], ['nama' => 'Aplikasi & Akun', 'sla_hari' => 2, 'keterangan' => 'Aplikasi kantor dan akses akun']], 'tiket' => [['judul' => 'WiFi ruang rapat mati total', 'pelapor' => 'Bagian Umum', 'kontak' => '081240001001', 'kategori_tiket_id' => 1, 'prioritas' => 'Kritis', 'status' => 'Baru', 'teknisi' => '', 'deskripsi' => 'Access point di ruang rapat lantai 2 tidak menyala sejak pagi. Rapat direksi jam 10 membutuhkan internet.'], ['judul' => 'Printer tidak menarik kertas', 'pelapor' => 'Administrasi', 'kontak' => '081240001002', 'kategori_tiket_id' => 2, 'prioritas' => 'Tinggi', 'status' => 'Proses', 'teknisi' => 'Andi Teknisi', 'deskripsi' => 'Printer laser di ruang administrasi macet dan kertas robek di dalam roller.'], ['judul' => 'Tidak bisa login aplikasi absensi', 'pelapor' => 'HRD', 'kontak' => '081240001003', 'kategori_tiket_id' => 3, 'prioritas' => 'Sedang', 'status' => 'Baru', 'teknisi' => '', 'deskripsi' => 'Beberapa karyawan gagal masuk aplikasi absensi, pesan error kata sandi salah padahal sudah benar.'], ['judul' => 'Laptop lambat setelah update', 'pelapor' => 'Pemasaran', 'kontak' => '081240001004', 'kategori_tiket_id' => 2, 'prioritas' => 'Rendah', 'status' => 'Selesai', 'teknisi' => 'Andi Teknisi', 'deskripsi' => 'Laptop terasa berat setelah pembaruan sistem kemarin sore.'], ['judul' => 'Reset kata sandi email direksi', 'pelapor' => 'Sekretaris Direksi', 'kontak' => '081240001005', 'kategori_tiket_id' => 3, 'prioritas' => 'Tinggi', 'status' => 'Proses', 'teknisi' => 'Tim IT', 'deskripsi' => 'Lupa kata sandi email direksi dan perlu akses sebelum rapat siang ini.']], 'tanggapan' => [['tiket_id' => 2, 'penulis' => 'Andi Teknisi', 'isi' => 'Sudah memeriksa roller printer, menemukan serpihan kertas tersangkut. Sedang membersihkan dan akan uji cetak.', 'tanggal' => '2026-12-12'], ['tiket_id' => 4, 'penulis' => 'Andi Teknisi', 'isi' => 'Pembersihan file sementara dan penonaktifan program startup berat selesai dilakukan. Laptop kembali cepat, mohon dikonfirmasi bila masih lambat.', 'tanggal' => '2026-12-11']]];
        foreach ($seed as $tbl => $rows) {
            foreach ($rows as $row) {
                $cols = array_keys($row);
                $sql = 'INSERT INTO ' . $tbl . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
                $pdo->prepare($sql)->execute(array_values($row));
            }
        }
    }
    return $pdo;
}
function q_count($table, $where = '', $params = []) {
    $sql = 'SELECT COUNT(*) FROM ' . $table . ($where ? ' WHERE ' . $where : '');
    $st = db()->prepare($sql); $st->execute($params); return (int)$st->fetchColumn();
}
function q_all($sql, $params = []) { $st = db()->prepare($sql); $st->execute($params); return $st->fetchAll(); }
function q_one($sql, $params = []) { $r = q_all($sql, $params); return $r[0] ?? null; }
