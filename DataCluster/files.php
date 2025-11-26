<!-- ================================================
     FILE: files.php - List File Page
     ================================================ -->
<?php
require_once 'Config.php';
$pdo = getPDOConnection();

// Handle delete action
if(isset($_POST['delete_file'])) {
    $file_id = $_POST['file_id'];
    
    try {
        $pdo->beginTransaction();
        
        // Get file chunks to delete physical files
        $stmt = $pdo->prepare("SELECT chunk_path FROM file_chunks WHERE file_id = ?");
        $stmt->execute([$file_id]);
        $chunks = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Delete physical files
        foreach($chunks as $chunk) {
            if(file_exists($chunk['chunk_path'])) {
                unlink($chunk['chunk_path']);
            }
        }
        
        // Soft delete in database
        $stmt = $pdo->prepare("UPDATE file_metadata SET is_deleted = TRUE, deleted_at = NOW() WHERE file_id = ?");
        $stmt->execute([$file_id]);
        
        // Log activity
        $stmt = $pdo->prepare("INSERT INTO access_logs (file_id, access_type, user_ip, access_status) VALUES (?, 'delete', ?, 'success')");
        $stmt->execute([$file_id, $_SERVER['REMOTE_ADDR']]);
        
        $pdo->commit();
        $success_msg = "File berhasil dihapus!";
    } catch(Exception $e) {
        $pdo->rollBack();
        $error_msg = "Error: " . $e->getMessage();
    }
}

