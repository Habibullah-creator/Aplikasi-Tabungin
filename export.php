<?php
// File: export.php
// Export laporan tabungan ke HTML/PDF
require_once 'config/database.php';
requireLogin();

$target_id = intval($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];

// Ambil data target
$stmt = $conn->prepare("
    SELECT t.*, k.nama_kategori, k.icon, u.nama as user_nama, u.email as user_email
    FROM target_tabungan t 
    LEFT JOIN kategori k ON t.kategori_id = k.id 
    LEFT JOIN users u ON t.user_id = u.id
    WHERE t.id = ? AND t.user_id = ?
");
$stmt->bind_param("ii", $target_id, $user_id);
$stmt->execute();
$target = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$target) {
    die('Target tidak ditemukan');
}

// Ambil riwayat setoran
$stmt = $conn->prepare("SELECT * FROM setoran WHERE target_id = ? ORDER BY tanggal_setor DESC");
$stmt->bind_param("i", $target_id);
$stmt->execute();
$riwayat = $stmt->get_result();
$stmt->close();

$progress = hitungProgress($target['total_terkumpul'], $target['nominal_target']);
$sisa_hari = sisaHari($target['deadline']);

// Set header untuk download
$filename = 'Laporan_Tabungan_' . preg_replace('/[^a-zA-Z0-9]/', '_', $target['judul']) . '_' . date('YmdHis') . '.html';
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Tabungan - <?php echo htmlspecialchars($target['judul']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 40px;
            background: #f5f5f5;
            color: #333;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            padding: 50px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .header {
            text-align: center;
            margin-bottom: 50px;
            padding-bottom: 30px;
            border-bottom: 4px solid #2196F3;
        }
        
        .header .logo {
            font-size: 48px;
            margin-bottom: 10px;
        }
        
        .header h1 {
            color: #2196F3;
            font-size: 36px;
            margin-bottom: 8px;
        }
        
        .header .subtitle {
            color: #666;
            font-size: 16px;
            font-weight: 500;
        }
        
        .report-date {
            text-align: right;
            color: #999;
            font-size: 14px;
            margin-bottom: 30px;
        }
        
        .target-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 35px;
        }
        
        .target-header h2 {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .target-header .badges {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            background: rgba(255,255,255,0.2);
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .info-card {
            background: #f9f9f9;
            padding: 25px;
            border-radius: 12px;
            border-left: 4px solid #2196F3;
        }
        
        .info-card .label {
            color: #666;
            font-size: 13px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        
        .info-card .value {
            color: #333;
            font-size: 24px;
            font-weight: 700;
        }
        
        .progress-section {
            background: #e3f2fd;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 40px;
            text-align: center;
        }
        
        .progress-percentage {
            font-size: 64px;
            font-weight: 700;
            color: #2196F3;
            margin-bottom: 15px;
        }
        
        .progress-bar-container {
            height: 40px;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            margin: 20px 0;
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .progress-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #2196F3, #21CBF3);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 16px;
        }
        
        .user-info {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 35px;
        }
        
        .user-info p {
            margin: 5px 0;
            color: #666;
        }
        
        .user-info strong {
            color: #333;
        }
        
        h3 {
            font-size: 24px;
            color: #333;
            margin: 40px 0 25px 0;
            padding-bottom: 12px;
            border-bottom: 2px solid #e0e0e0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        thead {
            background: #2196F3;
            color: white;
        }
        
        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
        }
        
        tbody tr {
            border-bottom: 1px solid #e0e0e0;
        }
        
        tbody tr:hover {
            background: #f5f5f5;
        }
        
        td {
            padding: 15px;
        }
        
        .amount {
            color: #2196F3;
            font-weight: 700;
            font-size: 16px;
        }
        
        tfoot {
            background: #f9f9f9;
            font-weight: 700;
        }
        
        tfoot td {
            padding: 20px 15px;
            border-top: 2px solid #2196F3;
        }
        
        .footer {
            margin-top: 60px;
            padding-top: 30px;
            border-top: 2px solid #e0e0e0;
            text-align: center;
        }
        
        .footer p {
            color: #999;
            font-size: 13px;
            margin: 5px 0;
        }
        
        .footer .signature {
            margin-top: 40px;
            text-align: right;
        }
        
        .footer .signature-line {
            border-top: 2px solid #333;
            width: 200px;
            margin: 50px 0 10px auto;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        
        .empty-state .icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        @media print {
            body {
                padding: 20px;
                background: white;
            }
            .container {
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="logo"></div>
            <h1>Tabungin</h1>
            <p class="subtitle">Aplikasi Tabungan Digital</p>
        </div>

        <div class="report-date">
            Laporan dicetak pada: <?php echo date('d F Y, H:i:s'); ?>
        </div>

        <!-- User Info -->
        <div class="user-info">
            <p><strong>Nama:</strong> <?php echo htmlspecialchars($target['user_nama']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($target['user_email']); ?></p>
        </div>

        <!-- Target Header -->
        <div class="target-header">
            <h2><?php echo $target['icon'] . ' ' . htmlspecialchars($target['judul']); ?></h2>
            <div class="badges">
                <span class="badge"><?php echo htmlspecialchars($target['nama_kategori']); ?></span>
                <?php if ($target['is_locked']): ?>
                    <span class="badge">🔒 Terkunci</span>
                <?php endif; ?>
                <span class="badge">
                    <?php 
                    if ($target['status'] == 'selesai') echo '✅ Selesai';
                    elseif ($target['status'] == 'aktif') echo '⏳ Aktif';
                    else echo '❌ Dibatalkan';
                    ?>
                </span>
            </div>
        </div>

        <!-- Progress -->
        <div class="progress-section">
            <div class="progress-percentage"><?php echo $progress; ?>%</div>
            <p style="font-size: 18px; color: #666; margin-bottom: 10px;">Progress Tercapai</p>
            <div class="progress-bar-container">
                <div class="progress-bar-fill" style="width: <?php echo $progress; ?>%">
                    <?php echo $progress; ?>%
                </div>
            </div>
        </div>

        <!-- Info Grid -->
        <div class="info-grid">
            <div class="info-card">
                <div class="label">Target</div>
                <div class="value"><?php echo formatRupiah($target['nominal_target']); ?></div>
            </div>
            
            <div class="info-card">
                <div class="label">Terkumpul</div>
                <div class="value" style="color: #2196F3;">
                    <?php echo formatRupiah($target['total_terkumpul']); ?>
                </div>
            </div>
            
            <div class="info-card">
                <div class="label">Sisa</div>
                <div class="value" style="color: #f44336;">
                    <?php echo formatRupiah($target['nominal_target'] - $target['total_terkumpul']); ?>
                </div>
            </div>
            
            <div class="info-card">
                <div class="label">Deadline</div>
                <div class="value" style="font-size: 18px;">
                    <?php echo formatTanggalIndo($target['deadline']); ?>
                    <br>
                    <small style="color: #999; font-size: 14px; font-weight: 400;">
                        (<?php echo $sisa_hari; ?> hari lagi)
                    </small>
                </div>
            </div>
        </div>

        <!-- Riwayat Setoran -->
        <h3>📋 Riwayat Setoran</h3>
        
        <?php if ($riwayat->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th style="width: 60px;">No</th>
                        <th>Tanggal & Waktu</th>
                        <th>Nominal</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    $total_setoran = 0;
                    while ($item = $riwayat->fetch_assoc()): 
                        $total_setoran += $item['nominal'];
                    ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td>
                                <?php echo date('d M Y', strtotime($item['tanggal_setor'])); ?>
                                <br>
                                <small style="color: #999;"><?php echo date('H:i:s', strtotime($item['tanggal_setor'])); ?></small>
                            </td>
                            <td class="amount"><?php echo formatRupiah($item['nominal']); ?></td>
                            <td><?php echo htmlspecialchars($item['keterangan'] ?: '-'); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" style="text-align: right;">
                            Total Setoran (<?php echo $no - 1; ?> transaksi)
                        </td>
                        <td colspan="2" style="color: #2196F3; font-size: 18px;">
                            <?php echo formatRupiah($total_setoran); ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <div class="icon">📭</div>
                <p style="font-size: 18px; font-weight: 600;">Belum ada riwayat setoran</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Dokumen ini digenerate secara otomatis oleh sistem Tabungin</p>
            <p>&copy; <?php echo date('Y'); ?> Tabungin - Aplikasi Tabungan Digital</p>
            
            <div class="signature">
                <p style="margin-bottom: 60px;">Pemilik Tabungan</p>
                <div class="signature-line"></div>
                <p style="font-weight: 600; color: #333;">
                    <?php echo htmlspecialchars($target['user_nama']); ?>
                </p>
            </div>
        </div>
    </div>
</body>
</html>