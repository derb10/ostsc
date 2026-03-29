<?php
/**
 * CSRF Protection Class for OSTSC Library
 * Prevents Cross-Site Request Forgery attacks
 */

class CSRFProtection {
    
    /**
     * Generate a CSRF token and store in session
     */
    public static function generateToken($form_name = 'default') {
        if (!isset($_SESSION['csrf_tokens'])) {
            $_SESSION['csrf_tokens'] = [];
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_tokens'][$form_name] = [
            'token' => $token,
            'time' => time()
        ];
        
        return $token;
    }
    
    /**
     * Get the current CSRF token for a form
     */
    public static function getToken($form_name = 'default') {
        if (isset($_SESSION['csrf_tokens'][$form_name])) {
            $data = $_SESSION['csrf_tokens'][$form_name];
            // Token expires after 2 hours
            if (time() - $data['time'] < 7200) {
                return $data['token'];
            }
        }
        return self::generateToken($form_name);
    }
    
    /**
     * Validate a CSRF token
     */
    public static function validateToken($token, $form_name = 'default') {
        if (!isset($_SESSION['csrf_tokens'][$form_name])) {
            return false;
        }
        
        $data = $_SESSION['csrf_tokens'][$form_name];
        
        // Check token match
        if (!hash_equals($data['token'], $token)) {
            return false;
        }
        
        // Check if token is expired (2 hours)
        if (time() - $data['time'] > 7200) {
            unset($_SESSION['csrf_tokens'][$form_name]);
            return false;
        }
        
        // Use token once - regenerate after validation
        unset($_SESSION['csrf_tokens'][$form_name]);
        
        return true;
    }
    
    /**
     * Get the HTML input field for CSRF token
     */
    public static function inputField($form_name = 'default') {
        $token = self::getToken($form_name);
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
    }
    
    /**
     * Get form field name to use
     */
    public static function getFieldName() {
        return 'csrf_token';
    }
}

/**
 * Helper function to check if form submission is valid
 */
function validateCSRF($form_name = 'default') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    
    if (empty($token)) {
        return false;
    }
    
    return CSRFProtection::validateToken($token, $form_name);
}

/**
 * Generate a CSRF token for a form
 */
function generateCSRF($form_name = 'default') {
    return CSRFProtection::getToken($form_name);
}
