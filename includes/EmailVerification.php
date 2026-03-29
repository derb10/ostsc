<?php
/**
 * OSTSC Library - Email Verification System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/email-notifications.php';

class EmailVerification {
    private $db;
    private $base_url;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->base_url = defined('SITE_URL') ? rtrim(SITE_URL, '/') : 'http://localhost/ostsc';
    }
    
    /**
     * Generate verification token
     */
    public function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    /**
     * Create verification record and send email
     */
    public function sendVerificationEmail($user_id, $email) {
        $token = $this->generateToken();
        
        // Store token in database
        try {
            $this->db->update('users', [
                'verification_token' => $token,
                'email_verified' => 0
            ], 'id = ?', [$user_id]);
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Database error'];
        }
        
        // Build verification URL
        $verify_url = $this->base_url . '/verify-email.php?token=' . $token;
        
        // Email content
        $subject = 'Verify Your OSTSC Library Account';
        $body = $this->buildVerificationEmail($verify_url);
        
        // Send email
        $sent = $this->sendEmail($email, $subject, $body);
        
        if ($sent) {
            return ['success' => true, 'message' => 'Verification email sent'];
        } else {
            return ['success' => false, 'error' => 'Failed to send email'];
        }
    }
    
    /**
     * Verify token
     */
    public function verifyToken($token) {
        $token = trim($token);
        if (empty($token)) {
            return ['success' => false, 'error' => 'Invalid token'];
        }
        
        $user = $this->db->fetchOne(
            "SELECT id, name, email FROM users WHERE verification_token = ? AND email_verified = 0",
            [$token]
        );
        
        if (!$user) {
            return ['success' => false, 'error' => 'Invalid or expired token'];
        }
        
        // Update user
        $this->db->update('users', [
            'email_verified' => 1,
            'verification_token' => null
        ], 'id = ?', [$user['id']]);
        
        return [
            'success' => true,
            'user_id' => $user['id'],
            'name' => $user['name'],
            'message' => 'Email verified successfully'
        ];
    }
    
    /**
     * Check if user has verified email
     */
    public function isVerified($user_id) {
        $user = $this->db->fetchOne("SELECT email_verified FROM users WHERE id = ?", [$user_id]);
        return $user && $user['email_verified'];
    }
    
    /**
     * Resend verification email
     */
    public function resendVerification($user_id) {
        $user = $this->db->fetchOne("SELECT id, name, email FROM users WHERE id = ?", [$user_id]);
        
        if (!$user) {
            return ['success' => false, 'error' => 'User not found'];
        }
        
        if ($user['email_verified']) {
            return ['success' => false, 'error' => 'Email already verified'];
        }
        
        return $this->sendVerificationEmail($user['id'], $user['email']);
    }
    
    /**
     * Build verification email HTML
     */
    private function buildVerificationEmail($verify_url) {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #dc2626; color: white; padding: 20px; text-align: center; }
                .content { padding: 30px; background: #f9fafb; }
                .button { display: inline-block; padding: 12px 30px; background: #dc2626; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                .footer { padding: 20px; text-align: center; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>OSTSC Library</h1>
                </div>
                <div class="content">
                    <h2>Verify Your Email Address</h2>
                    <p>Thank you for registering with OSTSC Library. Please verify your email address by clicking the button below:</p>
                    <p style="text-align: center;">
                        <a href="' . $verify_url . '" class="button">Verify Email</a>
                    </p>
                    <p>Or copy and paste this link into your browser:</p>
                    <p style="word-break: break-all; color: #666;">' . $verify_url . '</p>
                    <p>This link will expire in 24 hours.</p>
                    <p>If you did not create an account, please ignore this email.</p>
                </div>
                <div class="footer">
                    <p>OSTSC Library - Oromia Science Cafe</p>
                    <p>&copy; ' . date('Y') . ' OSTSC. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>';
    }
    
    /**
     * Send email
     */
    private function sendEmail($to, $subject, $body) {
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: OSTSC Library <noreply@ostsc.org>'
        ];
        
        return mail($to, $subject, $body, implode("\r\n", $headers));
    }
}
