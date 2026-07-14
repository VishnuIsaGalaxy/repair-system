<?php
/**
 * User Controller
 * Handles user management CRUD operations
 */

class UserController extends Controller
{
    private $userModel;

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Check if user has permission
        if (!$this->isAdmin()) {
            $this->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        $this->userModel = new UserModel();
    }

    /**
     * Get all users (paginated)
     */
    public function getAll()
    {
        $page = $_GET['page'] ?? 1;
        $perPage = $_GET['per_page'] ?? RECORDS_PER_PAGE;
        $search = $_GET['search'] ?? '';
        $role = $_GET['role'] ?? '';

        // Build conditions
        $conditions = [];
        if ($role) {
            $conditions['role'] = $role;
        }

        // Get paginated results
        $result = $this->userModel->paginate($page, $perPage, $conditions);

        // Add additional info to each user
        foreach ($result['data'] as &$user) {
            unset($user['password']);
            unset($user['reset_token']);
            unset($user['two_fa_secret']);
        }

        $this->json([
            'success' => true,
            'data' => $result['data'],
            'pagination' => [
                'page' => $result['page'],
                'perPage' => $result['perPage'],
                'total' => $result['total'],
                'totalPages' => $result['totalPages'],
            ],
        ]);
    }

    /**
     * Get user by ID
     */
    public function getById()
    {
        $id = $_GET['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'User ID required'], 400);
        }

        $user = $this->userModel->getById($id);

        if (!$user) {
            $this->json(['success' => false, 'message' => 'User not found'], 404);
        }

        // Get user permissions
        $user['permissions'] = $this->userModel->getPermissions($id);

        // Remove sensitive data
        unset($user['password']);
        unset($user['reset_token']);
        unset($user['two_fa_secret']);

        $this->json([
            'success' => true,
            'data' => $user,
        ]);
    }

    /**
     * Create new user
     */
    public function create()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        // Verify CSRF
        if (!$this->verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $this->json(['success' => false, 'message' => 'Invalid security token'], 403);
        }

        // Validate input
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $role = trim($_POST['role'] ?? 'Staff');

        if (empty($username) || empty($email) || empty($password) || empty($fullName)) {
            $this->json(['success' => false, 'message' => 'All fields required'], 400);
        }

        if (strlen($username) < 3) {
            $this->json(['success' => false, 'message' => 'Username min 3 chars'], 400);
        }

        if (!$this->validateEmail($email)) {
            $this->json(['success' => false, 'message' => 'Invalid email'], 400);
        }

        if ($this->userModel->usernameExists($username)) {
            $this->json(['success' => false, 'message' => 'Username exists'], 400);
        }

        if ($this->userModel->emailExists($email)) {
            $this->json(['success' => false, 'message' => 'Email exists'], 400);
        }

        // Create user
        $userData = [
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'full_name' => $fullName,
            'role' => $role,
            'status' => 'active',
            'created_by' => $this->user['id'],
        ];

        $userId = $this->userModel->createUser($userData);

        if ($userId) {
            $this->logActivity('CREATE_USER', "Created user: $username", 'User Management');

            $this->json([
                'success' => true,
                'message' => 'User created successfully',
                'data' => ['id' => $userId],
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to create user'], 500);
        }
    }

    /**
     * Update user
     */
    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        if (!$this->verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $this->json(['success' => false, 'message' => 'Invalid security token'], 403);
        }

        $id = $_POST['id'] ?? null;
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = trim($_POST['role'] ?? '');
        $status = trim($_POST['status'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (!$id) {
            $this->json(['success' => false, 'message' => 'User ID required'], 400);
        }

        $user = $this->userModel->getById($id);
        if (!$user) {
            $this->json(['success' => false, 'message' => 'User not found'], 404);
        }

        $updateData = [];

        if (!empty($fullName)) {
            $updateData['full_name'] = $fullName;
        }

        if (!empty($email)) {
            if (!$this->validateEmail($email)) {
                $this->json(['success' => false, 'message' => 'Invalid email'], 400);
            }
            if ($email !== $user['email'] && $this->userModel->emailExists($email)) {
                $this->json(['success' => false, 'message' => 'Email already in use'], 400);
            }
            $updateData['email'] = $email;
        }

        if (!empty($role)) {
            $updateData['role'] = $role;
        }

        if (!empty($status)) {
            $updateData['status'] = $status;
        }

        if (!empty($password)) {
            $updateData['password'] = $password;
        }

        $updateData['updated_by'] = $this->user['id'];

        if ($this->userModel->updateUser($id, $updateData)) {
            $this->logActivity('UPDATE_USER', "Updated user: {$user['username']}", 'User Management');

            $this->json([
                'success' => true,
                'message' => 'User updated successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to update user'], 500);
        }
    }

    /**
     * Delete user
     */
    public function delete()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        if (!$this->verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $this->json(['success' => false, 'message' => 'Invalid security token'], 403);
        }

        $id = $_POST['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'User ID required'], 400);
        }

        if ($id == $this->user['id']) {
            $this->json(['success' => false, 'message' => 'Cannot delete own account'], 400);
        }

        $user = $this->userModel->getById($id);
        if (!$user) {
            $this->json(['success' => false, 'message' => 'User not found'], 404);
        }

        if ($this->userModel->delete($id)) {
            $this->logActivity('DELETE_USER', "Deleted user: {$user['username']}", 'User Management');

            $this->json([
                'success' => true,
                'message' => 'User deleted successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to delete user'], 500);
        }
    }

    /**
     * Change password
     */
    public function changePassword()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        if (!$this->verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $this->json(['success' => false, 'message' => 'Invalid security token'], 403);
        }

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $this->json(['success' => false, 'message' => 'All fields required'], 400);
        }

        $user = $this->userModel->getById($this->user['id']);

        if (!verifyPassword($currentPassword, $user['password'])) {
            $this->json(['success' => false, 'message' => 'Current password incorrect'], 401);
        }

        if ($newPassword !== $confirmPassword) {
            $this->json(['success' => false, 'message' => 'Passwords do not match'], 400);
        }

        if (strlen($newPassword) < 8) {
            $this->json(['success' => false, 'message' => 'Password min 8 chars'], 400);
        }

        if ($this->userModel->resetPassword($this->user['id'], $newPassword)) {
            $this->logActivity('CHANGE_PASSWORD', 'Changed password', 'Security');

            $this->json([
                'success' => true,
                'message' => 'Password changed successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to change password'], 500);
        }
    }

    /**
     * Assign permissions to user
     */
    public function assignPermission()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        if (!$this->verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $this->json(['success' => false, 'message' => 'Invalid security token'], 403);
        }

        $userId = $_POST['user_id'] ?? null;
        $permission = $_POST['permission'] ?? null;

        if (!$userId || !$permission) {
            $this->json(['success' => false, 'message' => 'User and permission required'], 400);
        }

        if ($this->userModel->addPermission($userId, $permission)) {
            $this->json([
                'success' => true,
                'message' => 'Permission assigned successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to assign permission'], 500);
        }
    }

    /**
     * Get CSRF token
     */
    public function getCsrfToken()
    {
        $token = $this->setCSRFToken();
        $this->json([
            'success' => true,
            'csrf_token' => $token,
        ]);
    }
}
?>
