-- Eventre Event Management Database Schema
-- Compatible with MySQL 8 / MariaDB (XAMPP)

CREATE DATABASE IF NOT EXISTS eventre_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE eventre_db;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    country VARCHAR(80) NOT NULL DEFAULT 'Sri Lanka',
    address VARCHAR(255) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    avatar VARCHAR(255) NOT NULL DEFAULT 'images/speakers/speaker-thumb-one.jpg',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role (role),
    INDEX idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Event Categories Table
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    slug VARCHAR(80) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Events Table
CREATE TABLE IF NOT EXISTS events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    highlights TEXT DEFAULT NULL,
    event_date DATE NOT NULL,
    event_time TIME NOT NULL,
    location VARCHAR(180) NOT NULL,
    image_path VARCHAR(255) NOT NULL DEFAULT 'images/gallery/gallery-less-one.jpg',
    vip_price DECIMAL(10, 2) NOT NULL DEFAULT 5000.00,
    standard_price DECIMAL(10, 2) NOT NULL DEFAULT 2500.00,
    general_price DECIMAL(10, 2) NOT NULL DEFAULT 1500.00,
    total_tickets INT UNSIGNED NOT NULL DEFAULT 100,
    available_tickets INT UNSIGNED NOT NULL DEFAULT 100,
    status ENUM('upcoming', 'completed', 'cancelled') NOT NULL DEFAULT 'upcoming',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_events_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_events_date_status (event_date, status),
    INDEX idx_events_featured (is_featured)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Bookings Table
