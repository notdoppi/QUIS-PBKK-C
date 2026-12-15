<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TiketinSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // 1. Roles (PRD Section 3)
        $roles = [
            ['id' => 1, 'role_name' => 'super_admin',     'description' => 'Akses penuh terhadap pengguna, acara, transaksi, konfigurasi, dan laporan.', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'role_name' => 'event_organizer', 'description' => 'Mengelola acara, kategori tiket, kuota, peserta, dan laporan acara miliknya.', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'role_name' => 'ticket_officer',  'description' => 'Memindai QR Code, memvalidasi tiket, dan memeriksa status kehadiran.', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'role_name' => 'customer',        'description' => 'Mencari acara, memesan tiket, membayar, mengunduh e-ticket, dan melihat riwayat.', 'created_at' => $now, 'updated_at' => $now],
        ];
        $this->db->table('roles')->ignore(true)->insertBatch($roles);

        // 2. Users (Demo accounts for all 4 roles - password: "password123")
        $pass = password_hash('password123', PASSWORD_BCRYPT);
        $users = [
            ['id' => 1, 'role_id' => 1, 'name' => 'Nanda Pratama (Super Admin)', 'email' => 'admin@tiketin.id',     'password' => $pass, 'phone' => '081234567890', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'role_id' => 2, 'name' => 'Raka Santoso (EO Surabaya)',  'email' => 'organizer@tiketin.id', 'password' => $pass, 'phone' => '081298765432', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'role_id' => 2, 'name' => 'Dina Lestari (Kreasi Event)', 'email' => 'kreasi@tiketin.id',    'password' => $pass, 'phone' => '081355667788', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'role_id' => 3, 'name' => 'Budi Petugas (Gate A)',       'email' => 'officer@tiketin.id',   'password' => $pass, 'phone' => '085611223344', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'role_id' => 4, 'name' => 'Alya Putri',                  'email' => 'customer@tiketin.id',  'password' => $pass, 'phone' => '082144556677', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6, 'role_id' => 4, 'name' => 'Dimas Nugroho',               'email' => 'dimas@tiketin.id',     'password' => $pass, 'phone' => '081900112233', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 7, 'role_id' => 4, 'name' => 'Siti Rahmawati',              'email' => 'siti@tiketin.id',      'password' => $pass, 'phone' => '087788990011', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
        ];
        if (ENVIRONMENT === 'production') {
            $adminPassword = env('TIKETIN_ADMIN_PASSWORD');
            if (! is_string($adminPassword) || strlen($adminPassword) < 16) {
                throw new \RuntimeException('Password admin produksi minimal 16 karakter.');
            }

            foreach ($users as &$user) {
                $password = $user['id'] === 1 ? $adminPassword : bin2hex(random_bytes(24));
                $user['password'] = password_hash($password, PASSWORD_BCRYPT);
            }
            unset($user);
        }
        $this->db->table('users')->ignore(true)->insertBatch($users);

        // 3. Event Categories (PRD Section 1.3)
        $categories = [
            ['id' => 1, 'category_name' => 'Seminar & Workshop',    'slug' => 'seminar-workshop',    'icon' => 'bi-easel2',        'description' => 'Seminar teknologi, workshop desain, dan pelatihan profesional.', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'category_name' => 'Konser & Pertunjukan',  'slug' => 'konser-pertunjukan',  'icon' => 'bi-music-note-beamed', 'description' => 'Konser musik, live gig, teater, dan pertunjukan seni panggung.', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'category_name' => 'Kegiatan Pendidikan',   'slug' => 'kegiatan-pendidikan', 'icon' => 'bi-mortarboard',   'description' => 'Pameran beasiswa, konferensi kampus, dan olimpiade akademik.', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'category_name' => 'Festival & Pameran',    'slug' => 'festival-pameran',    'icon' => 'bi-stars',         'description' => 'Festival kuliner, pameran seni kontemporer, dan bazar kreatif.', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'category_name' => 'Kegiatan Komunitas',    'slug' => 'kegiatan-komunitas',  'icon' => 'bi-people',        'description' => 'Fun run, gathering komunitas, hackathon, dan aksi sosial.', 'created_at' => $now, 'updated_at' => $now],
        ];
        $this->db->table('event_categories')->ignore(true)->insertBatch($categories);

        // 4. Events (6 rich events using our generated posters)
        $events = [
            [
                'id'           => 1,
                'organizer_id' => 2,
                'category_id'  => 2,
                'event_name'   => 'Surabaya Soundwave Festival 2026',
                'slug'         => 'surabaya-soundwave-festival-2026',
                'description'  => "Festival musik indie dan pop terbesar di Jawa Timur! Nikmati penampilan 15+ musisi papan atas tanah air dengan tata cahaya spektakuler, area kuliner pilihan, dan pengalaman panggung terbuka yang tak terlupakan di tepi pantai Surabaya.",
                'poster'       => 'uploads/posters/concert-night.jpg',
                'event_date'   => date('Y-m-d', strtotime('+18 days')),
                'start_time'   => '16:00:00',
                'end_time'     => '23:00:00',
                'venue'        => 'Pakuwon City Park Amphitheater',
                'address'      => 'Jl. Kejawan Putih Mutiara No. 17, Mulyorejo, Surabaya',
                'is_featured'  => 1,
                'status'       => 'published',
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'id'           => 2,
                'organizer_id' => 2,
                'category_id'  => 1,
                'event_name'   => 'Indonesia Tech & AI Summit 2026',
                'slug'         => 'indonesia-tech-ai-summit-2026',
                'description'  => "Konferensi teknologi tahunan yang menghadirkan para praktisi Software Engineering, Cloud Architecture, dan Generative AI. Dapatkan insight strategis, sesi live coding, serta networking eksklusif bersama CTO dan engineer terkemuka.",
                'poster'       => 'uploads/posters/tech-summit.jpg',
                'event_date'   => date('Y-m-d', strtotime('+12 days')),
                'start_time'   => '08:30:00',
                'end_time'     => '17:00:00',
                'venue'        => 'Graha Sepuluh Nopember ITS',
                'address'      => 'Kampus ITS Sukolilo, Jl. Teknik Kimia, Surabaya',
                'is_featured'  => 1,
                'status'       => 'published',
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'id'           => 3,
                'organizer_id' => 3,
                'category_id'  => 4,
                'event_name'   => 'Nusantara Art & Culinary Fest',
                'slug'         => 'nusantara-art-culinary-fest',
                'description'  => "Perpaduan pameran instalasi seni kontemporer, pasar kreatif lokal, dan 80+ tenant kuliner legendaris Nusantara. Cocok untuk akhir pekan bersama keluarga, teman, dan komunitas kreatif.",
                'poster'       => 'uploads/posters/art-festival.jpg',
                'event_date'   => date('Y-m-d', strtotime('+25 days')),
                'start_time'   => '10:00:00',
                'end_time'     => '21:30:00',
                'venue'        => 'Balai Pemuda & Alun-Alun Surabaya',
                'address'      => 'Jl. Gubernur Suryo No. 15, Genteng, Surabaya',
                'is_featured'  => 1,
                'status'       => 'published',
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'id'           => 4,
                'organizer_id' => 2,
                'category_id'  => 1,
                'event_name'   => 'Hands-On UI/UX & Fullstack Bootcamp',
                'slug'         => 'hands-on-uiux-fullstack-bootcamp',
                'description'  => "Workshop intensif seharian penuh membangun produk digital dari riset pengguna, wireframe di Figma, hingga implementasi web modern dengan CodeIgniter 4 dan Bootstrap 5. Termasuk sertifikat, makan siang, dan modul eksklusif.",
                'poster'       => 'uploads/posters/workshop-design.jpg',
                'event_date'   => date('Y-m-d', strtotime('+9 days')),
                'start_time'   => '09:00:00',
                'end_time'     => '16:30:00',
                'venue'        => 'Koridor Coworking Space Siola',
                'address'      => 'Gedung Siola Lt. 3, Jl. Tunjungan No. 1, Surabaya',
                'is_featured'  => 0,
                'status'       => 'published',
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'id'           => 5,
                'organizer_id' => 3,
                'category_id'  => 3,
                'event_name'   => 'Global Scholarship & Innovation Expo',
                'slug'         => 'global-scholarship-innovation-expo',
                'description'  => "Pameran pendidikan dan beasiswa internasional bersama perwakilan 40+ universitas top dunia, talkshow persiapan LPDP & IELTS, serta showcase riset inovasi mahasiswa Indonesia.",
                'poster'       => 'uploads/posters/edu-expo.jpg',
                'event_date'   => date('Y-m-d', strtotime('+30 days')),
                'start_time'   => '09:00:00',
                'end_time'     => '17:00:00',
                'venue'        => 'Grand City Convention Hall',
                'address'      => 'Jl. Walikota Mustajab No. 1, Ketabang, Surabaya',
                'is_featured'  => 0,
                'status'       => 'published',
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'id'           => 6,
                'organizer_id' => 2,
                'category_id'  => 5,
                'event_name'   => 'Suramadu Sunrise Fun Run 10K',
                'slug'         => 'suramadu-sunrise-fun-run-10k',
                'description'  => "Ajang lari komunitas 5K & 10K menyambut matahari terbit dengan rute ikonik dan race pack premium (jersey dry-fit, medali finisher, e-certificate, dan refreshment bar).",
                'poster'       => 'uploads/posters/community-run.jpg',
                'event_date'   => date('Y-m-d', strtotime('+21 days')),
                'start_time'   => '05:30:00',
                'end_time'     => '10:30:00',
                'venue'        => 'Taman Hiburan Pantai Kenjeran',
                'address'      => 'Jl. Pantai Kenjeran, Bulak, Surabaya',
                'is_featured'  => 0,
                'status'       => 'published',
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
        ];
        $this->db->table('events')->ignore(true)->insertBatch($events);

        // 5. Ticket Categories (Early Bird, Regular, VIP)
        $saleStart = date('Y-m-d 00:00:00', strtotime('-10 days'));
        $saleEnd   = date('Y-m-d 23:59:59', strtotime('+40 days'));
        $ticketCats = [
            // Event 1: Soundwave
            ['id' => 1,  'event_id' => 1, 'ticket_name' => 'Early Bird Festival', 'description' => 'Akses area festival utama (kuota terbatas)', 'price' => 150000, 'quota' => 150, 'reserved_qty' => 0, 'sold_qty' => 3, 'max_per_order' => 4, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2,  'event_id' => 1, 'ticket_name' => 'Regular Pass',        'description' => 'Akses penuh seluruh panggung & zona kuliner', 'price' => 225000, 'quota' => 300, 'reserved_qty' => 1, 'sold_qty' => 2, 'max_per_order' => 5, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3,  'event_id' => 1, 'ticket_name' => 'VIP Front Stage',     'description' => 'Jalur masuk khusus, front-row deck, merchandise & minuman gratis', 'price' => 450000, 'quota' => 60,  'reserved_qty' => 0, 'sold_qty' => 2, 'max_per_order' => 2, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],

            // Event 2: Tech & AI Summit
            ['id' => 4,  'event_id' => 2, 'ticket_name' => 'Student Pass',        'description' => 'Khusus mahasiswa aktif (termasuk e-certificate & snack)', 'price' => 75000,  'quota' => 200, 'reserved_qty' => 0, 'sold_qty' => 2, 'max_per_order' => 3, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5,  'event_id' => 2, 'ticket_name' => 'Professional Pass',   'description' => 'Akses semua track seminar, lunch box & seminar kit', 'price' => 185000, 'quota' => 150, 'reserved_qty' => 0, 'sold_qty' => 1, 'max_per_order' => 5, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6,  'event_id' => 2, 'ticket_name' => 'VIP Networking',      'description' => 'Kursi baris depan + akses VIP speaker lounge & makan siang', 'price' => 350000, 'quota' => 40,  'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 2, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],

            // Event 3: Art & Culinary
            ['id' => 7,  'event_id' => 3, 'ticket_name' => 'Day Pass',            'description' => 'Tiket masuk galeri seni & area bazar kuliner', 'price' => 45000,  'quota' => 500, 'reserved_qty' => 0, 'sold_qty' => 2, 'max_per_order' => 6, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 8,  'event_id' => 3, 'ticket_name' => 'Art Lover Bundle',    'description' => 'Tiket masuk + voucher kuliner Rp50.000 + totebag edisi khusus', 'price' => 110000, 'quota' => 120, 'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 4, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],

            // Event 4: Bootcamp
            ['id' => 9,  'event_id' => 4, 'ticket_name' => 'Early Bird Seat',     'description' => 'Sesi workshop full-day + sertifikat + makan siang', 'price' => 120000, 'quota' => 50,  'reserved_qty' => 0, 'sold_qty' => 1, 'max_per_order' => 2, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 10, 'event_id' => 4, 'ticket_name' => 'Regular Seat',        'description' => 'Sesi workshop full-day + mentoring + source code kit', 'price' => 175000, 'quota' => 50,  'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 3, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],

            // Event 5: Scholarship Expo
            ['id' => 11, 'event_id' => 5, 'ticket_name' => 'Free Visitor Pass',   'description' => 'Akses gratis seluruh booth universitas & talkshow utama', 'price' => 25000,  'quota' => 400, 'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 5, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 12, 'event_id' => 5, 'ticket_name' => 'IELTS Tryout + VIP',  'description' => 'Akses expo + simulasi tes IELTS resmi & review CV beasiswa', 'price' => 95000,  'quota' => 80,  'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 2, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],

            // Event 6: Fun Run
            ['id' => 13, 'event_id' => 6, 'ticket_name' => '5K Fun Run',          'description' => 'BIB, jersey dry-fit, medali finisher & refreshment', 'price' => 135000, 'quota' => 250, 'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 5, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 14, 'event_id' => 6, 'ticket_name' => '10K Challenge',       'description' => 'BIB chip timing, jersey pro, medali finisher & goodie bag', 'price' => 195000, 'quota' => 150, 'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 4, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
        ];
        $this->db->table('ticket_categories')->ignore(true)->insertBatch($ticketCats);

        // 6. Event Officers Assignment (Officer #4 assigned to Events 1, 2, 4, 6)
        $officers = [
            ['event_id' => 1, 'officer_id' => 4, 'assigned_at' => $now],
            ['event_id' => 2, 'officer_id' => 4, 'assigned_at' => $now],
            ['event_id' => 3, 'officer_id' => 4, 'assigned_at' => $now],
            ['event_id' => 4, 'officer_id' => 4, 'assigned_at' => $now],
            ['event_id' => 6, 'officer_id' => 4, 'assigned_at' => $now],
        ];
        $this->db->table('event_officers')->ignore(true)->insertBatch($officers);

        // 7. Sample Bookings, Booking Items, Payments, Payment Logs, E-Tickets, Check-ins
        $d5 = date('Y-m-d H:i:s', strtotime('-5 days'));
        $d3 = date('Y-m-d H:i:s', strtotime('-3 days'));
        $d2 = date('Y-m-d H:i:s', strtotime('-2 days'));
        $d1 = date('Y-m-d H:i:s', strtotime('-1 days'));

        $bookings = [
            ['id' => 1, 'booking_code' => 'TKT-202612-0001', 'user_id' => 5, 'event_id' => 1, 'customer_name' => 'Alya Putri',     'customer_email' => 'customer@tiketin.id', 'customer_phone' => '082144556677', 'booking_date' => $d5, 'subtotal' => 900000, 'admin_fee' => 5000, 'discount' => 0, 'total_amount' => 905000, 'status' => 'Paid',    'expired_at' => date('Y-m-d H:i:s', strtotime('-5 days +15 minutes')), 'created_at' => $d5, 'updated_at' => $d5],
            ['id' => 2, 'booking_code' => 'TKT-202612-0002', 'user_id' => 6, 'event_id' => 1, 'customer_name' => 'Dimas Nugroho',  'customer_email' => 'dimas@tiketin.id',    'customer_phone' => '081900112233', 'booking_date' => $d3, 'subtotal' => 450000, 'admin_fee' => 5000, 'discount' => 0, 'total_amount' => 455000, 'status' => 'Paid',    'expired_at' => date('Y-m-d H:i:s', strtotime('-3 days +15 minutes')), 'created_at' => $d3, 'updated_at' => $d3],
            ['id' => 3, 'booking_code' => 'TKT-202612-0003', 'user_id' => 5, 'event_id' => 2, 'customer_name' => 'Alya Putri',     'customer_email' => 'customer@tiketin.id', 'customer_phone' => '082144556677', 'booking_date' => $d2, 'subtotal' => 150000, 'admin_fee' => 5000, 'discount' => 0, 'total_amount' => 155000, 'status' => 'Paid',    'expired_at' => date('Y-m-d H:i:s', strtotime('-2 days +15 minutes')), 'created_at' => $d2, 'updated_at' => $d2],
            ['id' => 4, 'booking_code' => 'TKT-202612-0004', 'user_id' => 7, 'event_id' => 3, 'customer_name' => 'Siti Rahmawati', 'customer_email' => 'siti@tiketin.id',     'customer_phone' => '087788990011', 'booking_date' => $d1, 'subtotal' => 90000,  'admin_fee' => 5000, 'discount' => 0, 'total_amount' => 95000,  'status' => 'Paid',    'expired_at' => date('Y-m-d H:i:s', strtotime('-1 days +15 minutes')), 'created_at' => $d1, 'updated_at' => $d1],
            ['id' => 5, 'booking_code' => 'TKT-202612-0005', 'user_id' => 6, 'event_id' => 2, 'customer_name' => 'Dimas Nugroho',  'customer_email' => 'dimas@tiketin.id',    'customer_phone' => '081900112233', 'booking_date' => $d1, 'subtotal' => 185000, 'admin_fee' => 5000, 'discount' => 0, 'total_amount' => 190000, 'status' => 'Paid',    'expired_at' => date('Y-m-d H:i:s', strtotime('-1 days +15 minutes')), 'created_at' => $d1, 'updated_at' => $d1],
            ['id' => 6, 'booking_code' => 'TKT-202612-0006', 'user_id' => 7, 'event_id' => 1, 'customer_name' => 'Siti Rahmawati', 'customer_email' => 'siti@tiketin.id',     'customer_phone' => '087788990011', 'booking_date' => $now,'subtotal' => 225000, 'admin_fee' => 5000, 'discount' => 0, 'total_amount' => 230000, 'status' => 'Pending', 'expired_at' => date('Y-m-d H:i:s', strtotime('+15 minutes')), 'created_at' => $now, 'updated_at' => $now],
            ['id' => 7, 'booking_code' => 'TKT-202612-0007', 'user_id' => 5, 'event_id' => 4, 'customer_name' => 'Alya Putri',     'customer_email' => 'customer@tiketin.id', 'customer_phone' => '082144556677', 'booking_date' => $d2, 'subtotal' => 120000, 'admin_fee' => 5000, 'discount' => 0, 'total_amount' => 125000, 'status' => 'Paid',    'expired_at' => date('Y-m-d H:i:s', strtotime('-2 days +15 minutes')), 'created_at' => $d2, 'updated_at' => $d2],
        ];
        $this->db->table('bookings')->ignore(true)->insertBatch($bookings);

        $bookingItems = [
            ['id' => 1, 'booking_id' => 1, 'ticket_category_id' => 3, 'ticket_name_snap' => 'VIP Front Stage',     'quantity' => 2, 'unit_price' => 450000, 'subtotal' => 900000, 'created_at' => $d5, 'updated_at' => $d5],
            ['id' => 2, 'booking_id' => 2, 'ticket_category_id' => 1, 'ticket_name_snap' => 'Early Bird Festival', 'quantity' => 3, 'unit_price' => 150000, 'subtotal' => 450000, 'created_at' => $d3, 'updated_at' => $d3],
            ['id' => 3, 'booking_id' => 3, 'ticket_category_id' => 4, 'ticket_name_snap' => 'Student Pass',        'quantity' => 2, 'unit_price' => 75000,  'subtotal' => 150000, 'created_at' => $d2, 'updated_at' => $d2],
            ['id' => 4, 'booking_id' => 4, 'ticket_category_id' => 7, 'ticket_name_snap' => 'Day Pass',            'quantity' => 2, 'unit_price' => 45000,  'subtotal' => 90000,  'created_at' => $d1, 'updated_at' => $d1],
            ['id' => 5, 'booking_id' => 5, 'ticket_category_id' => 5, 'ticket_name_snap' => 'Professional Pass',   'quantity' => 1, 'unit_price' => 185000, 'subtotal' => 185000, 'created_at' => $d1, 'updated_at' => $d1],
            ['id' => 6, 'booking_id' => 6, 'ticket_category_id' => 2, 'ticket_name_snap' => 'Regular Pass',        'quantity' => 1, 'unit_price' => 225000, 'subtotal' => 225000, 'created_at' => $now,'updated_at' => $now],
            ['id' => 7, 'booking_id' => 7, 'ticket_category_id' => 9, 'ticket_name_snap' => 'Early Bird Seat',     'quantity' => 1, 'unit_price' => 120000, 'subtotal' => 120000, 'created_at' => $d2, 'updated_at' => $d2],
        ];
        $this->db->table('booking_items')->ignore(true)->insertBatch($bookingItems);

        $payments = [
            ['id' => 1, 'booking_id' => 1, 'payment_reference' => 'PAY-TKT-0001', 'payment_method' => 'QRIS',            'amount' => 905000, 'payment_status' => 'Paid',    'paid_at' => $d5,  'created_at' => $d5,  'updated_at' => $d5],
            ['id' => 2, 'booking_id' => 2, 'payment_reference' => 'PAY-TKT-0002', 'payment_method' => 'Virtual Account', 'amount' => 455000, 'payment_status' => 'Paid',    'paid_at' => $d3,  'created_at' => $d3,  'updated_at' => $d3],
            ['id' => 3, 'booking_id' => 3, 'payment_reference' => 'PAY-TKT-0003', 'payment_method' => 'E-Wallet',        'amount' => 155000, 'payment_status' => 'Paid',    'paid_at' => $d2,  'created_at' => $d2,  'updated_at' => $d2],
            ['id' => 4, 'booking_id' => 4, 'payment_reference' => 'PAY-TKT-0004', 'payment_method' => 'QRIS',            'amount' => 95000,  'payment_status' => 'Paid',    'paid_at' => $d1,  'created_at' => $d1,  'updated_at' => $d1],
            ['id' => 5, 'booking_id' => 5, 'payment_reference' => 'PAY-TKT-0005', 'payment_method' => 'Transfer Bank',   'amount' => 190000, 'payment_status' => 'Paid',    'paid_at' => $d1,  'created_at' => $d1,  'updated_at' => $d1],
            ['id' => 6, 'booking_id' => 6, 'payment_reference' => 'PAY-TKT-0006', 'payment_method' => 'Virtual Account', 'amount' => 230000, 'payment_status' => 'Pending', 'paid_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 7, 'booking_id' => 7, 'payment_reference' => 'PAY-TKT-0007', 'payment_method' => 'QRIS',            'amount' => 125000, 'payment_status' => 'Paid',    'paid_at' => $d2,  'created_at' => $d2,  'updated_at' => $d2],
        ];
        $this->db->table('payments')->ignore(true)->insertBatch($payments);

        $paymentLogs = [
            ['payment_id' => 1, 'gateway_event_id' => 'GW-EVT-SEED-001', 'payload' => json_encode(['payment_reference' => 'PAY-TKT-0001', 'status' => 'Paid', 'amount' => 905000]), 'signature_valid' => 1, 'processed_at' => $d5],
            ['payment_id' => 2, 'gateway_event_id' => 'GW-EVT-SEED-002', 'payload' => json_encode(['payment_reference' => 'PAY-TKT-0002', 'status' => 'Paid', 'amount' => 455000]), 'signature_valid' => 1, 'processed_at' => $d3],
            ['payment_id' => 3, 'gateway_event_id' => 'GW-EVT-SEED-003', 'payload' => json_encode(['payment_reference' => 'PAY-TKT-0003', 'status' => 'Paid', 'amount' => 155000]), 'signature_valid' => 1, 'processed_at' => $d2],
        ];
        $this->db->table('payment_logs')->ignore(true)->insertBatch($paymentLogs);

        $eTickets = [
            ['id' => 1,  'booking_item_id' => 1, 'ticket_code' => 'ETK-SW26-0001', 'attendee_name' => 'Alya Putri',       'attendee_email' => 'customer@tiketin.id', 'qr_token' => 'qr_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c3d2e1f01', 'status' => 'Valid', 'issued_at' => $d5, 'created_at' => $d5, 'updated_at' => $d5],
            ['id' => 2,  'booking_item_id' => 1, 'ticket_code' => 'ETK-SW26-0002', 'attendee_name' => 'Rizky Mahendra',   'attendee_email' => 'customer@tiketin.id', 'qr_token' => 'qr_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c3d2e1f02', 'status' => 'Used',  'issued_at' => $d5, 'created_at' => $d5, 'updated_at' => $d1],
            ['id' => 3,  'booking_item_id' => 2, 'ticket_code' => 'ETK-SW26-0003', 'attendee_name' => 'Dimas Nugroho',    'attendee_email' => 'dimas@tiketin.id',    'qr_token' => 'qr_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c3d2e1f03', 'status' => 'Valid', 'issued_at' => $d3, 'created_at' => $d3, 'updated_at' => $d3],
            ['id' => 4,  'booking_item_id' => 2, 'ticket_code' => 'ETK-SW26-0004', 'attendee_name' => 'Fajar Pratama',    'attendee_email' => 'dimas@tiketin.id',    'qr_token' => 'qr_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c3d2e1f04', 'status' => 'Valid', 'issued_at' => $d3, 'created_at' => $d3, 'updated_at' => $d3],
            ['id' => 5,  'booking_item_id' => 2, 'ticket_code' => 'ETK-SW26-0005', 'attendee_name' => 'Hana Oktavia',     'attendee_email' => 'dimas@tiketin.id',    'qr_token' => 'qr_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c3d2e1f05', 'status' => 'Used',  'issued_at' => $d3, 'created_at' => $d3, 'updated_at' => $d1],
            ['id' => 6,  'booking_item_id' => 3, 'ticket_code' => 'ETK-AI26-0006', 'attendee_name' => 'Alya Putri',       'attendee_email' => 'customer@tiketin.id', 'qr_token' => 'qr_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c3d2e1f06', 'status' => 'Valid', 'issued_at' => $d2, 'created_at' => $d2, 'updated_at' => $d2],
            ['id' => 7,  'booking_item_id' => 3, 'ticket_code' => 'ETK-AI26-0007', 'attendee_name' => 'Bagus Setiawan',   'attendee_email' => 'customer@tiketin.id', 'qr_token' => 'qr_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c3d2e1f07', 'status' => 'Valid', 'issued_at' => $d2, 'created_at' => $d2, 'updated_at' => $d2],
            ['id' => 8,  'booking_item_id' => 4, 'ticket_code' => 'ETK-AF26-0008', 'attendee_name' => 'Siti Rahmawati',   'attendee_email' => 'siti@tiketin.id',     'qr_token' => 'qr_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c3d2e1f08', 'status' => 'Valid', 'issued_at' => $d1, 'created_at' => $d1, 'updated_at' => $d1],
            ['id' => 9,  'booking_item_id' => 4, 'ticket_code' => 'ETK-AF26-0009', 'attendee_name' => 'Nadia Kusuma',     'attendee_email' => 'siti@tiketin.id',     'qr_token' => 'qr_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c3d2e1f09', 'status' => 'Valid', 'issued_at' => $d1, 'created_at' => $d1, 'updated_at' => $d1],
            ['id' => 10, 'booking_item_id' => 5, 'ticket_code' => 'ETK-AI26-0010', 'attendee_name' => 'Dimas Nugroho',    'attendee_email' => 'dimas@tiketin.id',    'qr_token' => 'qr_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c3d2e1f10', 'status' => 'Used',  'issued_at' => $d1, 'created_at' => $d1, 'updated_at' => $now],
            ['id' => 11, 'booking_item_id' => 7, 'ticket_code' => 'ETK-WS26-0011', 'attendee_name' => 'Alya Putri',       'attendee_email' => 'customer@tiketin.id', 'qr_token' => 'qr_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c3d2e1f11', 'status' => 'Valid', 'issued_at' => $d2, 'created_at' => $d2, 'updated_at' => $d2],
        ];
        $this->db->table('e_tickets')->ignore(true)->insertBatch($eTickets);

        $checkIns = [
            ['e_ticket_id' => 2,  'officer_id' => 4, 'checkin_time' => $d1,  'status' => 'success', 'notes' => 'Check-in valid di Gate VIP', 'created_at' => $d1],
            ['e_ticket_id' => 5,  'officer_id' => 4, 'checkin_time' => $d1,  'status' => 'success', 'notes' => 'Check-in valid di Gate A',   'created_at' => $d1],
            ['e_ticket_id' => 10, 'officer_id' => 4, 'checkin_time' => $now, 'status' => 'success', 'notes' => 'Check-in valid peserta summit', 'created_at' => $now],
        ];
        $this->db->table('check_ins')->ignore(true)->insertBatch($checkIns);

        $activityLogs = [
            ['user_id' => 1, 'activity' => 'system.init',      'description' => 'Inisialisasi platform TIKETIN v1.0', 'ip_address' => '127.0.0.1', 'created_at' => $d5],
            ['user_id' => 2, 'activity' => 'event.publish',    'description' => 'Mempublikasikan acara Surabaya Soundwave Festival 2026', 'ip_address' => '127.0.0.1', 'created_at' => $d5],
            ['user_id' => 5, 'activity' => 'booking.create',   'description' => 'Membuat booking TKT-202612-0001 (2x VIP Front Stage)', 'ip_address' => '127.0.0.1', 'created_at' => $d5],
            ['user_id' => 5, 'activity' => 'payment.paid',     'description' => 'Pembayaran PAY-TKT-0001 berhasil diverifikasi via QRIS', 'ip_address' => '127.0.0.1', 'created_at' => $d5],
            ['user_id' => 4, 'activity' => 'ticket.checkin',   'description' => 'Validasi check-in tiket ETK-SW26-0002 berhasil', 'ip_address' => '127.0.0.1', 'created_at' => $d1],
        ];
        $this->db->table('activity_logs')->ignore(true)->insertBatch($activityLogs);

        $settings = [
            ['setting_key' => 'app_name',               'setting_value' => 'TIKETIN', 'updated_at' => $now],
            ['setting_key' => 'app_tagline',            'setting_value' => 'Online Ticket Booking & Management System', 'updated_at' => $now],
            ['setting_key' => 'admin_fee',              'setting_value' => '5000', 'updated_at' => $now],
            ['setting_key' => 'booking_expiry_minutes', 'setting_value' => '15', 'updated_at' => $now],
            ['setting_key' => 'support_email',          'setting_value' => 'support@tiketin.id', 'updated_at' => $now],
            ['setting_key' => 'support_phone',          'setting_value' => '+62 31 5994 251', 'updated_at' => $now],
        ];
        $this->db->table('app_settings')->ignore(true)->insertBatch($settings);
    }
}
