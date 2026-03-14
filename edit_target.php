<?php
// File: edit_target.php
// Form untuk edit dan hapus target tabungan
require_once 'config/database.php';
requireLogin();

$page_title = 'Edit Target';
$user_id = $_SESSION['user_id'];
$errors = [];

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

// Cek apakah target bisa diedit
if ($target['status'] !== 'aktif') {
    $_SESSION['error'] = 'Target yang sudah selesai atau dibatalkan tidak dapat diedit';
    redirect('detail_target.php?id=' . $target_id);
}

// Ambil semua kategori
$kategoris = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");

// Proses UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $judul = trim($_POST['judul']);
    $nominal_target = trim($_POST['nominal_target']);
    $deadline = trim($_POST['deadline']);
    $kategori_id = trim($_POST['kategori_id']);
    $is_locked = isset($_POST['is_locked']) ? 1 : 0;
    
    // Validasi
    if (empty($judul)) {
        $errors[] = 'Judul target harus diisi';
    }
    
    if (empty($nominal_target) || !is_numeric($nominal_target) || $nominal_target <= 0) {
        $errors[] = 'Nominal target harus berupa angka positif';
    }
    
    // Validasi nominal tidak boleh kurang dari yang sudah terkumpul
    if ($nominal_target < $target['total_terkumpul']) {
        $errors[] = 'Nominal target tidak boleh kurang dari dana yang sudah terkumpul (' . formatRupiah($target['total_terkumpul']) . ')';
    }
    
    if (empty($deadline)) {
        $errors[] = 'Deadline harus diisi';
    } else {
        $deadline_date = strtotime($deadline);
        if ($deadline_date < strtotime('today')) {
            $errors[] = 'Deadline tidak boleh di masa lalu';
        }
    }
    
    if (empty($kategori_id) || !is_numeric($kategori_id)) {
        $errors[] = 'Kategori harus dipilih';
    }
    
    if (empty($errors)) {
        $stmt = $conn->prepare("
            UPDATE target_tabungan 
            SET judul = ?, 
                nominal_target = ?, 
                deadline = ?, 
                kategori_id = ?,
                is_locked = ?,
                updated_at = NOW()
            WHERE id = ? AND user_id = ?
        ");
        $stmt->bind_param("sdsiiii", $judul, $nominal_target, $deadline, $kategori_id, $is_locked, $target_id, $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Target berhasil diperbarui! ✅';
            redirect('detail_target.php?id=' . $target_id);
        } else {
            $errors[] = 'Gagal memperbarui target';
        }
        $stmt->close();
    }
}

// Proses DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $confirm = isset($_POST['confirm_delete']) ? 1 : 0;
    
    if (!$confirm) {
        $errors[] = 'Anda harus mencentang konfirmasi untuk menghapus target';
    } else {
        $conn->begin_transaction();
        
        try {
            // Hapus semua setoran terkait
            $stmt = $conn->prepare("DELETE FROM setoran WHERE target_id = ?");
            $stmt->bind_param("i", $target_id);
            $stmt->execute();
            $stmt->close();
            
            // Hapus target
            $stmt = $conn->prepare("DELETE FROM target_tabungan WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $target_id, $user_id);
            $stmt->execute();
            $stmt->close();
            
            $conn->commit();
            $_SESSION['success'] = 'Target berhasil dihapus! 🗑️';
            redirect('dashboard.php');
            
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = 'Gagal menghapus target';
            error_log('Error edit_target.php delete: ' . $e->getMessage());
        }
    }
}

// Proses CANCEL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    $stmt = $conn->prepare("
        UPDATE target_tabungan 
        SET status = 'dibatalkan', 
            updated_at = NOW()
        WHERE id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $target_id, $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = 'Target telah dibatalkan';
        redirect('detail_target.php?id=' . $target_id);
    } else {
        $errors[] = 'Gagal membatalkan target';
    }
    $stmt->close();
}

include 'includes/header.php';
?>

