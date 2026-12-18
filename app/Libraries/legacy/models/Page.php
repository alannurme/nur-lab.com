<?php
require_once dirname(__DIR__) . '/bootstrap.php';

class Page {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function getAllPages() {
        $stmt = $this->conn->query("SELECT * FROM dynamic_pages ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPageById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM dynamic_pages WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getPageBySlug($slug) {
        $stmt = $this->conn->prepare("SELECT * FROM dynamic_pages WHERE slug = ?");
        $stmt->execute([$slug]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createPage($data) {
        $stmt = $this->conn->prepare("INSERT INTO dynamic_pages (title, slug, content, meta_description, meta_keywords, status) VALUES (?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['content'],
            $data['meta_description'] ?? '',
            $data['meta_keywords'] ?? '',
            $data['status'] ?? 'Published'
        ]);
    }

    public function updatePage($id, $data) {
        $stmt = $this->conn->prepare("UPDATE dynamic_pages SET title = ?, slug = ?, content = ?, meta_description = ?, meta_keywords = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['content'],
            $data['meta_description'],
            $data['meta_keywords'],
            $data['status'],
            $id
        ]);
    }

    public function deletePage($id) {
        $stmt = $this->conn->prepare("DELETE FROM dynamic_pages WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
?>
