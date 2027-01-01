CREATE DATABASE IF NOT EXISTS blood_donor_register
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE blood_donor_register;

CREATE TABLE IF NOT EXISTS donors (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    blood_group ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    phone VARCHAR(11) NOT NULL,
    city VARCHAR(100) NOT NULL,
    last_donation DATE NOT NULL
) ENGINE=InnoDB;
