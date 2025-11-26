-- ========================================
-- DATABASE DATACLUSTER SYSTEM
-- Simulasi Google File System (GFS) + Google Spanner
-- ========================================

-- Buat Database
CREATE DATABASE IF NOT EXISTS datacluster_system 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE datacluster_system;

-- ========================================
-- TABEL 1: cluster_nodes
-- Menyimpan informasi node storage (simulasi GFS Chunk Server)
-- ========================================
CREATE TABLE cluster_nodes (
    node_id INT PRIMARY KEY AUTO_INCREMENT,
    node_name VARCHAR(50) NOT NULL UNIQUE,
    node_path VARCHAR(255) NOT NULL,
    status ENUM('active', 'inactive', 'maintenance') DEFAULT 'active',
    ip_address VARCHAR(45),
    port INT DEFAULT 8080,
    total_capacity_mb BIGINT DEFAULT 10240,
    used_capacity_mb BIGINT DEFAULT 0,
    last_heartbeat TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_last_heartbeat (last_heartbeat)
) ENGINE=InnoDB COMMENT='Storage Nodes - Simulasi GFS Chunk Servers';

-- ========================================
-- TABEL 2: file_metadata
-- Menyimpan metadata file (simulasi Google Spanner)
-- Fokus: konsistensi global, versioning, timestamp
-- ========================================
CREATE TABLE file_metadata (
    file_id INT PRIMARY KEY AUTO_INCREMENT,
    file_name VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_extension VARCHAR(10),
    file_size_bytes BIGINT NOT NULL,
    file_hash VARCHAR(64) COMMENT 'SHA-256 hash untuk integritas',
    mime_type VARCHAR(100),
    
    -- Simulasi TrueTime & Versioning (konsep Spanner)
    version INT DEFAULT 1,
    upload_timestamp TIMESTAMP(6) DEFAULT CURRENT_TIMESTAMP(6),
    last_access_timestamp TIMESTAMP(6) NULL,
    
    -- Metadata tambahan
    replication_factor INT DEFAULT 3,
    upload_by VARCHAR(100) DEFAULT 'system',
    description TEXT,
    is_deleted BOOLEAN DEFAULT FALSE,
    deleted_at TIMESTAMP NULL,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_file_name (file_name),
    INDEX idx_upload_timestamp (upload_timestamp),
    INDEX idx_is_deleted (is_deleted),
    INDEX idx_file_hash (file_hash)
) ENGINE=InnoDB COMMENT='File Metadata - Simulasi Google Spanner Metadata Store';

-- ========================================
-- TABEL 3: file_chunks
-- Menyimpan informasi chunk file di setiap node
-- (Konsep GFS: file dipecah dan direplikasi)
-- ========================================
CREATE TABLE file_chunks (
    chunk_id INT PRIMARY KEY AUTO_INCREMENT,
    file_id INT NOT NULL,
    node_id INT NOT NULL,
    chunk_order INT DEFAULT 1 COMMENT 'Urutan chunk jika file besar',
    chunk_path VARCHAR(500) NOT NULL,
    chunk_size_bytes BIGINT,
    is_primary BOOLEAN DEFAULT FALSE COMMENT 'Primary replica atau backup',
    chunk_status ENUM('available', 'corrupted', 'missing') DEFAULT 'available',
    checksum VARCHAR(64) COMMENT 'Checksum untuk validasi',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (file_id) REFERENCES file_metadata(file_id) ON DELETE CASCADE,
    FOREIGN KEY (node_id) REFERENCES cluster_nodes(node_id) ON DELETE CASCADE,
    
    INDEX idx_file_node (file_id, node_id),
    INDEX idx_chunk_status (chunk_status),
    UNIQUE KEY unique_file_node_chunk (file_id, node_id, chunk_order)
) ENGINE=InnoDB COMMENT='File Chunks Distribution - Simulasi GFS Replication';

-- ========================================
-- TABEL 4: replication_logs
-- Log replikasi untuk monitoring dan recovery
-- ========================================
CREATE TABLE replication_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    file_id INT NOT NULL,
    source_node_id INT,
    target_node_id INT,
    replication_status ENUM('pending', 'in_progress', 'completed', 'failed') DEFAULT 'pending',
    replication_type ENUM('initial', 'recovery', 're-replication') DEFAULT 'initial',
    error_message TEXT,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    
    FOREIGN KEY (file_id) REFERENCES file_metadata(file_id) ON DELETE CASCADE,
    FOREIGN KEY (source_node_id) REFERENCES cluster_nodes(node_id) ON DELETE SET NULL,
    FOREIGN KEY (target_node_id) REFERENCES cluster_nodes(node_id) ON DELETE SET NULL,
    
    INDEX idx_replication_status (replication_status),
    INDEX idx_file_id (file_id)
) ENGINE=InnoDB COMMENT='Replication Activity Logs';

