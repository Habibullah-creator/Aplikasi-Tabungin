<?php
// File: detail_target.php
// Halaman detail target tabungan dan riwayat setoran
require_once 'config/database.php';
requireLogin();

$page_title = 'Detail Target';
$user_id = $_SESSION['user_id'];

// Validasi parameter ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = 'Target tidak ditemukan';
    redirect('dashboard.php');
}

$target_id = (int)$_GET['id'];

// Ambil data target
$stmt = $conn->prepare("
    SELECT t.*, k.nama_kategori, k.icon 
    FROM target_tabungan t 
    LEFT JOIN kategori k ON t.kategori_id = k.id 
    WHERE t.id = ? AND t.user_id = ?
");
$stmt->bind_param("ii", $target_id, $user_id);
$stmt->execute();
$target = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$target) {
    $_SESSION['error'] = 'Target tidak ditemukan atau Anda tidak memiliki akses';
    redirect('dashboard.php');
}

// Ambil riwayat setoran
$stmt = $conn->prepare("
    SELECT * FROM setoran 
    WHERE target_id = ? 
    ORDER BY tanggal_setor DESC
");
$stmt->bind_param("i", $target_id);
$stmt->execute();
$setorans = $stmt->get_result();
$stmt->close();

// Hitung statistik
$progress = hitungProgress($target['total_terkumpul'], $target['nominal_target']);
$sisa_target = $target['nominal_target'] - $target['total_terkumpul'];
$rekomendasi = hitungRekomendasi($target['nominal_target'], $target['total_terkumpul'], $target['deadline']);
$sisa_hari = sisaHari($target['deadline']);

// Status badge
$status_badges = [
    'aktif' => ['class' => 'badge-primary', 'text' => '✓ Aktif'],
    'selesai' => ['class' => 'badge-success', 'text' => '✅ Selesai'],
    'dibatalkan' => ['class' => 'badge-warning', 'text' => '⚠️ Dibatalkan']
];
$status_info = $status_badges[$target['status']] ?? ['class' => 'badge-info', 'text' => $target['status']];

include 'includes/header.php';
?>

<nav class="navbar">
    <div class="container">
        <div class="navbar-brand">
            <h1> Tabungin</h1>
        </div>
        <div class="navbar-menu">
            <a href="dashboard.php" class="btn btn-small btn-outline">← Dashboard</a>
        </div>
    </div>
</nav>

<div class="container">
    <!-- Alert Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <span>✅</span>
            <div><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <span>⚠️</span>
            <div><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
        </div>
    <?php endif; ?>

    <!-- Header -->
    <div class="detail-header">
        <h2>
            <span><?php echo $target['icon']; ?></span>
            <?php echo htmlspecialchars($target['judul']); ?>
            <span class="badge <?php echo $status_info['class']; ?>">
                <?php echo $status_info['text']; ?>
            </span>
        </h2>
        <?php if ($target['status'] === 'aktif'): ?>
            <div class="action-buttons">
                <a href="edit_target.php?id=<?php echo $target_id; ?>" class="btn btn-secondary">
                    ✏️ Edit
                </a>
                <a href="setor.php?id=<?php echo $target_id; ?>" class="btn btn-success">
                    💵 Setor
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Progress Card -->
    <div class="detail-card">
        <h3>📊 Progress Tabungan</h3>
        
        <div class="target-progress">
            <div class="progress-header">
                <span class="progress-amount">
                    <?php echo formatRupiah($target['total_terkumpul']); ?>
                </span>
                <span class="progress-percent">
                    <?php echo $progress; ?>%
                </span>
            </div>
            <div class="progress-bar-large">
                <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
            </div>
            <p class="progress-target">
                dari <?php echo formatRupiah($target['nominal_target']); ?>
            </p>
        </div>

        <!-- Info Grid -->
        <div class="info-grid-detail">
            <div class="info-card">
                <div class="info-icon">🎯</div>
                <div class="info-content">
                    <span class="info-label">Sisa Target</span>
                    <span class="info-value">
                        <?php echo formatRupiah($sisa_target); ?>
                    </span>
                </div>
            </div>

            <div class="info-card">
                <div class="info-icon">📅</div>
                <div class="info-content">
                    <span class="info-label">Deadline</span>
                    <span class="info-value">
                        <?php echo formatTanggalIndo($target['deadline']); ?>
                    </span>
                    <small><?php echo $sisa_hari; ?> hari lagi</small>
                </div>
            </div>

            <div class="info-card">
                <div class="info-icon">💡</div>
                <div class="info-content">
                    <span class="info-label">Rekomendasi/Bulan</span>
                    <span class="info-value">
                        <?php echo formatRupiah($rekomendasi); ?>
                    </span>
                </div>
            </div>

            <div class="info-card">
                <div class="info-icon">📂</div>
                <div class="info-content">
                    <span class="info-label">Kategori</span>
                    <span class="info-value">
                        <?php echo htmlspecialchars($target['nama_kategori']); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Info Tambahan -->
        <?php if ($target['is_locked']): ?>
            <div class="recommendation-box">
                <div class="recommendation-icon">🔒</div>
                <div class="recommendation-content">
                    <strong>Tabungan Terkunci</strong>
                    <p>Anda tidak dapat menyetor melebihi target yang ditentukan</p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($target['status'] === 'aktif' && $sisa_hari > 0 && $sisa_target > 0): ?>
            <div class="recommendation-box">
                <div class="recommendation-icon">💡</div>
                <div class="recommendation-content">
                    <strong>Tips Menabung</strong>
                    <p>
                        Untuk mencapai target, Anda perlu menabung sekitar 
                        <strong><?php echo formatRupiah($rekomendasi); ?> per bulan</strong>
                        atau <strong><?php echo formatRupiah($sisa_target / max($sisa_hari, 1)); ?> per hari</strong>
                    </p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($target['status'] === 'selesai'): ?>
            <div class="alert alert-success">
                <span>🎉</span>
                <div>
                    <strong>Selamat! Target tabungan Anda telah tercapai!</strong>
                    <p>Anda berhasil mengumpulkan <?php echo formatRupiah($target['total_terkumpul']); ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- History Card -->
    <div class="detail-card">
        <h3>📜 Riwayat Setoran</h3>

        <?php if ($setorans->num_rows > 0): ?>
            <div class="history-list">
                <?php while ($setor = $setorans->fetch_assoc()): ?>
                    <div class="history-item">
                        <div class="history-icon">💰</div>
                        <div class="history-content">
                            <div class="history-header">
                                <div class="history-date">
                                    <?php echo formatTanggalIndo(date('Y-m-d', strtotime($setor['tanggal_setor']))); ?>
                                    <small><?php echo date('H:i', strtotime($setor['tanggal_setor'])); ?> WIB</small>
                                </div>
                                <div class="history-amount">
                                    <?php echo formatRupiah($setor['nominal']); ?>
                                </div>
                            </div>
                            <?php if (!empty($setor['keterangan'])): ?>
                                <p class="history-note">
                                    "<?php echo htmlspecialchars($setor['keterangan']); ?>"
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state-small">
                <div class="empty-icon">📭</div>
                <h3>Belum Ada Setoran</h3>
                <p>Mulai menabung dengan melakukan setoran pertama!</p>
                <?php if ($target['status'] === 'aktif'): ?>
                    <a href="setor.php?id=<?php echo $target_id; ?>" class="btn btn-primary">
                        💵 Setor Sekarang
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Action Buttons -->
    <?php if ($target['status'] === 'aktif'): ?>
        <div class="action-buttons">
            <a href="dashboard.php" class="btn btn-secondary">
                ← Kembali ke Dashboard
            </a>
            <a href="setor.php?id=<?php echo $target_id; ?>" class="btn btn-success">
                💵 Tambah Setoran
            </a>
        </div>
    <?php else: ?>
        <div class="action-buttons">
            <a href="dashboard.php" class="btn btn-primary">
                ← Kembali ke Dashboard
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>