<nav class="navbar">
    <div class="container">
        <div class="navbar-brand">
            <h1> Tabungin</h1>
        </div>
        <div class="navbar-menu">
            <a href="detail_target.php?id=<?php echo $target_id; ?>" class="btn btn-small btn-outline">
                ← Kembali
            </a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="form-container">
        <div class="form-header">
            <h2>✏️ Edit Target Tabungan</h2>
            <p><?php echo htmlspecialchars($target['judul']); ?></p>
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

        <!-- Info Dana Terkumpul -->
        <?php if ($target['total_terkumpul'] > 0): ?>
            <div class="alert alert-info">
                <span>💰</span>
                <div>
                    <strong>Dana yang sudah terkumpul: <?php echo formatRupiah($target['total_terkumpul']); ?></strong>
                    <p>Target baru tidak boleh lebih kecil dari dana yang sudah terkumpul</p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Form Edit -->
        <form method="POST" action="" class="auth-form">
            <input type="hidden" name="action" value="update">

            <div class="form-group">
                <label>
                    <span class="label-icon">🎯</span>
                    Judul Target
                </label>
                <input 
                    type="text" 
                    name="judul" 
                    value="<?php echo htmlspecialchars($target['judul']); ?>"
                    placeholder="Contoh: Laptop Gaming Baru"
                    required
                    maxlength="150"
                >
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>
                        <span class="label-icon">💰</span>
                        Nominal Target (Rp)
                    </label>
                    <input 
                        type="number" 
                        name="nominal_target" 
                        value="<?php echo $target['nominal_target']; ?>"
                        placeholder="Contoh: 10000000"
                        step="0.01"
                        min="<?php echo $target['total_terkumpul']; ?>"
                        required
                    >
                    <small class="form-hint">
                        Minimal: <?php echo formatRupiah($target['total_terkumpul']); ?>
                    </small>
                </div>

                <div class="form-group">
                    <label>
                        <span class="label-icon">📅</span>
                        Deadline
                    </label>
                    <input 
                        type="date" 
                        name="deadline" 
                        value="<?php echo $target['deadline']; ?>"
                        min="<?php echo date('Y-m-d'); ?>"
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label>
                    <span class="label-icon">📂</span>
                    Kategori
                </label>
                <select name="kategori_id" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php while ($kategori = $kategoris->fetch_assoc()): ?>
                        <option 
                            value="<?php echo $kategori['id']; ?>"
                            <?php echo ($kategori['id'] == $target['kategori_id']) ? 'selected' : ''; ?>
                        >
                            <?php echo $kategori['icon'] . ' ' . htmlspecialchars($kategori['nama_kategori']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="checkbox-container">
                <input 
                    type="checkbox" 
                    id="is_locked" 
                    name="is_locked"
                    <?php echo $target['is_locked'] ? 'checked' : ''; ?>
                >
                <label for="is_locked" class="checkbox-label">
                    <strong>🔒 Kunci Tabungan</strong>
                    <small>
                        Jika diaktifkan, Anda tidak bisa menyetor melebihi nominal target
                    </small>
                </label>
            </div>

            <div class="form-actions">
                <a href="detail_target.php?id=<?php echo $target_id; ?>" class="btn btn-secondary">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary">
                    ✓ Simpan Perubahan
                </button>
            </div>
        </form>

        <!-- Divider -->
        <hr style="margin: 40px 0; border: none; border-top: 2px solid var(--border);">

        <!-- Form Batalkan Target -->
        <div style="margin-top: 40px;">
            <h3 style="color: var(--warning); margin-bottom: 20px;">⚠️ Zona Berbahaya</h3>
            
            <form method="POST" action="" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan target ini? Target akan dinonaktifkan tetapi data tetap tersimpan.');">
                <input type="hidden" name="action" value="cancel">
                
                <div class="alert alert-warning">
                    <span>⚠️</span>
                    <div>
                        <strong>Batalkan Target</strong>
                        <p>Target akan dinonaktifkan dan tidak bisa ditambah setoran lagi, tetapi data akan tetap tersimpan.</p>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-warning" style="margin-bottom: 20px;">
                    ⛔ Batalkan Target
                </button>
            </form>

            <!-- Form Hapus Target -->
            <form method="POST" action="" onsubmit="return confirm('⚠️ PERINGATAN! Menghapus target akan menghapus SEMUA data termasuk riwayat setoran. Tindakan ini TIDAK DAPAT DIBATALKAN! Apakah Anda yakin?');">
                <input type="hidden" name="action" value="delete">
                
                <div class="alert alert-error">
                    <span>🗑️</span>
                    <div>
                        <strong>Hapus Target Permanen</strong>
                        <p>
                            <strong>PERINGATAN:</strong> Menghapus target akan menghapus SEMUA data 
                            termasuk riwayat setoran (<?php echo $target['total_terkumpul'] > 0 ? formatRupiah($target['total_terkumpul']) : 'Rp 0'; ?>). 
                            Tindakan ini tidak dapat dibatalkan!
                        </p>
                    </div>
                </div>

                <div class="checkbox-container" style="margin-bottom: 15px;">
                    <input 
                        type="checkbox" 
                        id="confirm_delete" 
                        name="confirm_delete"
                        required
                    >
                    <label for="confirm_delete" class="checkbox-label">
                        <strong style="color: var(--danger);">
                            Saya memahami bahwa tindakan ini tidak dapat dibatalkan
                        </strong>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-danger">
                    🗑️ Hapus Target Permanen
                </button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>