<?php
// includes/rate_limit.php
class RateLimiter {
    private $pdo;
    private $maxAttempts = 5;
    private $lockoutMinutes = 15;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function check($email) {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM login_attempts 
            WHERE email = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL ? MINUTE)
        ");
        $stmt->execute([$email, $this->lockoutMinutes]);
        $count = $stmt->fetchColumn();
        
        if ($count >= $this->maxAttempts) {
            throw new Exception("Too many login attempts. Please wait {$this->lockoutMinutes} minutes.");
        }
    }
    
    public function recordFailed($email) {
        $stmt = $this->pdo->prepare("INSERT INTO login_attempts (email, attempt_time) VALUES (?, NOW())");
        $stmt->execute([$email]);
    }
    
    public function clear($email) {
        $stmt = $this->pdo->prepare("DELETE FROM login_attempts WHERE email = ?");
        $stmt->execute([$email]);
    }
}