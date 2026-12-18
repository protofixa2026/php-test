-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Sep 18, 2026 at 01:47 PM
-- Server version: 10.11.18-MariaDB-cll-lve
-- PHP Version: 8.4.24

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `myzelytradedb`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `GetPartyCompleteBalance` (IN `p_party_id` INT)   BEGIN
    SELECT 
        COALESCE((SELECT balance_after FROM party_ledger WHERE party_id = p_party_id AND currency = 'INR' ORDER BY id DESC LIMIT 1), 0) as inr_balance,
        COALESCE((SELECT balance_after FROM party_ledger WHERE party_id = p_party_id AND currency = 'USDT' ORDER BY id DESC LIMIT 1), 0) as usdt_balance;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `GetWalletSummary` ()   BEGIN
    SELECT 
        (SELECT balance FROM easypay_wallet ORDER BY id DESC LIMIT 1) as easypay,
        (SELECT balance FROM bank_wallet ORDER BY id DESC LIMIT 1) as bank;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `bank_wallet`
--

CREATE TABLE `bank_wallet` (
  `id` int(11) NOT NULL,
  `balance` decimal(20,6) NOT NULL DEFAULT 0.000000,
  `updated_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bank_wallet`
--
-- --------------------------------------------------------

--
-- Table structure for table `easypay_wallet`
--

CREATE TABLE `easypay_wallet` (
  `id` int(11) NOT NULL,
  `balance` decimal(20,6) NOT NULL DEFAULT 0.000000,
  `updated_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `easypay_wallet`
--
-- --------------------------------------------------------

--
-- Table structure for table `exchange_rates`
--

CREATE TABLE `exchange_rates` (
  `id` int(11) NOT NULL,
  `exchange` enum('coindcx','coinswitch') NOT NULL,
  `usdt_rate` decimal(20,6) NOT NULL,
  `entry_date` date NOT NULL,
  `entry_time` time NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `external_accounts`
--

CREATE TABLE `external_accounts` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `balance` decimal(20,6) NOT NULL DEFAULT 0.000000,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `external_accounts`
--
-- --------------------------------------------------------

--
-- Table structure for table `liquidity`
--

CREATE TABLE `liquidity` (
  `id` int(11) NOT NULL,
  `source_type` enum('coindcx','coinswitch','individual','party') NOT NULL,
  `party_id` int(11) DEFAULT NULL,
  `wallet_source` enum('easypay','bank') NOT NULL,
  `usdt_quantity` decimal(20,6) NOT NULL,
  `buy_rate` decimal(20,6) NOT NULL,
  `total_cost` decimal(20,6) NOT NULL,
  `used_quantity` decimal(20,6) DEFAULT 0.000000,
  `remaining_quantity` decimal(20,6) NOT NULL,
  `liquidity_date` date NOT NULL,
  `status` enum('active','fully_used','expired') DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `liquidity`
--
-- --------------------------------------------------------

--
-- Table structure for table `parties`
--

CREATE TABLE `parties` (
  `id` int(11) NOT NULL,
  `party_code` varchar(20) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `type` enum('individual','company','exchange') DEFAULT 'individual',
  `payment_mode` enum('easypay','bank','upi','cash') DEFAULT 'bank',
  `gst` varchar(20) DEFAULT NULL,
  `pan` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parties`
--
-- --------------------------------------------------------

--
-- Table structure for table `party_ledger`
--

CREATE TABLE `party_ledger` (
  `id` int(11) NOT NULL,
  `party_id` int(11) NOT NULL,
  `trade_id` int(11) DEFAULT NULL,
  `type` enum('credit','debit') NOT NULL,
  `amount` decimal(20,6) NOT NULL,
  `currency` enum('INR','USDT') NOT NULL DEFAULT 'INR',
  `balance_after` decimal(20,6) NOT NULL,
  `transaction_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `party_ledger`
--
-- --------------------------------------------------------

--
-- Table structure for table `trades`
--

CREATE TABLE `trades` (
  `id` int(11) NOT NULL,
  `trade_no` varchar(30) NOT NULL,
  `trade_date` date NOT NULL,
  `buy_party_id` int(11) NOT NULL,
  `buy_source_type` enum('coindcx','coinswitch','individual','liquidity') NOT NULL,
  `buy_rate` decimal(20,6) NOT NULL,
  `buy_amount` decimal(20,6) NOT NULL,
  `usdt_quantity` decimal(20,6) NOT NULL,
  `liquidity_id` int(11) DEFAULT NULL,
  `sell_party_id` int(11) NOT NULL,
  `sell_dest_type` enum('individual','coindcx','coinswitch','exchange') NOT NULL,
  `sell_rate` decimal(20,6) NOT NULL,
  `sell_amount` decimal(20,6) NOT NULL,
  `spread` decimal(20,6) DEFAULT NULL,
  `profit_loss` decimal(20,6) DEFAULT NULL,
  `profit_percent` decimal(10,4) DEFAULT NULL,
  `party_inr_used` decimal(20,6) DEFAULT 0.000000,
  `party_inr_remaining` decimal(20,6) DEFAULT 0.000000,
  `party_usdt_used` decimal(20,6) DEFAULT 0.000000,
  `party_usdt_remaining` decimal(20,6) DEFAULT 0.000000,
  `total_received_inr` decimal(20,6) DEFAULT 0.000000,
  `total_given_usdt` decimal(20,6) DEFAULT 0.000000,
  `total_given_easypay` decimal(20,6) DEFAULT 0.000000,
  `total_given_bank` decimal(20,6) DEFAULT 0.000000,
  `pending_inr` decimal(20,6) DEFAULT 0.000000,
  `pending_usdt` decimal(20,6) DEFAULT 0.000000,
  `payment_status` enum('no_payment','advance','partial','full_settled','overpaid') DEFAULT 'no_payment',
  `settlement_mode` enum('easypay','bank','upi','cash','usdt_transfer','none') DEFAULT 'none',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trades`
--
-- --------------------------------------------------------

--
-- Table structure for table `trade_payments`
--

CREATE TABLE `trade_payments` (
  `id` int(11) NOT NULL,
  `trade_id` int(11) NOT NULL,
  `party_id` int(11) NOT NULL,
  `payment_type` enum('inr_received','usdt_given','inr_given','advance','adjustment') NOT NULL,
  `amount` decimal(20,6) NOT NULL,
  `currency` enum('INR','USDT') DEFAULT 'INR',
  `payment_mode` enum('easypay','bank','upi','cash','usdt_transfer') NOT NULL,
  `transaction_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trade_payments`
--
-- --------------------------------------------------------

--
-- Table structure for table `udhar`
--

CREATE TABLE `udhar` (
  `id` int(11) NOT NULL,
  `party_name` varchar(255) NOT NULL,
  `amount` decimal(20,6) NOT NULL,
  `udhar_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `udhar`
--
-- --------------------------------------------------------

--
-- Table structure for table `wallet_transactions`
--

CREATE TABLE `wallet_transactions` (
  `id` int(11) NOT NULL,
  `wallet_type` enum('easypay','bank') NOT NULL,
  `type` enum('credit','debit') NOT NULL,
  `amount` decimal(20,6) NOT NULL,
  `balance_before` decimal(15,2) DEFAULT 0.00,
  `balance_after` decimal(20,6) NOT NULL,
  `source` enum('party','bank_transfer','liquidity','trade','self','cash','upi') NOT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `transaction_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallet_transactions`
--
-- --------------------------------------------------------

--
-- Table structure for table `wallet_transfers`
--

CREATE TABLE `wallet_transfers` (
  `id` int(11) NOT NULL,
  `from_wallet` enum('easypay','bank') NOT NULL,
  `to_wallet` enum('easypay','bank') NOT NULL,
  `amount` decimal(20,6) NOT NULL,
  `transfer_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bank_wallet`
--
ALTER TABLE `bank_wallet`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `easypay_wallet`
--
ALTER TABLE `easypay_wallet`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exchange_rates`
--
ALTER TABLE `exchange_rates`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `external_accounts`
--
ALTER TABLE `external_accounts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `liquidity`
--
ALTER TABLE `liquidity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `party_id` (`party_id`),
  ADD KEY `idx_liquidity_status` (`status`),
  ADD KEY `idx_liquidity_date` (`liquidity_date`);

--
-- Indexes for table `parties`
--
ALTER TABLE `parties`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `party_code` (`party_code`),
  ADD KEY `idx_parties_name` (`name`),
  ADD KEY `idx_parties_type` (`type`);

--
-- Indexes for table `party_ledger`
--
ALTER TABLE `party_ledger`
  ADD PRIMARY KEY (`id`),
  ADD KEY `trade_id` (`trade_id`),
  ADD KEY `idx_party_ledger_party` (`party_id`),
  ADD KEY `idx_party_ledger_currency` (`currency`),
  ADD KEY `idx_party_ledger_date` (`transaction_date`);

--
-- Indexes for table `trades`
--
ALTER TABLE `trades`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `trade_no` (`trade_no`),
  ADD KEY `sell_party_id` (`sell_party_id`),
  ADD KEY `liquidity_id` (`liquidity_id`),
  ADD KEY `idx_trades_date` (`trade_date`),
  ADD KEY `idx_trades_party` (`buy_party_id`,`sell_party_id`),
  ADD KEY `idx_trades_status` (`payment_status`);

--
-- Indexes for table `trade_payments`
--
ALTER TABLE `trade_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `party_id` (`party_id`),
  ADD KEY `idx_trade_payments_trade` (`trade_id`),
  ADD KEY `idx_trade_payments_date` (`transaction_date`);

--
-- Indexes for table `udhar`
--
ALTER TABLE `udhar`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_wallet_transactions_date` (`transaction_date`),
  ADD KEY `idx_wallet_transactions_type` (`wallet_type`);

--
-- Indexes for table `wallet_transfers`
--
ALTER TABLE `wallet_transfers`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bank_wallet`
--
ALTER TABLE `bank_wallet`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `easypay_wallet`
--
ALTER TABLE `easypay_wallet`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT for table `exchange_rates`
--
ALTER TABLE `exchange_rates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `external_accounts`
--
ALTER TABLE `external_accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `liquidity`
--
ALTER TABLE `liquidity`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `parties`
--
ALTER TABLE `parties`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `party_ledger`
--
ALTER TABLE `party_ledger`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=119;

--
-- AUTO_INCREMENT for table `trades`
--
ALTER TABLE `trades`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `trade_payments`
--
ALTER TABLE `trade_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `udhar`
--
ALTER TABLE `udhar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=127;

--
-- AUTO_INCREMENT for table `wallet_transfers`
--
ALTER TABLE `wallet_transfers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `liquidity`
--
ALTER TABLE `liquidity`
  ADD CONSTRAINT `liquidity_ibfk_1` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`);

--
-- Constraints for table `party_ledger`
--
ALTER TABLE `party_ledger`
  ADD CONSTRAINT `party_ledger_ibfk_1` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `party_ledger_ibfk_2` FOREIGN KEY (`trade_id`) REFERENCES `trades` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `trades`
--
ALTER TABLE `trades`
  ADD CONSTRAINT `trades_ibfk_1` FOREIGN KEY (`buy_party_id`) REFERENCES `parties` (`id`),
  ADD CONSTRAINT `trades_ibfk_2` FOREIGN KEY (`sell_party_id`) REFERENCES `parties` (`id`),
  ADD CONSTRAINT `trades_ibfk_3` FOREIGN KEY (`liquidity_id`) REFERENCES `liquidity` (`id`);

--
-- Constraints for table `trade_payments`
--
ALTER TABLE `trade_payments`
  ADD CONSTRAINT `trade_payments_ibfk_1` FOREIGN KEY (`trade_id`) REFERENCES `trades` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `trade_payments_ibfk_2` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