// Get all files
$stmt = $pdo->query("
    SELECT 
        fm.file_id,
        fm.file_name,
        fm.original_name,
        fm.file_size_bytes,
        fm.upload_timestamp,
        fm.replication_factor,
        fm.version,
        GROUP_CONCAT(DISTINCT cn.node_name ORDER BY cn.node_name SEPARATOR ', ') as nodes
    FROM file_metadata fm
    LEFT JOIN file_chunks fc ON fm.file_id = fc.file_id
    LEFT JOIN cluster_nodes cn ON fc.node_id = cn.node_id
    WHERE fm.is_deleted = FALSE
    GROUP BY fm.file_id
    ORDER BY fm.upload_timestamp DESC
");
$files = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>List File - DataCluster System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            animation: slideDown 0.6s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header h1 {
            color: #667eea;
            font-size: 2.5em;
            margin-bottom: 10px;
            text-align: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: gradient-flow 3s ease infinite;
        }

        @keyframes gradient-flow {
            0%, 100% {
                filter: hue-rotate(0deg);
            }
            50% {
                filter: hue-rotate(20deg);
            }
        }

        .nav-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .nav-btn {
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            transition: all 0.3s ease;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
            position: relative;
            overflow: hidden;
        }

        .nav-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }

        .nav-btn:hover::before {
            left: 100%;
        }

        .nav-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .alert {
            padding: 15px 25px;
            border-radius: 15px;
            margin-bottom: 20px;
            animation: slideInRight 0.5s ease-out;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(100px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .alert-success {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
            border-left: 5px solid #2f855a;
        }

        .alert-error {
            background: linear-gradient(135deg, #f56565 0%, #e53e3e 100%);
            color: white;
            border-left: 5px solid #c53030;
        }

        .files-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            animation: fadeInUp 0.6s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .files-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 3px solid #667eea;
        }

        .files-header h2 {
            color: #667eea;
            font-size: 1.8em;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .file-count {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 600;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        th {
            padding: 18px 15px;
            text-align: left;
            font-weight: 600;
            font-size: 0.95em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        tbody tr {
            border-bottom: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            animation: fadeIn 0.5s ease-out backwards;
        }

        tbody tr:nth-child(1) { animation-delay: 0.1s; }
        tbody tr:nth-child(2) { animation-delay: 0.15s; }
        tbody tr:nth-child(3) { animation-delay: 0.2s; }
        tbody tr:nth-child(4) { animation-delay: 0.25s; }
        tbody tr:nth-child(5) { animation-delay: 0.3s; }
        tbody tr:nth-child(6) { animation-delay: 0.35s; }
        tbody tr:nth-child(7) { animation-delay: 0.4s; }
        tbody tr:nth-child(8) { animation-delay: 0.45s; }
        tbody tr:nth-child(9) { animation-delay: 0.5s; }
        tbody tr:nth-child(10) { animation-delay: 0.55s; }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        tbody tr:hover {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            transform: translateX(5px);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        td {
            padding: 15px;
            color: #2d3748;
        }

        .file-name {
            font-weight: 600;
            color: #667eea;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .file-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 0.75em;
            box-shadow: 0 4px 10px rgba(102, 126, 234, 0.3);
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-5px);
            }
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            margin: 2px;
            transition: all 0.3s ease;
        }

        .badge-node {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.2) 0%, rgba(118, 75, 162, 0.2) 100%);
            color: #667eea;
            border: 1px solid rgba(102, 126, 234, 0.3);
        }

        .badge-node:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transform: scale(1.1);
        }

        .badge-version {
            background: linear-gradient(135deg, rgba(72, 187, 120, 0.2) 0%, rgba(56, 161, 105, 0.2) 100%);
            color: #48bb78;
            border: 1px solid rgba(72, 187, 120, 0.3);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 8px 18px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9em;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn:hover::before {
            width: 300px;
            height: 300px;
        }

        .btn-download {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
            box-shadow: 0 4px 10px rgba(72, 187, 120, 0.3);
        }

        .btn-download:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(72, 187, 120, 0.4);
        }

        .btn-delete {
            background: linear-gradient(135deg, #f56565 0%, #e53e3e 100%);
            color: white;
            box-shadow: 0 4px 10px rgba(245, 101, 101, 0.3);
        }

        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(245, 101, 101, 0.4);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #718096;
        }

        .empty-state-icon {
            font-size: 5em;
            margin-bottom: 20px;
            opacity: 0.5;
            animation: bounce 2s ease-in-out infinite;
        }

        @keyframes bounce {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-20px);
            }
        }

        .empty-state h3 {
            font-size: 1.5em;
            margin-bottom: 10px;
            color: #667eea;
        }

        /* Modal untuk konfirmasi delete */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            z-index: 1000;
            animation: fadeIn 0.3s ease-out;
            backdrop-filter: blur(5px);
        }

        .modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 40px;
            border-radius: 20px;
            max-width: 450px;
            width: 90%;
            animation: scaleIn 0.3s ease-out;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        @keyframes scaleIn {
            from {
                transform: translate(-50%, -50%) scale(0.8);
                opacity: 0;
            }
            to {
                transform: translate(-50%, -50%) scale(1);
                opacity: 1;
            }
        }

        .modal-header {
            margin-bottom: 20px;
            text-align: center;
        }

        .modal-icon {
            font-size: 3em;
            margin-bottom: 15px;
        }

        .modal-header h3 {
            color: #f56565;
            font-size: 1.5em;
        }

        .modal-body p {
            color: #718096;
            line-height: 1.6;
            margin-bottom: 10px;
        }

        #fileName {
            color: #667eea;
            font-weight: 600;
            background: rgba(102, 126, 234, 0.1);
            padding: 10px;
            border-radius: 10px;
            margin-top: 10px;
            word-break: break-all;
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 25px;
        }

        .btn-cancel {
            background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e0 100%);
            color: #2d3748;
        }

        .btn-cancel:hover {
            background: linear-gradient(135deg, #cbd5e0 0%, #a0aec0 100%);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header h1 {
                font-size: 1.8em;
            }

            .files-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .table-wrapper {
                overflow-x: scroll;
            }

            table {
                font-size: 0.85em;
            }

            th, td {
                padding: 10px 8px;
            }

            .action-buttons {
                flex-direction: column;
            }

            .file-icon {
                width: 35px;
                height: 35px;
                font-size: 0.7em;
            }
        }

        /* Loading animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>📁 List File DataCluster</h1>
            <div class="nav-buttons">
                <a href="index.php" class="nav-btn">🏠 Dashboard</a>
                <a href="upload.php" class="nav-btn">⬆️ Upload File</a>
            </div>
        </div>

        <?php if(isset($success_msg)): ?>
        <div class="alert alert-success">
            <span style="font-size: 1.5em;">✓</span>
            <span><?= $success_msg ?></span>
        </div>
        <?php endif; ?>

        <?php if(isset($error_msg)): ?>
        <div class="alert alert-error">
            <span style="font-size: 1.5em;">✗</span>
            <span><?= $error_msg ?></span>
        </div>
        <?php endif; ?>

        <!-- Files Container -->
        <div class="files-container">
            <div class="files-header">
                <h2>
                    <span style="animation: rotate 2s linear infinite;">🗂️</span>
                    Daftar File Tersimpan
                </h2>
                <div class="file-count">
                    Total: <?= count($files) ?> file
                </div>
            </div>

            <?php if(count($files) > 0): ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama File</th>
                            <th>Ukuran</th>
                            <th>Lokasi Node</th>
                            <th>Waktu Upload</th>
                            <th>Versi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($files as $index => $file): 
                            $size_mb = round($file['file_size_bytes'] / (1024 * 1024), 2);
                            $ext = strtoupper(pathinfo($file['original_name'], PATHINFO_EXTENSION));
                            if(empty($ext)) $ext = 'FILE';
                        ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                                <div class="file-name">
                                    <div class="file-icon"><?= $ext ?></div>
                                    <span><?= htmlspecialchars($file['original_name']) ?></span>
                                </div>
                            </td>
                            <td><strong><?= $size_mb ?></strong> MB</td>
                            <td>
                                <?php 
                                $nodes_arr = explode(', ', $file['nodes']);
                                foreach($nodes_arr as $node): ?>
                                    <span class="badge badge-node"><?= $node ?></span>
                                <?php endforeach; ?>
                            </td>
                            <td><?= date('d/m/Y H:i:s', strtotime($file['upload_timestamp'])) ?></td>
                            <td><span class="badge badge-version">v<?= $file['version'] ?></span></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="download.php?id=<?= $file['file_id'] ?>" class="btn btn-download">
                                        <span>⬇️</span>
                                        <span>Download</span>
                                    </a>
                                    <button class="btn btn-delete" onclick="confirmDelete(<?= $file['file_id'] ?>, '<?= htmlspecialchars($file['original_name'], ENT_QUOTES) ?>')">
                                        <span>🗑️</span>
                                        <span>Hapus</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <h3>Belum Ada File</h3>
                <p>Silakan upload file terlebih dahulu untuk melihat daftar file.</p>
                <a href="upload.php" class="nav-btn" style="margin-top: 20px; display: inline-block;">Upload File Sekarang</a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Konfirmasi Delete -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-icon">⚠️</div>
                <h3>Konfirmasi Hapus</h3>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus file ini?</p>
                <p id="fileName"></p>
                <p style="font-size: 0.9em; color: #f56565; margin-top: 15px;">
                    ⚠️ File akan dihapus dari semua node dan tidak dapat dikembalikan!
                </p>
            </div>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="file_id" id="fileId">
                <input type="hidden" name="delete_file" value="1">
                <div class="modal-buttons">
                    <button type="button" class="btn btn-cancel" onclick="closeModal()">
                        ❌ Batal
                    </button>
                    <button type="submit" class="btn btn-delete">
                        🗑️ Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function confirmDelete(fileId, fileName) {
            document.getElementById('fileId').value = fileId;
            document.getElementById('fileName').textContent = fileName;
            document.getElementById('deleteModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target == modal) {
                closeModal();
            }
        }

        // Close modal with ESC key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });

        // Auto hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'all 0.5s ease';
                alert.style.opacity = '0';
                alert.style.transform = 'translateX(100px)';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);

        // Add rotate animation to icon
        const style = document.createElement('style');
        style.textContent = `
            @keyframes rotate {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>