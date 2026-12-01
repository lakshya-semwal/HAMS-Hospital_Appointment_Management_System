-- ======================================================================
-- Hospital Appointment Management System
-- Database: hospital_appointment_system
-- Engine:  MySQL 8.x / MariaDB 10.x (compatible with XAMPP)
-- Encoding: utf8mb4
-- ======================================================================

DROP DATABASE IF EXISTS `hospital_appointment_system`;
CREATE DATABASE `hospital_appointment_system`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE `hospital_appointment_system`;

-- ----------------------------------------------------------------------
-- users : central authentication table (admin / doctor / patient)
-- ----------------------------------------------------------------------
CREATE TABLE `users` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(120) NOT NULL,
    `email`      VARCHAR(150) NOT NULL,
    `phone`      VARCHAR(20)  DEFAULT NULL,
    `password`   VARCHAR(255) NOT NULL,
    `role`       ENUM('admin','doctor','patient') NOT NULL DEFAULT 'patient',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_users_email` (`email`),
    KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------
-- patients : profile extension for users with role = patient
-- ----------------------------------------------------------------------
CREATE TABLE `patients` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NOT NULL,
    `date_of_birth` DATE DEFAULT NULL,
    `gender`        ENUM('male','female','other') DEFAULT NULL,
    `address`       VARCHAR(255) DEFAULT NULL,
    `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_patients_user` (`user_id`),
    CONSTRAINT `fk_patients_user` FOREIGN KEY (`user_id`)
        REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------
-- doctors : profile extension for users with role = doctor
-- ----------------------------------------------------------------------
CREATE TABLE `doctors` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`          INT UNSIGNED NOT NULL,
    `specialization`   VARCHAR(120) NOT NULL,
    `qualification`    VARCHAR(150) DEFAULT NULL,
    `experience`       INT DEFAULT 0,
    `consultation_fee` DECIMAL(10,2) DEFAULT 0.00,
    `availability`     VARCHAR(255) DEFAULT NULL,
    `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_doctors_user` (`user_id`),
    KEY `idx_doctors_specialization` (`specialization`),
    CONSTRAINT `fk_doctors_user` FOREIGN KEY (`user_id`)
        REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------
