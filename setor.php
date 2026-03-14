<?php
// File: setor.php
// Form untuk menambah setoran ke target tabungan
require_once 'config/database.php';
requireLogin();

$page_title = 'Setor Tabungan';
$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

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

// Cek apakah target sudah selesai
if ($target['status'] !== 'aktif') {
    $_SESSION['error'] = 'Target ini sudah tidak aktif';
    redirect('dashboard.php');
}

// Proses form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nominal = trim($_POST['nominal']);
    $keterangan = trim($_POST['keterangan']);
    
    // Validasi
    if (empty($nominal) || !is_numeric($nominal) || $nominal <= 0) {
        $errors[] = 'Nominal harus berupa angka positif';
    }
    
    if ($nominal > 999999999999.99) {
        $errors[] = 'Nominal terlalu besar';
    }
    
    // Validasi untuk tabungan terkunci
    if ($target['is_locked']) {
        $sisa_target = $target['nominal_target'] - $target['total_terkumpul'];
        if ($nominal > $sisa_target) {
            $errors[] = 'Nominal melebihi sisa target. Sisa target: ' . formatRupiah($sisa_target);
        }
    }
    
    if (empty($errors)) {
        // Mulai transaksi
        $conn->begin_transaction();
        
        try {
            // Insert setoran
            $stmt = $conn->prepare("
                INSERT INTO setoran (target_id, nominal, keterangan, tanggal_setor) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->bind_param("ids", $target_id, $nominal, $keterangan);
            $stmt->execute();
            $stmt->close();
            
            // Update total terkumpul
            $new_total = $target['total_terkumpul'] + $nominal;
            $stmt = $conn->prepare("
                UPDATE target_tabungan 
                SET total_terkumpul = ?, 
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->bind_param("di", $new_total, $target_id);
            $stmt->execute();
            $stmt->close();
            
            // Cek apakah target sudah tercapai
            if ($new_total >= $target['nominal_target']) {
                $stmt = $conn->prepare("
                    UPDATE target_tabungan 
                    SET status = 'selesai' 
                    WHERE id = ?
                ");
                $stmt->bind_param("i", $target_id);
                $stmt->execute();
                $stmt->close();
                
                $_SESSION['success'] = '🎉 Selamat! Target tabungan Anda telah tercapai!';
            } else {
                $_SESSION['success'] = 'Setoran berhasil ditambahkan! ✅';
            }
            
            $conn->commit();
            redirect('detail_target.php?id=' . $target_id);
            
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = 'Terjadi kesalahan saat menyimpan setoran';
            error_log('Error setor.php: ' . $e->getMessage());
        }
    }
}

// Hitung informasi
$sisa_target = $target['nominal_target'] - $target['total_terkumpul'];
$progress = hitungProgress($target['total_terkumpul'], $target['nominal_target']);
$sisa_hari = sisaHari($target['deadline']);

include 'includes/header.php';
?>

<nav class="navbar">
    <div class="container">
        <div class="navbar-brand">
            <h1> Tabungin</h1>
        </div>
        <div class="navbar-menu">
            <a href="dashboard.php" class="btn btn-small btn-outline">← Kembali</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="form-container">
        <div class="form-header">
            <h2>💵 Setor Tabungan</h2>
            <h3><?php echo htmlspecialchars($target['judul']); ?></h3>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <span>⚠️</span>
                <div>
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Info Target -->
        <div class="target-info-box">
            <div class="info-row">
                <span class="info-label">Dana Terkumpul</span>
                <span class="info-value text-primary">
                    <?php echo formatRupiah($target['total_terkumpul']); ?>
                </span>
            </div>
            <div class="info-row">
                <span class="info-label">Target Dana</span>
                <span class="info-value">
                    <?php echo formatRupiah($target['nominal_target']); ?>
                </span>
            </div>
            <div class="info-row">
                <span class="info-label">Sisa Target</span>
                <span class="info-value text-danger">
                    <?php echo formatRupiah($sisa_target); ?>
                </span>
            </div>
            <div class="progress-bar-large">
                <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
            </div>
            <p class="progress-text"><?php echo $progress; ?>% tercapai</p>
        </div>

        <!-- Info Tambahan -->
        <div class="recommendation-box">
            <div class="recommendation-icon">📅</div>
            <div class="recommendation-content">
                <strong>Deadline: <?php echo formatTanggalIndo($target['deadline']); ?></strong>
                <p>
                    Sisa waktu: <strong><?php echo $sisa_hari; ?> hari</strong>
                    <?php if ($target['is_locked']): ?>
                        | 🔒 Tabungan Terkunci (tidak bisa melebihi target)
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <!-- Form Setoran -->
        <form method="POST" action="" class="auth-form">
            <div class="form-group">
                <label>
                    <span class="label-icon">💰</span>
                    Nominal Setoran
                </label>
                <input 
                    type="number" 
                    name="nominal" 
                    placeholder="Contoh: 500000"
                    step="0.01"
                    min="0.01"
                    max="<?php echo $target['is_locked'] ? $sisa_target : '999999999999.99'; ?>"
                    required
                    autofocus
                >
                <small class="form-hint">
                    <?php if ($target['is_locked']): ?>
                        Maksimal: <?php echo formatRupiah($sisa_target); ?>
                    <?php else: ?>
                        Masukkan nominal yang ingin disetor
                    <?php endif; ?>
                </small>
            </div>

            <div class="form-group">
                <label>
                    <span class="label-icon">📝</span>
                    Keterangan (Opsional)
                </label>
                <textarea 
                    name="keterangan" 
                    placeholder="Contoh: Gaji bulan ini, bonus, dll"
                    rows="3"
                ></textarea>
                <small class="form-hint">Tambahkan catatan untuk setoran ini</small>
            </div>

            <div class="form-actions">
                <a href="detail_target.php?id=<?php echo $target_id; ?>" class="btn btn-secondary">
                    ← Batal
                </a>
                <button type="submit" class="btn btn-success">
                    💵 Setor Sekarang
                </button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>