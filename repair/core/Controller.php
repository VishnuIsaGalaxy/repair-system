<?php
/**
 * Base Controller Class
 * All controllers should extend this class
 */

class Controller
{
    protected $db;
    protected $request;
    protected $response;
    protected $user = null;
    protected $permissions = [];

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->initializeSession();
        $this->checkAuth();
    }

    /**
     * Initialize session
     */
    protected function initializeSession()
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

        // Check session timeout
        if (isset($_SESSION['last_activity'])) {
            if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
                session_destroy();
                header('Location: ' . APP_URL . '/login.php?expired=1');
                exit;
            }
        }
        $_SESSION['last_activity'] = time();
    }

    /**
     * Check if user is authenticated
     */
    protected function checkAuth()
    {
        if (!isset($_SESSION['user_id'])) {
            $currentFile = basename($_SERVER['PHP_SELF']);
            if ($currentFile !== 'login.php' && $currentFile !== 'register.php') {
                header('Location: ' . APP_URL . '/login.php');
                exit;
            }
        } else {
            $this->loadUserData();
        }
    }

    /**
     * Load user data from session
     */
    protected function loadUserData()
    {
        $this->user = [
            'id' => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['username'] ?? null,
            'email' => $_SESSION['email'] ?? null,
            'role' => $_SESSION['role'] ?? null,
            'full_name' => $_SESSION['full_name'] ?? null,
            'avatar' => $_SESSION['avatar'] ?? null,
        ];
    }

    /**
     * Check user role
     */
    protected function hasRole($role)
    {
        return isset($this->user['role']) && $this->user['role'] === $role;
    }

    /**
     * Check multiple roles
     */
    protected function hasAnyRole($roles)
    {
        return isset($this->user['role']) && in_array($this->user['role'], $roles);
    }

    /**
     * Render view
     */
    protected function render($view, $data = [])
    {
        extract($data);
        $viewPath = __DIR__ . '/../app/views/' . $view . '.php';

        if (!file_exists($viewPath)) {
            throw new Exception("View not found: $viewPath");
        }

        ob_start();
        include $viewPath;
        return ob_get_clean();
    }

    /**
     * Redirect to URL
     */
    protected function redirect($url)
    {
        header('Location: ' . $url);
        exit;
    }

    /**
     * Return JSON response
     */
    protected function json($data, $statusCode = 200)
    {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        echo json_encode($data);
        exit;
    }

    /**
     * Set CSRF token
     */
    protected function setCSRFToken()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Verify CSRF token
     */
    protected function verifyCSRFToken($token)
    {
        return hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }

    /**
     * Sanitize input
     */
    protected function sanitize($data)
    {
        if (is_array($data)) {
            return array_map([$this, 'sanitize'], $data);
        }
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate email
     */
    protected function validateEmail($email)
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Get current user
     */
    protected function getCurrentUser()
    {
        return $this->user;
    }

    /**
     * Check if user is admin
     */
    protected function isAdmin()
    {
        return $this->hasRole('Admin');
    }

    /**
     * Log activity
     */
    protected function logActivity($action, $description, $module = 'System')
    {
        if (!$this->user) return false;

        $sql = "INSERT INTO activity_logs (user_id, action, description, module, ip_address, user_agent, created_at) 
                VALUES (:user_id, :action, :description, :module, :ip, :agent, NOW())";

        return $this->db->prepare($sql)
            ->bind(':user_id', $this->user['id'])
            ->bind(':action', $action)
            ->bind(':description', $description)
            ->bind(':module', $module)
            ->bind(':ip', $_SERVER['REMOTE_ADDR'])
            ->bind(':agent', $_SERVER['HTTP_USER_AGENT'])
            ->execute();
    }
}
?>
