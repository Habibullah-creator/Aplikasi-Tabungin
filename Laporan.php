<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'config/database.php';

// cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// ambil data tabungan
$query = "
    SELECT 
        s.tanggal,
        s.jumlah,
        s.keterangan,
        t.nama_target
    FROM setoran s
    JOIN target_tabungan t ON s.id_target = t.id_target
    WHERE s.user_id = ?
    ORDER BY s.tanggal ASC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

// hitung total
$total = 0;
$data = [];
while ($row = $result->fetch_assoc()) {
    $total += $row['jumlah'];
    $data[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Tabungan</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
        }
        .container {
            width: 90%;
            margin: auto;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .card {
            background: white;
            padding: 20px;
            border-radius: 6px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            border: 1px solid #000;
            padding: 8px;
            font-size: 14px;
        }
        th {
            background: #ddd;
        }
        .total {
            margin-top: 15px;
            font-weight: bold;
            text-align: right;
        }
        .btn {
            padding: 8px 15px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-top: 15px;
            display: inline-block;
        }

        /* KHUSUS PRINT */
        @media print {
            body {
                background: white;
            }
            .btn {
                display: none;
            }
        }
    </style>
</head>
<body>

<div class="container">

    <div class="header">
        <h2>LAPORAN TABUNGAN</h2>
        <p>Tanggal Cetak: <?= date('d-m-Y'); ?></p>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Target Tabungan</th>
                    <th>Jumlah</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($data) > 0): ?>
                    <?php $no = 1; foreach ($data as $row): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                            <td><?= htmlspecialchars($row['nama_target']); ?></td>
                            <td>Rp <?= number_format($row['jumlah'], 0, ',', '.'); ?></td>
                            <td><?= htmlspecialchars($row['keterangan']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" align="center">Data belum ada</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="total">
            Total Tabungan: Rp <?= number_format($total, 0, ',', '.'); ?>
        </div>

        <a href="#" onclick="window.print()" class="btn">🖨 Cetak / Simpan PDF</a>
        <a href="dashboard.php" class="btn" style="background:#6c757d;">← Kembali</a>
    </div>

</div>

</body>
</html>
