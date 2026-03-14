<?php
// File: dashboard.php
// Dashboard utama aplikasi
require_once 'config/database.php';
requireLogin();

$page_title = 'Dashboard';
$user_id = $_SESSION['user_id'];
$user_nama = $_SESSION['user_nama'];

// Ambil statistik
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_target,
        COALESCE(SUM(total_terkumpul), 0) as total_dana,
        COALESCE(SUM(nominal_target), 0) as total_target_dana
    FROM target_tabungan 
    WHERE user_id = ? AND status = 'aktif'
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Ambil semua target tabungan
$query = "
    SELECT t.*, k.nama_kategori, k.icon 
    FROM target_tabungan t 
    LEFT JOIN kategori k ON t.kategori_id = k.id 
    WHERE t.user_id = ? AND t.status = 'aktif'
    ORDER BY t.created_at DESC
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$targets = $stmt->get_result();
$stmt->close();

include 'includes/header.php';
?>

<nav class="navbar">
    <div class="container">
        <div class="navbar-brand">
            <h1> Tabungin</h1>
        </div>
        <div class="navbar-menu">
            <span class="user-name">Halo, <?php echo htmlspecialchars($user_nama); ?>! 👋</span>
            <a href="logout.php" class="btn btn-small btn-outline">Logout</a>
        </div>
    </div>
</nav>

<div class="container">
    <!-- Statistik -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">🎯</div>
            <div class="stat-content">
                <h3>Total Target</h3>
                <p class="stat-value"><?php echo $stats['total_target']; ?></p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-content">
                <h3>Dana Terkumpul</h3>
                <p class="stat-value"><?php echo formatRupiah($stats['total_dana']); ?></p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">📊</div>
            <div class="stat-content">
                <h3>Total Target Dana</h3>
                <p class="stat-value"><?php echo formatRupiah($stats['total_target_dana']); ?></p>
            </div>
        </div>
    </div>

    <!-- Section Header -->
    <div class="section-header">
        <h2>Target Tabungan Saya</h2>
        <a href="create_target.php" class="btn btn-primary">
            <span>➕</span> Buat Target Baru
        </a>
    </div>

    <!-- Target Cards -->
    <?php if ($targets->num_rows > 0): ?>
        <div class="targets-grid">
            <?php while ($target = $targets->fetch_assoc()): 
                $progress = hitungProgress($target['total_terkumpul'], $target['nominal_target']);
                $rekomendasi = hitungRekomendasi($target['nominal_target'], $target['total_terkumpul'], $target['deadline']);
                $sisa_hari = sisaHari($target['deadline']);
            ?>
                <div class="target-card">
                    <div class="target-header">
                        <div class="target-title">
                            <span class="target-icon"><?php echo $target['icon']; ?></span>
                            <h3><?php echo htmlspecialchars($target['judul']); ?></h3>
                        </div>
                        <span class="badge badge-primary">
                            <?php echo htmlspecialchars($target['nama_kategori']); ?>
                        </span>
                    </div>
                    
                    <div class="target-progress">
                        <div class="progress-header">
                            <span class="progress-amount">
                                <?php echo formatRupiah($target['total_terkumpul']); ?>
                            </span>
                            <span class="progress-percent">
                                <?php echo $progress; ?>%
                            </span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                        </div>
                        <p class="progress-target">
                            dari <?php echo formatRupiah($target['nominal_target']); ?>
                        </p>
                    </div>

                    <div class="target-info">
                        <div class="info-item">
                            <span class="info-icon">📅</span>
                            <span class="info-text">
                                <?php echo formatTanggalIndo($target['deadline']); ?>
                                <small>(<?php echo $sisa_hari; ?> hari lagi)</small>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-icon">💡</span>
                            <span class="info-text">
                                Rekomendasi: <strong><?php echo formatRupiah($rekomendasi); ?>/bulan</strong>
                            </span>
                        </div>
                        <?php if ($target['is_locked']): ?>
                        <div class="info-item">
                            <span class="info-icon">🔒</span>
                            <span class="info-text">Tabungan Terkunci</span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="target-actions">
                        <a href="detail_target.php?id=<?php echo $target['id']; ?>" 
                           class="btn btn-small btn-secondary">
                            Detail
                        </a>
                        <a href="setor.php?id=<?php echo $target['id']; ?>" 
                           class="btn btn-small btn-success">
                            💵 Setor
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">📊</div>
            <h3>Belum Ada Target Tabungan</h3>
            <p>Mulai menabung dengan membuat target tabungan pertama Anda!</p>
            <a href="create_target.php" class="btn btn-primary">
                <span>➕</span> Buat Target Pertama
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>