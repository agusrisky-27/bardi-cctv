-- RCIS: database dashboard CCTV restoran (Laravel + data analitik dari mesin Python).
-- Import lewat phpMyAdmin: tab Import, pilih file ini, klik Go. Membuat database `rcis` beserta semua tabel.
-- Dibuat dari migration Laravel (dashboard/database/migrations) di MariaDB 10.4. Akun admin dibuat dengan: php artisan db:seed
-- Database lama (versi kantor) cukup diperbarui dengan: php artisan migrate

CREATE DATABASE IF NOT EXISTS `rcis` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `rcis`;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `alerts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `camera_id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `type` varchar(50) NOT NULL,
  `zone_name` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `snapshot_path_blurred` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `alerts_created_at_index` (`created_at`),
  KEY `alerts_camera_id_index` (`camera_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `cameras` (
  `id` tinyint(3) unsigned NOT NULL,
  `location` varchar(20) NOT NULL,
  `features` text NOT NULL,
  `updated_at` datetime NOT NULL,
  `name` varchar(60) DEFAULT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `cleaning` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`cleaning`)),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `cleaning_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `camera_id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `schedule` varchar(60) NOT NULL,
  `table_zone` varchar(64) NOT NULL,
  `started_at` datetime NOT NULL,
  `ended_at` datetime NOT NULL,
  `snapshot_path` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cleaning_events_started_at_index` (`started_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `kitchen_staff` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `camera_id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `minute_at` datetime NOT NULL,
  `people_avg` double NOT NULL,
  `people_max` smallint(5) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `kitchen_staff_camera_id_index` (`camera_id`),
  KEY `kitchen_staff_minute_at_index` (`minute_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `line_crossings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `camera_id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `track_id` int(11) NOT NULL,
  `direction` varchar(5) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'customer',
  `entry_side` varchar(20) DEFAULT NULL,
  `crossed_at` datetime NOT NULL,
  `door` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `line_crossings_crossed_at_index` (`crossed_at`),
  KEY `line_crossings_camera_id_index` (`camera_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `live_status` (
  `id` tinyint(3) unsigned NOT NULL,
  `people_now` int(11) NOT NULL DEFAULT 0,
  `count_in` int(11) NOT NULL DEFAULT 0,
  `count_out` int(11) NOT NULL DEFAULT 0,
  `fps` double DEFAULT NULL,
  `updated_at` datetime NOT NULL,
  `tables_occupied` int(11) NOT NULL DEFAULT 0,
  `tables_waiting_food` int(11) NOT NULL DEFAULT 0,
  `tables_json` text DEFAULT NULL,
  `counts_json` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `table_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `camera_id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `table_zone` varchar(100) NOT NULL,
  `seated_at` datetime NOT NULL,
  `food_arrived_at` datetime DEFAULT NULL,
  `wait_seconds` double DEFAULT NULL,
  `left_at` datetime DEFAULT NULL,
  `area` varchar(50) DEFAULT NULL,
  `party_size` int(11) DEFAULT NULL,
  `cleaned_at` datetime DEFAULT NULL,
  `clean_seconds` double DEFAULT NULL,
  `composition` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `table_sessions_seated_at_index` (`seated_at`),
  KEY `table_sessions_camera_id_index` (`camera_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'petugas',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `passersby` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `camera_id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `kind` varchar(16) NOT NULL,
  `passed_at` datetime NOT NULL,
  `glanced` tinyint(1) NOT NULL DEFAULT 0,
  `slowed` tinyint(1) NOT NULL DEFAULT 0,
  `glance_known` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `passersby_camera_id_index` (`camera_id`),
  KEY `passersby_passed_at_index` (`passed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `vehicle_crossings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `camera_id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `vehicle` varchar(16) NOT NULL,
  `direction` varchar(8) NOT NULL,
  `gate` varchar(64) DEFAULT NULL,
  `crossed_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `vehicle_crossings_crossed_at_index` (`crossed_at`),
  KEY `vehicle_crossings_camera_id_index` (`camera_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `visits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `camera_id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `track_id` int(11) NOT NULL,
  `entered_at` datetime NOT NULL,
  `exited_at` datetime DEFAULT NULL,
  `entry_side` varchar(20) DEFAULT NULL,
  `gender_est` varchar(10) DEFAULT NULL,
  `gender_conf` double DEFAULT NULL,
  `total_seconds` double DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'customer',
  `age_est` varchar(16) DEFAULT NULL,
  `age_conf` double DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `visits_entered_at_index` (`entered_at`),
  KEY `visits_camera_id_index` (`camera_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `zone_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `camera_id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `track_id` int(11) NOT NULL,
  `zone_name` varchar(100) NOT NULL,
  `enter_at` datetime NOT NULL,
  `exit_at` datetime DEFAULT NULL,
  `seconds` double DEFAULT NULL,
  `is_sitting` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `zone_events_zone_name_index` (`zone_name`),
  KEY `zone_events_enter_at_index` (`enter_at`),
  KEY `zone_events_camera_id_index` (`camera_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


-- Tandai migration sudah jalan, supaya `php artisan migrate` tidak membuat ulang tabel.
INSERT  IGNORE INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_09_000000_create_rcis_tables',1),(5,'2026_11_16_000000_restaurant_columns',1),(6,'2026_11_17_000000_live_tables',1),(7,'2026_11_20_000000_cameras_table',1),(8,'2026_11_20_000001_live_vehicle_counts',1),(9,'2026_11_21_000000_kitchen_parking_age',1),(10,'2026_11_23_000000_camera_id_and_cleaning',1),(11,'2026_11_23_000001_line_crossing_role',1),(12,'2026_11_25_000000_table_greeted_at',1),(13,'2026_12_03_000000_kitchen_staff',1),(14,'2026_12_06_000000_table_session_composition',1),(15,'2026_12_06_000001_drop_removed_features',1),(16,'2026_12_12_000000_passersby',1);