-- ========================================
-- TABEL 5: access_logs
-- Log akses file untuk monitoring dan audit
-- ========================================
CREATE TABLE access_logs (
    access_id INT PRIMARY KEY AUTO_INCREMENT,
    file_id INT NOT NULL,
    node_id INT,
    access_type ENUM('upload', 'download', 'delete', 'view') NOT NULL,
    user_ip VARCHAR(45),
    user_agent VARCHAR(255),
    access_timestamp TIMESTAMP(6) DEFAULT CURRENT_TIMESTAMP(6),
    access_status ENUM('success', 'failed') DEFAULT 'success',
    error_message TEXT,
    
    FOREIGN KEY (file_id) REFERENCES file_metadata(file_id) ON DELETE CASCADE,
    FOREIGN KEY (node_id) REFERENCES cluster_nodes(node_id) ON DELETE SET NULL,
    
    INDEX idx_access_timestamp (access_timestamp),
    INDEX idx_access_type (access_type),
    INDEX idx_file_id (file_id)
) ENGINE=InnoDB COMMENT='File Access Audit Logs';

-- ========================================
-- TABEL 6: system_config
-- Konfigurasi sistem cluster
-- ========================================
CREATE TABLE system_config (
    config_id INT PRIMARY KEY AUTO_INCREMENT,
    config_key VARCHAR(100) NOT NULL UNIQUE,
    config_value TEXT,
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_config_key (config_key)
) ENGINE=InnoDB COMMENT='System Configuration Settings';

-- ========================================
-- TABEL 7: users (Opsional untuk autentikasi)
-- ========================================
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    role ENUM('admin', 'researcher', 'student') DEFAULT 'student',
    department VARCHAR(100),
    quota_mb BIGINT DEFAULT 1024 COMMENT 'Quota storage per user',
    used_quota_mb BIGINT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB COMMENT='User Management for Academic Environment';

-- ========================================
-- INSERT DATA AWAL
-- ========================================

-- Insert cluster nodes
INSERT INTO cluster_nodes (node_name, node_path, status, ip_address, port) VALUES
('node1', '/node1/storage', 'active', '192.168.1.101', 8081),
('node2', '/node2/storage', 'active', '192.168.1.102', 8082),
('node3', '/node3/storage', 'active', '192.168.1.103', 8083);

-- Insert system config
INSERT INTO system_config (config_key, config_value, description) VALUES
('default_replication_factor', '3', 'Default number of replicas for each file'),
('max_file_size_mb', '500', 'Maximum file size allowed in MB'),
('heartbeat_interval_sec', '30', 'Node heartbeat interval in seconds'),
('chunk_size_mb', '64', 'Default chunk size for large files in MB'),
('auto_recovery_enabled', 'true', 'Enable automatic file recovery on node failure');

-- Insert sample user (password: admin123 - hashed dengan MD5 untuk contoh)
INSERT INTO users (username, email, password_hash, full_name, role, department, quota_mb) VALUES
('admin', 'admin@university.edu', MD5('admin123'), 'System Administrator', 'admin', 'IT Department', 102400),
('researcher1', 'researcher@university.edu', MD5('research123'), 'Dr. Budi Santoso', 'researcher', 'Computer Science', 51200),
('student1', 'student@university.edu', MD5('student123'), 'Ahmad Wijaya', 'student', 'Computer Science', 10240);

-- ========================================
-- VIEW: Dashboard Summary
-- ========================================
CREATE VIEW v_dashboard_summary AS
SELECT 
    (SELECT COUNT(*) FROM cluster_nodes WHERE status = 'active') as active_nodes,
    (SELECT COUNT(*) FROM cluster_nodes) as total_nodes,
    (SELECT COUNT(*) FROM file_metadata WHERE is_deleted = FALSE) as total_files,
    (SELECT COALESCE(SUM(file_size_bytes), 0) / (1024*1024) FROM file_metadata WHERE is_deleted = FALSE) as total_size_mb,
    (SELECT AVG(replication_factor) FROM file_metadata WHERE is_deleted = FALSE) as avg_replication_factor,
    (SELECT COUNT(*) FROM access_logs WHERE access_timestamp > DATE_SUB(NOW(), INTERVAL 24 HOUR)) as access_24h;