CREATE TABLE IF NOT EXISTS bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_code VARCHAR(30) NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    event_id INT UNSIGNED NOT NULL,
    attendee_name VARCHAR(120) NOT NULL,
    attendee_email VARCHAR(150) NOT NULL,
    attendee_phone VARCHAR(20) NOT NULL,
    country VARCHAR(80) NOT NULL DEFAULT 'Sri Lanka',
    address VARCHAR(255) NOT NULL,
    ticket_type ENUM('VIP', 'Standard', 'General') NOT NULL DEFAULT 'Standard',
    unit_price DECIMAL(10, 2) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    booking_fee DECIMAL(10, 2) NOT NULL DEFAULT 200.00,
    total_amount DECIMAL(10, 2) NOT NULL,
    booking_status ENUM('pending', 'confirmed', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_bookings_event
        FOREIGN KEY (event_id) REFERENCES events(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_bookings_user (user_id),
    INDEX idx_bookings_event (event_id),
    INDEX idx_bookings_status (booking_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Payments Table (NEVER stores card numbers, CVV, or expiry dates)
CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_code VARCHAR(30) NOT NULL UNIQUE,
    booking_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    payment_method ENUM('card', 'bank', 'cash') NOT NULL,
    transaction_ref VARCHAR(80) DEFAULT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
    paid_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_payments_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_payments_booking (booking_id),
    INDEX idx_payments_user (user_id),
    INDEX idx_payments_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tickets Table
CREATE TABLE IF NOT EXISTS tickets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ticket_code VARCHAR(30) NOT NULL UNIQUE,
    booking_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    event_id INT UNSIGNED NOT NULL,
    ticket_type ENUM('VIP', 'Standard', 'General') NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    ticket_status ENUM('active', 'used', 'cancelled') NOT NULL DEFAULT 'active',
    issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tickets_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_tickets_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_tickets_event
        FOREIGN KEY (event_id) REFERENCES events(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_tickets_user (user_id),
    INDEX idx_tickets_booking (booking_id),
    INDEX idx_tickets_status (ticket_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Contact Messages Table
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'read') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Newsletter Subscribers Table
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Password Resets Table
CREATE TABLE IF NOT EXISTS password_resets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_resets_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Site Settings Table
CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Safe Default Seed Data (INSERT IGNORE preserves any existing records)
INSERT IGNORE INTO categories (name, slug, description) VALUES
('Music & Concerts', 'music-concerts', 'Live concerts, music festivals, and cultural shows'),
('Technology & AI', 'technology-ai', 'Tech conferences, developer summits, and hackathons'),
('Business & Leadership', 'business-leadership', 'Executive summits, networking, and entrepreneurship'),
('Workshops & Training', 'workshops-training', 'Hands-on bootcamps and professional masterclasses'),
('Culture & Arts', 'culture-arts', 'Exhibitions, design showcases, and community festivals');

INSERT IGNORE INTO users (full_name, email, phone, country, address, password_hash, role, status, avatar) VALUES
('System Administrator', 'admin@eventre.lk', '0771000001', 'Sri Lanka', 'Colombo 01, Sri Lanka', '$2y$10$y1Qm1pIzv.8L2NfX3HXMkOWRQ2LineiQRNapLEAY6DE/Lll8qqgHa', 'admin', 'active', 'images/speakers/speaker-thumb-one.jpg'),
('Kasun Perera', 'user@eventre.lk', '0771234567', 'Sri Lanka', '45 Galle Road, Colombo 03', '$2y$10$Dvoa64Sni8PAkT8F1Am1TeUzyaaF9BiYdrA9ERyPWTva0MDDpqeSy', 'user', 'active', 'images/speakers/speaker-thumb-two.jpg');

INSERT IGNORE INTO events (category_id, title, slug, description, highlights, event_date, event_time, location, image_path, vip_price, standard_price, general_price, total_tickets, available_tickets, status, is_featured)
SELECT c.id, 'Music Festival 2027', 'music-festival-2027',
       'Join Sri Lanka\'s premier outdoor music experience featuring live bands, electronic headliners, curated food stalls, and immersive stage lighting under the Colombo skyline.',
       'Live Music Performances\nSpecial Guest Artists\nArtisan Food & Beverage Zone\nVIP Lounge & Backstage Meet',
       '2027-01-20', '18:00:00', 'Galle Face Green, Colombo, Sri Lanka', 'images/gallery/gallery-less-one.jpg',
       5000.00, 2500.00, 1500.00, 300, 245, 'upcoming', 1
FROM categories c WHERE c.slug = 'music-concerts';

INSERT IGNORE INTO events (category_id, title, slug, description, highlights, event_date, event_time, location, image_path, vip_price, standard_price, general_price, total_tickets, available_tickets, status, is_featured)
SELECT c.id, 'Technology Conference 2027', 'technology-conference-2027',
       'Explore cloud architecture, applied AI, cybersecurity, and modern full-stack engineering with industry leaders and founders from across South Asia.',
       'Keynote AI & Cloud Sessions\nInteractive Developer Labs\nStartup Showcase & Pitch Arena\nNetworking Lunch & Certificates',
       '2027-02-15', '09:30:00', 'Jaffna Cultural Hall, Jaffna, Sri Lanka', 'images/gallery/gallery-less-two.jpg',
       6000.00, 3000.00, 1800.00, 250, 210, 'upcoming', 1
FROM categories c WHERE c.slug = 'technology-ai';

INSERT IGNORE INTO events (category_id, title, slug, description, highlights, event_date, event_time, location, image_path, vip_price, standard_price, general_price, total_tickets, available_tickets, status, is_featured)
SELECT c.id, 'Business Summit 2027', 'business-summit-2027',
       'Connect with executives, investors, and entrepreneurs at a full-day summit focused on sustainable growth, digital commerce, and regional expansion.',
       'Executive Panel Discussions\nInvestor Matchmaking Lounge\nGrowth Strategy Masterclasses\nGala Networking Reception',
       '2027-03-10', '09:00:00', 'Earl\'s Regency, Kandy, Sri Lanka', 'images/gallery/gallery-less-three.jpg',
       4500.00, 2000.00, 1200.00, 200, 175, 'upcoming', 1
FROM categories c WHERE c.slug = 'business-leadership';

INSERT IGNORE INTO events (category_id, title, slug, description, highlights, event_date, event_time, location, image_path, vip_price, standard_price, general_price, total_tickets, available_tickets, status, is_featured)
SELECT c.id, 'Full-Stack Web Bootcamp', 'full-stack-web-bootcamp',
       'An intensive hands-on workshop covering PHP, MySQL, secure authentication, and responsive UI engineering for aspiring and practicing developers.',
       'Hands-On Coding Labs\nDatabase Design Clinic\nLive Project Code Review\nCompletion Certificate',
       '2027-04-05', '10:00:00', 'BMICH, Colombo 07, Sri Lanka', 'images/gallery/gallery-less-four.jpg',
       4000.00, 2200.00, 1500.00, 120, 98, 'upcoming', 0
FROM categories c WHERE c.slug = 'workshops-training';

INSERT IGNORE INTO events (category_id, title, slug, description, highlights, event_date, event_time, location, image_path, vip_price, standard_price, general_price, total_tickets, available_tickets, status, is_featured)
SELECT c.id, 'Colombo Design & Arts Expo', 'colombo-design-arts-expo',
       'Celebrate contemporary Sri Lankan visual arts, digital design, photography galleries, and creative talks in a weekend exhibition.',
       'Curated Art Galleries\nLive Illustration Studio\nCreator Talks & Q&A\nEvening Acoustic Sessions',
       '2027-05-12', '11:00:00', 'Nelum Pokuna Precinct, Colombo, Sri Lanka', 'images/gallery/gallery-less-five.jpg',
       3500.00, 1800.00, 1000.00, 180, 160, 'upcoming', 0
FROM categories c WHERE c.slug = 'culture-arts';

INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES
('site_name', 'Eventre'),
('site_tagline', 'Your Events, Your Experiences.'),
('contact_email', 'info@eventre.lk'),
('contact_phone', '0112345678'),
('contact_address', 'BMICH Convention Precinct, Bauddhaloka Mawatha, Colombo 07, Sri Lanka'),
('booking_fee', '200'),
('currency', 'LKR'),
('enable_card', '1'),
('enable_bank', '1'),
('enable_cash', '1'),
('bank_name', 'Commercial Bank of Ceylon'),
('bank_account_name', 'Eventre Events (Pvt) Ltd'),
('bank_account_number', '1000456789'),
('bank_branch', 'Colombo Fort');
