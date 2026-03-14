<?php
// File: create_target.php
// Halaman form buat target tabungan baru
require_once 'config/database.php';
requireLogin();

$page_title = 'Buat Target Baru';
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Ambil data kategori
$kategori_result = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");

// Proses form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = clean_input($_POST['judul']);
    $nominal_target = floatval($_POST['nominal_target']);
    $deadline_bulan = intval($_POST['deadline_bulan']);
    $kategori_id = intval($_POST['kategori_id']);
    $is_locked = isset($_POST['is_locked']) ? 1 : 0;
    
    // Validasi
    if (empty($judul)) {
        $error = 'Judul tabungan harus diisi!';
    } elseif ($nominal_target <= 0) {
        $error = 'Nominal target harus lebih dari 0!';
    } elseif ($deadline_bulan <= 0) {
        $error = 'Deadline harus dipilih!';
    } elseif ($kategori_id <= 0) {
        $error = 'Kategori harus dipilih!';
    } else {
        // Hitung deadline
        $deadline = date('Y-m-d', strtotime("+$deadline_bulan months"));
        
        $stmt = $conn->prepare("INSERT INTO target_tabungan (user_id, judul, nominal_target, deadline, kategori_id, is_locked) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isdsii", $user_id, $judul, $nominal_target, $deadline, $kategori_id, $is_locked);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = 'Target tabungan berhasil dibuat!';
            redirect('dashboard.php');
        } else {
            $error = 'Terjadi kesalahan. Silakan coba lagi!';
        }
        $stmt->close();
    }
}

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
            <h2>Buat Target Tabungan Baru</h2>
            <p>Tentukan tujuan dan nominal tabungan Anda</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <span>⚠️</span> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="form">
            <div class="form-group">
                <label for="judul">
                    <span class="label-icon">📝</span>
                    Judul Tabungan
                </label>
                <input type="text" id="judul" name="judul" required 
                       value="<?php echo htmlspecialchars($_POST['judul'] ?? ''); ?>"
                       placeholder="Contoh: Beli Laptop Gaming" autofocus>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="nominal_target">
                        <span class="label-icon">💰</span>
                        Nominal Target (Rp)
                    </label>
                    <input type="number" id="nominal_target" name="nominal_target" 
                           required min="1000" step="1000" 
                           value="<?php echo $_POST['nominal_target'] ?? ''; ?>"
                           placeholder="5000000">
                </div>
                
                <div class="form-group">
                    <label for="deadline_bulan">
                        <span class="label-icon">⏰</span>
                        Deadline
                    </label>
                    <select id="deadline_bulan" name="deadline_bulan" required>
                        <option value="">Pilih Waktu</option>
                        <option value="1">1 Bulan</option>
                        <option value="3">3 Bulan</option>
                        <option value="6">6 Bulan</option>
                        <option value="12">1 Tahun</option>
                        <option value="18">1.5 Tahun</option>
                        <option value="24">2 Tahun</option>
                        <option value="36">3 Tahun</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="kategori_id">
                    <span class="label-icon">🏷️</span>
                    Kategori
                </label>
                <select id="kategori_id" name="kategori_id" required>
                    <option value="">Pilih Kategori</option>
                    <?php 
                    $kategori_result->data_seek(0);
                    while ($kategori = $kategori_result->fetch_assoc()): 
                    ?>
                        <option value="<?php echo $kategori['id']; ?>">
                            <?php echo $kategori['icon'] . ' ' . htmlspecialchars($kategori['nama_kategori']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="checkbox-container">
                    <input type="checkbox" name="is_locked" value="1">
                    <span class="checkbox-label">
                        <strong>🔒 Kunci Tabungan</strong>
                        <small>Tabungan tidak bisa ditarik sebelum target tercapai atau dibatalkan</small>
                    </span>
                </label>
            </div>
            
            <div class="form-actions">
                <a href="dashboard.php" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <span>✅</span> Buat Target
                </button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>