-- ========================================
-- VIEW: File Distribution per Node
-- ========================================
CREATE VIEW v_file_distribution AS
SELECT 
    cn.node_name,
    cn.status,
    COUNT(DISTINCT fc.file_id) as file_count,
    COALESCE(SUM(fc.chunk_size_bytes) / (1024*1024), 0) as used_space_mb,
    cn.total_capacity_mb,
    ROUND((COALESCE(SUM(fc.chunk_size_bytes), 0) / (1024*1024)) / cn.total_capacity_mb * 100, 2) as usage_percentage
FROM cluster_nodes cn
LEFT JOIN file_chunks fc ON cn.node_id = fc.node_id
WHERE fc.chunk_status = 'available' OR fc.chunk_status IS NULL
GROUP BY cn.node_id, cn.node_name, cn.status, cn.total_capacity_mb;

-- ========================================
-- STORED PROCEDURE: Check File Availability
-- ========================================
DELIMITER //

CREATE PROCEDURE sp_check_file_availability(IN p_file_id INT)
BEGIN
    SELECT 
        fm.file_id,
        fm.file_name,
        fm.replication_factor,
        COUNT(fc.chunk_id) as available_replicas,
        GROUP_CONCAT(cn.node_name ORDER BY fc.is_primary DESC) as available_nodes
    FROM file_metadata fm
    LEFT JOIN file_chunks fc ON fm.file_id = fc.file_id
    LEFT JOIN cluster_nodes cn ON fc.node_id = cn.node_id
    WHERE fm.file_id = p_file_id 
        AND cn.status = 'active' 
        AND fc.chunk_status = 'available'
    GROUP BY fm.file_id, fm.file_name, fm.replication_factor;
END //

DELIMITER ;

-- ========================================
-- STORED PROCEDURE: Auto Failover Node
-- ========================================
DELIMITER //

CREATE PROCEDURE sp_auto_failover(IN p_file_id INT)
BEGIN
    -- Cari node aktif yang memiliki file
    SELECT 
        cn.node_id,
        cn.node_name,
        fc.chunk_path
    FROM file_chunks fc
    INNER JOIN cluster_nodes cn ON fc.node_id = cn.node_id
    WHERE fc.file_id = p_file_id
        AND cn.status = 'active'
        AND fc.chunk_status = 'available'
    ORDER BY fc.is_primary DESC
    LIMIT 1;
END //

DELIMITER ;

-- ========================================
-- TRIGGER: Update Node Capacity
-- ========================================
DELIMITER //

CREATE TRIGGER tr_update_node_capacity_insert
AFTER INSERT ON file_chunks
FOR EACH ROW
BEGIN
    UPDATE cluster_nodes
    SET used_capacity_mb = used_capacity_mb + (NEW.chunk_size_bytes / (1024*1024))
    WHERE node_id = NEW.node_id;
END //

CREATE TRIGGER tr_update_node_capacity_delete
AFTER DELETE ON file_chunks
FOR EACH ROW
BEGIN
    UPDATE cluster_nodes
    SET used_capacity_mb = used_capacity_mb - (OLD.chunk_size_bytes / (1024*1024))
    WHERE node_id = OLD.node_id;
END //

DELIMITER ;

-- ========================================
-- QUERY TESTING (Uncomment untuk testing)
-- ========================================

-- Test dashboard view
-- SELECT * FROM v_dashboard_summary;

-- Test file distribution view
-- SELECT * FROM v_file_distribution;

-- Test stored procedure
-- CALL sp_check_file_availability(1);

-- ========================================
-- DOKUMENTASI PENGGUNAAN
-- ========================================
/*
CARA PENGGUNAAN DATABASE:

1. UPLOAD FILE:
   - INSERT ke file_metadata (simpan metadata)
   - INSERT ke file_chunks (simpan lokasi di setiap node)
   - INSERT ke replication_logs (log proses replikasi)
   - INSERT ke access_logs (log aktivitas upload)

2. DOWNLOAD FILE:
   - SELECT dari file_metadata (ambil info file)
   - CALL sp_auto_failover(file_id) (cari node aktif)
   - INSERT ke access_logs (log download)

3. DELETE FILE:
   - UPDATE file_metadata SET is_deleted = TRUE
   - DELETE file_chunks (hapus semua replica)
   - INSERT ke access_logs (log delete)

4. MONITORING:
   - SELECT * FROM v_dashboard_summary (ringkasan sistem)
   - SELECT * FROM v_file_distribution (distribusi per node)
   - SELECT * FROM replication_logs WHERE replication_status='failed'

5. RECOVERY:
   - Deteksi node mati dari last_heartbeat
   - Cari file yang kehilangan replica
   - Re-replikasi ke node aktif lainnya
*/