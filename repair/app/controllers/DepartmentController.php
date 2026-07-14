<?php
/**
 * Department Controller
 */

class DepartmentController extends Controller
{
    private $departmentModel;

    public function __construct()
    {
        parent::__construct();
        $this->departmentModel = new DepartmentModel();
    }

    /**
     * Get all departments
     */
    public function getAll()
    {
        $departments = $this->departmentModel->getAllDepartmentsDetails();

        $this->json([
            'success' => true,
            'data' => $departments,
        ]);
    }

    /**
     * Get department by ID
     */
    public function getById()
    {
        $id = $_GET['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'Department ID required'], 400);
        }

        $department = $this->departmentModel->getDepartmentDetails($id);

        if (!$department) {
            $this->json(['success' => false, 'message' => 'Department not found'], 404);
        }

        $this->json([
            'success' => true,
            'data' => $department,
        ]);
    }

    /**
     * Create department
     */
    public function create()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        if (!$this->hasAnyRole(['Admin', 'Director'])) {
            $this->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');

        if (empty($name)) {
            $this->json(['success' => false, 'message' => 'Department name required'], 400);
        }

        if ($this->departmentModel->codeExists($code)) {
            $this->json(['success' => false, 'message' => 'Department code already exists'], 400);
        }

        $data = [
            'name' => $name,
            'code' => $code,
            'head_id' => $_POST['head_id'] ?? null,
            'description' => $_POST['description'] ?? null,
            'color' => $_POST['color'] ?? '#667eea',
            'parent_id' => $_POST['parent_id'] ?? null,
            'sort_order' => $_POST['sort_order'] ?? 0,
            'status' => 'active',
            'created_by' => $this->user['id'],
        ];

        $id = $this->departmentModel->create($data);

        if ($id) {
            $this->logActivity('CREATE_DEPARTMENT', "Created department: $name", 'Department');

            $this->json([
                'success' => true,
                'message' => 'Department created successfully',
                'data' => ['id' => $id],
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to create department'], 500);
        }
    }

    /**
     * Update department
     */
    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        if (!$this->hasAnyRole(['Admin', 'Director'])) {
            $this->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        $id = $_POST['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'Department ID required'], 400);
        }

        $data = [];

        if (!empty($_POST['name'])) {
            $data['name'] = $_POST['name'];
        }

        if (!empty($_POST['head_id'])) {
            $data['head_id'] = $_POST['head_id'];
        }

        if (isset($_POST['description'])) {
            $data['description'] = $_POST['description'];
        }

        if (isset($_POST['color'])) {
            $data['color'] = $_POST['color'];
        }

        if (isset($_POST['status'])) {
            $data['status'] = $_POST['status'];
        }

        $data['updated_by'] = $this->user['id'];

        if ($this->departmentModel->update($id, $data)) {
            $this->logActivity('UPDATE_DEPARTMENT', "Updated department ID: $id", 'Department');

            $this->json([
                'success' => true,
                'message' => 'Department updated successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to update department'], 500);
        }
    }

    /**
     * Delete department
     */
    public function delete()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        if (!$this->isAdmin()) {
            $this->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        $id = $_POST['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'Department ID required'], 400);
        }

        if ($this->departmentModel->delete($id)) {
            $this->logActivity('DELETE_DEPARTMENT', "Deleted department ID: $id", 'Department');

            $this->json([
                'success' => true,
                'message' => 'Department deleted successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to delete department'], 500);
        }
    }

    /**
     * Get department hierarchy
     */
    public function getHierarchy()
    {
        $hierarchy = $this->departmentModel->getDepartmentHierarchy();

        $this->json([
            'success' => true,
            'data' => $hierarchy,
        ]);
    }
}
?>
