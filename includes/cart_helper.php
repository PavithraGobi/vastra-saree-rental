<?php
// includes/cart_helper.php

// ─── CHECK AVAILABILITY EXCLUDING USER'S OWN CART ───
function checkAvailabilityExcludingOwn($pdo, $saree_id, $rental_from, $rental_to, $user_id, $exclude_cart_id = null) {
    try {
        // Check overlapping bookings that occupy the saree for these dates
        $sql = "SELECT COUNT(*) as count FROM rentals 
                WHERE saree_id = ? 
                AND status IN ('pending', 'confirmed', 'approved', 'active')
                AND (
                    (rental_from <= ? AND rental_to >= ?) OR
                    (rental_from <= ? AND rental_to >= ?) OR
                    (rental_from >= ? AND rental_to <= ?)
                )";
        
        $params = [
            $saree_id,
            $rental_to, $rental_from,
            $rental_to, $rental_from,
            $rental_from, $rental_to
        ];
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $bookings = $stmt->fetchColumn();
        
        // Check active locks (excluding user's own locks)
        $lockSql = "SELECT COUNT(*) as count FROM booking_locks 
                    WHERE saree_id = ? 
                    AND expires_at > NOW()
                    AND user_id != ?
                    AND (
                        (rental_from <= ? AND rental_to >= ?) OR
                        (rental_from <= ? AND rental_to >= ?) OR
                        (rental_from >= ? AND rental_to <= ?)
                    )";
        
        $lockParams = [
            $saree_id,
            $user_id,
            $rental_to, $rental_from,
            $rental_to, $rental_from,
            $rental_from, $rental_to
        ];
        
        $lockStmt = $pdo->prepare($lockSql);
        $lockStmt->execute($lockParams);
        $locks = $lockStmt->fetchColumn();
        
        // Check other users' carts (excluding user's own cart)
        $cartSql = "SELECT COUNT(*) as count FROM cart 
                    WHERE saree_id = ? 
                    AND user_id != ?
                    AND (
                        (rental_from <= ? AND rental_to >= ?) OR
                        (rental_from <= ? AND rental_to >= ?) OR
                        (rental_from >= ? AND rental_to <= ?)
                    )";
        
        $cartParams = [
            $saree_id,
            $user_id,
            $rental_to, $rental_from,
            $rental_to, $rental_from,
            $rental_from, $rental_to
        ];
        
        // If excluding a specific cart item (for updates)
        if ($exclude_cart_id) {
            $cartSql .= " AND id != ?";
            $cartParams[] = $exclude_cart_id;
        }
        
        $cartStmt = $pdo->prepare($cartSql);
        $cartStmt->execute($cartParams);
        $carts = $cartStmt->fetchColumn();
        
        return $bookings == 0 && $locks == 0 && $carts == 0;
        
    } catch (Exception $e) {
        error_log("Availability check failed: " . $e->getMessage());
        return false;
    }
}

// ─── ORIGINAL checkAvailability ───
function checkAvailability($pdo, $saree_id, $rental_from, $rental_to, $user_id = null) {
    return checkAvailabilityExcludingOwn($pdo, $saree_id, $rental_from, $rental_to, $user_id, null);
}

// ─── ACQUIRE LOCK ───
function acquireLock($pdo, $saree_id, $rental_from, $rental_to, $user_id) {
    try {
        // Clean up expired locks
        $cleanup = $pdo->prepare("DELETE FROM booking_locks WHERE expires_at < NOW()");
        $cleanup->execute();
        
        // Check if already locked by someone else
        if (!checkAvailabilityExcludingOwn($pdo, $saree_id, $rental_from, $rental_to, $user_id)) {
            return false;
        }
        
        // Get or create lock
        $session_id = session_id();
        
        $sql = "INSERT INTO booking_locks (saree_id, rental_from, rental_to, user_id, session_id) 
                VALUES (?, ?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE 
                user_id = VALUES(user_id),
                session_id = VALUES(session_id),
                locked_at = CURRENT_TIMESTAMP,
                expires_at = CURRENT_TIMESTAMP + INTERVAL 5 MINUTE";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([$saree_id, $rental_from, $rental_to, $user_id, $session_id]);
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Lock acquisition failed: " . $e->getMessage());
        return false;
    }
}

// ─── RELEASE LOCK ───
function releaseLock($pdo, $saree_id, $rental_from, $rental_to, $user_id) {
    try {
        $sql = "DELETE FROM booking_locks 
                WHERE saree_id = ? 
                AND rental_from = ? 
                AND rental_to = ? 
                AND user_id = ?";
        
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$saree_id, $rental_from, $rental_to, $user_id]);
        
    } catch (Exception $e) {
        error_log("Lock release failed: " . $e->getMessage());
        return false;
    }
}

// ─── RELEASE ALL LOCKS ───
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

// ─── GET CART WITH AVAILABILITY ───
function getCartWithAvailability($pdo, $user_id) {
    try {
        $sql = "SELECT c.*, s.name, s.price_per_day, s.deposit_amount, s.image,
                s.occasion, s.fabric,
                (SELECT COUNT(*) FROM rentals b 
                 WHERE b.saree_id = c.saree_id 
                 AND b.status IN ('pending', 'confirmed', 'approved', 'active')
                 AND (
                     (b.rental_from <= c.rental_to AND b.rental_to >= c.rental_from) OR
                     (b.rental_from <= c.rental_to AND b.rental_to >= c.rental_from) OR
                     (b.rental_from >= c.rental_from AND b.rental_to <= c.rental_to)
                 )
                ) as booking_conflicts,
                (SELECT COUNT(*) FROM booking_locks bl 
                 WHERE bl.saree_id = c.saree_id 
                 AND bl.expires_at > NOW()
                 AND bl.user_id != c.user_id
                 AND (
                     (bl.rental_from <= c.rental_to AND bl.rental_to >= c.rental_from) OR
                     (bl.rental_from <= c.rental_to AND bl.rental_to >= c.rental_from) OR
                     (bl.rental_from >= c.rental_from AND bl.rental_to <= c.rental_to)
                 )
                ) as lock_conflicts
                FROM cart c
                JOIN sarees s ON c.saree_id = s.id
                WHERE c.user_id = ?
                ORDER BY c.added_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Get cart failed: " . $e->getMessage());
        return [];
    }
}

// ─── GET CART COUNT ───
function getCartCount($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("SELECT SUM(quantity) as count FROM cart WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch();
        return (int)($result['count'] ?? 0);
        
    } catch (Exception $e) {
        error_log("Get cart count failed: " . $e->getMessage());
        return 0;
    }
}

// ─── CALCULATE DAYS ───
function calculateDays($rental_from, $rental_to) {
    try {
        $date1 = new DateTime($rental_from);
        $date2 = new DateTime($rental_to);
        $interval = $date1->diff($date2);
        return $interval->days;
        
    } catch (Exception $e) {
        error_log("Calculate days failed: " . $e->getMessage());
        return 0;
    }
}
?>