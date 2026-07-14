<?php
/**
 * Authentication Controller
 */

class AuthController extends Controller
{
    private $userModel;

    /**
     * Constructor
     */
    public function __construct()
    {
        // Don't enforce auth check for auth controller
        $this->db = Database::getInstance();
        $this->userModel = new UserModel();
        $this->initializeSession();
    }

    /**
     * Initialize session
     */
    private function initializeSession()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => SESSION_TIMEOUT,
                'path' => '/',
                'domain' => $_SERVER['HTTP_HOST'],
                'secure' => SESSION_SECURE,
                'httponly' => SESSION_HTTPONLY,
                'samesite' => SESSION_SAMESITE,
            ]);
            session_start();
        }
    }

    /**
     * Login page
     */
    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->processLogin();
        }

        $data = [];
        $data['csrf_token'] = $this->setCSRFToken();
        $data['message'] = getMessage();

        return $this->render('auth/login', $data);
    }

    /**
     * Process login
     */
    private function processLogin()
    {
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || !$this->verifyCSRFToken($_POST['csrf_token'])) {
            $this->json(['success' => false, 'message' => 'Invalid security token'], 403);
        }

        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $rememberMe = isset($_POST['remember_me']);

        // Validate input
        if (empty($username) || empty($password)) {
            $this->json(['success' => false, 'message' => 'Username and password are required'], 400);
        }

        // Get user
        $user = $this->userModel->getByUsername($username);

        if (!$user) {
            // Log failed login attempt
            $this->logFailedLogin($username, 'User not found');
            $this->json(['success' => false, 'message' => 'Invalid username or password'], 401);
        }

        // Check if user is active
        if ($user['status'] !== 'active') {
            $this->logFailedLogin($username, 'Account inactive');
            $this->json(['success' => false, 'message' => 'Your account is ' . $user['status']], 401);
        }

        // Verify password
        if (!verifyPassword($password, $user['password'])) {
            $this->logFailedLogin($username, 'Invalid password');
            $this->json(['success' => false, 'message' => 'Invalid username or password'], 401);
        }

        // Check for 2FA
        if ($user['two_fa_enabled']) {
            $_SESSION['2fa_pending'] = true;
            $_SESSION['2fa_user_id'] = $user['id'];
            $this->json(['success' => true, 'message' => 'Please enter 2FA code', '2fa_required' => true]);
        }

        // Set session
        $this->setUserSession($user);

        // Update last login
        $this->userModel->updateLastLogin($user['id']);

        // Log successful login
        $this->logSuccessfulLogin($user['id']);

        // Set remember me cookie
        if ($rememberMe) {
            $token = generateToken();
            setcookie('remember_token', $token, time() + REMEMBER_ME_DURATION, '/', '', SESSION_SECURE, SESSION_HTTPONLY);
            $this->userModel->update($user['id'], ['remember_token' => $token]);
        }

        $this->json(['success' => true, 'message' => 'Login successful', 'redirect' => APP_URL . '/dashboard.php']);
    }

    /**
     * Set user session
     */
    private function setUserSession($user)
    {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['avatar'] = $user['avatar'];
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
    }

    /**
     * Logout
     */
    public function logout()
    {
        // Log logout
        if (isset($_SESSION['user_id'])) {
            $this->logLogout($_SESSION['user_id']);
        }

        // Clear remember me cookie
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/', '', SESSION_SECURE, SESSION_HTTPONLY);
            if (isset($_SESSION['user_id'])) {
                $this->userModel->update($_SESSION['user_id'], ['remember_token' => null]);
            }
        }

        // Clear session
        $_SESSION = [];
        session_destroy();

        header('Location: ' . APP_URL . '/login.php?logged_out=1');
        exit;
    }

    /**
     * Register page
     */
    public function register()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->processRegister();
        }

        $data = [];
        $data['csrf_token'] = $this->setCSRFToken();

        return $this->render('auth/register', $data);
    }

    /**
     * Process registration
     */
    private function processRegister()
    {
        if (!isset($_POST['csrf_token']) || !$this->verifyCSRFToken($_POST['csrf_token'])) {
            $this->json(['success' => false, 'message' => 'Invalid security token'], 403);
        }

        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirmPassword = trim($_POST['confirm_password'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');

        // Validate input
        if (empty($username) || empty($email) || empty($password) || empty($fullName)) {
            $this->json(['success' => false, 'message' => 'All fields are required'], 400);
        }

        if (strlen($username) < 3) {
            $this->json(['success' => false, 'message' => 'Username must be at least 3 characters'], 400);
        }

        if (!$this->validateEmail($email)) {
            $this->json(['success' => false, 'message' => 'Invalid email format'], 400);
        }

        if (strlen($password) < 8) {
            $this->json(['success' => false, 'message' => 'Password must be at least 8 characters'], 400);
        }

        if ($password !== $confirmPassword) {
            $this->json(['success' => false, 'message' => 'Passwords do not match'], 400);
        }

        if ($this->userModel->usernameExists($username)) {
            $this->json(['success' => false, 'message' => 'Username already exists'], 400);
        }

        if ($this->userModel->emailExists($email)) {
            $this->json(['success' => false, 'message' => 'Email already exists'], 400);
        }

        // Create user
        $userData = [
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'full_name' => $fullName,
            'role' => 'Staff',
            'status' => 'active',
        ];

        if ($this->userModel->createUser($userData)) {
            $this->json(['success' => true, 'message' => 'Registration successful! Please login.', 'redirect' => APP_URL . '/login.php']);
        } else {
            $this->json(['success' => false, 'message' => 'Registration failed. Please try again.'], 500);
        }
    }

    /**
     * Forgot password page
     */
    public function forgotPassword()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->processForgotPassword();
        }

        $data = [];
        $data['csrf_token'] = $this->setCSRFToken();

        return $this->render('auth/forgot_password', $data);
    }

    /**
     * Process forgot password
     */
    private function processForgotPassword()
    {
        if (!isset($_POST['csrf_token']) || !$this->verifyCSRFToken($_POST['csrf_token'])) {
            $this->json(['success' => false, 'message' => 'Invalid security token'], 403);
        }

        $email = trim($_POST['email'] ?? '');

        if (empty($email) || !$this->validateEmail($email)) {
            $this->json(['success' => false, 'message' => 'Please enter a valid email'], 400);
        }

        $user = $this->userModel->getByEmail($email);

        if (!$user) {
            // Don't reveal if email exists
            $this->json(['success' => true, 'message' => 'If an account exists with this email, you will receive password reset instructions']);
        }

        // Generate reset token
        $resetToken = generateToken();
        $this->userModel->setResetToken($user['id'], $resetToken);

        // Send reset email
        $resetUrl = APP_URL . '/reset-password.php?token=' . $resetToken . '&email=' . urlencode($email);
        $emailBody = "
            <h2>Password Reset Request</h2>
            <p>Click the link below to reset your password:</p>
            <a href='{$resetUrl}'>Reset Password</a>
            <p>This link will expire in 2 hours.</p>
            <p>If you did not request this, please ignore this email.</p>
        ";

        sendEmail($email, 'Password Reset Request', $emailBody);

        $this->json(['success' => true, 'message' => 'If an account exists with this email, you will receive password reset instructions']);
    }

    /**
     * Reset password page
     */
    public function resetPassword()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->processResetPassword();
        }

        $token = $_GET['token'] ?? '';
        $email = $_GET['email'] ?? '';

        if (empty($token) || empty($email)) {
            return $this->render('auth/reset_password_invalid', ['message' => 'Invalid reset link']);
        }

        $data = [];
        $data['csrf_token'] = $this->setCSRFToken();
        $data['token'] = $token;
        $data['email'] = $email;

        return $this->render('auth/reset_password', $data);
    }

    /**
     * Process reset password
     */
    private function processResetPassword()
    {
        if (!isset($_POST['csrf_token']) || !$this->verifyCSRFToken($_POST['csrf_token'])) {
            $this->json(['success' => false, 'message' => 'Invalid security token'], 403);
        }

        $token = $_POST['token'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($token) || empty($email) || empty($password) || empty($confirmPassword)) {
            $this->json(['success' => false, 'message' => 'All fields are required'], 400);
        }

        if ($password !== $confirmPassword) {
            $this->json(['success' => false, 'message' => 'Passwords do not match'], 400);
        }

        if (strlen($password) < 8) {
            $this->json(['success' => false, 'message' => 'Password must be at least 8 characters'], 400);
        }

        // Verify token
        $user = $this->userModel->verifyResetToken($email, $token);

        if (!$user) {
            $this->json(['success' => false, 'message' => 'Invalid or expired reset token'], 401);
        }

        // Reset password
        if ($this->userModel->resetPassword($user['id'], $password)) {
            $this->json(['success' => true, 'message' => 'Password reset successful! Please login.', 'redirect' => APP_URL . '/login.php']);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to reset password'], 500);
        }
    }

    /**
     * Log failed login attempt
     */
    private function logFailedLogin($username, $reason)
    {
        $sql = "INSERT INTO login_logs (user_id, ip_address, user_agent, login_at, status, device_info) 
                SELECT id, :ip, :agent, NOW(), 'failed', :device FROM users WHERE username = :username
                ON DUPLICATE KEY UPDATE status = 'failed'";

        $this->db->prepare($sql)
            ->bind(':username', $username)
            ->bind(':ip', getClientIp())
            ->bind(':agent', $_SERVER['HTTP_USER_AGENT'] ?? '')
            ->bind(':device', $_SERVER['HTTP_USER_AGENT'] ?? '')
            ->execute();
    }

    /**
     * Log successful login
     */
    private function logSuccessfulLogin($userId)
    {
        $sql = "INSERT INTO login_logs (user_id, ip_address, user_agent, login_at, status) 
                VALUES (:user_id, :ip, :agent, NOW(), 'success')";

        $this->db->prepare($sql)
            ->bind(':user_id', $userId)
            ->bind(':ip', getClientIp())
            ->bind(':agent', $_SERVER['HTTP_USER_AGENT'] ?? '')
            ->execute();
    }

    /**
     * Log logout
     */
    private function logLogout($userId)
    {
        $sql = "UPDATE login_logs SET logout_at = NOW() 
                WHERE user_id = :user_id AND logout_at IS NULL 
                ORDER BY login_at DESC LIMIT 1";

        $this->db->prepare($sql)
            ->bind(':user_id', $userId)
            ->execute();
    }
}
?>
