<?php
/**
 * Idempotent Database Seeder
 * Inserts default categories, events, settings, and demo accounts if they do not already exist.
 * Safe to run multiple times without overwriting existing records.
 */

require_once __DIR__ . '/../config/db.php';

function seed_database(): void
{
    $pdo = db();

    // 1. Seed Categories
    $categories = [
        ['Music & Concerts', 'music-concerts', 'Live concerts, music festivals, and cultural shows'],
        ['Technology & AI', 'technology-ai', 'Tech conferences, developer summits, and hackathons'],
        ['Business & Leadership', 'business-leadership', 'Executive summits, networking, and entrepreneurship'],
        ['Workshops & Training', 'workshops-training', 'Hands-on bootcamps and professional masterclasses'],
        ['Culture & Arts', 'culture-arts', 'Exhibitions, design showcases, and community festivals'],
    ];

    $catStmt = $pdo->prepare(
        'INSERT IGNORE INTO categories (name, slug, description) VALUES (?, ?, ?)'
    );
    foreach ($categories as $cat) {
        $catStmt->execute($cat);
    }

    // Fetch category map
    $catMap = [];
    foreach ($pdo->query('SELECT id, slug FROM categories') as $row) {
        $catMap[$row['slug']] = (int) $row['id'];
    }

    // 2. Seed Users (Admin + Demo User) using secure password_hash()
    $userStmt = $pdo->prepare(
        'INSERT IGNORE INTO users (full_name, email, phone, country, address, password_hash, role, status, avatar)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $userStmt->execute([
        'System Administrator',
        'admin@eventre.lk',
        '0771000001',
        'Sri Lanka',
        'Colombo 01, Sri Lanka',
        password_hash('Admin@1234', PASSWORD_DEFAULT),
        'admin',
        'active',
        'images/speakers/speaker-thumb-one.jpg',
    ]);

    $userStmt->execute([
        'Kasun Perera',
        'user@eventre.lk',
        '0771234567',
        'Sri Lanka',
        '45 Galle Road, Colombo 03',
        password_hash('User@1234', PASSWORD_DEFAULT),
        'user',
        'active',
        'images/speakers/speaker-thumb-two.jpg',
    ]);

    // 3. Seed Events
    $events = [
        [
            'category_id' => $catMap['music-concerts'],
            'title' => 'Music Festival 2027',
            'slug' => 'music-festival-2027',
            'description' => 'Join Sri Lanka\'s premier outdoor music experience featuring live bands, electronic headliners, curated food stalls, and immersive stage lighting under the Colombo skyline.',
            'highlights' => "Live Music Performances\nSpecial Guest Artists\nArtisan Food & Beverage Zone\nVIP Lounge & Backstage Meet",
            'event_date' => '2027-01-20',
            'event_time' => '18:00:00',
            'location' => 'Galle Face Green, Colombo, Sri Lanka',
            'image_path' => 'images/gallery/gallery-less-one.jpg',
            'vip_price' => 5000.00,
            'standard_price' => 2500.00,
            'general_price' => 1500.00,
            'total_tickets' => 300,
            'available_tickets' => 245,
            'status' => 'upcoming',
            'is_featured' => 1,
        ],
        [
            'category_id' => $catMap['technology-ai'],
            'title' => 'Technology Conference 2027',
            'slug' => 'technology-conference-2027',
            'description' => 'Explore cloud architecture, applied AI, cybersecurity, and modern full-stack engineering with industry leaders and founders from across South Asia.',
            'highlights' => "Keynote AI & Cloud Sessions\nInteractive Developer Labs\nStartup Showcase & Pitch Arena\nNetworking Lunch & Certificates",
            'event_date' => '2027-02-15',
            'event_time' => '09:30:00',
            'location' => 'Jaffna Cultural Hall, Jaffna, Sri Lanka',
            'image_path' => 'images/gallery/gallery-less-two.jpg',
            'vip_price' => 6000.00,
            'standard_price' => 3000.00,
            'general_price' => 1800.00,
            'total_tickets' => 250,
            'available_tickets' => 210,
            'status' => 'upcoming',
            'is_featured' => 1,
        ],
        [
            'category_id' => $catMap['business-leadership'],
            'title' => 'Business Summit 2027',
            'slug' => 'business-summit-2027',
            'description' => 'Connect with executives, investors, and entrepreneurs at a full-day summit focused on sustainable growth, digital commerce, and regional expansion.',
            'highlights' => "Executive Panel Discussions\nInvestor Matchmaking Lounge\nGrowth Strategy Masterclasses\nGala Networking Reception",
            'event_date' => '2027-03-10',
            'event_time' => '09:00:00',
            'location' => 'Earl\'s Regency, Kandy, Sri Lanka',
            'image_path' => 'images/gallery/gallery-less-three.jpg',
            'vip_price' => 4500.00,
            'standard_price' => 2000.00,
            'general_price' => 1200.00,
            'total_tickets' => 200,
            'available_tickets' => 175,
            'status' => 'upcoming',
            'is_featured' => 1,
        ],
        [
            'category_id' => $catMap['workshops-training'],
            'title' => 'Full-Stack Web Bootcamp',
            'slug' => 'full-stack-web-bootcamp',
            'description' => 'An intensive hands-on workshop covering PHP, MySQL, secure authentication, and responsive UI engineering for aspiring and practicing developers.',
            'highlights' => "Hands-On Coding Labs\nDatabase Design Clinic\nLive Project Code Review\nCompletion Certificate",
            'event_date' => '2027-04-05',
            'event_time' => '10:00:00',
            'location' => 'BMICH, Colombo 07, Sri Lanka',
            'image_path' => 'images/gallery/gallery-less-four.jpg',
            'vip_price' => 4000.00,
            'standard_price' => 2200.00,
            'general_price' => 1500.00,
            'total_tickets' => 120,
            'available_tickets' => 98,
            'status' => 'upcoming',
            'is_featured' => 0,
        ],
        [
            'category_id' => $catMap['culture-arts'],
            'title' => 'Colombo Design & Arts Expo',
            'slug' => 'colombo-design-arts-expo',
            'description' => 'Celebrate contemporary Sri Lankan visual arts, digital design, photography galleries, and creative talks in a weekend exhibition.',
            'highlights' => "Curated Art Galleries\nLive Illustration Studio\nCreator Talks & Q&A\nEvening Acoustic Sessions",
            'event_date' => '2027-05-12',
            'event_time' => '11:00:00',
            'location' => 'Nelum Pokuna Precinct, Colombo, Sri Lanka',
            'image_path' => 'images/gallery/gallery-less-five.jpg',
            'vip_price' => 3500.00,
            'standard_price' => 1800.00,
            'general_price' => 1000.00,
            'total_tickets' => 180,
            'available_tickets' => 160,
            'status' => 'upcoming',
            'is_featured' => 0,
        ],
    ];

    $eventStmt = $pdo->prepare(
        'INSERT IGNORE INTO events
         (category_id, title, slug, description, highlights, event_date, event_time, location, image_path,
          vip_price, standard_price, general_price, total_tickets, available_tickets, status, is_featured)
         VALUES (:category_id, :title, :slug, :description, :highlights, :event_date, :event_time, :location, :image_path,
          :vip_price, :standard_price, :general_price, :total_tickets, :available_tickets, :status, :is_featured)'
    );
    foreach ($events as $event) {
        $eventStmt->execute($event);
    }

    // 4. Seed Default Site Settings
    $settings = [
        'site_name' => 'Eventre',
        'site_tagline' => 'Your Events, Your Experiences.',
        'contact_email' => 'info@eventre.lk',
        'contact_phone' => '0112345678',
        'contact_address' => 'BMICH Convention Precinct, Bauddhaloka Mawatha, Colombo 07, Sri Lanka',
        'booking_fee' => '200',
        'currency' => 'LKR',
        'enable_card' => '1',
        'enable_bank' => '1',
        'enable_cash' => '1',
        'bank_name' => 'Commercial Bank of Ceylon',
        'bank_account_name' => 'Eventre Events (Pvt) Ltd',
        'bank_account_number' => '1000456789',
        'bank_branch' => 'Colombo Fort',
    ];

    $setStmt = $pdo->prepare(
        'INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)'
    );
    foreach ($settings as $key => $val) {
        $setStmt->execute([$key, $val]);
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    seed_database();
    echo "Database seeded successfully.\n";
}
