<!-- ========================================
     FILE: index.php (Dashboard)
     ======================================== -->
<?php
require_once 'Config.php';
$conn = getDBConnection();

// Get dashboard data
$dashboard = $conn->query("SELECT * FROM v_dashboard_summary")->fetch_assoc();
$nodes = $conn->query("SELECT * FROM v_file_distribution");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DataCluster - Dashboard</title>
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
            max-width: 1200px;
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
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }

        .subtitle {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.1em;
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
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        .nav a:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
            background: #f8f9fa;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            transition: all 0.3s ease;
            animation: fadeInUp 0.6s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 35px rgba(0,0,0,0.25);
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

        .stat-card:nth-child(2) { animation-delay: 0.1s; }
        .stat-card:nth-child(3) { animation-delay: 0.2s; }
        .stat-card:nth-child(4) { animation-delay: 0.3s; }

        .stat-icon {
            font-size: 2.5em;
            margin-bottom: 15px;
            display: block;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9em;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-value {
            color: #667eea;
            font-size: 2em;
            font-weight: bold;
        }

        .nodes-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            animation: fadeInUp 0.6s ease 0.4s both;
        }

        .section-title {
            font-size: 1.5em;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #667eea;
        }

        .node-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            color: white;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .node-card:hover {
            transform: scale(1.02);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }

        .node-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .node-name {
            font-size: 1.3em;
            font-weight: bold;
        }

        .node-status {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .status-active {
            background: #28a745;
        }

        .status-inactive {
            background: #dc3545;
        }

        .node-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }

        .node-info-item {
            background: rgba(255, 255, 255, 0.1);
            padding: 10px;
            border-radius: 8px;
        }

        .node-info-label {
            font-size: 0.85em;
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .node-info-value {
            font-size: 1.1em;
            font-weight: 600;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            margin-top: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: #28a745;
            border-radius: 10px;
            transition: width 1s ease;
            animation: progressAnimation 1.5s ease;
        }

        @keyframes progressAnimation {
            from { width: 0; }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🗄️ DataCluster System</h1>
            <p class="subtitle">Distributed Storage Management Dashboard</p>
            <div class="nav">
                <a href="index.php">📊 Dashboard</a>
                <a href="upload.php">⬆️ Upload File</a>
                <a href="files.php">📁 List Files</a>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-icon">🖥️</span>
                <div class="stat-label">Active Nodes</div>
                <div class="stat-value"><?php echo $dashboard['active_nodes']; ?>/<?php echo $dashboard['total_nodes']; ?></div>
            </div>

            <div class="stat-card">
                <span class="stat-icon">📄</span>
                <div class="stat-label">Total Files</div>
                <div class="stat-value"><?php echo $dashboard['total_files']; ?></div>
            </div>

            <div class="stat-card">
                <span class="stat-icon">💾</span>
                <div class="stat-label">Storage Used</div>
                <div class="stat-value"><?php echo number_format($dashboard['total_size_mb'], 2); ?> MB</div>
            </div>

            <div class="stat-card">
                <span class="stat-icon">🔄</span>
                <div class="stat-label">Replication Factor</div>
                <div class="stat-value"><?php echo number_format($dashboard['avg_replication_factor'], 1); ?>x</div>
            </div>
        </div>

        <div class="nodes-section">
            <h2 class="section-title">⚡ Cluster Nodes Status</h2>
            <?php while ($node = $nodes->fetch_assoc()): ?>
                <div class="node-card">
                    <div class="node-header">
                        <div class="node-name"><?php echo strtoupper($node['node_name']); ?></div>
                        <div class="node-status status-<?php echo $node['status']; ?> <?php echo $node['status'] == 'active' ? 'pulse' : ''; ?>">
                            <?php echo $node['status'] == 'active' ? '● ONLINE' : '● OFFLINE'; ?>
                        </div>
                    </div>
                    <div class="node-info">
                        <div class="node-info-item">
                            <div class="node-info-label">Files Stored</div>
                            <div class="node-info-value"><?php echo $node['file_count']; ?> files</div>
                        </div>
                        <div class="node-info-item">
                            <div class="node-info-label">Used Space</div>
                            <div class="node-info-value"><?php echo number_format($node['used_space_mb'], 2); ?> MB</div>
                        </div>
                        <div class="node-info-item">
                            <div class="node-info-label">Capacity</div>
                            <div class="node-info-value"><?php echo number_format($node['total_capacity_mb']); ?> MB</div>
                        </div>
                        <div class="node-info-item">
                            <div class="node-info-label">Usage</div>
                            <div class="node-info-value"><?php echo number_format($node['usage_percentage'], 2); ?>%</div>
                        </div>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $node['usage_percentage']; ?>%"></div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <script>
        // Auto refresh every 30 seconds
        setTimeout(() => location.reload(), 30000);
    </script>
</body>
</html>
<?php $conn->close(); ?>