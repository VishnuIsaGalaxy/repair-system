<?php
/**
 * User Model
 */

class UserModel extends Model
{
    protected $table = 'users';

    /**
     * Get user by username
     */
    public function getByUsername($username)
    {
        return $this->getOneWhere(['username' => $username]);
    }

    /**
     * Get user by email
     */
    public function getByEmail($email)
    {
        return $this->getOneWhere(['email' => $email]);
    }

    /**
     * Check if username exists
     */
    public function usernameExists($username)
    {
        return $this->count(['username' => $username]) > 0;
    }

    /**
     * Check if email exists
     */
    public function emailExists($email)
    {
        return $this->count(['email' => $email]) > 0;
    }

    /**
     * Create new user
     */
    public function createUser($data)
    {
        $data['password'] = hashPassword($data['password']);
        $data['created_at'] = date('Y-m-d H:i:s');
        return $this->create($data);
    }

    /**
     * Update user
     */
    public function updateUser($id, $data)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        if (isset($data['password']) && !empty($data['password'])) {
            $data['password'] = hashPassword($data['password']);
        }
        return $this->update($id, $data);
    }

    /**
     * Get active users
     */
    public function getActiveUsers($limit = null)
    {
        return $this->getWhere(['status' => 'active'], 'full_name ASC', $limit);
    }

    /**
     * Get users by role
     */
    public function getByRole($role)
    {
        return $this->getWhere(['role' => $role]);
    }

    /**
     * Update last login
     */
    public function updateLastLogin($userId)
    {
        $data = [
            'last_login' => date('Y-m-d H:i:s'),
        ];
        return $this->update($userId, $data);
    }

    /**
     * Set password reset token
     */
    public function setResetToken($userId, $token)
    {
        $data = [
            'reset_token' => $token,
            'reset_token_expires' => date('Y-m-d H:i:s', strtotime('+2 hours')),
        ];
        return $this->update($userId, $data);
    }

    /**
     * Verify reset token
     */
    public function verifyResetToken($email, $token)
    {
        $user = $this->getByEmail($email);
        
        if (!$user) {
            return false;
        }

        if (empty($user['reset_token']) || $user['reset_token'] !== $token) {
            return false;
        }

        if (strtotime($user['reset_token_expires']) < time()) {
            return false;
        }

        return $user;
    }

    /**
     * Reset password
     */
    public function resetPassword($userId, $newPassword)
    {
        $data = [
            'password' => hashPassword($newPassword),
            'reset_token' => null,
            'reset_token_expires' => null,
            'password_changed_at' => date('Y-m-d H:i:s'),
        ];
        return $this->update($userId, $data);
    }

    /**
     * Check user permissions
     */
    public function hasPermission($userId, $permission)
    {
        $sql = "SELECT COUNT(*) as count FROM user_permissions WHERE user_id = :user_id AND permission = :permission";
        $result = $this->db->prepare($sql)
            ->bind(':user_id', $userId)
            ->bind(':permission', $permission)
            ->fetch();
        
        return ($result['count'] ?? 0) > 0;
    }

    /**
     * Get user permissions
     */
    public function getPermissions($userId)
    {
        $sql = "SELECT permission FROM user_permissions WHERE user_id = :user_id";
        $results = $this->db->prepare($sql)
            ->bind(':user_id', $userId)
            ->fetchAll();
        
        return array_column($results, 'permission');
    }

    /**
     * Add permission to user
     */
    public function addPermission($userId, $permission)
    {
        $sql = "INSERT INTO user_permissions (user_id, permission) VALUES (:user_id, :permission) 
                ON DUPLICATE KEY UPDATE permission = :permission";
        
        return $this->db->prepare($sql)
            ->bind(':user_id', $userId)
            ->bind(':permission', $permission)
            ->execute();
    }

    /**
     * Remove permission from user
     */
    public function removePermission($userId, $permission)
    {
        $sql = "DELETE FROM user_permissions WHERE user_id = :user_id AND permission = :permission";
        
        return $this->db->prepare($sql)
            ->bind(':user_id', $userId)
            ->bind(':permission', $permission)
            ->execute();
    }
}
?>
