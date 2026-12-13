<?php
// Antrian tiket terurut prioritas, detail dengan utas tanggapan dan ubah status.
function helpdesk_tiket_dibuka($status) { return in_array($status, ['Baru', 'Proses'], true); }
function helpdesk_antrian() {
    $rows = q_all("SELECT t.*, k.nama knama FROM tiket t LEFT JOIN kategori_tiket k ON k.id = t.kategori_tiket_id WHERE t.status IN ('Baru','Proses') ORDER BY CASE t.prioritas WHEN 'Kritis' THEN 0 WHEN 'Tinggi' THEN 1 WHEN 'Sedang' THEN 2 ELSE 3 END, t.id ASC");
    layout_header('Antrian Tiket', 'custom:antrian');
    page_head('Antrian Tiket Terbuka', count($rows) . ' tiket menunggu penanganan, terurut dari prioritas tertinggi.', '<a class="btn btn-utama" href="?r=tiket&action=create">+ Tiket Baru</a>');
    if (!$rows) echo '<div class="kosong"><h3>Antrian kosong</h3><p>Semua tiket sudah selesai ditangani.</p></div>';
    else {
        echo '<div class="tabel-wrap"><table class="tabel"><thead><tr><th>Prioritas</th><th>Tiket</th><th>Kategori</th><th>Pelapor</th><th>Status</th><th>Dibuka</th><th>Aksi</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr><td><span class="badge badge-' . badge_kelas($r['prioritas']) . '">' . e($r['prioritas']) . '</span></td><td><b>' . e($r['judul']) . '</b></td><td>' . e($r['knama'] ?? '-') . '</td><td>' . e($r['pelapor']) . '</td><td><span class="badge badge-' . badge_kelas($r['status']) . '">' . e($r['status']) . '</span></td><td>' . tgl_singkat($r['created_at']) . '</td><td><a class="btn btn-kecil btn-utama" href="?r=custom&c=detail&id=' . (int)$r['id'] . '">Tangani</a></td></tr>';
        }
        echo '</tbody></table></div>';
    }
    layout_footer();
}
function helpdesk_detail() {
    $id = (int)($_GET['id'] ?? 0);
    $t = q_one('SELECT t.*, k.nama knama FROM tiket t LEFT JOIN kategori_tiket k ON k.id = t.kategori_tiket_id WHERE t.id = ?', [$id]);
    if (!$t) { flash_set('error', 'Tiket tidak ditemukan.'); redirect('?r=custom&c=antrian'); }
    $thread = q_all('SELECT * FROM tanggapan WHERE tiket_id = ? ORDER BY id ASC', [$id]);
    layout_header('Detail Tiket', 'custom:antrian');
    page_head($t['judul'], 'Kategori ' . ($t['knama'] ?? '-') . ' · dilaporkan ' . $t['pelapor'] . ' · ' . tgl($t['created_at']), '<a class="btn btn-hantu" href="?r=custom&c=antrian">Kembali ke Antrian</a>');
    echo '<div class="grid-2" style="grid-template-columns:1.3fr 1fr;align-items:start">';
    echo '<div class="kartu"><h3>Deskripsi masalah</h3><p>' . e($t['deskripsi']) . '</p><hr><h3>Utas tanggapan (' . count($thread) . ')</h3>';
    if (!$thread) echo '<p class="muted">Belum ada tanggapan. Teknisi dapat memberi balasan pertama pada formulir di samping.</p>';
    foreach ($thread as $g) {
        echo '<div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;margin-bottom:10px"><b>' . e($g['penulis']) . '</b> <span class="muted">· ' . tgl($g['tanggal']) . '</span><p style="margin:6px 0 0">' . e($g['isi']) . '</p></div>';
    }
    echo '</div>';
    echo '<div>';
    echo '<form class="kartu form" method="post" action="?r=custom&c=status&id=' . $id . '">' . csrf_field() . '<h3 style="margin:0">Perbarui penanganan</h3>';
    echo '<label class="field"><span>Penanggung jawab (teknisi)</span><input type="text" name="teknisi" value="' . e($t['teknisi'] ?? '') . '" placeholder="mis. Tim IT — Andi"></label>';
    echo '<label class="field"><span>Status</span><select name="status">';
    foreach (['Baru', 'Proses', 'Selesai', 'Ditutup'] as $s) echo '<option' . ($t['status'] === $s ? ' selected' : '') . '>' . $s . '</option>';
    echo '</select></label><div class="form-aksi"><button class="btn btn-utama">Simpan Perubahan</button></div></form>';
    echo '<form class="kartu form" method="post" action="?r=custom&c=tanggapan&id=' . $id . '">' . csrf_field() . '<h3 style="margin:0">Beri tanggapan</h3>';
    echo '<label class="field"><span>Nama Anda</span><input type="text" name="penulis" required value="' . e($_SESSION['name'] ?? '') . '"></label>';
    echo '<label class="field"><span>Isi tanggapan <b class="req">*</b></span><textarea name="isi" rows="4" required placeholder="Jelaskan langkah penanganan atau pertanyaan untuk pelapor..."></textarea></label>';
    echo '<div class="form-aksi"><button class="btn btn-utama">Kirim Tanggapan</button></div></form>';
    echo '</div></div>';
    layout_footer();
}
function helpdesk_status_simpan() {
    verify_csrf();
    $id = (int)($_GET['id'] ?? 0);
    $status = $_POST['status'] ?? 'Baru';
    if (!in_array($status, ['Baru', 'Proses', 'Selesai', 'Ditutup'], true)) $status = 'Baru';
    db()->prepare('UPDATE tiket SET status = ?, teknisi = ? WHERE id = ?')->execute([$status, trim($_POST['teknisi'] ?? ''), $id]);
    flash_set('ok', 'Status tiket diperbarui menjadi ' . $status . '.');
    redirect('?r=custom&c=detail&id=' . $id);
}
function helpdesk_tanggapan_simpan() {
    verify_csrf();
    $id = (int)($_GET['id'] ?? 0);
    $isi = trim($_POST['isi'] ?? '');
    if (!$id || $isi === '') { flash_set('error', 'Isi tanggapan wajib diisi.'); redirect('?r=custom&c=detail&id=' . $id); }
    db()->prepare("INSERT INTO tanggapan (tiket_id, penulis, isi, tanggal) VALUES (?,?,?,date('now','localtime'))")
        ->execute([$id, trim($_POST['penulis'] ?? ($_SESSION['name'] ?? 'Tim IT')), $isi]);
    // tiket yang baru Berganti menjadi Proses bila masih Baru
    db()->prepare("UPDATE tiket SET status = 'Proses' WHERE id = ? AND status = 'Baru'")->execute([$id]);
    flash_set('ok', 'Tanggapan terkirim. Status tiket kini dalam penanganan.');
    redirect('?r=custom&c=detail&id=' . $id);
}
function custom_laporan() {
    layout_header('Laporan Helpdesk', 'laporan');
    page_head('Laporan Layanan Bantuan', 'Distribusi tiket menurut status dan prioritas. Cetak dengan Ctrl+P.', '<button class="btn btn-hantu" onclick="window.print()">Cetak</button>');
    echo '<div class="kartu"><h3>Tiket per status</h3><table class="tabel"><tbody>';
    foreach (q_all('SELECT status, COUNT(*) n FROM tiket GROUP BY status ORDER BY status') as $r) echo '<tr><td><span class="badge badge-' . badge_kelas($r['status']) . '">' . e($r['status']) . '</span></td><td>' . num($r['n']) . ' tiket</td></tr>';
    echo '</tbody></table></div>';
    echo '<div class="kartu"><h3>Tiket per prioritas</h3><table class="tabel"><tbody>';
    foreach (q_all("SELECT prioritas, COUNT(*) n FROM tiket GROUP BY prioritas ORDER BY CASE prioritas WHEN 'Kritis' THEN 0 WHEN 'Tinggi' THEN 1 WHEN 'Sedang' THEN 2 ELSE 3 END") as $r) echo '<tr><td><span class="badge badge-' . badge_kelas($r['prioritas']) . '">' . e($r['prioritas']) . '</span></td><td>' . num($r['n']) . ' tiket</td></tr>';
    echo '</tbody></table></div>';
    echo '<div class="kartu"><h3>Tiket terbuka paling lama</h3><table class="tabel"><tbody>';
    $rows = q_all("SELECT * FROM tiket WHERE status IN ('Baru','Proses') ORDER BY created_at ASC LIMIT 8");
    if (!$rows) echo '<tr><td class="muted">Tidak ada tiket terbuka.</td></tr>';
    foreach ($rows as $r) {
        $umur = max(0, (int)floor((time() - strtotime($r['created_at'])) / 86400));
        echo '<tr><td>' . e($r['judul']) . '</td><td>' . num($umur) . ' hari terbuka</td></tr>';
    }
    echo '</tbody></table></div>';
    layout_footer();
}
function custom_dispatch($c) {
    if ($c === 'antrian') helpdesk_antrian();
    elseif ($c === 'detail') helpdesk_detail();
    elseif ($c === 'status') helpdesk_status_simpan();
    elseif ($c === 'tanggapan') helpdesk_tanggapan_simpan();
    else { flash_set('error', 'Modul tidak ditemukan.'); redirect('?r=dashboard'); }
}
