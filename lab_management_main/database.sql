-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 01, 2026 at 07:49 AM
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
-- Database: `lab_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `username`, `password`, `full_name`, `email`, `created_at`) VALUES
(1, 'admin', '240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9', 'Lab Administrator', 'atulkumar9113448758@gmail.com', '2026-05-12 09:25:05');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `batch_id` int(11) NOT NULL,
  `computer_id` int(11) DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('present','absent') NOT NULL DEFAULT 'absent',
  `marked_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `student_id` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `batch_id`, `computer_id`, `attendance_date`, `status`, `marked_at`, `student_id`) VALUES
(62, 9, 2, '2026-06-28', 'present', '2026-06-28 08:32:36', '310-21873'),
(63, 9, NULL, '2026-06-28', 'present', '2026-06-28 08:32:36', '310-22905'),
(65, 8, 3, '2026-06-28', 'present', '2026-06-28 08:33:09', '310-23335'),
(66, 8, 5, '2026-06-28', 'present', '2026-06-28 08:33:09', '310-23331'),
(67, 6, 6, '2026-06-28', 'present', '2026-06-28 08:33:23', '310-22623'),
(80, 9, 1, '2026-06-30', 'present', '2026-06-30 01:38:59', '310-21873'),
(81, 9, 2, '2026-06-30', 'present', '2026-06-30 01:38:59', '310-22905'),
(82, 8, 3, '2026-06-30', 'present', '2026-06-30 01:39:27', '310-23335'),
(83, 8, 4, '2026-06-30', 'present', '2026-06-30 01:39:27', '310-23331'),
(84, 6, 5, '2026-06-30', 'present', '2026-06-30 01:39:47', '310-22623'),
(86, 12, 20, '2026-07-01', 'present', '2026-07-01 05:32:23', '310-23336');

-- --------------------------------------------------------

--
-- Table structure for table `batches`
--

