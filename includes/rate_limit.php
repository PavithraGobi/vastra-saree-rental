<?php
// includes/rate_limit.php - Session only (No database)

class RateLimiter {
    private $maxAttempts;
    private $lockoutMinutes;
    private $sessionKey = 'login_attempts';

    public function __construct($pdo = null, string $table = '', int $maxAttempts = 5, int $lockoutMinutes = 15) {
        $this->maxAttempts = $maxAttempts;
        $this->lockoutMinutes = $lockoutMinutes;
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION[$this->sessionKey])) {
            $_SESSION[$this->sessionKey] = [];
        }
    }

    public function check($email) {
        if (isset($_SESSION[$this->sessionKey][$email])) {
            $data = $_SESSION[$this->sessionKey][$email];
            
            if ($data['locked_until'] && time() < $data['locked_until']) {
                $remaining = ceil(($data['locked_until'] - time()) / 60);
                throw new Exception("Too many login attempts. Please wait {$remaining} minutes.");
            }
            
            if ($data['locked_until'] && time() >= $data['locked_until']) {
                unset($_SESSION[$this->sessionKey][$email]);
                return true;
            }
            
            if ($data['attempts'] >= $this->maxAttempts) {
                $data['locked_until'] = time() + ($this->lockoutMinutes * 60);
                $_SESSION[$this->sessionKey][$email] = $data;
                throw new Exception("Too many login attempts. Please wait {$this->lockoutMinutes} minutes.");
            }
        }
        
        return true;
    }

    public function recordFailed($email) {
        if (!isset($_SESSION[$this->sessionKey][$email])) {
            $_SESSION[$this->sessionKey][$email] = [
                'attempts' => 0,
                'locked_until' => null
            ];
        }
        
        $_SESSION[$this->sessionKey][$email]['attempts']++;
        
        if ($_SESSION[$this->sessionKey][$email]['attempts'] >= $this->maxAttempts) {
            $_SESSION[$this->sessionKey][$email]['locked_until'] = time() + ($this->lockoutMinutes * 60);
        }
    }

    public function clear($email) {
        if (isset($_SESSION[$this->sessionKey][$email])) {
            unset($_SESSION[$this->sessionKey][$email]);
        }
        return true;
    }
}
?>