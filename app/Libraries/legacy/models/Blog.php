<?php
require_once dirname(__DIR__) . '/bootstrap.php';

class Blog {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function getAllBlogs($status = null, $limit = null) {
        $query = "SELECT blogs.*, blog_categories.name as category_name 
                  FROM blogs 
                  LEFT JOIN blog_categories ON blogs.category_id = blog_categories.id";
        
        if ($status) {
            $query .= " WHERE blogs.status = :status";
        }
        
        $query .= " ORDER BY blogs.created_at DESC";
        
        if ($limit) {
            $query .= " LIMIT " . intval($limit);
        }
        
        $stmt = $this->conn->prepare($query);
        if ($status) {
            $stmt->bindParam(':status', $status);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBlogById($id) {
        $stmt = $this->conn->prepare("SELECT blogs.*, blog_categories.name as category_name 
                                    FROM blogs 
                                    LEFT JOIN blog_categories ON blogs.category_id = blog_categories.id 
                                    WHERE blogs.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getBlogBySlug($slug) {
        $stmt = $this->conn->prepare("SELECT blogs.*, blog_categories.name as category_name 
                                    FROM blogs 
                                    LEFT JOIN blog_categories ON blogs.category_id = blog_categories.id 
                                    WHERE blogs.slug = ?");
        $stmt->execute([$slug]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createBlog($data) {
        $stmt = $this->conn->prepare("INSERT INTO blogs (category_id, title, slug, content, excerpt, featured_image, author_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['category_id'],
            $data['title'],
            $data['slug'],
            $data['content'],
            $data['excerpt'] ?? null,
            $data['image'] ?? ($data['featured_image'] ?? null),
            $data['author_id'] ?? 1,
            $data['status'] ?? 'Published'
        ]);
    }

    public function updateBlog($id, $data) {
        $stmt = $this->conn->prepare("UPDATE blogs SET category_id = ?, title = ?, slug = ?, content = ?, excerpt = ?, featured_image = ?, status = ? WHERE id = ?");
        return $stmt->execute([
            $data['category_id'],
            $data['title'],
            $data['slug'],
            $data['content'],
            $data['excerpt'] ?? null,
            $data['image'] ?? ($data['featured_image'] ?? null),
            $data['status'],
            $id
        ]);
    }

    public function deleteBlog($id) {
        $stmt = $this->conn->prepare("DELETE FROM blogs WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getAllCategories() {
        $stmt = $this->conn->query("SELECT * FROM blog_categories ORDER BY display_order ASC, name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCategoryById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM blog_categories WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createCategory($data) {
        $stmt = $this->conn->prepare("INSERT INTO blog_categories (name, slug, description, image, status, display_order, parent_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['name'],
            $data['slug'],
            $data['description'] ?? '',
            $data['image'] ?? null,
            $data['status'] ?? 'active',
            $data['display_order'] ?? 0,
            $data['parent_id'] ?? null
        ]);
    }

    public function updateCategory($id, $data) {
        $stmt = $this->conn->prepare("UPDATE blog_categories SET name = ?, slug = ?, description = ?, status = ?, display_order = ?, parent_id = ? WHERE id = ?");
        return $stmt->execute([
            $data['name'],
            $data['slug'],
            $data['description'],
            $data['status'] ?? 'active',
            $data['display_order'] ?? 0,
            $data['parent_id'] ?? null,
            $id
        ]);
    }

    public function deleteCategory($id) {
        // Check if category is used by any blogs
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM blogs WHERE category_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) return false;

        $stmt = $this->conn->prepare("DELETE FROM blog_categories WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
?>
