<?php
function dashboard_render() {
    $terbuka = q_count('tiket', "status IN ('Baru','Proses')");
    $kritis = q_count('tiket', "prioritas = 'Kritis' AND status IN ('Baru','Proses')");
    $selesai7 = q_count('tiket', "status IN ('Selesai','Ditutup') AND created_at >= date('now','-7 days','localtime')");
    layout_header('Dashboard', 'dashboard');
    page_head('Dashboard HelpdeskKu', 'Beban dan kinerja penanganan tiket.', '<a class="btn btn-utama" href="?r=custom&c=antrian">Antrian Tiket</a> <a class="btn btn-hantu" href="?r=laporan">Laporan</a>');
    echo '<div class="stat-grid">';
    echo stat_card('Tiket terbuka', num($terbuka), 'status Baru + Proses');
    echo stat_card('Kritis terbuka', num($kritis), 'prioritas tertinggi');
    echo stat_card('Selesai 7 hari', num($selesai7), 'penanganan tuntas');
    echo stat_card('Total tiket', num(q_count('tiket')), 'sepanjang waktu');
    echo '</div>';
    echo '<div class="kartu"><h3>Tiket prioritas tertinggi yang belum selesai</h3>';
    $rows = q_all("SELECT * FROM tiket WHERE status IN ('Baru','Proses') ORDER BY CASE prioritas WHEN 'Kritis' THEN 0 WHEN 'Tinggi' THEN 1 WHEN 'Sedang' THEN 2 ELSE 3 END, id DESC LIMIT 8");
    if (!$rows) echo '<p class="muted">Tidak ada tiket terbuka. Antrian bersih.</p>'; else {
        echo '<table class="tabel"><thead><tr><th>Tiket</th><th>Pelapor</th><th>Prioritas</th><th>Status</th><th></th></tr></thead><tbody>';
        foreach ($rows as $r) echo '<tr><td><a href="?r=custom&c=detail&id=' . (int)$r['id'] . '">' . e($r['judul']) . '</a></td><td>' . e($r['pelapor']) . '</td><td><span class="badge badge-' . badge_kelas($r['prioritas']) . '">' . e($r['prioritas']) . '</span></td><td><span class="badge badge-' . badge_kelas($r['status']) . '">' . e($r['status']) . '</span></td><td><a class="btn btn-kecil" href="?r=custom&c=detail&id=' . (int)$r['id'] . '">Tangani</a></td></tr>';
        echo '</tbody></table>';
    }
    echo '</div>';
    layout_footer();
}
