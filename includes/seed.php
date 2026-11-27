<?php
/**
 * Initial Database Seeder
 * Automatically creates default demo accounts and realistic campus items
 * on first launch when the users table is completely empty.
 */

function seedInitialDataIfEmpty(PDO $pdo): void
{
    try {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $pdo->beginTransaction();

        $insertUser = $pdo->prepare(
            'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)'
        );

        $insertUser->execute([
            'Campus Admin',
            'admin@campus.edu',
            password_hash('Admin@123', PASSWORD_DEFAULT),
            'admin',
        ]);
        $adminId = (int) $pdo->lastInsertId();

        $insertUser->execute([
            'Aarav Sharma',
            'aarav@campus.edu',
            password_hash('Student@123', PASSWORD_DEFAULT),
            'student',
        ]);
        $aaravId = (int) $pdo->lastInsertId();

        $insertUser->execute([
            'Priya Patel',
            'priya@campus.edu',
            password_hash('Student@123', PASSWORD_DEFAULT),
            'student',
        ]);
        $priyaId = (int) $pdo->lastInsertId();

        $insertItem = $pdo->prepare(
            'INSERT INTO items (user_id, title, type, category, description, location, item_date, image, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $twoDaysAgo = date('Y-m-d', strtotime('-2 days'));
        $threeDaysAgo = date('Y-m-d', strtotime('-3 days'));
        $fourDaysAgo = date('Y-m-d', strtotime('-4 days'));

        $insertItem->execute([
            $aaravId,
            'Silver MacBook Air Charger (67W USB-C)',
            'found',
            'Electronics',
            'Found a white Apple 67W USB-C power adapter with braided cable plugged into a desk outlet near the quiet study corner.',
            'Central Library - 2nd Floor',
            $yesterday,
            null,
            'approved',
        ]);
        $chargerId = (int) $pdo->lastInsertId();

        $insertItem->execute([
            $priyaId,
            'Blue College Student ID Card',
            'found',
            'ID Cards',
            'Found a student ID card inside a clear lanyard sleeve on a bench outside the main cafeteria. Handed to campus security desk.',
            'Main Cafeteria Lawn',
            $twoDaysAgo,
            null,
            'approved',
        ]);

        $insertItem->execute([
            $aaravId,
            'Data Structures & Algorithms Textbook',
            'lost',
            'Books & Notes',
            'Hardcover textbook with yellow sticky tabs on chapters 4 and 7, and a small blue pen mark on the inside cover.',
            'Computer Science Block - Room 302',
            $threeDaysAgo,
            null,
            'approved',
        ]);

        $insertItem->execute([
            $priyaId,
            'Black Sony Wireless Earbuds Case',
            'lost',
            'Electronics',
            'Matte black charging case with both earbuds inside. Has a tiny scratch near the USB-C charging port.',
            'Auditorium Lobby',
            $yesterday,
            null,
            'approved',
        ]);

        $insertItem->execute([
            $aaravId,
            'Navy Blue Zip-Up Campus Hoodie (Size M)',
            'found',
            'Clothing',
            'Left behind on the bleachers after the evening basketball practice. Clean condition with white drawstrings.',
            'Indoor Sports Complex',
            $fourDaysAgo,
            null,
            'approved',
        ]);

        $insertItem->execute([
            $priyaId,
            'Stainless Steel Insulated Water Bottle',
            'found',
            'Accessories',
            'Matte slate-blue 750ml bottle with two coding club stickers on the side. Kept at the admin block reception.',
            'Lecture Hall Complex - LH-104',
            $today,
            null,
            'pending',
        ]);

        $insertClaim = $pdo->prepare(
            'INSERT INTO claims (item_id, user_id, message, status) VALUES (?, ?, ?, ?)'
        );
        $insertClaim->execute([
            $chargerId,
            $priyaId,
            'This is my MacBook charger. It has small initials P.P. written in light pencil near the folding plug prongs and a slight bend on the USB-C strain relief.',
            'pending',
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // Ignore seeding failures if tables are not yet created or concurrently seeded.
    }
}