CREATE TABLE `batches` (
  `id` int(11) NOT NULL,
  `batch_name` varchar(100) NOT NULL,
  `course` varchar(100) NOT NULL,
  `semester` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `lab_day` varchar(100) DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `lab_room` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `batches`
--

INSERT INTO `batches` (`id`, `batch_name`, `course`, `semester`, `created_at`, `lab_day`, `start_time`, `end_time`, `lab_room`) VALUES
(6, 'MCA 2', 'bca', '2nd Semester', '2026-06-01 14:07:37', 'Tuesday', '14:30:00', '17:00:00', '1'),
(8, 'MCA 1st Sem', 'bca', '2nd Semester', '2026-06-01 14:19:32', 'Thursday', '05:00:00', '07:00:00', '1'),
(9, 'BCA b-1', '', '6th Semester', '2026-06-19 00:37:15', NULL, NULL, NULL, NULL),
(10, 'MCA 1st Sem12', '', '3rd Semester', '2026-06-28 08:35:08', NULL, NULL, NULL, NULL),
(12, 'bca b1', '', '6th Semester', '2026-06-30 06:26:58', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `batch_schedules`
--

CREATE TABLE `batch_schedules` (
  `id` int(11) NOT NULL,
  `batch_id` int(11) NOT NULL,
  `lab_day` varchar(20) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `lab_room` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `batch_schedules`
--

INSERT INTO `batch_schedules` (`id`, `batch_id`, `lab_day`, `start_time`, `end_time`, `lab_room`) VALUES
(5, 6, 'Friday', '09:00:00', '12:00:00', '1'),
(36, 9, 'Monday', '08:30:00', '10:30:00', '1'),
(37, 9, 'Tuesday', '08:30:00', '10:30:00', '1'),
(38, 9, 'Wednesday', '08:30:00', '10:30:00', '1'),
(39, 9, 'Thursday', '08:30:00', '10:30:00', ''),
(40, 9, 'Friday', '08:30:00', '10:30:00', ''),
(41, 9, 'Saturday', '08:30:00', '10:30:00', ''),
(42, 8, 'Monday', '08:30:00', '10:30:00', ''),
(43, 8, 'Tuesday', '08:30:00', '10:30:00', ''),
(44, 8, 'Wednesday', '08:30:00', '10:30:00', ''),
(45, 8, 'Thursday', '08:30:00', '10:30:00', ''),
(46, 8, 'Friday', '08:30:00', '10:30:00', ''),
(47, 8, 'Saturday', '08:30:00', '10:30:00', ''),
(48, 10, 'Monday', '08:30:00', '10:30:00', ''),
(54, 12, 'Tuesday', '10:30:00', '12:30:00', '1'),
(55, 12, 'Monday', '08:30:00', '10:30:00', '');

-- --------------------------------------------------------

--
-- Table structure for table `computers`
--

CREATE TABLE `computers` (
  `id` int(11) NOT NULL,
  `pc_number` varchar(20) NOT NULL,
  `status` enum('working','maintenance','not_working') DEFAULT 'working',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `registration_token` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `computers`
--

INSERT INTO `computers` (`id`, `pc_number`, `status`, `created_at`, `registration_token`) VALUES
(1, 'PC-01', 'working', '2026-05-12 09:25:06', NULL),
(2, 'PC-02', 'working', '2026-05-12 09:25:06', NULL),
(3, 'PC-03', 'working', '2026-05-12 09:25:06', NULL),
(4, 'PC-04', 'working', '2026-05-12 09:25:06', NULL),
(5, 'PC-05', 'working', '2026-05-12 09:25:06', NULL),
(6, 'PC-06', 'working', '2026-05-12 09:25:06', NULL),
(7, 'PC-07', 'working', '2026-05-12 09:25:06', NULL),
(8, 'PC-08', 'working', '2026-05-12 09:25:06', NULL),
(9, 'PC-09', 'working', '2026-05-12 09:25:06', NULL),
(10, 'PC-10', 'working', '2026-05-12 09:25:06', NULL),
(11, 'PC-11', 'working', '2026-05-12 09:25:06', NULL),
(12, 'PC-12', 'working', '2026-05-12 09:25:06', NULL),
(13, 'PC-13', 'working', '2026-05-12 09:25:06', NULL),
(14, 'PC-14', 'maintenance', '2026-05-12 09:25:06', NULL),
(15, 'PC-15', 'not_working', '2026-05-12 09:25:06', NULL),
(16, 'PC-16', 'working', '2026-05-12 09:25:06', NULL),
(17, 'PC-17', 'working', '2026-05-12 09:25:06', NULL),
(18, 'PC-18', 'working', '2026-05-12 09:25:06', NULL),
(19, 'PC-19', 'working', '2026-05-12 09:25:06', NULL),
(20, 'PC-20', 'working', '2026-05-12 09:25:06', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `user_type` varchar(50) NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `expiry` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `name` varchar(100) NOT NULL,
  `course` varchar(100) NOT NULL,
  `batch_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `attendance_percentage` decimal(5,2) DEFAULT 0.00,
  `face_registered` tinyint(1) NOT NULL DEFAULT 0,
  `face_descriptor` longtext DEFAULT NULL,
  `student_id` varchar(30) NOT NULL,
  `class_roll_no` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`name`, `course`, `batch_id`, `created_at`, `email`, `password`, `attendance_percentage`, `face_registered`, `face_descriptor`, `student_id`, `class_roll_no`) VALUES
('Vikash Kumar', 'bca', 9, '2026-06-22 04:29:59', 'vikashraj21783@gmail.com', 'e20383708e67d5f9bf1c03944bf191d1d5bee069e05d9dff453cbfdbcb37de02', 100.00, 1, '[-0.1418275684118271,0.08885204046964645,0.07260238379240036,-0.003952946048229933,0.062136806547641754,-0.08977219462394714,0.017525918781757355,-0.04405466094613075,0.1993427574634552,-0.09304138273000717,0.2652711570262909,0.004788296762853861,-0.11432936787605286,-0.09373846650123596,0.0047208690084517,0.10848117619752884,-0.18821004033088684,-0.14706838130950928,-0.06423205882310867,-0.15977679193019867,0.0160357765853405,0.028657637536525726,-0.007262102793902159,0.04217083379626274,-0.16427744925022125,-0.2593638002872467,-0.07652129977941513,-0.20407235622406006,-0.013458569534122944,-0.022991783916950226,0.10237131267786026,0.006978645920753479,-0.15767918527126312,0.013318878598511219,-0.010765801183879375,0.06337946653366089,0.028108274564146996,0.03900454193353653,0.20346154272556305,0.014508425258100033,-0.11044937372207642,-0.04862050712108612,-0.0195725429803133,0.3262955844402313,0.10447242110967636,0.00905588548630476,-0.00408609164878726,-0.014735335484147072,0.08302623778581619,-0.2211843729019165,0.05973276495933533,0.10390125960111618,0.17604878544807434,0.08429054170846939,0.06257695704698563,-0.10488064587116241,0.04682217538356781,-0.0019099630881100893,-0.19304224848747253,0.04771611467003822,0.020919401198625565,-0.11948110908269882,-0.061996497213840485,-0.04135648533701897,0.30485472083091736,0.11164941638708115,-0.13288605213165283,-0.09442317485809326,0.1546529084444046,-0.13254551589488983,-0.059603143483400345,0.12649483978748322,-0.06902163475751877,-0.14839400351047516,-0.2954237461090088,0.07292978465557098,0.4626482129096985,0.09967433661222458,-0.18257640302181244,0.04928801953792572,-0.1655072122812271,0.00017994458903558552,0.027163533493876457,0.04691150784492493,-0.12150663137435913,0.08718833327293396,-0.09598065167665482,0.014536072500050068,0.17777247726917267,-0.019257238134741783,-0.12098978459835052,0.1253320425748825,-0.051540806889534,0.0445505790412426,0.023855706676840782,-0.053563714027404785,0.005769403651356697,-0.023893864825367928,-0.04551452398300171,0.009483953937888145,0.017561888322234154,-0.08638011664152145,-0.03547295182943344,-0.005558451637625694,-0.21002385020256042,0.16262316703796387,0.04600851237773895,-0.05425657704472542,-0.04125627875328064,0.134735107421875,-0.12888100743293762,-0.020582260563969612,0.18720875680446625,-0.309427946805954,0.2152198851108551,0.13970591127872467,0.02417440339922905,0.22610671818256378,0.01709105633199215,0.09627390652894974,-0.11862491071224213,-0.027627812698483467,-0.10737115144729614,-0.06866733729839325,0.022858304902911186,0.007704460062086582,0.11762194335460663,0.061364464461803436]', '310-21873', 'A-51'),
('Ravi Shankar', 'bca', 6, '2026-06-28 08:30:17', 'admin12@gmail.com', '5097ed66d565e275f639b4364f558027cbcfdc9faa1cc0cd45071afd2b7dbc60', 100.00, 0, NULL, '310-22623', 'A-4'),
('vikky', 'bca', 9, '2026-06-28 08:28:40', 'admin@gmail.com', '5097ed66d565e275f639b4364f558027cbcfdc9faa1cc0cd45071afd2b7dbc60', 100.00, 0, NULL, '310-22905', 'A-1'),
('Radha', 'bca', 8, '2026-06-28 08:12:28', 'Radha@gmail.com', '5097ed66d565e275f639b4364f558027cbcfdc9faa1cc0cd45071afd2b7dbc60', 100.00, 0, NULL, '310-23331', 'A-42'),
('mohan', 'bca', 8, '2026-06-28 08:01:17', 'sdflsf@gmail.com', 'd3f04e0217eaaf85574a69e048b2f47c593e38b578825e044a62698000d1e6c4', 100.00, 0, NULL, '310-23335', 'A-41'),
('Ravi Shankar', 'bca', 12, '2026-06-30 06:28:06', 'ravi@gmail.com', 'f4e51685bd78fcda09eac424261a81f3a2cc2595fd2290f7f5784f4f03fe9807', 100.00, 1, '[-0.13189764320850372,0.17148882150650024,0.0599185973405838,-0.01376083493232727,-0.053589776158332825,-0.04187002405524254,-0.011874914169311523,-0.08707290887832642,0.19902747869491577,-0.05011378601193428,0.2789287865161896,-0.0076133557595312595,-0.1716659665107727,-0.13418103754520416,-0.007257636170834303,0.05682707950472832,-0.16796573996543884,-0.13039688766002655,-0.0047939373180270195,-0.04170190542936325,0.12789751589298248,-0.0009428141638636589,0.05512331798672676,0.0464351661503315,-0.19818302989006042,-0.30658724904060364,-0.0567309632897377,-0.06892934441566467,0.0729113444685936,-0.1434265673160553,-0.04600762948393822,0.02174796722829342,-0.2639425992965698,-0.06689935177564621,-0.053052980452775955,0.10646671801805496,-0.01732015237212181,-0.02086798846721649,0.14490510523319244,-0.01060565747320652,-0.1631590574979782,-0.08666594326496124,-0.0018263906240463257,0.2614518404006958,0.17707087099552155,-0.022199906408786774,0.009391901083290577,-0.09510894119739532,0.025950172916054726,-0.19180485606193542,0.04733101651072502,0.17634056508541107,0.06337893754243851,0.07079783827066422,0.029767828062176704,-0.1287868469953537,-0.007793512661010027,0.027382712811231613,-0.10756576061248779,0.018259398639202118,0.024330314248800278,-0.06191892549395561,-0.021721575409173965,-0.025757450610399246,0.21583811938762665,0.034599676728248596,-0.05358591303229332,-0.15551090240478516,0.10732626914978027,-0.11047198623418808,-0.05390896648168564,0.165011465549469,-0.07433870434761047,-0.20493145287036896,-0.2777395248413086,0.0626620501279831,0.4154210090637207,0.08588522672653198,-0.1917053461074829,0.07890818268060684,-0.15700003504753113,-0.08508944511413574,0.07865852117538452,0.05735659971833229,-0.041188906878232956,0.12067446112632751,-0.1890357881784439,0.1236540675163269,0.21907271444797516,-0.06907108426094055,-0.042232342064380646,0.18788383901119232,0.00925376545637846,0.04591822251677513,0.07034792006015778,0.05385616049170494,-0.07761005312204361,0.07674821466207504,-0.1444465070962906,-0.04343464598059654,0.10919550806283951,-0.059658683836460114,-0.059058547019958496,0.09198904782533646,-0.16469413042068481,0.11270308494567871,0.08921917527914047,-0.0709250345826149,-0.02745329588651657,-0.07121382653713226,-0.12951143085956573,-0.0673249214887619,0.12696294486522675,-0.2814578711986542,0.20555441081523895,0.14128240942955017,0.04761539027094841,0.19222021102905273,0.06904175132513046,0.06286586821079254,0.011651610024273396,-0.0625305101275444,-0.0533498078584671,0.001589321531355381,0.04528765380382538,-0.019696732982993126,0.06513474136590958,-0.008748296648263931]', '310-23336', 'B-15');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attendance` (`student_id`,`attendance_date`),
  ADD UNIQUE KEY `unique_pc_date` (`computer_id`,`attendance_date`),
  ADD KEY `batch_id` (`batch_id`);

--
-- Indexes for table `batches`
--
ALTER TABLE `batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `batch_schedules`
--
ALTER TABLE `batch_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `batch_id` (`batch_id`);

--
-- Indexes for table `computers`
--
ALTER TABLE `computers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pc_number` (`pc_number`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD KEY `batch_id` (`batch_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=87;

--
-- AUTO_INCREMENT for table `batches`
--
ALTER TABLE `batches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `batch_schedules`
--
ALTER TABLE `batch_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT for table `computers`
--
ALTER TABLE `computers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_ibfk_3` FOREIGN KEY (`computer_id`) REFERENCES `computers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `batch_schedules`
--
ALTER TABLE `batch_schedules`
  ADD CONSTRAINT `batch_schedules_ibfk_1` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
