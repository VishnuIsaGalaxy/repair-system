<?php
/**
 * Equipment Controller
 */

class EquipmentController extends Controller
{
    private $equipmentModel;

    public function __construct()
    {
        parent::__construct();
        $this->equipmentModel = new EquipmentModel();
    }

    /**
     * Get all equipment
     */
    public function getAll()
    {
        $page = $_GET['page'] ?? 1;
        $category = $_GET['category'] ?? '';

        $conditions = ['status' => 'active'];
        if ($category) {
            $conditions['category_id'] = $category;
        }

        $result = $this->equipmentModel->paginate($page, 20, $conditions);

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
     * Get equipment by ID
     */
    public function getById()
    {
        $id = $_GET['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'Equipment ID required'], 400);
        }

        $equipment = $this->equipmentModel->getEquipmentDetails($id);

        if (!$equipment) {
            $this->json(['success' => false, 'message' => 'Equipment not found'], 404);
        }

        $this->json([
            'success' => true,
            'data' => $equipment,
        ]);
    }

    /**
     * Create equipment
     */
    public function create()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        $equipmentCode = trim($_POST['equipment_code'] ?? '');
        $name = trim($_POST['name'] ?? '');

        if (empty($equipmentCode) || empty($name)) {
            $this->json(['success' => false, 'message' => 'Equipment code and name required'], 400);
        }

        if ($this->equipmentModel->codeExists($equipmentCode)) {
            $this->json(['success' => false, 'message' => 'Equipment code already exists'], 400);
        }

        $data = [
            'equipment_code' => $equipmentCode,
            'name' => $name,
            'category_id' => $_POST['category_id'] ?? null,
            'brand' => $_POST['brand'] ?? null,
            'model' => $_POST['model'] ?? null,
            'serial_number' => $_POST['serial_number'] ?? null,
            'purchase_date' => $_POST['purchase_date'] ?? null,
            'purchase_price' => $_POST['purchase_price'] ?? 0,
            'fiscal_year' => $_POST['fiscal_year'] ?? null,
            'location_room' => $_POST['location_room'] ?? null,
            'responsible_person_id' => $_POST['responsible_person_id'] ?? null,
            'condition_status' => $_POST['condition_status'] ?? 'good',
            'status' => 'active',
            'created_by' => $this->user['id'],
        ];

        $id = $this->equipmentModel->create($data);

        if ($id) {
            $this->logActivity('CREATE_EQUIPMENT', "Created equipment: $name", 'Equipment');

            $this->json([
                'success' => true,
                'message' => 'Equipment created successfully',
                'data' => ['id' => $id],
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to create equipment'], 500);
        }
    }

    /**
     * Update equipment
     */
    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        $id = $_POST['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'Equipment ID required'], 400);
        }

        $data = [];

        if (!empty($_POST['name'])) {
            $data['name'] = $_POST['name'];
        }

        if (isset($_POST['responsible_person_id'])) {
            $data['responsible_person_id'] = $_POST['responsible_person_id'];
        }

        if (isset($_POST['condition_status'])) {
            $data['condition_status'] = $_POST['condition_status'];
        }

        if (isset($_POST['maintenance_status'])) {
            $data['maintenance_status'] = $_POST['maintenance_status'];
        }

        if (isset($_POST['status'])) {
            $data['status'] = $_POST['status'];
        }

        $data['updated_by'] = $this->user['id'];

        if ($this->equipmentModel->update($id, $data)) {
            $this->logActivity('UPDATE_EQUIPMENT', "Updated equipment ID: $id", 'Equipment');

            $this->json([
                'success' => true,
                'message' => 'Equipment updated successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to update equipment'], 500);
        }
    }

    /**
     * Delete equipment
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
            $this->json(['success' => false, 'message' => 'Equipment ID required'], 400);
        }

        if ($this->equipmentModel->delete($id)) {
            $this->logActivity('DELETE_EQUIPMENT', "Deleted equipment ID: $id", 'Equipment');

            $this->json([
                'success' => true,
                'message' => 'Equipment deleted successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to delete equipment'], 500);
        }
    }

    /**
     * Get equipment statistics
     */
    public function getStats()
    {
        $stats = [
            'total' => $this->equipmentModel->count(['status' => 'active']),
            'needing_repair' => count($this->equipmentModel->getNeedingRepair()),
            'total_value' => $this->equipmentModel->getTotalValue(),
        ];

        $this->json([
            'success' => true,
            'data' => $stats,
        ]);
    }
}
?>
