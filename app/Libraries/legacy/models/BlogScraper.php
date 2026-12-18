<?php
require_once dirname(__DIR__) . '/bootstrap.php';
require_once __DIR__ . '/Blog.php';

class BlogScraper {
    private $conn;
    private $blogModel;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
        $this->blogModel = new Blog();
    }

    /**
     * Process an RSS feed content or URL
     */
    public function processRss($input, $categoryId, $isContent = false) {
        $xmlStr = $isContent ? $input : $this->fetchUrl($input);
        if (!$xmlStr) return false;

        $rss = @simplexml_load_string($xmlStr);
        if (!$rss) return false;

        $count = 0;
        // Support RSS 2.0 and Atom
        $items = isset($rss->channel->item) ? $rss->channel->item : $rss->entry;
        
        if (!$items) return false;

        foreach ($items as $item) {
            $title = (string)($item->title);
            $link = (string)($item->link['href'] ?: $item->link);
            $description = (string)($item->description ?: $item->content ?: $item->summary);
            
            if (empty($title)) continue;

            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));

            $stmt = $this->conn->prepare("SELECT id FROM blogs WHERE slug = ?");
            $stmt->execute([$slug]);
            if ($stmt->fetch()) continue;

            $blogData = [
                'category_id' => $categoryId,
                'title' => $title,
                'slug' => $slug,
                'content' => $description,
                'image' => $this->extractImage($item),
                'status' => 'Published'
            ];

            if ($this->blogModel->createBlog($blogData)) {
                $count++;
            }
        }
        return $count;
    }

    private function extractImage($item) {
        // Try media:content
        if (isset($item->children('media', true)->content)) {
            return (string)$item->children('media', true)->content->attributes()->url;
        }
        // Try enclosure
        if (isset($item->enclosure)) {
            return (string)$item->enclosure->attributes()->url;
        }
        // Try to find in description
        preg_match('/<img.+src=["\']([^"\']+)["\']/', (string)$item->description, $matches);
        return $matches[1] ?? '';
    }

    private function parseContent($html, $url) {
        $doc = new DOMDocument();
        @$doc->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        $xpath = new DOMXPath($doc);

        $data = [
            'title' => $this->getXpathValue($xpath, '//meta[@property="og:title"]/@content') ?: $this->getXpathValue($xpath, '//title'),
            'image' => $this->getXpathValue($xpath, '//meta[@property="og:image"]/@content'),
            'content' => ''
        ];

        // Advanced Extraction
        $contentNodes = $xpath->query('//article | //main | //div[contains(@class, "post-content")] | //div[contains(@class, "entry-content")]');
        if ($contentNodes->length > 0) {
            $data['content'] = $doc->saveHTML($contentNodes->item(0));
        } else {
            $data['content'] = $this->getXpathValue($xpath, '//meta[@property="og:description"]/@content') ?: $this->getXpathValue($xpath, '//meta[@name="description"]/@content');
        }

        return $data;
    }

    private function getXpathValue($xpath, $query) {
        $nodes = $xpath->query($query);
        if ($nodes->length > 0) {
            return trim($nodes->item(0)->nodeValue);
        }
        return '';
    }

    /**
     * Robust URL downloader using cURL
     */
    private function fetchUrl($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $result = curl_exec($ch);
        curl_close($ch);
        return $result;
    }

    /**
     * Intelligent Sync: Detects RSS or Metadata
     */
    public function autoSync($sourceId) {
        $stmt = $this->conn->prepare("SELECT * FROM blog_automation_sources WHERE id = ?");
        $stmt->execute([$sourceId]);
        $source = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$source) return false;

        $url = $source['url'];
        $catId = $source['category_id'];

        $content = $this->fetchUrl($url);
        if (!$content) return false;

        // Detect if it's RSS
        if (stripos($content, '<rss') !== false || stripos($content, '<feed') !== false) {
            return $this->processRss($content, $catId, true); // true means $content is already fetched
        } else {
            return $this->processSingleUrl($url, $content, $catId);
        }
    }

    public function processSingleUrl($url, $content, $categoryId) {
        $data = $this->parseContent($content, $url);
        if (!$data || empty($data['title'])) return false;

        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['title'])));
        
        // Exists?
        $stmt = $this->conn->prepare("SELECT id FROM blogs WHERE slug = ?");
        $stmt->execute([$slug]);
        if ($stmt->fetch()) return 0; // Already exists

        $blogData = [
            'category_id' => $categoryId,
            'title' => $data['title'],
            'slug' => $slug,
            'content' => $data['content'],
            'image' => $data['image'],
            'status' => 'Published'
        ];

        return $this->blogModel->createBlog($blogData) ? 1 : false;
    }

    public function getAllSources() {
        $stmt = $this->conn->query("SELECT s.*, c.name as category_name 
                                   FROM blog_automation_sources s 
                                   LEFT JOIN blog_categories c ON s.category_id = c.id");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addSource($data) {
        $stmt = $this->conn->prepare("INSERT INTO blog_automation_sources (name, type, config, category_id, status) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['name'],
            $data['type'] ?? 'rss',
            $data['config'] ?? '',
            $data['category_id'] ?? null,
            $data['status'] ?? 'active'
        ]);
    }

    public function deleteSource($id) {
        $stmt = $this->conn->prepare("DELETE FROM blog_automation_sources WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
?>
