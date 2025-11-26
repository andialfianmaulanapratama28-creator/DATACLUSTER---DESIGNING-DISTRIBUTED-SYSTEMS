<!-- ========================================
     FILE: upload.php
     ======================================== -->
<?php
require_once 'Config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file'])) {
    $conn = getDBConnection();
    
    $file = $_FILES['file'];
    $replication = isset($_POST['replication']) ? (int)$_POST['replication'] : 3;
    
    // Get active nodes
    $nodes_result = $conn->query("SELECT * FROM cluster_nodes WHERE status = 'active' ORDER BY used_capacity_mb ASC");
    $active_nodes = [];
    while ($node = $nodes_result->fetch_assoc()) {
        $active_nodes[] = $node;
    }
    
    if (count($active_nodes) == 0) {
        $error = "No active nodes available!";
    } else {
        // Generate unique filename
        $original_name = $file['name'];
        $extension = pathinfo($original_name, PATHINFO_EXTENSION);
        $unique_name = uniqid() . '_' . time() . '.' . $extension;
        $file_hash = hash_file('sha256', $file['tmp_name']);
        
        // Insert metadata
        $stmt = $conn->prepare("INSERT INTO file_metadata (file_name, original_name, file_extension, file_size_bytes, file_hash, mime_type, replication_factor, upload_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssissis", $unique_name, $original_name, $extension, $file['size'], $file_hash, $file['type'], $replication, $_SERVER['REMOTE_ADDR']);
        $stmt->execute();
        $file_id = $conn->insert_id;
        
        // Replicate to nodes
        $replication = min($replication, count($active_nodes));
        for ($i = 0; $i < $replication; $i++) {
            $node = $active_nodes[$i];
            $node_path = '';
            
            switch ($node['node_name']) {
                case 'node1': $node_path = NODE1_PATH; break;
                case 'node2': $node_path = NODE2_PATH; break;
                case 'node3': $node_path = NODE3_PATH; break;
            }
            
            $full_path = $node_path . $unique_name;
            
            if (copy($file['tmp_name'], $full_path)) {
                // Insert chunk info
                $stmt = $conn->prepare("INSERT INTO file_chunks (file_id, node_id, chunk_order, chunk_path, chunk_size_bytes, is_primary, checksum) VALUES (?, ?, 1, ?, ?, ?, ?)");
                $is_primary = ($i == 0) ? 1 : 0;
                $stmt->bind_param("iisiss", $file_id, $node['node_id'], $full_path, $file['size'], $is_primary, $file_hash);
                $stmt->execute();
                
                // Log replication
                $stmt = $conn->prepare("INSERT INTO replication_logs (file_id, target_node_id, replication_status, replication_type, completed_at) VALUES (?, ?, 'completed', 'initial', NOW())");
                $stmt->bind_param("ii", $file_id, $node['node_id']);
                $stmt->execute();
            }
        }
        
        // Log access
        $stmt = $conn->prepare("INSERT INTO access_logs (file_id, access_type, user_ip, access_status) VALUES (?, 'upload', ?, 'success')");
        $stmt->bind_param("is", $file_id, $_SERVER['REMOTE_ADDR']);
        $stmt->execute();
        
        $success = "File uploaded successfully to $replication nodes!";
    }
    
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DataCluster - Upload File</title>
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
            max-width: 800px;
            margin: 0 auto;
        }

        .header {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideDown 0.5s ease;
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

        h1 {
            color: white;
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .nav {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .nav a {
            background: white;
            color: #667eea;
            padding: 12px 25px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .nav a:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
        }

        .upload-section {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            animation: fadeInUp 0.6s ease;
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

        .upload-area {
            border: 3px dashed #667eea;
            border-radius: 15px;
            padding: 60px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
        }

        .upload-area:hover {
            border-color: #764ba2;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            transform: scale(1.02);
        }

        .upload-icon {
            font-size: 4em;
            margin-bottom: 20px;
            display: block;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .upload-text {
            font-size: 1.2em;
            color: #667eea;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .upload-hint {
            color: #6c757d;
            font-size: 0.9em;
        }

        input[type="file"] {
            display: none;
        }

        .form-group {
            margin: 30px 0;
        }

        label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 10px;
            font-size: 1.1em;
        }

        select, input[type="number"] {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1em;
            transition: all 0.3s ease;
        }

        select:focus, input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 10px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 20px;
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            animation: slideDown 0.5s ease;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .file-selected {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 10px;
            margin-top: 20px;
            display: none;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .file-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .file-icon {
            font-size: 2em;
        }

        .file-details {
            flex: 1;
        }

        .file-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }

        .file-size {
            color: #6c757d;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>⬆️ Upload File</h1>
            <div class="nav">
                <a href="index.php">📊 Dashboard</a>
                <a href="upload.php">⬆️ Upload File</a>
                <a href="files.php">📁 List Files</a>
            </div>
        </div>

        <div class="upload-section">
            <?php if (isset($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error">❌ <?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                <div class="upload-area" onclick="document.getElementById('fileInput').click()">
                    <span class="upload-icon">📤</span>
                    <div class="upload-text">Click to select file or drag & drop</div>
                    <div class="upload-hint">Maximum file size: 500 MB</div>
                </div>
                
                <input type="file" id="fileInput" name="file" required>
                
                <div class="file-selected" id="fileSelected">
                    <div class="file-info">
                        <span class="file-icon">📄</span>
                        <div class="file-details">
                            <div class="file-name" id="fileName"></div>
                            <div class="file-size" id="fileSize"></div>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>🔄 Replication Factor</label>
                    <select name="replication" required>
                        <option value="3" selected>3 Nodes (Recommended)</option>
                        <option value="2">2 Nodes</option>
                        <option value="1">1 Node</option>
                    </select>
                </div>

                <button type="submit" class="btn">🚀 Upload File</button>
            </form>
        </div>
    </div>

    <script>
        const fileInput = document.getElementById('fileInput');
        const fileSelected = document.getElementById('fileSelected');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');

        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                fileName.textContent = file.name;
                fileSize.textContent = formatFileSize(file.size);
                fileSelected.style.display = 'block';
            }
        });

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }

        // Drag & Drop
        const uploadArea = document.querySelector('.upload-area');
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#764ba2';
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.style.borderColor = '#667eea';
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#667eea';
            
            const file = e.dataTransfer.files[0];
            fileInput.files = e.dataTransfer.files;
            
            fileName.textContent = file.name;
            fileSize.textContent = formatFileSize(file.size);
            fileSelected.style.display = 'block';
        });
    </script>
</body>
</html>
