<?php
/**
 * Real Data Seeder for SCSMS
 * Inserts CSM Faculty Teachers, University Engineering Maintenance Staff,
 * and Bioinformatics Engineering Batch 04 Students into `scsms_db`.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

echo "========================================================\n";
echo "SCSMS Real Data Seeder\n";
echo "========================================================\n";

try {
    $pdo = getDBConnection();
    $passwordHash = password_hash('password123', PASSWORD_BCRYPT);

    // ----------------------------------------------------
    // 1. CSM Faculty Teachers (from https://csm.bau.edu.bd/)
    // ----------------------------------------------------
    $teachers = [
        [
            'name' => 'Prof. Dr. Md. Rakib Hassan',
            'email' => 'rakib@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1857-488046'
        ],
        [
            'name' => 'Prof. Muhammad Mustagis Billah',
            'email' => 'mustagis@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1711-234501'
        ],
        [
            'name' => 'Mr. Md. Sayeed Iftekhar Yousuf',
            'email' => 'imsayeed@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 2996-666846'
        ],
        [
            'name' => 'Dr. Machbah Uddin',
            'email' => 'machbah.csm@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1711-234502'
        ],
        [
            'name' => 'Dr. Mohammad Aminul Islam',
            'email' => 'amin@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1711-234503'
        ],
        [
            'name' => 'Mr. Jaionto Karmokar',
            'email' => 'jaionto@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1711-234504'
        ],
        [
            'name' => 'Dr. Md. Jahangir Alam',
            'email' => 'jahangiralam.csm@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1711-234505'
        ],
        [
            'name' => 'Mr. G.M Waliullah',
            'email' => 'waliullah.csm@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1711-234506'
        ],
        [
            'name' => 'Mr. Md. Saif Uddin',
            'email' => 'saifuddin.csm@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1711-234507'
        ],
        [
            'name' => 'Mr. Md. Sakhawat Hossain',
            'email' => 'sakhawat.csm@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1711-234508'
        ],
        [
            'name' => 'Mr. Mostofa Kamal Rafat',
            'email' => 'rafat.csm@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1711-234509'
        ],
        [
            'name' => 'Mr. Raihan Kabir Rifat',
            'email' => 'rifat.csm@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1711-234510'
        ],
        [
            'name' => 'Mr. S. M. Abdullah Ashik',
            'email' => 'ashik.csm@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1711-234511'
        ],
        [
            'name' => 'Mr. Sheikh Fazle Rabbi',
            'email' => 'fazle.rabbi@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1711-234512'
        ],
        [
            'name' => 'Nasrin Sultana',
            'email' => 'nasrin.sultana@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1711-234513'
        ],
        [
            'name' => 'Mohammad Hasan',
            'email' => 'teacher@bau.edu.bd',
            'role' => 'teacher',
            'department' => 'Dept. of Computer Science & Mathematics',
            'phone' => '+880 1711 000002'
        ]
    ];

    // ----------------------------------------------------
    // 2. Maintenance Staff & Engineers (UES & IMS BAU)
    // ----------------------------------------------------
    $maintenanceStaff = [
        [
            'name' => 'Engr. Md. Tohidul Islam',
            'email' => 'tohidul.ues@bau.edu.bd',
            'role' => 'maintenance',
            'department' => 'University Engineering Section (UES)',
            'phone' => '+880 1711-888001'
        ],
        [
            'name' => 'Engr. Mohammad Khurshed Alam',
            'email' => 'khurshed.ues@bau.edu.bd',
            'role' => 'maintenance',
            'department' => 'University Engineering Section (UES)',
            'phone' => '+880 1711-888002'
        ],
        [
            'name' => 'Engr. Kazi Luthfor Rahman',
            'email' => 'luthfor.ues@bau.edu.bd',
            'role' => 'maintenance',
            'department' => 'University Engineering Section (UES)',
            'phone' => '+880 1711-888003'
        ],
        [
            'name' => 'Mr. Benoy Kumar Ghosh',
            'email' => 'benoy.ues@bau.edu.bd',
            'role' => 'maintenance',
            'department' => 'University Engineering Section (UES)',
            'phone' => '+880 1711-888004'
        ],
        [
            'name' => 'Engr. Md. Abdul Hakim',
            'email' => 'abdulhakim.ues@bau.edu.bd',
            'role' => 'maintenance',
            'department' => 'University Engineering Section (UES)',
            'phone' => '+880 1711-888005'
        ],
        [
            'name' => 'Mr. Md. Hafizul Islam',
            'email' => 'hafizul.ims@bau.edu.bd',
            'role' => 'maintenance',
            'department' => 'Instrument Maintenance Section (IMS)',
            'phone' => '+880 1711-888006'
        ],
        [
            'name' => 'Mr. Md. Abdullah Shafik',
            'email' => 'shafik.ues@bau.edu.bd',
            'role' => 'maintenance',
            'department' => 'University Engineering Section (UES)',
            'phone' => '+880 1711-888007'
        ],
        [
            'name' => 'Rafiqul Islam',
            'email' => 'maintenance@bau.edu.bd',
            'role' => 'maintenance',
            'department' => 'Engineering Workshop & Maintenance',
            'phone' => '+880 1711 000006'
        ]
    ];

    // ----------------------------------------------------
    // 3. Bioinformatics Engineering Batch 04 Students (30 Students)
    // ----------------------------------------------------
    $students = [
        ['id_num' => '2409001', 'name' => 'Jarif Ayman', 'email' => '2409001@bau.edu.bd'],
        ['id_num' => '2409002', 'name' => 'Fahim Abrar', 'email' => '2409002@bau.edu.bd'],
        ['id_num' => '2409003', 'name' => 'Mushfika Jannat Meghla', 'email' => '2409003@bau.edu.bd'],
        ['id_num' => '2409004', 'name' => 'Nazia fariha khan', 'email' => '2409004@bau.edu.bd'],
        ['id_num' => '2409005', 'name' => 'Marzia Binte Aziz', 'email' => '2409005@bau.edu.bd'],
        ['id_num' => '2409006', 'name' => 'Mony Akter Nipa', 'email' => '2409006@bau.edu.bd'],
        ['id_num' => '2409007', 'name' => 'Ahsun Ul Haque Piyas', 'email' => '2409007@bau.edu.bd'],
        ['id_num' => '2409008', 'name' => 'MD.Sakibul Islam Beg Sworon', 'email' => '2409008@bau.edu.bd'],
        ['id_num' => '2409009', 'name' => 'Jemima Rashid Esha', 'email' => '2409009@bau.edu.bd'],
        ['id_num' => '2409010', 'name' => 'Tanzid Ahmed', 'email' => '2409010@bau.edu.bd'],
        ['id_num' => '2409011', 'name' => 'Md. Istiaque Hossain', 'email' => '2409011@bau.edu.bd'],
        ['id_num' => '2409012', 'name' => 'Raihan Karim', 'email' => '2409012@bau.edu.bd'],
        ['id_num' => '2409013', 'name' => 'Tahsin Ahmed', 'email' => '2409013@bau.edu.bd'],
        ['id_num' => '2409014', 'name' => 'Mohammad Al amin Bhuiyan', 'email' => '2409014@bau.edu.bd'],
        ['id_num' => '2409015', 'name' => 'Tanvirul Islam', 'email' => '2409015@bau.edu.bd'],
        ['id_num' => '2409016', 'name' => 'Md.Mahinul Islam Mahin', 'email' => '2409016@bau.edu.bd'],
        ['id_num' => '2409017', 'name' => 'Naimuzzaman Naim', 'email' => '2409017@bau.edu.bd'],
        ['id_num' => '2409018', 'name' => 'Amit Hasan Ovi', 'email' => '2409018@bau.edu.bd'],
        ['id_num' => '2409019', 'name' => 'MD. Foysal Mahmud', 'email' => '2409019@bau.edu.bd'],
        ['id_num' => '2409020', 'name' => 'Md.Montasir Hossen Tanvir', 'email' => '2409020@bau.edu.bd'],
        ['id_num' => '2409021', 'name' => 'Md. Farshid Hasan Torafder', 'email' => '2409021@bau.edu.bd'],
        ['id_num' => '2409022', 'name' => 'Mahpara Tasnim Sneha', 'email' => '2409022@bau.edu.bd'],
        ['id_num' => '2409023', 'name' => 'Md. Sowaib Abdullah', 'email' => '2409023@bau.edu.bd'],
        ['id_num' => '2409024', 'name' => 'Anik Basak', 'email' => '2409024@bau.edu.bd'],
        ['id_num' => '2409025', 'name' => 'Sifat Jahan Tasmia', 'email' => '2409025@bau.edu.bd'],
        ['id_num' => '2409026', 'name' => 'Shahadat Hossen', 'email' => '2409026@bau.edu.bd'],
        ['id_num' => '2409027', 'name' => 'Shantu Datta', 'email' => '2409027@bau.edu.bd'],
        ['id_num' => '2409028', 'name' => 'Mohammad Ataul Hasan', 'email' => '2409028@bau.edu.bd'],
        ['id_num' => '2409029', 'name' => 'Tahsin Abrar', 'email' => '2409029@bau.edu.bd'],
        ['id_num' => '2409030', 'name' => 'Anindyo Sarker', 'email' => '2409030@bau.edu.bd'],
    ];

    // Check & Insert/Update Users
    $userUpsertStmt = $pdo->prepare("
        INSERT INTO users (name, email, password, role, department, phone)
        VALUES (:name, :email, :password, :role, :department, :phone)
        ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            password = VALUES(password),
            role = VALUES(role),
            department = VALUES(department),
            phone = VALUES(phone)
    ");

    // Insert Faculty
    $insertedTeachers = 0;
    foreach ($teachers as $t) {
        $userUpsertStmt->execute([
            ':name' => $t['name'],
            ':email' => $t['email'],
            ':password' => $passwordHash,
            ':role' => $t['role'],
            ':department' => $t['department'],
            ':phone' => $t['phone']
        ]);
        $insertedTeachers++;
    }
    echo "✔ Processed {$insertedTeachers} CSM Faculty Teachers.\n";

    // Insert Maintenance Staff
    $insertedMaintenance = 0;
    foreach ($maintenanceStaff as $m) {
        $userUpsertStmt->execute([
            ':name' => $m['name'],
            ':email' => $m['email'],
            ':password' => $passwordHash,
            ':role' => $m['role'],
            ':department' => $m['department'],
            ':phone' => $m['phone']
        ]);
        $insertedMaintenance++;
    }
    echo "✔ Processed {$insertedMaintenance} Engineering/Maintenance Staff.\n";

    // Insert Students
    $insertedStudents = 0;
    foreach ($students as $idx => $s) {
        $phone = '+880 1711 ' . str_pad($idx + 10, 6, '0', STR_PAD_LEFT);
        $userUpsertStmt->execute([
            ':name' => $s['name'],
            ':email' => $s['email'],
            ':password' => $passwordHash,
            ':role' => 'student',
            ':department' => 'Bioinformatics Engineering',
            ':phone' => $phone
        ]);
        $insertedStudents++;
    }
    echo "✔ Processed {$insertedStudents} Bioinformatics Engineering Batch 04 Students.\n";

    // Ensure demo accounts exist
    $userUpsertStmt->execute([
        ':name' => 'Shahadat Hossen',
        ':email' => 'student@bau.edu.bd',
        ':password' => $passwordHash,
        ':role' => 'student',
        ':department' => 'Bioinformatics Engineering',
        ':phone' => '+880 1711 000004'
    ]);

    $userUpsertStmt->execute([
        ':name' => 'System Administrator',
        ':email' => 'admin@bau.edu.bd',
        ':password' => $passwordHash,
        ':role' => 'admin',
        ':department' => 'Dept. of Computer Science & Mathematics',
        ':phone' => '+880 1711 000001'
    ]);

    // ----------------------------------------------------
    // 4. Ensure Sections Exist for Batch 04
    // ----------------------------------------------------
    $sectionCheck = $pdo->prepare("SELECT id FROM sections WHERE batch = ? AND section_name = ?");
    $sectionCheck->execute(['Batch 04 (L-1, S-1)', 'Section A']);
    if (!$sectionCheck->fetch()) {
        $pdo->prepare("
            INSERT INTO sections (section_name, batch, department)
            VALUES ('Section A', 'Batch 04 (L-1, S-1)', 'Bioinformatics Engineering')
        ")->execute();
        echo "✔ Added Section A for Batch 04 (L-1, S-1).\n";
    }

    $sectionCheck->execute(['Batch 04 (L-1, S-1)', 'Section B']);
    if (!$sectionCheck->fetch()) {
        $pdo->prepare("
            INSERT INTO sections (section_name, batch, department)
            VALUES ('Section B', 'Batch 04 (L-1, S-1)', 'Bioinformatics Engineering')
        ")->execute();
        echo "✔ Added Section B for Batch 04 (L-1, S-1).\n";
    }

    // ----------------------------------------------------
    // 5. Update Schedules with Real Faculty
    // ----------------------------------------------------
    // Fetch teacher IDs
    $stmtT = $pdo->prepare("SELECT id, email, name FROM users WHERE role = 'teacher'");
    $stmtT->execute();
    $teachersMap = [];
    foreach ($stmtT->fetchAll(PDO::FETCH_ASSOC) as $tRow) {
        $teachersMap[$tRow['email']] = $tRow['id'];
    }

    if (isset($teachersMap['rakib@bau.edu.bd']) && isset($teachersMap['imsayeed@bau.edu.bd'])) {
        // Assign real teachers to sample schedules
        $rakibId = $teachersMap['rakib@bau.edu.bd'];
        $sayeedId = $teachersMap['imsayeed@bau.edu.bd'];
        $machbahId = $teachersMap['machbah.csm@bau.edu.bd'] ?? $sayeedId;

        $pdo->prepare("UPDATE schedules SET teacher_id = ? WHERE id = 1")->execute([$sayeedId]);
        $pdo->prepare("UPDATE schedules SET teacher_id = ? WHERE id = 2")->execute([$rakibId]);
        $pdo->prepare("UPDATE schedules SET teacher_id = ? WHERE id = 3")->execute([$machbahId]);
        echo "✔ Updated course schedules with real CSM faculty instructors.\n";
    }

    // ----------------------------------------------------
    // 6. Summary of database stats
    // ----------------------------------------------------
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $rolesSummary = $pdo->query("SELECT role, COUNT(*) as cnt FROM users GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR);

    echo "\n========================================================\n";
    echo "SUCCESS: Database populated successfully!\n";
    echo "Total registered users in scsms_db: {$totalUsers}\n";
    foreach ($rolesSummary as $role => $count) {
        echo " - " . ucfirst($role) . "s: {$count}\n";
    }
    echo "========================================================\n";

} catch (Exception $e) {
    echo "\n[ERROR] Seeding failed: " . $e->getMessage() . "\n";
    exit(1);
}
