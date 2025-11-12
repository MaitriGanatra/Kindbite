-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 12, 2025 at 10:46 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `kindbite`
--

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `user_id`, `name`, `email`, `message`, `created_at`) VALUES
(1, 2, 'maitri.ganatra', 'maitri10@gmail.com', 'good', '2025-10-09 18:24:10');

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

CREATE TABLE `conversations` (
  `id` int(11) NOT NULL,
  `user_one_id` int(11) NOT NULL,
  `user_two_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `conversations`
--

INSERT INTO `conversations` (`id`, `user_one_id`, `user_two_id`, `created_at`) VALUES
(1, 13, 12, '2025-11-12 20:43:45');

-- --------------------------------------------------------

--
-- Table structure for table `donations`
--

CREATE TABLE `donations` (
  `id` int(11) NOT NULL,
  `donor_id` int(11) NOT NULL,
  `requester_id` int(11) DEFAULT NULL,
  `food_name` varchar(255) NOT NULL,
  `quantity` varchar(50) NOT NULL,
  `food_type` varchar(100) NOT NULL,
  `expiry_date` datetime NOT NULL,
  `pickup_location` text NOT NULL,
  `description` text DEFAULT NULL,
  `contact` varchar(20) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','claimed','completed','cancelled') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `donations`
--

INSERT INTO `donations` (`id`, `donor_id`, `requester_id`, `food_name`, `quantity`, `food_type`, `expiry_date`, `pickup_location`, `description`, `contact`, `image`, `status`, `created_at`, `updated_at`) VALUES
(1, 7, NULL, 'rice', '12', 'Cooked Meals', '2025-10-10 21:21:00', 'thaltej', 'store in fridge', '83733537363', NULL, 'active', '2025-10-09 15:54:22', '2025-10-09 15:54:22'),
(2, 2, NULL, 'rice', '3', 'Bakery Items', '2025-10-18 02:08:00', 'thaltej', 'dggdgfs', '9326075621', NULL, 'active', '2025-10-09 17:33:50', '2025-10-09 17:33:50'),
(3, 5, NULL, 'dal', '10', 'Cooked Meals', '2025-10-11 09:46:00', 'thaltej', 'store in fride\r\n', '8987654321', NULL, 'completed', '2025-10-10 04:16:49', '2025-10-10 12:08:12'),
(4, 5, NULL, 'khichdi', '50 packets', 'Packaged Food', '2025-10-12 10:14:00', 'vastrapur', 'for best keep away from direct sunlight', '1111111111', 'uploads/1760071582_Screenshot 2025-10-09 221419.png', 'completed', '2025-10-10 04:46:22', '2025-10-10 12:08:00'),
(5, 11, NULL, 'pav bhaji', '5 plates', 'Cooked Meals', '2025-10-12 09:09:00', 'thaltej', 'nothing', '9327506700', 'uploads/1760154023_Screenshot 2025-10-09 223836.png', 'active', '2025-10-11 03:40:23', '2025-10-11 03:40:23'),
(6, 12, 13, 'rotlo', '1', 'Cooked Meals', '2025-11-20 23:47:00', 'thaltej', 'only for 1 day', '9328015621', 'uploads/1762971472_Screenshot 2025-10-31 152150.png', 'claimed', '2025-11-12 18:17:52', '2025-11-12 18:19:32'),
(7, 12, 13, 'shake', '1', 'Beverages', '2025-11-14 00:04:00', 'singapore', 'only for 1 day', '9358015621', 'uploads/1762972512_Screenshot 2025-10-31 152150.png', 'claimed', '2025-11-12 18:35:12', '2025-11-12 18:35:35'),
(8, 13, NULL, 'ice cream', '2', 'Beverages', '2025-11-13 00:53:00', 'denmark', 'vanilla', '9328315921', 'uploads/1762975427_Screenshot 2025-10-31 152150.png', 'active', '2025-11-12 19:23:47', '2025-11-12 19:23:47'),
(9, 13, 12, 'ice cream', '2', 'Beverages', '2025-11-13 00:54:00', 'thaltej', 'chocolate', '9328315611', 'uploads/1762975495_Screenshot 2025-10-31 152227.png', 'claimed', '2025-11-12 19:24:55', '2025-11-12 19:25:35'),
(10, 12, NULL, 'pav bhaji', '100', 'Packaged Food', '2025-11-13 01:03:00', 'thaltej', 'very good condition', '9628815621', 'uploads/1762976049_Screenshot 2025-10-31 152326.png', 'active', '2025-11-12 19:34:09', '2025-11-12 19:34:09'),
(11, 13, NULL, 'aloo paratha', '2', 'Cooked Meals', '2025-11-26 01:09:00', 'thaltej', 'aloo', '9328015123', NULL, 'active', '2025-11-12 19:39:28', '2025-11-12 19:39:28'),
(12, 13, NULL, 'bhajiya', '2', 'Cooked Meals', '2025-11-13 01:28:00', 'Canada', 'brown', '9328015456', 'uploads/1762977529_Screenshot 2025-10-31 152227.png', 'active', '2025-11-12 19:58:49', '2025-11-12 19:58:49'),
(13, 13, NULL, 'coffee', '2', 'Beverages', '2025-11-19 01:30:00', 'satellite', 'black coffee', '9328015123', NULL, 'active', '2025-11-12 20:00:39', '2025-11-12 20:00:39'),
(14, 13, NULL, 'bread', '10', 'Bakery Items', '2025-11-20 01:32:00', 'Satellite, Ahmedabad', 'brown bread', '9328015735', 'uploads/1762977791_Screenshot 2025-10-31 152150.png', 'active', '2025-11-12 20:03:11', '2025-11-12 20:03:11'),
(15, 13, 12, 'puri', '100', 'Cooked Meals', '2025-11-20 01:39:00', 'London', 'yellow puri', '9328015987', 'uploads/1762978316_Screenshot 2025-10-31 152227.png', 'completed', '2025-11-12 20:11:56', '2025-11-12 21:01:18');

--
-- Triggers `donations`
--
DELIMITER $$
CREATE TRIGGER `after_donation_status_update` AFTER UPDATE ON `donations` FOR EACH ROW BEGIN
    -- When status changes to 'completed'
    IF NEW.status = 'completed' AND OLD.status != 'completed' AND NEW.requester_id IS NOT NULL THEN
        INSERT INTO notifications (user_id, message, type, reference_id)
        VALUES (
            NEW.donor_id,
            CONCAT('Your donation of ', NEW.food_type, ' has been confirmed as received! Thank you!'),
            'donation',
            NEW.id
        );
    END IF;
    
    -- When status changes to 'reserved'
    IF NEW.status = 'reserved' AND OLD.status = 'available' AND NEW.requester_id IS NOT NULL THEN
        INSERT INTO notifications (user_id, message, type, reference_id)
        VALUES (
            NEW.donor_id,
            CONCAT('Your donation of ', NEW.food_type, ' has been reserved by someone!'),
            'donation',
            NEW.id
        );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

CREATE TABLE `faqs` (
  `id` int(11) NOT NULL,
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `faqs`
--

INSERT INTO `faqs` (`id`, `question`, `answer`, `is_active`, `sort_order`) VALUES
(1, 'What is KindBite?', 'KindBite is a community-driven platform that connects individuals and businesses with surplus food to those in need, reducing food waste and fighting hunger.', 1, 10),
(2, 'How do I donate food?', 'Simply create an account, click on the \"Donate Food\" button on your dashboard, fill in the details of the food items, and post your listing. Nearby recipients will be notified.', 1, 20),
(3, 'Is the platform safe to use?', 'Yes, safety is our top priority. All users are verified, and we encourage community ratings and reviews to maintain a trusted environment for everyone.', 1, 30),
(4, 'What kind of food can I donate?', 'You can donate surplus meals, fresh produce, canned goods, and other non-perishable items. Please ensure all food is safe for consumption and handled hygienically.', 1, 40);

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `body` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `conversation_id`, `sender_id`, `body`, `is_read`, `created_at`) VALUES
(1, 1, 13, 'hey i liked your food', 1, '2025-11-12 20:46:23'),
(2, 1, 12, 'nice i glad you liked', 1, '2025-11-12 20:51:35');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) NOT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `type`, `reference_id`, `is_read`, `created_at`) VALUES
(1, 4, 'You have a new food request for your donation: khichdi.', '', NULL, 0, '2025-10-10 06:14:30'),
(2, 5, 'Your food request for \'Packaged Food\' has been accepted!', '', NULL, 0, '2025-10-10 06:15:06'),
(3, 4, 'You have a new food request for your donation: khichdi.', '', NULL, 0, '2025-10-10 11:54:47'),
(4, 5, 'Your food request for \'Packaged Food\' has been accepted!', '', NULL, 0, '2025-10-10 11:55:08'),
(5, 5, 'Your food request for \'Fruits & Vegetables\' has been accepted!', '', NULL, 0, '2025-10-11 04:43:42'),
(6, 11, 'Your food request for \'Any Food\' has been accepted!', '', NULL, 0, '2025-10-11 05:08:10'),
(7, 5, 'Your food request for \'Bakery Items\' has been accepted!', '', NULL, 0, '2025-10-13 04:31:27'),
(8, 5, 'You have a new food request for your donation: pav bhaji.', '', NULL, 0, '2025-10-13 18:50:27'),
(9, 11, 'Your food request for \'Fruits & Vegetables\' has been accepted!', '', NULL, 0, '2025-10-14 07:38:21'),
(10, 5, 'You have a new food request for your donation: pav bhaji.', '', NULL, 0, '2025-10-14 07:39:19'),
(11, 12, 'Your donation \'rotlo\' has been requested!', '', NULL, 0, '2025-11-12 18:19:32'),
(12, 12, 'Your donation \'shake\' has been requested!', '', NULL, 0, '2025-11-12 18:35:35'),
(13, 12, 'Your donation for \'Beverages\' has been marked as fulfilled by the requester.', '', NULL, 0, '2025-11-12 18:36:02'),
(14, 13, 'Your donation \'ice cream\' has been requested!', '', NULL, 0, '2025-11-12 19:25:35'),
(15, 13, 'Your donation \'puri\' has been requested!', '', NULL, 0, '2025-11-12 20:19:49'),
(16, 13, 'Your donation for \'Cooked Meals\' has been marked as fulfilled by the requester.', '', NULL, 0, '2025-11-12 20:19:54'),
(17, 13, 'Your donation of Cooked Meals has been confirmed as received! Thank you!', 'donation', 15, 0, '2025-11-12 21:01:18');

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `rater_id` int(11) NOT NULL COMMENT 'The user who IS rating (Requester)',
  `ratee_id` int(11) NOT NULL COMMENT 'The user who IS BEING rated (Donor)',
  `rating_value` int(1) NOT NULL COMMENT 'A value from 1 to 5',
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ratings`
--

INSERT INTO `ratings` (`id`, `request_id`, `rater_id`, `ratee_id`, `rating_value`, `comment`, `created_at`) VALUES
(1, 18, 12, 13, 4, 'nice ', '2025-11-12 20:22:17'),
(2, 16, 13, 12, 4, 'good', '2025-11-12 21:15:46');

-- --------------------------------------------------------

--
-- Table structure for table `requests`
--

CREATE TABLE `requests` (
  `id` int(11) NOT NULL,
  `requester_id` int(11) NOT NULL,
  `donor_id` int(11) DEFAULT NULL,
  `food_type` varchar(100) NOT NULL,
  `quantity` varchar(50) NOT NULL,
  `urgency` enum('Low','Medium','High') DEFAULT 'Medium',
  `reason` varchar(100) NOT NULL,
  `delivery_location` text NOT NULL,
  `contact` varchar(20) NOT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('pending','approved','fulfilled','rejected','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `requests`
--

INSERT INTO `requests` (`id`, `requester_id`, `donor_id`, `food_type`, `quantity`, `urgency`, `reason`, `delivery_location`, `contact`, `notes`, `status`, `created_at`, `updated_at`) VALUES
(1, 7, NULL, 'Cooked Meals', '10', 'High', 'Orphanage', 'gurukul', '2345686758', 'disposable spoons', '', '2025-10-09 15:50:46', '2025-10-09 15:55:47'),
(2, 2, NULL, 'Fruits & Vegetables', '6', 'Medium', 'Orphanage', 'thaltej', '9328012621', 'ffgdfgf', '', '2025-10-09 17:48:09', '2025-10-10 04:17:49'),
(3, 2, NULL, 'Cooked Meals', '56', 'Medium', 'Orphanage', 'thaltej', '9328062221', 'dfgdfgfsgssgsgsdgds', '', '2025-10-09 18:01:54', '2025-10-09 18:38:20'),
(4, 5, NULL, 'Fruits & Vegetables', '2kg', 'High', 'Orphanage', 'navrangpura', '0000000000', '....', '', '2025-10-10 04:18:37', '2025-10-11 04:43:42'),
(5, 5, NULL, 'Packaged Food', '50 packets', 'Medium', '', '', '', NULL, 'approved', '2025-10-10 06:14:30', '2025-10-10 12:08:33'),
(6, 5, NULL, 'Packaged Food', '50 packets', 'Medium', '', '', '', NULL, 'fulfilled', '2025-10-10 11:54:47', '2025-10-10 12:08:25'),
(7, 11, 5, 'Any Food', '50 packets', 'Medium', 'Poor people', 'navrangpura', '0000000000', 'nothing', '', '2025-10-11 05:07:19', '2025-10-11 05:08:10'),
(8, 11, NULL, 'Beverages', '1 L', 'Low', 'Other', 'THALTEJ', '1111111111', 'NOTHING', 'rejected', '2025-10-11 05:17:15', '2025-10-13 04:44:20'),
(9, 5, 5, 'Bakery Items', '2', 'Medium', 'Orphanage', 'THALTEJ', '1111111111', 'qqqq', 'fulfilled', '2025-10-13 04:21:03', '2025-10-14 07:25:34'),
(10, 11, NULL, 'Cooked Meals', '2kg', 'Medium', 'Poor people', 'thltej', '9327506700', '...', 'rejected', '2025-10-13 04:43:54', '2025-10-13 04:46:36'),
(11, 6, NULL, 'Cooked Meals', '5 plates', 'Medium', '', '', '', NULL, 'fulfilled', '2025-10-13 18:50:27', '2025-10-13 19:05:09'),
(12, 6, 6, 'Any Food', '100', 'Low', 'Other', 'THALTEJ', '1111111111', '', 'fulfilled', '2025-10-13 19:12:11', '2025-10-13 19:14:21'),
(13, 11, 5, 'Fruits & Vegetables', '2kg', 'High', 'Orphanage', 'navrangpura', '9327506700', '........', '', '2025-10-14 07:26:51', '2025-10-14 07:38:21'),
(14, 11, 11, 'Cooked Meals', '5 plates', 'Medium', '', '', '', NULL, 'fulfilled', '2025-10-14 07:39:19', '2025-10-14 07:44:22'),
(15, 13, 13, 'Cooked Meals', '1', 'Medium', 'Claimed from donation list', 'thaltej', '', NULL, 'fulfilled', '2025-11-12 18:19:32', '2025-11-12 18:22:05'),
(16, 13, 12, 'Beverages', '1', 'Medium', 'Claimed from donation list', 'singapore', '', NULL, 'fulfilled', '2025-11-12 18:35:35', '2025-11-12 18:36:02'),
(17, 12, 13, 'Beverages', '2', 'Medium', 'Claimed from donation list', 'thaltej', '', NULL, 'pending', '2025-11-12 19:25:35', '2025-11-12 19:25:35'),
(18, 12, 13, 'Cooked Meals', '100', 'Medium', 'Claimed from donation list', 'London', '', NULL, 'fulfilled', '2025-11-12 20:19:49', '2025-11-12 20:19:54');

--
-- Triggers `requests`
--
DELIMITER $$
CREATE TRIGGER `after_request_status_update` AFTER UPDATE ON `requests` FOR EACH ROW BEGIN
    -- When status changes to 'accepted' and donor_id is set
    IF NEW.status = 'accepted' AND NEW.donor_id IS NOT NULL AND OLD.status != 'accepted' THEN
        INSERT INTO notifications (user_id, message, type, reference_id)
        VALUES (
            NEW.requester_id,
            CONCAT('Your request for ', NEW.food_type, ' has been accepted!'),
            'request',
            NEW.id
        );
    END IF;
    
    -- When status changes to 'completed'
    IF NEW.status = 'completed' AND OLD.status != 'completed' THEN
        INSERT INTO notifications (user_id, message, type, reference_id)
        VALUES (
            NEW.requester_id,
            CONCAT('Your request for ', NEW.food_type, ' is now complete!'),
            'request',
            NEW.id
        );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `stats`
--

CREATE TABLE `stats` (
  `id` int(11) NOT NULL,
  `stat_key` varchar(50) NOT NULL,
  `stat_value` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stats`
--

INSERT INTO `stats` (`id`, `stat_key`, `stat_value`) VALUES
(1, 'meals_shared', 15420),
(2, 'active_donors', 3280),
(3, 'people_helped', 8960),
(4, 'cities_covered', 45);

-- --------------------------------------------------------

--
-- Table structure for table `team_members`
--

CREATE TABLE `team_members` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `role` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `image_url` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `team_members`
--

INSERT INTO `team_members` (`id`, `name`, `role`, `description`, `image_url`) VALUES
(1, 'Maitri Ganatra', 'Founder & CEO', 'With a background in social work, Maitri is dedicated to leveraging technology for social good and building stronger communities.', 'images/maitri.jpg'),
(2, 'Mishri desai', 'Lead Developer', 'Mishri is the architect of our platform, ensuring a secure, user-friendly experience for all our donors and recipients.', 'images/Mishri.jpg'),
(3, 'Devisha Damor', 'Community Outreach', 'devisha connects with local partners, volunteers, and organizations to grow the KindBite network and maximize our impact.', 'images/devisha.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `thanks`
--

CREATE TABLE `thanks` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `requester_id` int(11) NOT NULL,
  `donor_id` int(11) NOT NULL,
  `requester_name` varchar(255) NOT NULL,
  `donor_name` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `thanks`
--

INSERT INTO `thanks` (`id`, `request_id`, `requester_id`, `donor_id`, `requester_name`, `donor_name`, `message`, `image_url`, `created_at`) VALUES
(1, 16, 13, 12, 'himani', 'maitri', 'thank you so much', 'uploads/thanks/1762982175_Screenshot 2025-11-11 013357.png', '2025-11-12 21:16:15');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_token_expires` datetime DEFAULT NULL,
  `is_banned` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0=Not Banned, 1=Banned'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `phone`, `password`, `role`, `created_at`, `reset_token`, `reset_token_expires`, `is_banned`) VALUES
(1, 'test', 'test@army.com', '9328555621', '$2y$10$HwFmY5YbJNUxanh/1wGkUu2Fm3C6FihhTORpZldsVad8MinreqBje', 'user', '2025-10-09 12:18:22', NULL, NULL, 0),
(2, 'maitri.ganatra', 'maitri10@gmail.com', '9328015621', '$2y$10$tPB2PFIpo2hlBhfAgp7WR.5IOY59KVhX92pW94pDp733H8iFVzVge', 'user', '2025-10-09 12:22:16', NULL, NULL, 0),
(4, 'mithu', 'mithu@gmail.com', '9328188621', '$2y$10$yeo0dcMV5Qmd811XQNle0.uON3XT0W7J7jvdNh1DmkxuT8uYYpsXW', 'user', '2025-10-09 12:27:39', NULL, NULL, 0),
(5, 'mishri', 'mishri@gmail.com', '9888015621', '$2y$10$pqoYvYvnezD/7ZUgVClmtOygWjREWNkeh2zBj3QK11y90won0Y6wW', 'user', '2025-10-09 12:33:19', NULL, NULL, 0),
(6, 'riya ', 'riya@gmail.com', '83478324247', '$2y$10$Mcaqhx0i8AInXbRNCdLx5u9n4Uq.XLfRoOkHe0VNQ.ZnJExYCU2wO', 'user', '2025-10-09 13:22:02', NULL, NULL, 0),
(7, 'shreeanshi', 'shreeanshi@gmail.com', '63736474744', '$2y$10$noUyplnmUW5U97QQTSoIu.UEc8vbWiExO2uxSe50fSsBa5eFHYg6a', 'user', '2025-10-09 14:23:56', NULL, NULL, 1),
(8, 'diya', 'diya@gmail.com', '21837272472748', '$2y$10$Pr8XGeM1yGf71Ox5d3qBnOKAbxXQUEPc1U2TgOOuQZaXpjiWw2mJ6', 'user', '2025-10-09 16:36:33', NULL, NULL, 0),
(9, 'Admin', 'admin@kindbite', '', '$2y$10$1sMYW3penyLttxfY3nbr0.MPTNIqBrOnWZKZQ.l7LVS3Qr7cX0NCe', 'admin', '2025-10-10 04:13:13', NULL, NULL, 0),
(11, 'chandan', 'chandan@gmail.com', '9327506700', '$2y$10$JY3SFteWV8tnhXh6O4v7L.JpzUO8Qe06k8QdT/.D9EwDzxQRTdITy', 'user', '2025-10-11 03:38:20', NULL, NULL, 0),
(12, 'maitri', 'maitri@gmail.com', '9328055521', '$2y$10$830EXh3EcQErgz1OwsekdeOzx2hSyZEwcP1xgPj0mxHL5jaj0cP0a', 'user', '2025-11-12 18:17:06', '30b9eb3f15c3e7950a10095a695ee6990b864b6f1a138c7608987a7f94e77e3f', '2025-11-12 20:43:24', 0),
(13, 'himani', 'himu@123', '9322225621', '$2y$10$RnkNonk5Sl5QYRslFgU8vO6En/MOAa7adePXVdyxJ0GlAbY.gVqW.', 'user', '2025-11-12 18:19:16', NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `user_settings`
--

CREATE TABLE `user_settings` (
  `user_id` int(11) NOT NULL,
  `email_notifications` tinyint(1) NOT NULL DEFAULT 1,
  `push_notifications` tinyint(1) NOT NULL DEFAULT 1,
  `new_request_alerts` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_settings`
--

INSERT INTO `user_settings` (`user_id`, `email_notifications`, `push_notifications`, `new_request_alerts`) VALUES
(2, 1, 1, 0),
(5, 1, 1, 0),
(11, 1, 1, 0),
(13, 1, 1, 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_pair` (`user_one_id`,`user_two_id`);

--
-- Indexes for table `donations`
--
ALTER TABLE `donations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `donor_id` (`donor_id`),
  ADD KEY `requester_id` (`requester_id`);

--
-- Indexes for table `faqs`
--
ALTER TABLE `faqs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_read` (`is_read`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_id` (`request_id`) COMMENT 'One rating per request';

--
-- Indexes for table `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `requester_id` (`requester_id`),
  ADD KEY `donor_id` (`donor_id`);

--
-- Indexes for table `stats`
--
ALTER TABLE `stats`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `stat_key` (`stat_key`);

--
-- Indexes for table `thanks`
--
ALTER TABLE `thanks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `donations`
--
ALTER TABLE `donations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `faqs`
--
ALTER TABLE `faqs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `requests`
--
ALTER TABLE `requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `stats`
--
ALTER TABLE `stats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `thanks`
--
ALTER TABLE `thanks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `donations`
--
ALTER TABLE `donations`
  ADD CONSTRAINT `donations_ibfk_1` FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `donations_ibfk_2` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `requests`
--
ALTER TABLE `requests`
  ADD CONSTRAINT `requests_ibfk_1` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `requests_ibfk_2` FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD CONSTRAINT `settings_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

