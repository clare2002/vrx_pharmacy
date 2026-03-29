-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 29, 2026 at 01:54 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pharmacy_pos`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `icon` varchar(10) DEFAULT '💊',
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`, `created_at`, `icon`, `status`) VALUES
(1, 'Antibiotics', 'Antibacterial medications', '2025-12-06 05:04:58', '💊', 'active'),
(2, 'Antihistamines', 'Allergy relief medications', '2025-12-06 05:04:58', '💊', 'active'),
(3, 'First Aid', 'Basic first aid supplies', '2025-12-06 05:04:58', '💊', 'active'),
(4, 'Pain Relief', 'Pain management medications', '2025-12-06 05:04:58', '💊', 'active'),
(6, 'Vitamins', 'Vitamin supplements', '2025-12-06 05:04:58', '💊', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`customer_id`, `customer_name`, `phone`, `email`, `address`, `created_at`) VALUES
(1, 'Customer2', '+1234567890', 'customer2@email.com', '123 Main Street', '2025-12-06 05:04:58'),
(2, 'John Doe', '+1234567891', 'john.doe@email.com', '456 Oak Avenue', '2025-12-06 05:04:58'),
(3, 'Jane Smith', '+1234567892', 'jane.smith@email.com', '789 Pine Road', '2025-12-06 05:04:58');

-- --------------------------------------------------------

--
-- Table structure for table `medicines`
--

