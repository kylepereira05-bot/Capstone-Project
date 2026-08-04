-- =====================================================
-- DATABASE UPGRADES FOR NANA'S PLACE RESORT
-- Add Services, Multiple Bookings, and Admin Approval
-- =====================================================

-- 1. Create Services Table
CREATE TABLE IF NOT EXISTS `services` (
  `service_id` INT(11) NOT NULL AUTO_INCREMENT,
  `service_name` VARCHAR(100) NOT NULL,
  `service_category` ENUM('Meals', 'Beverages', 'Activities', 'Extras') NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10,2) NOT NULL,
  `image_path` VARCHAR(255),
  `status` ENUM('Available', 'Unavailable') NOT NULL DEFAULT 'Available',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`service_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Create Booking Services Junction Table
CREATE TABLE IF NOT EXISTS `booking_services` (
  `booking_service_id` INT(11) NOT NULL AUTO_INCREMENT,
  `res_id` INT(11) NOT NULL,
  `service_id` INT(11) NOT NULL,
  `quantity` INT(11) NOT NULL DEFAULT 1,
  `price_at_booking` DECIMAL(10,2) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`booking_service_id`),
  CONSTRAINT `fk_bs_res` FOREIGN KEY (`res_id`) REFERENCES `reservations` (`res_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bs_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON DELETE NO ACTION ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Create Extended Stay Table
CREATE TABLE IF NOT EXISTS `extended_stays` (
  `extend_id` INT(11) NOT NULL AUTO_INCREMENT,
  `res_id` INT(11) NOT NULL,
  `original_checkout` DATE NOT NULL,
  `new_checkout` DATE NOT NULL,
  `additional_nights` INT(11) NOT NULL,
  `additional_cost` DECIMAL(10,2) NOT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `processed_at` TIMESTAMP NULL,
  `processed_by` INT(11) NULL,
  PRIMARY KEY (`extend_id`),
  CONSTRAINT `fk_ext_res` FOREIGN KEY (`res_id`) REFERENCES `reservations` (`res_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ext_staff` FOREIGN KEY (`processed_by`) REFERENCES `staff` (`staff_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Alter Reservations Table - Add approval workflow
ALTER TABLE `reservations` ADD COLUMN `reservation_status` ENUM('Pending', 'Approved', 'Rejected', 'Checked-in', 'Checked-out', 'Cancelled') DEFAULT 'Pending' AFTER `status`;
ALTER TABLE `reservations` ADD COLUMN `approved_at` TIMESTAMP NULL AFTER `reservation_status`;
ALTER TABLE `reservations` ADD COLUMN `approval_notes` TEXT NULL AFTER `approved_at`;
ALTER TABLE `reservations` ADD COLUMN `total_cost` DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER `approval_notes`;

-- 5. Alter Payments Table - Link to approval workflow
ALTER TABLE `payments` ADD COLUMN `approval_required` TINYINT(1) NOT NULL DEFAULT 1 AFTER `payment_status`;
ALTER TABLE `payments` ADD COLUMN `payment_approved_at` TIMESTAMP NULL AFTER `approval_required`;
ALTER TABLE `payments` ADD COLUMN `approved_by_staff` INT(11) NULL AFTER `payment_approved_at`;

-- 6. Add Foreign Key for payments approval
ALTER TABLE `payments` ADD CONSTRAINT `fk_pay_approval_staff` 
FOREIGN KEY (`approved_by_staff`) REFERENCES `staff` (`staff_id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- 7. Insert Sample Services
INSERT INTO `services` (`service_name`, `service_category`, `description`, `price`, `status`) VALUES
('Breakfast Buffet', 'Meals', 'Complimentary morning breakfast for 2', 500.00, 'Available'),
('Dinner Pack', 'Meals', 'Complete dinner package for 2 persons', 800.00, 'Available'),
('Fresh Juice Set', 'Beverages', 'Assorted fresh tropical juices (6 glasses)', 300.00, 'Available'),
('Coffee & Tea Service', 'Beverages', 'Afternoon tea and coffee service', 250.00, 'Available'),
('Island Hopping Tour', 'Activities', 'Full day guided island tour for 2', 2000.00, 'Available'),
('Beach Volleyball', 'Activities', 'Organized beach activities (2 hours)', 600.00, 'Available'),
('Room Spa Treatment', 'Extras', 'In-room massage and spa service', 1500.00, 'Available'),
('Late Checkout', 'Extras', 'Extra 4 hours checkout extension', 400.00, 'Available');

-- 8. Create Current Guests View
CREATE OR REPLACE VIEW `current_guests` AS
SELECT 
    r.res_id,
    c.fullname,
    c.contact_number,
    a.room_type,
    r.check_in,
    r.check_out,
    r.reservation_status,
    DATEDIFF(r.check_out, r.check_in) as nights,
    r.total_cost
FROM reservations r
JOIN customers c ON r.customer_id = c.customer_id
JOIN accommodations a ON r.room_id = a.room_id
WHERE r.reservation_status IN ('Approved', 'Checked-in')
AND r.check_in <= CURDATE()
AND r.check_out >= CURDATE()
ORDER BY r.check_in DESC;

-- 9. Create Occupancy View
CREATE OR REPLACE VIEW `daily_occupancy` AS
SELECT 
    CURDATE() as occupancy_date,
    COUNT(DISTINCT r.room_id) as occupied_rooms,
    (SELECT COUNT(*) FROM accommodations) as total_rooms,
    ROUND(COUNT(DISTINCT r.room_id) / (SELECT COUNT(*) FROM accommodations) * 100, 2) as occupancy_percentage
FROM reservations r
WHERE r.reservation_status IN ('Approved', 'Checked-in')
AND r.check_in <= CURDATE()
AND r.check_out > CURDATE();
