<?php
/**
 * Google OAuth Configuration and Functions
 */

// Google OAuth Configuration
// You need to set these values from your Google Cloud Console
function getGoogleClientId() {
    $clientId = getenv('GOOGLE_CLIENT_ID');
    if (!$clientId) {
        // Load from .env file if not set in environment
        if (file_exists(__DIR__ . '/../.env')) {
            $env = parse_ini_file(__DIR__ . '/../.env');
            $clientId = isset($env['GOOGLE_CLIENT_ID']) ? $env['GOOGLE_CLIENT_ID'] : '';
        }
    }
    return $clientId ?: 'YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com';
}

function getGoogleClientSecret() {
    $clientSecret = getenv('GOOGLE_CLIENT_SECRET');
    if (!$clientSecret) {
        // Load from .env file if not set in environment
        if (file_exists(__DIR__ . '/../.env')) {
            $env = parse_ini_file(__DIR__ . '/../.env');
            $clientSecret = isset($env['GOOGLE_CLIENT_SECRET']) ? $env['GOOGLE_CLIENT_SECRET'] : '';
        }
    }
    return $clientSecret ?: 'YOUR_GOOGLE_CLIENT_SECRET';
}

define('GOOGLE_CLIENT_ID', getGoogleClientId());
define('GOOGLE_CLIENT_SECRET', getGoogleClientSecret());

// Determine the base URL more reliably
$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://";
if (isset($_SERVER['HTTP_HOST'])) {
    $base_url .= $_SERVER['HTTP_HOST'];
} else {
    // Default to localhost for development
    $base_url .= 'localhost';
}

// For development, we'll use localhost as the standard redirect
// In production, you should update this to your domain
// Make sure this matches exactly what you register in Google Cloud Console
define('GOOGLE_REDIRECT_URL', 'http://localhost/google_callback.php');

// Google OAuth URLs
define('GOOGLE_AUTH_URL', 'https://accounts.google.com/o/oauth2/auth');
define('GOOGLE_TOKEN_URL', 'https://accounts.google.com/o/oauth2/token');
define('GOOGLE_USER_INFO_URL', 'https://www.googleapis.com/oauth2/v1/userinfo');

// Function to generate Google OAuth login URL
function getGoogleLoginUrl() {
    $params = [
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => GOOGLE_REDIRECT_URL,
        'scope' => 'email profile',
        'response_type' => 'code',
        'access_type' => 'online'
    ];
    
    return GOOGLE_AUTH_URL . '?' . http_build_query($params);
}

// Function to exchange authorization code for access token
function getGoogleAccessToken($code) {
    $params = [
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URL,
        'grant_type' => 'authorization_code',
        'code' => $code
    ];
    
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, GOOGLE_TOKEN_URL);
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($params));
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($curl);
    curl_close($curl);
    
    return json_decode($response, true);
}

// Function to get user info from Google
function getGoogleUserInfo($access_token) {
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, GOOGLE_USER_INFO_URL . '?access_token=' . $access_token);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($curl);
    curl_close($curl);
    
    return json_decode($response, true);
}

// Function to check if user exists by Google ID
function getUserByGoogleId($conn, $google_id) {
    $stmt = $conn->prepare("SELECT id, username, first_name, last_name, role FROM users WHERE google_id = ?");
    $stmt->bind_param("s", $google_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->num_rows > 0 ? $result->fetch_assoc() : null;
}

// Function to check if Google OAuth is configured
function isGoogleAuthConfigured() {
    return GOOGLE_CLIENT_ID !== 'YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com' && 
           GOOGLE_CLIENT_SECRET !== 'YOUR_GOOGLE_CLIENT_SECRET';
}

// Debug function to show current configuration
function debugGoogleConfig() {
    echo "<h2>Google OAuth Debug Information</h2>";
    echo "<p>Client ID: " . GOOGLE_CLIENT_ID . "</p>";
    echo "<p>Redirect URI: " . GOOGLE_REDIRECT_URL . "</p>";
    echo "<p>Current URL: http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] . "</p>";
}
?>