CREATE TABLE `medicines` (
  `medicine_id` int(11) NOT NULL,
  `medicine_name` varchar(150) NOT NULL,
  `generic_name` varchar(150) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `requires_prescription` tinyint(1) DEFAULT 0,
  `dosage` varchar(50) DEFAULT NULL,
  `unit_type` enum('Box','Strip','Bottle','Piece','Tablet') DEFAULT 'Box',
  `price` decimal(10,2) NOT NULL,
  `cost_price` decimal(10,2) DEFAULT NULL,
  `stock_quantity` int(11) DEFAULT 0,
  `reorder_level` int(11) DEFAULT 10,
  `manufacturer` varchar(100) DEFAULT NULL,
  `barcode` varchar(100) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `medicines`
--

INSERT INTO `medicines` (`medicine_id`, `medicine_name`, `generic_name`, `category_id`, `description`, `requires_prescription`, `dosage`, `unit_type`, `price`, `cost_price`, `stock_quantity`, `reorder_level`, `manufacturer`, `barcode`, `photo`, `status`, `created_at`) VALUES
(1, 'Adhesive Bandages', 'Sterile Bandages', 3, 'Flexible bandages for cuts and scrapes.', 0, '50 assorted', 'Strip', 3.00, 2.00, 67, 10, 'MedSupply Co.', 'BAND001', NULL, 'active', '2025-12-06 05:04:58'),
(2, 'Allergy Relief Tabs', 'Cetirizine 10mg', 2, 'Non-drowsy relief from allergy symptoms like sneezing and itching.', 0, '10mg', 'Box', 8.99, 6.00, 20, 10, 'AllerCare', 'ALLER001', NULL, 'active', '2025-12-06 05:04:58'),
(3, 'Allergy Relief Tabs', 'Loratadine 10mg', 2, 'Non-drowsy relief from allergy symptoms.', 0, '10mg', 'Box', 8.99, 6.00, 19, 10, 'AllerCare', 'ALLER002', NULL, 'active', '2025-12-06 05:04:58'),
(4, 'Amoxicillin 250mg', 'Amoxicillin', 1, 'Antibiotic for bacterial infections.', 0, '250mg', 'Strip', 12.00, 8.50, 17, 10, 'PharmaCorp', 'AMOX250', NULL, 'active', '2025-12-06 05:04:58'),
(5, 'Paracetamol 500mg', 'Paracetamol', 4, 'Pain reliever and fever reducer', 0, '500mg', 'Strip', 2.50, 1.50, 146, 10, 'GenericMeds', 'PARA500', NULL, 'active', '2025-12-06 05:04:58'),
(6, 'Vitamin C 1000mg', 'Ascorbic Acid', 6, 'Immune system support', 0, '1000mg', 'Bottle', 15.99, 10.00, 44, 10, 'VitaHealth', 'VITC1000', NULL, 'active', '2025-12-06 05:04:58'),
(7, 'Ibuprofen 400mg', 'Ibuprofen', 4, 'Anti-inflammatory pain relief', 0, '400mg', 'Strip', 5.99, 3.50, 76, 10, 'PainAway', 'IBU400', NULL, 'active', '2025-12-06 05:04:58'),
(8, 'Vitamin D3 2000IU', 'Cholecalciferol', 6, 'Bone health support', 0, '2000IU', 'Bottle', 12.99, 8.00, 33, 10, 'VitaHealth', 'VITD2000', NULL, 'active', '2025-12-06 05:04:58');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `sale_id` int(11) NOT NULL,
  `sale_number` varchar(50) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `sale_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `subtotal` decimal(10,2) NOT NULL,
  `platform_fee` decimal(10,2) DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(20) DEFAULT 'cash'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`sale_id`, `sale_number`, `customer_id`, `user_id`, `sale_date`, `subtotal`, `platform_fee`, `total_amount`, `payment_method`) VALUES
(1, 'SALE-20251206-8026', NULL, 1, '2025-12-06 11:47:30', 20.98, 0.10, 21.08, 'cash'),
(2, 'SALE-20251206-6323', NULL, 1, '2025-12-06 11:57:11', 30.47, 0.10, 30.57, 'cash'),
(3, 'SALE-20251208-7815', NULL, 1, '2025-12-08 01:37:01', 3.00, 0.10, 3.10, 'cash'),
(4, 'SALE-20251212-6448', NULL, 1, '2025-12-12 07:20:51', 23.48, 0.10, 23.58, 'cash'),
(5, 'SALE-20251212-0575', NULL, 1, '2025-12-12 07:55:13', 20.98, 0.10, 21.08, 'cash'),
(6, 'SALE-20251212-6219', NULL, 1, '2025-12-12 07:55:40', 20.98, 0.10, 21.08, 'cash'),
(7, 'SALE-20251212-0502', NULL, 1, '2025-12-12 08:04:13', 41.47, 0.10, 41.57, 'cash'),
(8, 'SALE-20251212-5622', NULL, 1, '2025-12-12 08:05:17', 26.97, 0.10, 27.07, 'cash'),
(9, 'SALE-20251212-8632', NULL, 1, '2025-12-12 08:13:21', 49.47, 0.10, 49.57, 'cash');

-- --------------------------------------------------------

--
-- Table structure for table `sale_details`
--

CREATE TABLE `sale_details` (
  `detail_id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `medicine_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sale_details`
--

INSERT INTO `sale_details` (`detail_id`, `sale_id`, `medicine_id`, `quantity`, `unit_price`, `total_price`) VALUES
(1, 1, 1, 1, 3.00, 3.00),
(2, 1, 2, 1, 8.99, 8.99),
(3, 1, 3, 1, 8.99, 8.99),
(4, 2, 3, 1, 8.99, 8.99),
(5, 2, 5, 1, 2.50, 2.50),
(6, 2, 7, 1, 5.99, 5.99),
(7, 2, 8, 1, 12.99, 12.99),
(8, 3, 1, 1, 3.00, 3.00),
(9, 4, 1, 1, 3.00, 3.00),
(10, 4, 2, 1, 8.99, 8.99),
(11, 4, 3, 1, 8.99, 8.99),
(12, 4, 5, 1, 2.50, 2.50),
(13, 5, 1, 1, 3.00, 3.00),
(14, 5, 2, 1, 8.99, 8.99),
(15, 5, 3, 1, 8.99, 8.99),
(16, 6, 1, 1, 3.00, 3.00),
(17, 6, 2, 1, 8.99, 8.99),
(18, 6, 3, 1, 8.99, 8.99),
(19, 7, 1, 1, 3.00, 3.00),
(20, 7, 2, 1, 8.99, 8.99),
(21, 7, 3, 1, 8.99, 8.99),
(22, 7, 5, 1, 2.50, 2.50),
(23, 7, 7, 1, 5.99, 5.99),
(24, 7, 4, 1, 12.00, 12.00),
(25, 8, 1, 1, 3.00, 3.00),
(26, 8, 2, 1, 8.99, 8.99),
(27, 8, 3, 1, 8.99, 8.99),
(28, 8, 7, 1, 5.99, 5.99),
(29, 9, 8, 1, 12.99, 12.99),
(30, 9, 6, 1, 15.99, 15.99),
(31, 9, 4, 1, 12.00, 12.00),
(32, 9, 7, 1, 5.99, 5.99),
(33, 9, 5, 1, 2.50, 2.50);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','pharmacist','cashier') DEFAULT 'cashier',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password`, `full_name`, `email`, `phone`, `role`, `status`, `created_at`) VALUES
(1, 'admin', '$2y$10$HN4qUFc.1p0OYNWQREebb.mSZk5gsJQd.pcy5YCoynLniHPubf76.', 'V-Rx Administrator', 'admin@vrxpharmacy.com', NULL, 'admin', 'active', '2025-12-06 05:04:58'),
(2, 'userpharma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'V-Rx Pharmacist', 'pharmacist@vrxpharmacy.com', NULL, 'pharmacist', 'active', '2025-12-06 05:04:58'),
(4, 'admin123', '$2y$10$yhmjxlOhhLn/4ZBowT6VOu3diex8hiKtLKNJTecRj/HrAGchupL4G', '', NULL, NULL, 'cashier', 'active', '2026-01-16 13:05:35');

-- --------------------------------------------------------

--
-- Table structure for table `waiting_list`
--

CREATE TABLE `waiting_list` (
  `queue_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `queue_number` int(11) NOT NULL,
  `status` enum('waiting','serving','completed') DEFAULT 'waiting',
  `items_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `waiting_list`
--

INSERT INTO `waiting_list` (`queue_id`, `customer_id`, `queue_number`, `status`, `items_count`, `created_at`) VALUES
(1, 1, 2, 'waiting', 8, '2025-12-06 05:04:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`customer_id`);

--
-- Indexes for table `medicines`
--
ALTER TABLE `medicines`
  ADD PRIMARY KEY (`medicine_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`sale_id`),
  ADD UNIQUE KEY `sale_number` (`sale_number`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `sale_details`
--
ALTER TABLE `sale_details`
  ADD PRIMARY KEY (`detail_id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `medicine_id` (`medicine_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `waiting_list`
--
ALTER TABLE `waiting_list`
  ADD PRIMARY KEY (`queue_id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `medicines`
--
ALTER TABLE `medicines`
  MODIFY `medicine_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `sale_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `sale_details`
--
ALTER TABLE `sale_details`
  MODIFY `detail_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `waiting_list`
--
ALTER TABLE `waiting_list`
  MODIFY `queue_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `medicines`
--
ALTER TABLE `medicines`
  ADD CONSTRAINT `medicines_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`),
  ADD CONSTRAINT `sales_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `sale_details`
--
ALTER TABLE `sale_details`
  ADD CONSTRAINT `sale_details_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`sale_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sale_details_ibfk_2` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`medicine_id`);

--
-- Constraints for table `waiting_list`
--
ALTER TABLE `waiting_list`
  ADD CONSTRAINT `waiting_list_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