-- appointments : booking records linking patients and doctors
-- ----------------------------------------------------------------------
CREATE TABLE `appointments` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `patient_id`       INT UNSIGNED NOT NULL,
    `doctor_id`        INT UNSIGNED NOT NULL,
    `appointment_date` DATE NOT NULL,
    `appointment_time` TIME NOT NULL,
    `reason`           VARCHAR(255) DEFAULT NULL,
    `status`           ENUM('Pending','Approved','Cancelled','Completed')
                       NOT NULL DEFAULT 'Pending',
    `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_appt_doctor_date` (`doctor_id`,`appointment_date`),
    KEY `idx_appt_patient` (`patient_id`),
    KEY `idx_appt_status` (`status`),
    UNIQUE KEY `uniq_appt_slot` (`doctor_id`,`appointment_date`,`appointment_time`),
    CONSTRAINT `fk_appt_patient` FOREIGN KEY (`patient_id`)
        REFERENCES `patients`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_appt_doctor` FOREIGN KEY (`doctor_id`)
        REFERENCES `doctors`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------
-- activity_logs : audit trail for every important action
-- ----------------------------------------------------------------------
CREATE TABLE `activity_logs` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED DEFAULT NULL,
    `action`     VARCHAR(50) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_logs_user` (`user_id`),
    KEY `idx_logs_action` (`action`),
    KEY `idx_logs_created` (`created_at`),
    CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`)
        REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================================================================
-- SAMPLE DATA
-- ------------------------------------------------------------------
-- Passwords used (plain text -> bcrypt hash via password_hash()):
--   Admin@123    -> admin@hospital.com
--   Doctor@123   -> doctor@hospital.com (and other doctors)
--   Patient@123  -> patient@hospital.com (and other patients)
-- The hashes below are real bcrypt hashes produced by PHP 8 password_hash()
-- using PASSWORD_DEFAULT. You can verify them with password_verify().
-- ======================================================================

-- ----------------------------------------------------------------------
-- USERS
-- ----------------------------------------------------------------------
-- All hashes below are real bcrypt hashes (PHP password_hash() / PASSWORD_DEFAULT).
-- password_verify() will accept them. Plain-text demo passwords are in README.md.
INSERT INTO `users` (`id`,`name`,`email`,`phone`,`password`,`role`) VALUES
(1,'System Administrator','admin@hospital.com','+919999999900','$2y$10$A/QOTb7zZpSVdZIYXfk8BeYgqrAwF2WfL7y1N4xZYoeGCkgp.WLmK','admin'),
(2,'Dr. Aarav Sharma','doctor@hospital.com','+919999999901','$2y$10$2vhNhK1K1MmOgg3aMunhD.qfG5bTWkUdRozlNR/ZpUfOUKmJPrKJG','doctor'),
(3,'Dr. Priya Verma','priya@hospital.com','+919999999902','$2y$10$uNYv/Nr0DU4r0chkyY25Qu8B.gdUBrwjUWb0uAnaoc8.N7f5ZPkSa','doctor'),
(4,'Dr. Rohan Mehta','rohan@hospital.com','+919999999903','$2y$10$jSi3UHPEFJZ/R0BCHhTAPetdIM9DpVq.GSEr5SUEzK9eykDYIfjD.','doctor'),
(5,'Dr. Sneha Iyer','sneha@hospital.com','+919999999904','$2y$10$an24lnjqekgZUCET7LilReOf7tVDkX5.4bfGwXFWt0Z2AUqkmrRE.','doctor'),
(6,'Rahul Patient','patient@hospital.com','+919999999905','$2y$10$.2SW3ayBtkR.BJdtOCgz6.NLaemleE8zspsr/i1xWXgqL638/NNZO','patient'),
(7,'Anita Desai','anita@example.com','+919999999906','$2y$10$IlOOzdlJTZJ69/WtwpvwIehSOs3TvT/sFIAS4R4GlfcTK5W7135Jm','patient'),
(8,'Vikram Singh','vikram@example.com','+919999999907','$2y$10$v34aWiSU2XFaXDbzCu2BruN4091tRvwVBeyh5vWDZckqg583pKea.','patient');

-- ----------------------------------------------------------------------
-- PATIENTS
-- ----------------------------------------------------------------------
INSERT INTO `patients` (`id`,`user_id`,`date_of_birth`,`gender`,`address`) VALUES
(1, 6, '1992-04-18', 'male',   '12 MG Road, Bengaluru'),
(2, 7, '1995-08-22', 'female', '45 Park Street, Kolkata'),
(3, 8, '1988-12-03', 'male',   '78 Marine Drive, Mumbai');

-- ----------------------------------------------------------------------
-- DOCTORS
-- ----------------------------------------------------------------------
INSERT INTO `doctors` (`id`,`user_id`,`specialization`,`qualification`,`experience`,`consultation_fee`,`availability`) VALUES
(1, 2, 'Cardiology',    'MBBS, MD (Cardiology)', 12, 800.00, 'Mon-Fri 09:00-14:00'),
(2, 3, 'Dermatology',   'MBBS, MD (Dermatology)', 8,  600.00, 'Mon-Sat 10:00-16:00'),
(3, 4, 'Orthopedics',   'MBBS, MS (Ortho)',       15, 900.00, 'Tue-Sun 11:00-17:00'),
(4, 5, 'Pediatrics',     'MBBS, MD (Pediatrics)', 6,  500.00, 'Mon-Fri 09:00-13:00');

-- ----------------------------------------------------------------------
-- APPOINTMENTS (sample, dated relative to project generation date)
-- ----------------------------------------------------------------------
INSERT INTO `appointments` (`id`,`patient_id`,`doctor_id`,`appointment_date`,`appointment_time`,`reason`,`status`) VALUES
(1, 1, 1, CURDATE() + INTERVAL 1 DAY, '10:00:00', 'Chest pain and shortness of breath', 'Pending'),
(2, 1, 2, CURDATE() + INTERVAL 2 DAY, '11:30:00', 'Persistent skin rash', 'Approved'),
(3, 2, 3, CURDATE(),                  '15:00:00', 'Knee pain after fall', 'Pending'),
(4, 2, 1, CURDATE() - INTERVAL 5 DAY, '09:30:00', 'Follow-up for blood pressure', 'Completed'),
(5, 3, 4, CURDATE() + INTERVAL 3 DAY, '12:00:00', 'Routine child vaccination', 'Approved'),
(6, 3, 2, CURDATE() - INTERVAL 10 DAY,'14:00:00', 'Acne treatment consultation', 'Cancelled');

-- ----------------------------------------------------------------------
-- ACTIVITY LOGS
-- ----------------------------------------------------------------------
INSERT INTO `activity_logs` (`user_id`,`action`,`description`,`ip_address`) VALUES
(1, 'LOGIN',              'Admin logged in successfully',                 '127.0.0.1'),
(2, 'LOGIN',              'Doctor logged in successfully',                 '127.0.0.1'),
(6, 'LOGIN',              'Patient logged in successfully',                '127.0.0.1'),
(6, 'BOOK_APPOINTMENT',   'Patient booked appointment with Dr. Aarav Sharma', '127.0.0.1'),
(6, 'BOOK_APPOINTMENT',   'Patient booked appointment with Dr. Priya Verma', '127.0.0.1'),
(2, 'APPROVE_APPOINTMENT','Doctor approved appointment #2',                 '127.0.0.1'),
(3, 'APPROVE_APPOINTMENT','Doctor approved appointment #5',                 '127.0.0.1'),
(2, 'CANCEL_APPOINTMENT', 'Doctor cancelled appointment #6',                '127.0.0.1'),
(2, 'LOGOUT',             'Doctor logged out',                              '127.0.0.1');

-- ----------------------------------------------------------------------
-- END OF DATABASE SCRIPT
-- ----------------------------------------------------------------------
