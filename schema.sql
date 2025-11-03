CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','superadmin') NOT NULL,
  `is_suspended` tinyint(1) NOT NULL DEFAULT 0,
  `date_added` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
); ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) NOT NULL,
  `added_by` int(11) DEFAULT NULL,
  `date_added` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `added_by` (`added_by`)
); ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_amount` decimal(10,2) NOT NULL,
  `change_amount` decimal(10,2) NOT NULL,
  `cashier_id` int(11) DEFAULT NULL,
  `date_added` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `cashier_id` (`cashier_id`)
); ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `price_per_item` decimal(10,2) NOT NULL,
  `date_added` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`)
); ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `users` (`username`, `password`, `role`) VALUES
('superadmin', 'superpass', 'superadmin');

INSERT INTO `products` (`name`, `price`, `image`, `added_by`) VALUES
('Bloom House Brew', 120.00, '1.png', (SELECT id FROM users WHERE username = 'superadmin')),
('Rose Vanilla Latte', 120.00, '2.png', (SELECT id FROM users WHERE username = 'superadmin')),
('Mocha Noir', 140.00, '3.png', (SELECT id FROM users WHERE username = 'superadmin')),
('Cold Brew Citrus Twist', 140.00, '4.png', (SELECT id FROM users WHERE username = 'superadmin')),
('Lavender Honey Latte', 150.00, '5.png', (SELECT id FROM users WHERE username = 'superadmin')),
('Coconut Cream Iced Latte', 150.00, '6.png', (SELECT id FROM users WHERE username = 'superadmin')),
('Spiced Cardamom Cappuccino', 180.00, '7.png', (SELECT id FROM users WHERE username = 'superadmin')),
('Golden Maple Cortado', 180.00, '8.png', (SELECT id FROM users WHERE username = 'superadmin'));