<?php
// includes/cart_helper.php

function checkAvailability($pdo, $saree_id, $checkin, $checkout, $user_id = null) {
    try {
        // Check overlapping confirmed bookings
        $sql = "SELECT COUNT(*) as count FROM bookings 
                WHERE saree_id = ? 
                AND status IN ('pending', 'confirmed')
                AND (
                    (checkin <= ? AND checkout >= ?) OR
                    (checkin <= ? AND checkout >= ?) OR
                    (checkin >= ? AND checkout <= ?)
                )";
        
        $params = [
            $saree_id,
            $checkout, $checkin,
            $checkout, $checkin,
            $checkin, $checkout
        ];
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $bookings = $stmt->fetchColumn();
        
        // Check active locks
        $lockSql = "SELECT COUNT(*) as count FROM booking_locks 
                    WHERE saree_id = ? 
                    AND expires_at > NOW()
                    AND (
                        (checkin <= ? AND checkout >= ?) OR
                        (checkin <= ? AND checkout >= ?) OR
                        (checkin >= ? AND checkout <= ?)
                    )";
        
        $lockParams = [
            $saree_id,
            $checkout, $checkin,
            $checkout, $checkin,
            $checkin, $checkout
        ];
        
        // If checking for current user, ignore their own locks
        if ($user_id) {
            $lockSql .= " AND user_id != ?";
            $lockParams[] = $user_id;
        }
        
        $lockStmt = $pdo->prepare($lockSql);
        $lockStmt->execute($lockParams);
        $locks = $lockStmt->fetchColumn();
        
        // Also check pending carts (users who have it in cart but not locked)
        $cartSql = "SELECT COUNT(*) as count FROM cart 
                    WHERE saree_id = ? 
                    AND user_id != ?
                    AND (
                        (checkin <= ? AND checkout >= ?) OR
                        (checkin <= ? AND checkout >= ?) OR
                        (checkin >= ? AND checkout <= ?)
                    )";
        
        $cartParams = [
            $saree_id,
            $user_id ? $user_id : 0,
            $checkout, $checkin,
            $checkout, $checkin,
            $checkin, $checkout
        ];
        
        $cartStmt = $pdo->prepare($cartSql);
        $cartStmt->execute($cartParams);
        $carts = $cartStmt->fetchColumn();
        
        return $bookings == 0 && $locks == 0 && $carts == 0;
        
    } catch (Exception $e) {
        error_log("Availability check failed: " . $e->getMessage());
        return false;
    }
}

function acquireLock($pdo, $saree_id, $checkin, $checkout, $user_id) {
    try {
        // Clean up expired locks
        $cleanup = $pdo->prepare("DELETE FROM booking_locks WHERE expires_at < NOW()");
        $cleanup->execute();
        
        // Check if already locked by someone else
        if (!checkAvailability($pdo, $saree_id, $checkin, $checkout, $user_id)) {
            return false;
        }
        
        // Get or create lock
        $session_id = session_id();
        
        $sql = "INSERT INTO booking_locks (saree_id, checkin, checkout, user_id, session_id) 
                VALUES (?, ?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE 
                user_id = VALUES(user_id),
                session_id = VALUES(session_id),
                locked_at = CURRENT_TIMESTAMP,
                expires_at = CURRENT_TIMESTAMP + INTERVAL 5 MINUTE";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([$saree_id, $checkin, $checkout, $user_id, $session_id]);
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Lock acquisition failed: " . $e->getMessage());
        return false;
    }
}

function releaseLock($pdo, $saree_id, $checkin, $checkout, $user_id) {
    try {
        $sql = "DELETE FROM booking_locks 
                WHERE saree_id = ? 
                AND checkin = ? 
                AND checkout = ? 
                AND user_id = ?";
        
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$saree_id, $checkin, $checkout, $user_id]);
        
    } catch (Exception $e) {
        error_log("Lock release failed: " . $e->getMessage());
        return false;
    }
}

function releaseAllLocks($pdo, $user_id) {
    try {
        $sql = "DELETE FROM booking_locks WHERE user_id = ?";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$user_id]);
        
    } catch (Exception $e) {
        error_log("Release all locks failed: " . $e->getMessage());
        return false;
    }
}

function getCartWithAvailability($pdo, $user_id) {
    try {
        $sql = "SELECT c.*, s.name, s.price_per_day, s.deposit_amount, s.image,
                s.occasion, s.fabric,
                (SELECT COUNT(*) FROM bookings b 
                 WHERE b.saree_id = c.saree_id 
                 AND b.status IN ('pending', 'confirmed')
                 AND (
                     (b.checkin <= c.checkout AND b.checkout >= c.checkin) OR
                     (b.checkin <= c.checkout AND b.checkout >= c.checkin) OR
                     (b.checkin >= c.checkin AND b.checkout <= c.checkout)
                 )
                 AND b.id != c.id
                ) as booking_conflicts,
                (SELECT COUNT(*) FROM booking_locks bl 
                 WHERE bl.saree_id = c.saree_id 
                 AND bl.expires_at > NOW()
                 AND bl.user_id != c.user_id
                 AND (
                     (bl.checkin <= c.checkout AND bl.checkout >= c.checkin) OR
                     (bl.checkin <= c.checkout AND bl.checkout >= c.checkin) OR
                     (bl.checkin >= c.checkin AND bl.checkout <= c.checkout)
                 )
                ) as lock_conflicts
                FROM cart c
                JOIN sarees s ON c.saree_id = s.id
                WHERE c.user_id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Get cart failed: " . $e->getMessage());
        return [];
    }
}

function getCartCount($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("SELECT SUM(quantity) as count FROM cart WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}
?>