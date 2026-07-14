<?php
/**
 * Dashboard Controller
 */

class DashboardController extends Controller
{
    private $userModel;
    private $personnelModel;
    private $departmentModel;
    private $newsModel;
    private $documentModel;
    private $equipmentModel;
    private $vehicleModel;
    private $eventModel;

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        
        if (!$this->user) {
            $this->redirect(APP_URL . '/login.php');
        }

        $this->userModel = new UserModel();
        $this->personnelModel = new PersonnelModel();
        $this->departmentModel = new DepartmentModel();
        $this->newsModel = new NewsModel();
        $this->documentModel = new DocumentModel();
        $this->equipmentModel = new EquipmentModel();
        $this->vehicleModel = new VehicleModel();
        $this->eventModel = new EventModel();
    }

    /**
     * Dashboard index
     */
    public function index()
    {
        $data = [];

        // Get statistics
        $data['stats'] = $this->getStatistics();

        // Get charts data
        $data['charts'] = $this->getChartData();

        // Get recent activities
        $data['recentNews'] = $this->newsModel->getFeatured(5);
        $data['recentDocuments'] = $this->documentModel->getRecent(5);
        $data['upcomingEvents'] = $this->eventModel->getUpcoming(5);

        // Get system info
        $data['currentUser'] = $this->user;
        $data['currentDateTime'] = date('Y-m-d H:i:s');
        $data['currentDateThai'] = formatDateThai(date('Y-m-d'));

        // Log activity
        $this->logActivity('VIEW_DASHBOARD', 'Accessed dashboard', 'Dashboard');

        return $this->render('dashboard/index', $data);
    }

    /**
     * Get dashboard statistics
     */
    private function getStatistics()
    {
        return [
            'totalPersonnel' => $this->personnelModel->getActiveCount(),
            'totalDepartments' => $this->departmentModel->count(['status' => 'active']),
            'totalNews' => $this->newsModel->getPublishedCount(),
            'totalDocuments' => $this->documentModel->count(),
            'totalEquipment' => $this->equipmentModel->count(['status' => 'active']),
            'totalVehicles' => $this->vehicleModel->count(['status' => 'active']),
            'totalUsers' => $this->userModel->count(['status' => 'active']),
            'totalEvents' => $this->eventModel->count(['status' => 'active']),
            'equipmentValue' => $this->equipmentModel->getTotalValue(),
            'vehicleValue' => $this->vehicleModel->getTotalValue(),
        ];
    }

    /**
     * Get chart data
     */
    private function getChartData()
    {
        $charts = [];

        // Personnel by department
        $personnelByDept = $this->personnelModel->getCountByDepartment();
        $charts['personnelByDepartment'] = [
            'labels' => array_column($personnelByDept, 'name'),
            'data' => array_column($personnelByDept, 'count'),
        ];

        // Events by type
        $eventsByType = $this->eventModel->getCountByType();
        $charts['eventsByType'] = [
            'labels' => array_column($eventsByType, 'event_type'),
            'data' => array_column($eventsByType, 'count'),
        ];

        // Document status
        $statuses = ['received' => 0, 'sent' => 0, 'processing' => 0, 'completed' => 0];
        $sql = "SELECT status, COUNT(*) as count FROM documents GROUP BY status";
        $results = $this->db->prepare($sql)->fetchAll();
        foreach ($results as $row) {
            $statuses[$row['status']] = $row['count'];
        }
        $charts['documentStatus'] = [
            'labels' => array_keys($statuses),
            'data' => array_values($statuses),
        ];

        // Monthly login chart
        $sql = "SELECT DATE(login_at) as date, COUNT(*) as count 
                FROM login_logs 
                WHERE login_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY DATE(login_at)
                ORDER BY date ASC";
        $loginData = $this->db->prepare($sql)->fetchAll();
        $charts['monthlyLogins'] = [
            'labels' => array_column($loginData, 'date'),
            'data' => array_column($loginData, 'count'),
        ];

        return $charts;
    }

    /**
     * Get quick stats for API
     */
    public function getQuickStats()
    {
        $stats = $this->getStatistics();
        $this->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Get chart data for API
     */
    public function getChartDataApi()
    {
        $charts = $this->getChartData();
        $this->json([
            'success' => true,
            'data' => $charts,
        ]);
    }
}
?>
