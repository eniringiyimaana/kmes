<?php
/**
 * CSRF Protection
 */

class CSRF {
    public static function generateToken() {
        // Start session if not started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
        }
        return $_SESSION['csrf_token'];
    }
    
    public static function getTokenField() {
        $token = self::generateToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
    }
    
    public static function verifyToken($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['csrf_token'])) {
            error_log("CSRF: No session token found");
            return false;
        }
        
        if ($token !== $_SESSION['csrf_token']) {
            error_log("CSRF: Token mismatch. Received: " . substr($token, 0, 20) . "... Expected: " . substr($_SESSION['csrf_token'], 0, 20) . "...");
            return false;
        }
        
        return true;
    }
    
    public static function validateRequest() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (empty($token) || !self::verifyToken($token)) {
                // Log the error for debugging
                error_log("CSRF validation failed. Token: " . substr($token, 0, 20) . "... Session token: " . (isset($_SESSION['csrf_token']) ? substr($_SESSION['csrf_token'], 0, 20) . "..." : "NOT SET"));
                
                // Show a user-friendly error page
                http_response_code(403);
                ?>
                <!DOCTYPE html>
                <html>
                <head>
                    <title>CSRF Validation Failed</title>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <script src="https://cdn.tailwindcss.com"></script>
                </head>
                <body class="bg-gray-100 flex items-center justify-center min-h-screen">
                    <div class="bg-white p-8 rounded-lg shadow-lg max-w-md text-center">
                        <div class="text-red-500 text-5xl mb-4">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <h1 class="text-2xl font-bold text-gray-800 mb-2">Security Validation Failed</h1>
                        <p class="text-gray-600 mb-4">Your session has expired or the form token is invalid. Please refresh the page and try again.</p>
                        <a href="javascript:history.back()" class="inline-block bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                            Go Back
                        </a>
                        <a href="<?php echo BASE_URL; ?>/login.php" class="inline-block ml-2 bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition">
                            Login Again
                        </a>
                    </div>
                </body>
                </html>
                <?php
                exit;
            }
            // Do NOT unset the token here - it breaks subsequent requests
        }
        return true;
    }
}
