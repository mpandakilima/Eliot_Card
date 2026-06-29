-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.4.3 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Dumping data for table harusi.admins: ~4 rows (approximately)
INSERT INTO `admins` (`id`, `username`, `password`, `email`, `created_at`) VALUES
	(1, 'chrispinusl', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@kadiyetu.com', '2026-05-23 08:35:24'),
	(2, 'chrispinusl', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@kadiyetu.com', '2026-05-23 08:35:29'),
	(3, 'chrispinusl', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@kadiyetu.com', '2026-05-23 08:35:31'),
	(4, 'chrispinusl', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@kadiyetu.com', '2026-05-23 08:35:31');

-- Dumping data for table harusi.cards: ~0 rows (approximately)

-- Dumping data for table harusi.events: ~2 rows (approximately)
INSERT INTO `events` (`id`, `user_id`, `event_name`, `sender_id`, `event_date`, `event_location`, `event_category`, `card_template`, `event_time`, `time_period`, `religious_site`, `service_time`, `venue`, `coordinates`, `host_name`, `dress_code`, `rsvp_1`, `rsvp_2`, `rsvp_3`, `created_at`) VALUES
	(6, 1, 'SAMWEL', 'Eliotcard', '2026-08-29', 'Mlimani City', 'KUZALIWA (BIRTHDAY)', 'card_6_1779529081.png', '18:30:00', 'JIONI', 'ANGLIKANA-LUDEWA MJINI', '7:00 MCHANA', 'HALMASHAURI-LUDEWA MJINI', '', 'FAMILIA YA HAULE', 'PINK, BLUE AND MAGENDA', '0744346653', '0617465009', '', '2026-05-23 09:32:02');

-- Dumping data for table harusi.guests: ~1 rows (approximately)
INSERT INTO `guests` (`id`, `event_id`, `guest_name`, `guest_type`, `phone_number`, `email`, `table_number`, `created_at`, `is_sent`, `rsvp_status`, `has_attended`, `attendance_time`) VALUES
	(1, 6, 'wilson', 'SINGLE', '0620363748', NULL, NULL, '2026-06-29 13:18:41', 0, 'PENDING', 0, NULL);

-- Dumping data for table harusi.invitations: ~0 rows (approximately)

-- Dumping data for table harusi.users: ~0 rows (approximately)

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
