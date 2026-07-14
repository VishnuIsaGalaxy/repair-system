<?php
/**
 * Vehicle Controller
 */

class VehicleController extends Controller
{
    private $vehicleModel;

    public function __construct()
    {
        parent::__construct();
        $this->vehicleModel = new VehicleModel();
    }

    /**
     * Get all vehicles
     */
    public function getAll()
    {
        $page = $_GET['page'] ?? 1;
        $status = $_GET['status'] ?? 'active';

        $conditions = [];
        if ($status) {
            $conditions['status'] = $status;
        }

        $result = $this->vehicleModel->paginate($page, 20, $conditions);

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
     * Get vehicle by ID
     */
    public function getById()
    {
        $id = $_GET['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'Vehicle ID required'], 400);
        }

        $vehicle = $this->vehicleModel->getVehicleDetails($id);

        if (!$vehicle) {
            $this->json(['success' => false, 'message' => 'Vehicle not found'], 404);
        }

        $this->json([
            'success' => true,
            'data' => $vehicle,
        ]);
    }

    /**
     * Create vehicle
     */
    public function create()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        $licensePlate = trim($_POST['license_plate'] ?? '');
        $brand = trim($_POST['brand'] ?? '');
        $model = trim($_POST['model'] ?? '');

        if (empty($licensePlate) || empty($brand) || empty($model)) {
            $this->json(['success' => false, 'message' => 'License plate, brand, and model required'], 400);
        }

        if ($this->vehicleModel->licensePlateExists($licensePlate)) {
            $this->json(['success' => false, 'message' => 'License plate already exists'], 400);
        }

        $data = [
            'license_plate' => $licensePlate,
            'brand' => $brand,
            'model' => $model,
            'color' => $_POST['color'] ?? null,
            'vehicle_type' => $_POST['vehicle_type'] ?? 'car',
            'year' => $_POST['year'] ?? date('Y'),
            'purchase_date' => $_POST['purchase_date'] ?? null,
            'purchase_price' => $_POST['purchase_price'] ?? 0,
            'responsible_person_id' => $_POST['responsible_person_id'] ?? null,
            'fuel_type' => $_POST['fuel_type'] ?? 'petrol',
            'status' => 'active',
            'created_by' => $this->user['id'],
        ];

        $id = $this->vehicleModel->create($data);

        if ($id) {
            $this->logActivity('CREATE_VEHICLE', "Created vehicle: $licensePlate", 'Vehicle');

            $this->json([
                'success' => true,
                'message' => 'Vehicle created successfully',
                'data' => ['id' => $id],
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to create vehicle'], 500);
        }
    }

    /**
     * Update vehicle
     */
    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        $id = $_POST['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'Vehicle ID required'], 400);
        }

        $data = [];

        if (!empty($_POST['color'])) {
            $data['color'] = $_POST['color'];
        }

        if (isset($_POST['responsible_person_id'])) {
            $data['responsible_person_id'] = $_POST['responsible_person_id'];
        }

        if (isset($_POST['mileage'])) {
            $data['mileage'] = $_POST['mileage'];
        }

        if (isset($_POST['status'])) {
            $data['status'] = $_POST['status'];
        }

        if (isset($_POST['insurance_expiry_date'])) {
            $data['insurance_expiry_date'] = $_POST['insurance_expiry_date'];
        }

        if (isset($_POST['tax_expiry_date'])) {
            $data['tax_expiry_date'] = $_POST['tax_expiry_date'];
        }

        $data['updated_by'] = $this->user['id'];

        if ($this->vehicleModel->update($id, $data)) {
            $this->logActivity('UPDATE_VEHICLE', "Updated vehicle ID: $id", 'Vehicle');

            $this->json([
                'success' => true,
                'message' => 'Vehicle updated successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to update vehicle'], 500);
        }
    }

    /**
     * Delete vehicle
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
            $this->json(['success' => false, 'message' => 'Vehicle ID required'], 400);
        }

        if ($this->vehicleModel->delete($id)) {
            $this->logActivity('DELETE_VEHICLE', "Deleted vehicle ID: $id", 'Vehicle');

            $this->json([
                'success' => true,
                'message' => 'Vehicle deleted successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to delete vehicle'], 500);
        }
    }

    /**
     * Get vehicle statistics
     */
    public function getStats()
    {
        $stats = [
            'active' => $this->vehicleModel->count(['status' => 'active']),
            'maintenance' => $this->vehicleModel->count(['status' => 'maintenance']),
            'total_value' => $this->vehicleModel->getTotalValue(),
            'expired_insurance' => count($this->vehicleModel->getExpiredInsurance()),
        ];

        $this->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Get available vehicles for booking
     */
    public function getAvailable()
    {
        $date = $_GET['date'] ?? date('Y-m-d');
        $startTime = $_GET['start_time'] ?? '08:00';
        $endTime = $_GET['end_time'] ?? '17:00';

        $vehicles = $this->vehicleModel->getAvailableForBooking($date, $startTime, $endTime);

        $this->json([
            'success' => true,
            'data' => $vehicles,
        ]);
    }
}
?>
