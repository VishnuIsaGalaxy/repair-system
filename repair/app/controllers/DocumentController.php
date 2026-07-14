<?php
/**
 * Document Controller
 */

class DocumentController extends Controller
{
    private $documentModel;

    public function __construct()
    {
        parent::__construct();
        $this->documentModel = new DocumentModel();
    }

    /**
     * Get all documents
     */
    public function getAll()
    {
        $page = $_GET['page'] ?? 1;
        $status = $_GET['status'] ?? '';

        $conditions = [];
        if ($status) {
            $conditions['status'] = $status;
        }

        $result = $this->documentModel->paginate($page, 20, $conditions);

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
     * Get document by ID
     */
    public function getById()
    {
        $id = $_GET['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'Document ID required'], 400);
        }

        $document = $this->documentModel->getDocumentDetails($id);

        if (!$document) {
            $this->json(['success' => false, 'message' => 'Document not found'], 404);
        }

        $this->json([
            'success' => true,
            'data' => $document,
        ]);
    }

    /**
     * Create document
     */
    public function create()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        $title = trim($_POST['title'] ?? '');
        $documentNumber = trim($_POST['document_number'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $categoryId = $_POST['category_id'] ?? null;

        if (empty($title) || empty($documentNumber)) {
            $this->json(['success' => false, 'message' => 'Title and document number required'], 400);
        }

        if ($this->documentModel->documentNumberExists($documentNumber)) {
            $this->json(['success' => false, 'message' => 'Document number already exists'], 400);
        }

        $data = [
            'title' => $title,
            'document_number' => $documentNumber,
            'subject' => $subject,
            'category_id' => $categoryId,
            'document_date' => $_POST['document_date'] ?? date('Y-m-d'),
            'sender_id' => $_POST['sender_id'] ?? null,
            'recipient_id' => $_POST['recipient_id'] ?? null,
            'status' => $_POST['status'] ?? 'received',
            'priority' => $_POST['priority'] ?? 'medium',
            'created_by' => $this->user['id'],
        ];

        $id = $this->documentModel->create($data);

        if ($id) {
            $this->logActivity('CREATE_DOCUMENT', "Created document: $documentNumber", 'Document');

            $this->json([
                'success' => true,
                'message' => 'Document created successfully',
                'data' => ['id' => $id],
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to create document'], 500);
        }
    }

    /**
     * Update document
     */
    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        $id = $_POST['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'Document ID required'], 400);
        }

        $data = [];

        if (!empty($_POST['title'])) {
            $data['title'] = $_POST['title'];
        }

        if (!empty($_POST['subject'])) {
            $data['subject'] = $_POST['subject'];
        }

        if (isset($_POST['status'])) {
            $data['status'] = $_POST['status'];
        }

        if (isset($_POST['priority'])) {
            $data['priority'] = $_POST['priority'];
        }

        $data['updated_by'] = $this->user['id'];

        if ($this->documentModel->update($id, $data)) {
            $this->logActivity('UPDATE_DOCUMENT', "Updated document ID: $id", 'Document');

            $this->json([
                'success' => true,
                'message' => 'Document updated successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to update document'], 500);
        }
    }

    /**
     * Delete document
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
            $this->json(['success' => false, 'message' => 'Document ID required'], 400);
        }

        if ($this->documentModel->delete($id)) {
            $this->logActivity('DELETE_DOCUMENT', "Deleted document ID: $id", 'Document');

            $this->json([
                'success' => true,
                'message' => 'Document deleted successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to delete document'], 500);
        }
    }

    /**
     * Search documents
     */
    public function search()
    {
        $query = $_GET['q'] ?? '';

        if (strlen($query) < 2) {
            $this->json(['success' => false, 'message' => 'Search query too short'], 400);
        }

        $results = $this->documentModel->searchDocuments($query);

        $this->json([
            'success' => true,
            'data' => $results,
        ]);
    }

    /**
     * Get document statistics
     */
    public function getStats()
    {
        $sql = "SELECT status, COUNT(*) as count FROM documents GROUP BY status";
        $stats = $this->db->prepare($sql)->fetchAll();

        $this->json([
            'success' => true,
            'data' => $stats,
        ]);
    }
}
?>
