<?php
/**
 * News Controller
 */

class NewsController extends Controller
{
    private $newsModel;

    public function __construct()
    {
        parent::__construct();
        $this->newsModel = new NewsModel();
    }

    /**
     * Get published news
     */
    public function getPublished()
    {
        $page = $_GET['page'] ?? 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $news = $this->newsModel->getPublished($limit, $offset);

        $this->json([
            'success' => true,
            'data' => $news,
        ]);
    }

    /**
     * Get featured news
     */
    public function getFeatured()
    {
        $news = $this->newsModel->getFeatured(5);

        $this->json([
            'success' => true,
            'data' => $news,
        ]);
    }

    /**
     * Get news by ID
     */
    public function getById()
    {
        $id = $_GET['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'News ID required'], 400);
        }

        $news = $this->newsModel->getNewsDetails($id);

        if (!$news) {
            $this->json(['success' => false, 'message' => 'News not found'], 404);
        }

        // Increment view count
        $this->newsModel->incrementViewCount($id);

        $this->json([
            'success' => true,
            'data' => $news,
        ]);
    }

    /**
     * Create news
     */
    public function create()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        if (!$this->hasAnyRole(['Admin', 'Director', 'Officer'])) {
            $this->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $categoryId = $_POST['category_id'] ?? null;

        if (empty($title) || empty($content)) {
            $this->json(['success' => false, 'message' => 'Title and content required'], 400);
        }

        $slug = $this->generateSlug($title);

        $data = [
            'title' => $title,
            'slug' => $slug,
            'content' => $content,
            'category_id' => $categoryId,
            'author_id' => $this->user['id'],
            'excerpt' => substr($content, 0, 200),
            'tags' => $_POST['tags'] ?? '',
            'status' => $_POST['status'] ?? 'draft',
            'is_featured' => $_POST['is_featured'] ?? 0,
            'is_pinned' => $_POST['is_pinned'] ?? 0,
            'created_by' => $this->user['id'],
        ];

        if ($_POST['status'] === 'published') {
            $data['published_at'] = date('Y-m-d H:i:s');
            $data['published_by'] = $this->user['id'];
        }

        $id = $this->newsModel->create($data);

        if ($id) {
            $this->logActivity('CREATE_NEWS', "Created news: $title", 'News');

            $this->json([
                'success' => true,
                'message' => 'News created successfully',
                'data' => ['id' => $id],
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to create news'], 500);
        }
    }

    /**
     * Update news
     */
    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        $id = $_POST['id'] ?? null;

        if (!$id) {
            $this->json(['success' => false, 'message' => 'News ID required'], 400);
        }

        $data = [];

        if (!empty($_POST['title'])) {
            $data['title'] = $_POST['title'];
        }

        if (!empty($_POST['content'])) {
            $data['content'] = $_POST['content'];
            $data['excerpt'] = substr($_POST['content'], 0, 200);
        }

        if (isset($_POST['status'])) {
            $data['status'] = $_POST['status'];
            if ($_POST['status'] === 'published') {
                $data['published_at'] = date('Y-m-d H:i:s');
                $data['published_by'] = $this->user['id'];
            }
        }

        if (isset($_POST['is_featured'])) {
            $data['is_featured'] = $_POST['is_featured'];
        }

        if (isset($_POST['is_pinned'])) {
            $data['is_pinned'] = $_POST['is_pinned'];
        }

        $data['updated_by'] = $this->user['id'];

        if ($this->newsModel->update($id, $data)) {
            $this->logActivity('UPDATE_NEWS', "Updated news ID: $id", 'News');

            $this->json([
                'success' => true,
                'message' => 'News updated successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to update news'], 500);
        }
    }

    /**
     * Delete news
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
            $this->json(['success' => false, 'message' => 'News ID required'], 400);
        }

        if ($this->newsModel->delete($id)) {
            $this->logActivity('DELETE_NEWS', "Deleted news ID: $id", 'News');

            $this->json([
                'success' => true,
                'message' => 'News deleted successfully',
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to delete news'], 500);
        }
    }

    /**
     * Generate URL slug
     */
    private function generateSlug($text)
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $text)));
        return substr($slug, 0, 100);
    }

    /**
     * Search news
     */
    public function search()
    {
        $query = $_GET['q'] ?? '';

        if (strlen($query) < 2) {
            $this->json(['success' => false, 'message' => 'Search query too short'], 400);
        }

        $results = $this->newsModel->searchNews($query);

        $this->json([
            'success' => true,
            'data' => $results,
        ]);
    }
}
?>
