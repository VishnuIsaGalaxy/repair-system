<?php
/**
 * Personnel Controller
 */

class PersonnelController extends Controller
{
    private $personnelModel;
    private $departmentModel;

    public function __construct()
    {
        parent::__construct();
        $this->personnelModel = new PersonnelModel();
        $this->departmentModel = new DepartmentModel();
    }

    /**
     * Get all personnel
     */
    public function getAll()
    {
        $page = $_GET['page'] ?? 1;
        $search = $_GET['search'] ?? '';
        $department = $_GET['department'] ?? '';

        $conditions = ['status' => 'active'];
        if ($department) {
            $conditions['department_id'] = $department;
        }

        $result = $this->personnelModel->paginate($page, 20, $conditions);

        $this->json([
            'success' => true,
            'data' => $result['data'],
            'pagination' => [
                'page' => $result['page'],
                'total' => $result['total'],
                'totalPages' => $result['totalPages'],
            ],
        ]);
    }

    /**
     * Get personnel by ID
     */
    public function getById()
    {
        $id = $_GET['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'Personnel ID required'], 400);
        }

        $personnel = $this->personnelModel->getPersonnelDetails($id);

        if (!$personnel) {
            $this->json(['success' => false, 'message' => 'Personnel not found'], 404);
        }

        $this->json([
            'success' => true,
            'data' => $personnel,
        ]);
    }

    /**
     * Create personnel
     */
    public function create()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        // Validate input
        $personnelCode = trim($_POST['personnel_code'] ?? '');
        $idCard = trim($_POST['id_card'] ?? '');
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $departmentId = $_POST['department_id'] ?? null;
        $positionId = $_POST['position_id'] ?? null;

        if (empty($personnelCode) || empty($idCard) || empty($firstName) || empty($lastName)) {
            $this->json(['success' => false, 'message' => 'Required fields missing'], 400);
        }

        if ($this->personnelModel->idCardExists($idCard)) {
            $this->json(['success' => false, 'message' => 'ID card already exists'], 400);
        }

        $data = [
            'personnel_code' => $personnelCode,
            'id_card' => $idCard,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'department_id' => $departmentId,
            'position_id' => $positionId,
            'gender' => $_POST['gender'] ?? 'M',
            'date_of_birth' => $_POST['date_of_birth'] ?? null,
            'phone' => $_POST['phone'] ?? null,
            'address' => $_POST['address'] ?? null,
            'status' => 'active',
            'hire_date' => $_POST['hire_date'] ?? date('Y-m-d'),
            'created_by' => $this->user['id'],
        ];

        $id = $this->personnelModel->create($data);

        if ($id) {
            $this->logActivity('CREATE_PERSONNEL', "Created personnel: $firstName $lastName", 'Personnel');

            $this->json([
                'success' => true,
                'message' => 'Personnel created successfully',
                'data' => ['id' => $id],
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to create personnel'], 500);
        }
    }

    /**
     * Update personnel
     */
    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        $id = $_POST['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'Personnel ID required'], 400);
        }

        $data = [];

        if (!empty($_POST['first_name'])) {
            $data['first_name'] = $_POST['first_name'];
        }

        if (!empty($_POST['last_name'])) {
            $data['last_name'] = $_POST['last_name'];
        }

        if (!empty($_POST['email'])) {
            $data['email'] = $_POST['email'];
        }

        if (isset($_POST['department_id'])) {
            $data['department_id'] = $_POST['department_id'];
        }

        if (isset($_POST['position_id'])) {
            $data['position_id'] = $_POST['position_id'];
        }

        if (!empty($_POST['phone'])) {
            $data['phone'] = $_POST['phone'];
        }

        if (!empty($_POST['status'])) {
            $data['status'] = $_POST['status'];
        }

        $data['updated_by'] = $this->user['id'];

        if ($this->personnelModel->update($id, $data)) {
            $this->logActivity('UPDATE_PERSONNEL', "Updated personnel ID: $id", 'Personnel');

            $this->json([
                'success' => true,
                'message' => 'Personnel updated successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to update personnel'], 500);
        }
    }

    /**
     * Delete personnel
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
            $this->json(['success' => false, 'message' => 'Personnel ID required'], 400);
        }

        if ($this->personnelModel->delete($id)) {
            $this->logActivity('DELETE_PERSONNEL', "Deleted personnel ID: $id", 'Personnel');

            $this->json([
                'success' => true,
                'message' => 'Personnel deleted successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to delete personnel'], 500);
        }
    }

    /**
     * Search personnel
     */
    public function search()
    {
        $query = $_GET['q'] ?? '';

        if (strlen($query) < 2) {
            $this->json(['success' => false, 'message' => 'Search query too short'], 400);
        }

        $results = $this->personnelModel->searchPersonnel($query);

        $this->json([
            'success' => true,
            'data' => $results,
        ]);
    }

    /**
     * Get statistics
     */
    public function getStats()
    {
        $stats = [
            'total' => $this->personnelModel->getActiveCount(),
            'byDepartment' => $this->personnelModel->getCountByDepartment(),
        ];

        $this->json([
            'success' => true,
            'data' => $stats,
        ]);
    }
}
?>
