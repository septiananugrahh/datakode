-- Video Library schema for Datakode
-- Run via: mysql -u datakode -p datakode < video_library_schema.sql

USE datakode;

CREATE TABLE IF NOT EXISTS disks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  disk_key VARCHAR(255) NOT NULL COMMENT 'Unique identifier based on UUID',
  disk_id VARCHAR(255) NOT NULL,
  disk_uuid VARCHAR(255) NOT NULL,
  disk_name VARCHAR(255) NOT NULL,
  source_directory VARCHAR(500),
  first_seen_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_disks_key (disk_key),
  KEY idx_disks_name (disk_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS video_scans (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  disk_id BIGINT UNSIGNED NOT NULL,
  scan_date DATETIME NOT NULL,
  total_files INT UNSIGNED NOT NULL DEFAULT 0,
  errors TEXT COMMENT 'JSON array of errors',
  source_directory VARCHAR(500),
  imported_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_scans_disk (disk_id),
  KEY idx_scans_date (scan_date),
  CONSTRAINT fk_scans_disk FOREIGN KEY (disk_id) REFERENCES disks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS videos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  fingerprint CHAR(64) NOT NULL COMMENT 'SHA256 hash of normalized metadata',
  name VARCHAR(500) NOT NULL,
  normalized_name VARCHAR(500) NOT NULL,
  extension VARCHAR(20) NOT NULL,
  size BIGINT UNSIGNED NOT NULL,
  duration DECIMAL(12,3) NOT NULL COMMENT 'Duration in seconds',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_videos_fingerprint (fingerprint),
  KEY idx_videos_name (name(255)),
  KEY idx_videos_ext (extension),
  KEY idx_videos_size (size),
  KEY idx_videos_duration (duration)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS video_locations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  video_id BIGINT UNSIGNED NOT NULL,
  disk_id BIGINT UNSIGNED NOT NULL,
  path VARCHAR(1000) NOT NULL COMMENT 'Relative folder path',
  path_hash CHAR(64) NOT NULL COMMENT 'SHA256 of disk_id+path+name for dedup',
  modified DATETIME NOT NULL,
  source_directory VARCHAR(500),
  first_seen_scan_id BIGINT UNSIGNED NOT NULL,
  last_seen_scan_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_locations_path (video_id, disk_id, path_hash),
  KEY idx_locations_video (video_id),
  KEY idx_locations_disk (disk_id),
  KEY idx_locations_scan (last_seen_scan_id),
  KEY idx_locations_hash (path_hash),
  CONSTRAINT fk_locations_video FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
  CONSTRAINT fk_locations_disk FOREIGN KEY (disk_id) REFERENCES disks(id) ON DELETE CASCADE,
  CONSTRAINT fk_locations_first_scan FOREIGN KEY (first_seen_scan_id) REFERENCES video_scans(id) ON DELETE CASCADE,
  CONSTRAINT fk_locations_last_scan FOREIGN KEY (last_seen_scan_id) REFERENCES video_scans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
