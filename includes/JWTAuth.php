<?php
/**
 * OSTSC Library - JWT Authentication
 * Simple JWT implementation for API authentication
 */

class JWTAuth {
    private $db;
    private $secret_key;
    private $algorithm = 'HS256';
    private $expiry_hours = 24;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->secret_key = defined('JWT_SECRET') ? JWT_SECRET : 'ostsc-default-secret-key-change-in-production';
    }
    
    /**
     * Generate JWT token for user
     */
    public function generateToken($user_id, $role = 'member') {
        $issued_at = time();
        $expires_at = $issued_at + ($this->expiry_hours * 3600);
        
        $payload = [
            'iss' => 'ostsc-library',
            'iat' => $issued_at,
            'exp' => $expires_at,
            'user_id' => $user_id,
            'role' => $role
        ];
        
        $header = [
            'typ' => 'JWT',
            'alg' => $this->algorithm
        ];
        
        $header_encoded = $this->base64UrlEncode(json_encode($header));
        $payload_encoded = $this->base64UrlEncode(json_encode($payload));
        
        $signature = hash_hmac('sha256', "$header_encoded.$payload_encoded", $this->secret_key, true);
        $signature_encoded = $this->base64UrlEncode($signature);
        
        $token = "$header_encoded.$payload_encoded.$signature_encoded";
        
        // Store token in database for validation
        $this->storeToken($user_id, $token, $expires_at);
        
        return $token;
    }
    
    /**
     * Validate JWT token
     */
    public function validateToken($token) {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return ['valid' => false, 'error' => 'Invalid token format'];
        }
        
        list($header_encoded, $payload_encoded, $signature_encoded) = $parts;
        
        // Verify signature
        $expected_signature = hash_hmac('sha256', "$header_encoded.$payload_encoded", $this->secret_key, true);
        $expected_signature_encoded = $this->base64UrlEncode($expected_signature);
        
        if (!hash_equals($signature_encoded, $expected_signature_encoded)) {
            return ['valid' => false, 'error' => 'Invalid signature'];
        }
        
        // Decode payload
        $payload = json_decode($this->base64UrlDecode($payload_encoded), true);
        
        if (!$payload) {
            return ['valid' => false, 'error' => 'Invalid payload'];
        }
        
        // Check expiry
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return ['valid' => false, 'error' => 'Token expired'];
        }
        
        // Check if token is revoked
        if ($this->isTokenRevoked($token)) {
            return ['valid' => false, 'error' => 'Token revoked'];
        }
        
        return [
            'valid' => true,
            'user_id' => $payload['user_id'] ?? null,
            'role' => $payload['role'] ?? 'member',
            'exp' => $payload['exp'] ?? null
        ];
    }
    
    /**
     * Refresh token
     */
    public function refreshToken($token) {
        $validation = $this->validateToken($token);
        if (!$validation['valid']) {
            return null;
        }
        
        // Revoke old token
        $this->revokeToken($token);
        
        // Generate new token
        return $this->generateToken($validation['user_id'], $validation['role']);
    }
    
    /**
     * Revoke token
     */
    public function revokeToken($token) {
        try {
            $this->db->update('api_tokens', ['revoked' => 1], 'token = ?', [$token]);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Revoke all tokens for user
     */
    public function revokeAllUserTokens($user_id) {
        try {
            $this->db->update('api_tokens', ['revoked' => 1], 'user_id = ?', [$user_id]);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get Bearer token from Authorization header
     */
    public function getBearerToken() {
        $headers = getallheaders();
        $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        
        if (preg_match('/Bearer\s+(.+)$/i', $auth, $matches)) {
            return $matches[1];
        }
        
        return null;
    }
    
    /**
     * Authenticate request and return user data
     */
    public function authenticate() {
        $token = $this->getBearerToken();
        
        if (!$token) {
            return ['authenticated' => false, 'error' => 'No token provided'];
        }
        
        $validation = $this->validateToken($token);
        
        if (!$validation['valid']) {
            return ['authenticated' => false, 'error' => $validation['error']];
        }
        
        // Get user data
        $user = $this->db->fetchOne(
            "SELECT id, name, email, role, member_id FROM users WHERE id = ? AND status = 'active'",
            [$validation['user_id']]
        );
        
        if (!$user) {
            return ['authenticated' => false, 'error' => 'User not found'];
        }
        
        return [
            'authenticated' => true,
            'user_id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'member_id' => $user['member_id']
        ];
    }
    
    /**
     * Check if user has role
     */
    public function hasRole($required_role) {
        $auth = $this->authenticate();
        if (!$auth['authenticated']) return false;
        
        $role_hierarchy = ['member' => 1, 'librarian' => 2, 'admin' => 3];
        $user_level = $role_hierarchy[$auth['role']] ?? 0;
        $required_level = $role_hierarchy[$required_role] ?? 0;
        
        return $user_level >= $required_level;
    }
    
    /**
     * Store token in database
     */
    private function storeToken($user_id, $token, $expires_at) {
        try {
            $this->db->insert('api_tokens', [
                'user_id' => $user_id,
                'token' => $token,
                'expires_at' => date('Y-m-d H:i:s', $expires_at),
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // Clean up expired tokens
            $this->db->query("DELETE FROM api_tokens WHERE expires_at < NOW()");
        } catch (Exception $e) {
            // Silently fail - token still works without DB storage
        }
    }
    
    /**
     * Check if token is revoked
     */
    private function isTokenRevoked($token) {
        try {
            $result = $this->db->fetchOne("SELECT revoked FROM api_tokens WHERE token = ?", [$token]);
            return $result && $result['revoked'];
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Base64 URL encode
     */
    private function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    
    /**
     * Base64 URL decode
     */
    private function base64UrlDecode($data) {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
