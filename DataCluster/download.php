<!-- ================================================
     FILE: download.php - Download Handler
     ================================================ -->
<?php
require_once 'config.php';

if(!isset($_GET['id'])) {
    die("File ID tidak ditemukan!");
}

$file_id = $_GET['id'];

try {
    // Get file metadata
    $stmt = $pdo->prepare("SELECT * FROM file_metadata WHERE file_id = ? AND is_deleted = FALSE");
    $stmt->execute([$file_id]);
    $file = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$file) {
        die("File tidak ditemukan atau telah dihapus!");
    }
    
    // Automatic failover: Cek node urutan (priority: primary replica first)
    $stmt = $pdo->prepare("
        SELECT fc.chunk_path, cn.node_name, cn.status, fc.is_primary
        FROM file_chunks fc
        INNER JOIN cluster_nodes cn ON fc.node_id = cn.node_id
        WHERE fc.file_id = ? 
        AND fc.chunk_status = 'available'
        ORDER BY fc.is_primary DESC, cn.node_id ASC
    ");
    $stmt->execute([$file_id]);
    $chunks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if(empty($chunks)) {
        die("Tidak ada replica file yang tersedia!");
    }
    
    // Try to download from active nodes (failover mechanism)
    $downloaded = false;
    $used_node = null;
    
    foreach($chunks as $chunk) {
        // Check if node is active
        if($chunk['status'] !== 'active') {
            continue; // Skip inactive node, try next replica
        }
        
        $file_path = $chunk['chunk_path'];
        
        if(file_exists($file_path)) {
            // Update last access timestamp
            $stmt = $pdo->prepare("UPDATE file_metadata SET last_access_timestamp = NOW() WHERE file_id = ?");
            $stmt->execute([$file_id]);
            
            // Log download activity
            $stmt = $pdo->prepare("
                INSERT INTO access_logs (file_id, node_id, access_type, user_ip, access_status) 
                SELECT ?, node_id, 'download', ?, 'success'
                FROM file_chunks 
                WHERE file_id = ? AND chunk_path = ?
                LIMIT 1
            ");
            $stmt->execute([$file_id, $_SERVER['REMOTE_ADDR'], $file_id, $file_path]);
            
            // Set headers for download
            header('Content-Description: File Transfer');
            header('Content-Type: ' . $file['mime_type']);
            header('Content-Disposition: attachment; filename="' . $file['original_name'] . '"');
            header('Content-Transfer-Encoding: binary');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($file_path));
            
            // Clear output buffer
            ob_clean();
            flush();
            
            // Read and output file
            readfile($file_path);
            
            $downloaded = true;
            $used_node = $chunk['node_name'];
            break;
        }
    }
    
    if(!$downloaded) {
        // Log failed download
        $stmt = $pdo->prepare("
            INSERT INTO access_logs (file_id, access_type, user_ip, access_status, error_message) 
            VALUES (?, 'download', ?, 'failed', 'All nodes unavailable or file missing')
        ");
        $stmt->execute([$file_id, $_SERVER['REMOTE_ADDR']]);
        
        die("
        <!DOCTYPE html>
        <html lang='id'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Download Gagal - DataCluster</title>
            <style>
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 20px;
                }
                .error-container {
                    background: white;
                    padding: 50px;
                    border-radius: 20px;
                    text-align: center;
                    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
                    max-width: 500px;
                    animation: scaleIn 0.5s ease-out;
                }
                @keyframes scaleIn {
                    from {
                        transform: scale(0.9);
                        opacity: 0;
                    }
                    to {
                        transform: scale(1);
                        opacity: 1;
                    }
                }
                .error-icon {
                    font-size: 5em;
                    margin-bottom: 20px;
                }
                h1 {
                    color: #f56565;
                    margin-bottom: 15px;
                }
                p {
                    color: #718096;
                    margin-bottom: 30px;
                    line-height: 1.6;
                }
                .btn {
                    display: inline-block;
                    padding: 12px 30px;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    text-decoration: none;
                    border-radius: 25px;
                    font-weight: 600;
                    transition: all 0.3s ease;
                }
                .btn:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
                }
            </style>
        </head>
        <body>
            <div class='error-container'>
                <div class='error-icon'>⚠️</div>
                <h1>Download Gagal</h1>
                <p><strong>Semua node tidak tersedia!</strong><br>
                File tidak dapat diunduh karena semua node cluster sedang offline atau file hilang dari storage.</p>
                <p style='font-size: 0.9em; color: #667eea;'>Ini mensimulasikan kondisi ketika semua replica node mengalami kegagalan (fault tolerance limit).</p>
                <a href='files.php' class='btn'>Kembali ke List File</a>
            </div>
        </body>
        </html>
        ");
    }
    
    exit;
    
} catch(Exception $e) {
    // Log error
    $stmt = $pdo->prepare("
        INSERT INTO access_logs (file_id, access_type, user_ip, access_status, error_message) 
        VALUES (?, 'download', ?, 'failed', ?)
    ");
    $stmt->execute([$file_id, $_SERVER['REMOTE_ADDR'], $e->getMessage()]);
    
    die("Error: " . $e->getMessage());
}
?>