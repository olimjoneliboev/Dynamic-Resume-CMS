-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Nov 29, 2026 at 09:14 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `resume_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `resume_entries`
--

CREATE TABLE `resume_entries` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `entry_type` enum('experience','education','project') NOT NULL DEFAULT 'experience',
  `title` varchar(120) NOT NULL,
  `organization` varchar(120) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `description` text NOT NULL,
  `project_url` varchar(2048) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resume_entries`
--

INSERT INTO `resume_entries` (`id`, `user_id`, `entry_type`, `title`, `organization`, `start_date`, `end_date`, `description`, `project_url`) VALUES
(1, 1, 'education', 'Computer Science & Artificial Intelligence', 'Dong-eui University', '2025-03-01', NULL, 'Currently pursuing studies in Computer Science and Artificial Intelligence, developing academic foundations in programming, object-oriented programming, data structures, web development, databases, and mathematical concepts related to computing.', NULL),
(2, 1, 'project', 'Hospital Scheduling System', 'Academic Project', '2026-11-01', NULL, 'A C++ hospital management application featuring appointment scheduling and patient management.', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `skills`
--

CREATE TABLE `skills` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `category` varchar(80) NOT NULL,
  `skill_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `skills`
--

INSERT INTO `skills` (`id`, `user_id`, `category`, `skill_name`) VALUES
(7, 1, 'Databases', 'MySQL'),
(8, 1, 'Databases', 'SQL'),
(3, 1, 'Programming Languages', 'C#'),
(2, 1, 'Programming Languages', 'C++'),
(4, 1, 'Programming Languages', 'PHP'),
(1, 1, 'Programming Languages', 'Python'),
(9, 1, 'Systems & Networking', 'Linux'),
(10, 1, 'Systems & Networking', 'Networking Fundamentals'),
(11, 1, 'Tools & Technologies', 'Git'),
(12, 1, 'Tools & Technologies', 'GitHub'),
(13, 1, 'Tools & Technologies', 'VS Code'),
(6, 1, 'Web Development', 'CSS3'),
(5, 1, 'Web Development', 'HTML5');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `headline` varchar(150) NOT NULL,
  `summary` text NOT NULL,
  `email` varchar(120) NOT NULL,
  `password` varchar(255) NOT NULL,
  `avatar_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `headline`, `summary`, `email`, `password`, `avatar_path`) VALUES
(1, 'Olimjon Eliboev', 'Computer Science & Artificial Intelligence Student', 'I am a Computer Science and Artificial Intelligence student at Dong-eui University with a strong curiosity about technology and how things work behind the scenes.\r\n\r\nI enjoy exploring programming concepts, solving technical problems, building applications, and understanding the systems that power modern technology.\r\n\r\nThroughout my academic journey, I have explored different areas of computing, including programming, object-oriented design, data structures, web development, databases, and computer systems.\r\n\r\n', 'olimjoneliboyev15@gmail.com', '$2y$10$X6qNX.q71CQJisFVdhxJeOe8h9Wh5XA77ciySvU9FPFKKHecln8nK', 'uploads/avatar_b82b2e5521c461b9c5cc953f00f333c3.jpg');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `resume_entries`
--
ALTER TABLE `resume_entries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_resume_user` (`user_id`);

--
-- Indexes for table `skills`
--
ALTER TABLE `skills`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`category`,`skill_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `resume_entries`
--
ALTER TABLE `resume_entries`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `skills`
--
ALTER TABLE `skills`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `resume_entries`
--
ALTER TABLE `resume_entries`
  ADD CONSTRAINT `fk_resume_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `skills`
--
ALTER TABLE `skills`
  ADD CONSTRAINT `fk_skills_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
