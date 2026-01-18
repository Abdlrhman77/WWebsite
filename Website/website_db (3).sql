-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 17 يناير 2026 الساعة 16:39
-- إصدار الخادم: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `website_db`
--

-- --------------------------------------------------------

--
-- بنية الجدول `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read','replied') DEFAULT 'unread',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `messages`
--

INSERT INTO `messages` (`id`, `name`, `email`, `subject`, `message`, `status`, `created_at`, `ip_address`, `user_agent`) VALUES
(2, 'abdlrhman alshmere', 'abdlrhmanfuad996@gmail.com', 'مسح جميع الاستضافات', 'اتتتتتتتتتتت', 'unread', '2026-01-10 01:13:54', NULL, NULL),
(3, 'عبدالرحمن فؤاد محمد حسن الشميري', 'abdlrhmanfuad996@gmail.com', 'مسح جميع الاستضافات', 'hjjjjjjjjjjjjjjjjjjjjjjjj', 'unread', '2026-01-12 00:31:16', NULL, NULL),
(4, 'ali  alshmere', 'alshmereabdlrhman@gmail.com', 'مسح جميع الاستضافات', 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa', 'unread', '2026-01-15 23:42:46', NULL, NULL),
(5, 'داود الدبعي', 'abdlrhmanfuad996@gmail.com', 'hggggggggggggggh', 'ddddddddddddddddddddddddddddddddddddddddddddddddd', 'unread', '2026-01-15 23:45:33', NULL, NULL),
(6, '22', 'alshmereabdlrhman@gmail.com', 'مسح جميع الاستضافات', '88888888888888888888888888', 'unread', '2026-01-16 00:01:04', NULL, NULL),
(7, 'abdlrhman gggggggalshmere', 'abdlrhmanfuad996@gmail.com', 'مسح جميع الاستضافات', 'fddddddddddddddddddddddd', 'unread', '2026-01-16 00:43:08', NULL, NULL),
(8, 'abdlrhman alshmere', 'alshmereabdlrhman@gmail.com', 'سربوت', 'ممممممممممممممممممممممممممممممممممممممممم', 'unread', '2026-01-16 01:02:18', NULL, NULL),
(9, 'abdlrhman alshmere', 'alshmereabdlrhman@gmail.com', 'سربوت', 'ممممممممممممممممممممممممممممممممممممممممم', 'unread', '2026-01-16 01:03:03', NULL, NULL),
(10, 'داود الدبعي', 'alshmereabdlrhman@gmail.com', 'مسح جميع الاستضافات', '55555555555555', 'unread', '2026-01-16 02:41:58', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Mobile Safari/537.36'),
(11, 'hmere', 'alshmereabdlrhman@gmail.com', 'مسح جميع الاستضافات', 'sassssssssssssssssssssssssss@!@#$%', 'unread', '2026-01-16 03:24:48', 'Localhost - ::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Mobile Safari/537.36'),
(12, 'ali', 'alshmereabdlrhman@gmail.com', 'مسح جميع الاستضافات', 'تنننننننننننننننننننن', 'unread', '2026-01-16 17:43:17', 'Localhost - ::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36');

-- --------------------------------------------------------

--
-- بنية الجدول `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `message` text DEFAULT NULL,
  `status` enum('pending','processing','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `product_id`, `message`, `status`, `created_at`, `ip_address`, `user_agent`) VALUES
(1, 3, 2, 'بكم الموقع', 'cancelled', '2026-01-05 01:09:45', NULL, NULL),
(2, 3, 3, 'بكم', 'pending', '2026-01-09 09:47:51', NULL, NULL),
(3, 3, 6, 'whho', 'cancelled', '2026-01-12 18:47:11', NULL, NULL),
(4, 3, 6, '', 'pending', '2026-01-16 15:04:40', NULL, NULL),
(5, 3, 6, '', 'pending', '2026-01-16 15:07:34', NULL, NULL),
(6, 3, 7, '', 'pending', '2026-01-16 17:00:55', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36'),
(7, 3, 7, '', 'pending', '2026-01-16 17:03:17', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36');

-- --------------------------------------------------------

--
-- بنية الجدول `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `show_in_slider` tinyint(1) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `price`, `image`, `show_in_slider`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'abdlrhman alshmere', 'موقع بجميع التفاصيل', 5000.00, 'uploads/products/product_695af4955e4db5.66591759.jpg', 1, 1, '2026-01-03 01:11:47', '2026-01-04 23:15:33'),
(2, 'موقع بجميع المميزات الحديثة', 'موقع بيع اكترونيات حديث', 5000.00, 'uploads/products/product_695af4849b2094.74309503.jpg', 1, 1, '2026-01-03 18:43:50', '2026-01-04 23:15:16'),
(3, 'داود الدبعي', 'fgggggggggggggggggggggggggg', 5000.00, 'uploads/products/product_6959ca8fbf5197.65204934.jpg', 0, 1, '2026-01-03 21:49:51', '2026-01-04 02:03:59'),
(4, 'abdlrhman alshmere', 'لببببببببببببببب', 4545.00, 'uploads/products/product_6959c90d76d386.81263236.jpg', 0, 1, '2026-01-04 01:57:33', '2026-01-04 01:57:33'),
(5, 'موقع بجميع المواصفات الجديد', 'موقع يظهر جميع المواصفات والحركات المميزه', 50000.00, 'uploads/products/product_696184734dd748.09757725.jpg', 1, 2, '2026-01-09 22:42:59', '2026-01-09 22:42:59'),
(6, 'داود الدبعي', 'HJJHHHHHHHHHHHHHHHHHHHH', 8000.00, 'uploads/products/product_6968604e389557.25005308.jpg', 1, 2, '2026-01-10 01:00:53', '2026-01-15 03:34:38'),
(7, 'abdooo', 'ghhhhhhhhhhhhhhhhhhhhhhhhhh', 5000.00, 'uploads/products/product_6968603ace80e5.08033054.jpg', 1, 2, '2026-01-12 00:29:50', '2026-01-15 03:34:18');

-- --------------------------------------------------------

--
-- بنية الجدول `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('string','number','boolean','json') DEFAULT 'string',
  `category` varchar(50) DEFAULT 'general',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `category`, `description`, `created_at`, `updated_at`) VALUES
(1, 'site_name', 'شمير سوفت', 'string', 'general', 'اسم الموقع', '2026-01-02 22:23:29', '2026-01-16 22:50:07'),
(2, 'site_email', 'info@website.com', 'string', 'general', 'البريد الإلكتروني للموقع', '2026-01-02 22:23:29', '2026-01-16 22:50:07'),
(3, 'primary_color', '#0b81a8', 'string', 'appearance', 'اللون الأساسي', '2026-01-02 22:23:29', '2026-01-16 22:50:07'),
(4, 'theme', 'light', 'string', 'appearance', 'السمة', '2026-01-02 22:23:29', '2026-01-16 22:50:07'),
(5, 'enable_slider', '1', 'boolean', 'features', 'تفعيل السلايدر', '2026-01-02 22:23:29', '2026-01-16 22:50:07'),
(6, 'slider_interval', '5000', 'number', 'features', 'فترة التبديل بالسلايدر', '2026-01-02 22:23:29', '2026-01-16 22:50:07'),
(7, 'allow_registration', '1', 'boolean', 'users', 'السماح بالتسجيل', '2026-01-02 22:23:29', '2026-01-02 22:23:29'),
(8, 'admin_email', 'admin@website.com', 'string', 'admin', 'بريد المدير', '2026-01-02 22:23:29', '2026-01-02 22:23:29'),
(9, 'contact_phone', '779708668', 'string', 'contact', 'رقم الهاتف للتواصل', '2026-01-02 22:23:29', '2026-01-16 22:50:07'),
(10, 'contact_address', 'اليمن صنعاء شارع الستين', 'string', 'contact', 'العنوان', '2026-01-02 22:23:29', '2026-01-16 22:50:07'),
(11, 'working_hours', 'الأحد - الخميس: 9:00 ص - 6:00 م', 'string', 'contact', 'ساعات العمل', '2026-01-02 22:23:29', '2026-01-02 22:23:29');

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','customer') DEFAULT 'customer',
  `phone` varchar(15) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `phone`, `profile_image`, `age`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@website.com', '$2y$10$jKeya1P8QbZWUjfdvJ8/SO008AYQX1.LzF/lgI/UKmw0QcXNQbBaO', 'admin', '779708668', NULL, 24, '2026-01-02 21:48:17', '2026-01-03 21:22:37'),
(2, 'abdlrhman', 'abdlrhmanfuad996@gmail.com', '$2y$10$giu5Qphht6Dj5CjGzG7Fq.qIEtaRD8KpgEhZgLk8kvxTFeaQT7Wpa', 'admin', '779708668', NULL, 20, '2026-01-02 23:22:57', '2026-01-03 20:41:23'),
(3, 'ali', 'alshmereabdlrhman@gmail.com', '$2y$10$lK37lQvMMXOkYJl4DRZLnOImjRIOiFw2LW8I5dGCCXHbPpIL.zQZe', 'customer', '779708668', 'profile_3_1768657924.jpg', 18, '2026-01-03 00:43:41', '2026-01-17 13:52:04'),
(4, 'mohammed', 'mohammed@gmail.com', '$2y$10$/CjE8jLQOQR3xXFEC978IuDZIaBdpozpdSed3X6caLzHQqWVLtTc2', 'customer', '779708668', NULL, 41, '2026-01-03 02:04:58', '2026-01-03 02:04:58'),
(5, 'ahmed', 'ahmed@gmail.com', '$2y$10$dJV7xb0Fevtf9QoDkds15uhucMj4pMxw/lM48B.Nxsm5BPH82lpjm', 'customer', '711259011', NULL, 20, '2026-01-04 22:32:27', '2026-01-12 00:59:08');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=100;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- قيود الجداول المُلقاة.
--

--
-- قيود الجداول `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
