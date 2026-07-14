<?php
/**
 * News Model
 */

class NewsModel extends Model
{
    protected $table = 'news';

    /**
     * Get news with author info
     */
    public function getNewsDetails($id)
    {
        $sql = "SELECT n.*, 
                u.full_name as author_name,
                c.name as category_name
                FROM {$this->table} n
                LEFT JOIN users u ON n.author_id = u.id
                LEFT JOIN news_categories c ON n.category_id = c.id
                WHERE n.id = :id LIMIT 1";
        
        return $this->db->prepare($sql)
            ->bind(':id', $id)
            ->fetch();
    }

    /**
     * Get published news
     */
    public function getPublished($limit = 10, $offset = 0)
    {
        $sql = "SELECT n.*, 
                u.full_name as author_name,
                c.name as category_name
                FROM {$this->table} n
                LEFT JOIN users u ON n.author_id = u.id
                LEFT JOIN news_categories c ON n.category_id = c.id
                WHERE n.status = 'published'
                ORDER BY n.published_at DESC
                LIMIT :limit OFFSET :offset";
        
        return $this->db->prepare($sql)
            ->bind(':limit', $limit, PDO::PARAM_INT)
            ->bind(':offset', $offset, PDO::PARAM_INT)
            ->fetchAll();
    }

    /**
     * Get featured news
     */
    public function getFeatured($limit = 5)
    {
        $sql = "SELECT n.*, 
                u.full_name as author_name,
                c.name as category_name
                FROM {$this->table} n
                LEFT JOIN users u ON n.author_id = u.id
                LEFT JOIN news_categories c ON n.category_id = c.id
                WHERE n.status = 'published' AND n.is_featured = 1
                ORDER BY n.published_at DESC
                LIMIT :limit";
        
        return $this->db->prepare($sql)
            ->bind(':limit', $limit, PDO::PARAM_INT)
            ->fetchAll();
    }

    /**
     * Get pinned news
     */
    public function getPinned()
    {
        $sql = "SELECT n.*, 
                u.full_name as author_name,
                c.name as category_name
                FROM {$this->table} n
                LEFT JOIN users u ON n.author_id = u.id
                LEFT JOIN news_categories c ON n.category_id = c.id
                WHERE n.status = 'published' AND n.is_pinned = 1
                ORDER BY n.published_at DESC";
        
        return $this->db->prepare($sql)->fetchAll();
    }

    /**
     * Get news by category
     */
    public function getByCategory($categoryId, $limit = 10)
    {
        $sql = "SELECT n.*, 
                u.full_name as author_name,
                c.name as category_name
                FROM {$this->table} n
                LEFT JOIN users u ON n.author_id = u.id
                LEFT JOIN news_categories c ON n.category_id = c.id
                WHERE n.category_id = :category_id AND n.status = 'published'
                ORDER BY n.published_at DESC
                LIMIT :limit";
        
        return $this->db->prepare($sql)
            ->bind(':category_id', $categoryId)
            ->bind(':limit', $limit, PDO::PARAM_INT)
            ->fetchAll();
    }

    /**
     * Increment view count
     */
    public function incrementViewCount($newsId)
    {
        $sql = "UPDATE {$this->table} SET view_count = view_count + 1 WHERE id = :id";
        return $this->db->prepare($sql)
            ->bind(':id', $newsId)
            ->execute();
    }

    /**
     * Get news by slug
     */
    public function getBySlug($slug)
    {
        $sql = "SELECT n.*, 
                u.full_name as author_name,
                c.name as category_name
                FROM {$this->table} n
                LEFT JOIN users u ON n.author_id = u.id
                LEFT JOIN news_categories c ON n.category_id = c.id
                WHERE n.slug = :slug LIMIT 1";
        
        return $this->db->prepare($sql)
            ->bind(':slug', $slug)
            ->fetch();
    }

    /**
     * Search news
     */
    public function searchNews($searchTerm, $limit = 20)
    {
        $sql = "SELECT n.*, 
                u.full_name as author_name,
                c.name as category_name
                FROM {$this->table} n
                LEFT JOIN users u ON n.author_id = u.id
                LEFT JOIN news_categories c ON n.category_id = c.id
                WHERE (n.title LIKE :search OR n.content LIKE :search) 
                AND n.status = 'published'
                ORDER BY n.published_at DESC
                LIMIT :limit";
        
        return $this->db->prepare($sql)
            ->bind(':search', '%' . $searchTerm . '%')
            ->bind(':limit', $limit, PDO::PARAM_INT)
            ->fetchAll();
    }

    /**
     * Get published count
     */
    public function getPublishedCount()
    {
        return $this->count(['status' => 'published']);
    }
}
?>
