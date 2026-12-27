<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class ResourceController extends BaseController
{
    private function renderAdmin(string $title, string $view, array $data = []): string
    {
        return view('layouts/admin', [
            'pageTitle'      => $title,
            'currentSection' => 'resources',
            'content'        => view($view, $data),
        ]);
    }

    private function adminName(): string
    {
        return trim((string) (session('full_name') ?: session('username') ?: 'Admin')) ?: 'Admin';
    }

    public function index()
    {
        helper('resource');
        resource_ensure_schema();

        $db     = db_connect();
        $search = trim((string) ($this->request->getGet('q') ?? ''));
        $filter = strtolower(trim((string) ($this->request->getGet('status') ?? 'all')));

        $all = $db->table('resources')->orderBy('display_order', 'ASC')->orderBy('id', 'DESC')->get()->getResultArray();

        $licenseCounts = [];
        $orderCounts   = [];
        try {
            foreach ($db->query('SELECT resource_id, COUNT(*) AS c FROM resource_licenses GROUP BY resource_id')->getResultArray() as $row) {
                $licenseCounts[(int) $row['resource_id']] = (int) $row['c'];
            }
            foreach ($db->query('SELECT resource_id, COUNT(*) AS c FROM resource_orders GROUP BY resource_id')->getResultArray() as $row) {
                $orderCounts[(int) $row['resource_id']] = (int) $row['c'];
            }
        } catch (\Throwable $e) {
            // ignore
        }

        $stats = [
            'total'    => count($all),
            'active'   => 0,
            'inactive' => 0,
            'licensed' => 0,
            'orders'   => 0,
            'licenses' => 0,
        ];
        foreach ($all as $r) {
            if (($r['status'] ?? '') === 'active') {
                $stats['active']++;
            } else {
                $stats['inactive']++;
            }
            if ((int) ($r['license_enabled'] ?? 0) === 1) {
                $stats['licensed']++;
            }
            $stats['orders']   += $orderCounts[(int) $r['id']] ?? 0;
            $stats['licenses'] += $licenseCounts[(int) $r['id']] ?? 0;
        }

        $resources = [];
        foreach ($all as $r) {
            $rid = (int) $r['id'];
            $r['license_count'] = $licenseCounts[$rid] ?? 0;
            $r['order_count']   = $orderCounts[$rid] ?? 0;

            if ($filter === 'active' && ($r['status'] ?? '') !== 'active') {
                continue;
            }
            if ($filter === 'inactive' && ($r['status'] ?? '') === 'active') {
                continue;
            }
            if ($filter === 'licensed' && (int) ($r['license_enabled'] ?? 0) !== 1) {
                continue;
            }
            if ($filter === 'nolicense' && (int) ($r['license_enabled'] ?? 0) === 1) {
                continue;
            }
            if ($search !== '') {
                $hay = strtolower((string) ($r['title'] ?? '') . ' ' . ($r['category'] ?? '') . ' ' . ($r['slug'] ?? '') . ' ' . ($r['tags'] ?? ''));
                if (! str_contains($hay, strtolower($search))) {
                    continue;
                }
            }
            $resources[] = $r;
        }

        return $this->renderAdmin('Resource Management', 'admin/resources/index', [
            'resources' => $resources,
            'stats'     => $stats,
            'filter'    => $filter,
            'search'    => $search,
            'message'   => (string) session()->getFlashdata('resource_msg'),
            'error'     => (string) session()->getFlashdata('resource_error'),
        ]);
    }

    public function create()
    {
        helper('resource');
        resource_ensure_schema();

        $error = '';
        $old   = [
            'title'             => '',
            'slug'              => '',
            'category'          => 'General',
            'short_description' => '',
            'description'       => '',
            'image'             => '',
            'gallery'           => [],
            'price'             => '0',
            'license_enabled'   => 1,
            'license_days'      => 365,
            'max_activations'   => 1,
            'demo_url'          => '',
            'resource_url'      => '',
            'github_repo'       => '',
            'github_ref'        => 'main',
            'github_token'      => '',
            'version'           => '1.0.0',
            'tags'              => '',
            'features'          => '',
            'meta_title'        => '',
            'meta_description'  => '',
            'meta_keywords'     => '',
            'meta_robots'       => '',
            'og_image'          => '',
            'status'            => 'active',
            'display_order'     => 0,
        ];

        if ($this->request->getMethod() === 'POST') {
            $result = $this->saveResource(null);
            if (! empty($result['ok'])) {
                session()->setFlashdata('resource_msg', 'Resource "' . $result['title'] . '" has been created.');

                return redirect()->to(site_url('admin/resources'));
            }
            $error = (string) ($result['error'] ?? 'Could not save the resource.');
            $old   = $result['old'] ?? $old;
        }

        return $this->renderAdmin('Add Resource', 'admin/resources/form', [
            'resource' => $old,
            'isEdit'   => false,
            'error'    => $error,
        ]);
    }

    public function edit(int $id)
    {
        helper('resource');
        resource_ensure_schema();

        $existing = resource_find($id);
        if (! $existing) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $featuresText = '';
        if (! empty($existing['features'])) {
            $decoded = json_decode((string) $existing['features'], true);
            if (is_array($decoded)) {
                $featuresText = implode("\n", array_map('strval', $decoded));
            } else {
                $featuresText = (string) $existing['features'];
            }
        }
        $existing['features'] = $featuresText;

        $existingGallery = [];
        if (! empty($existing['gallery'])) {
            $decodedGallery = json_decode((string) $existing['gallery'], true);
            if (is_array($decodedGallery)) {
                $existingGallery = array_values(array_filter(array_map('strval', $decodedGallery)));
            }
        }
        $existing['gallery'] = $existingGallery;

        $error = '';
        if ($this->request->getMethod() === 'POST') {
            $result = $this->saveResource($existing);
            if (! empty($result['ok'])) {
                session()->setFlashdata('resource_msg', 'Resource "' . $result['title'] . '" has been updated.');

                return redirect()->to(site_url('admin/resources'));
            }
            $error = (string) ($result['error'] ?? 'Could not save the resource.');
            $existing = $result['old'] ?? $existing;
        }

        return $this->renderAdmin('Edit Resource', 'admin/resources/form', [
            'resource' => $existing,
            'isEdit'   => true,
            'error'    => $error,
        ]);
    }

    /**
     * @return array{ok: bool, title?: string, error?: string, old?: array}
     */
    private function saveResource(?array $existing): array
    {
        $isEdit = $existing !== null;
        $id     = $isEdit ? (int) $existing['id'] : 0;

        $title = trim((string) $this->request->getPost('title'));
        $featuresPost = $this->request->getPost('features');
        $featuresText = is_array($featuresPost)
            ? implode("\n", array_map(static fn ($v) => trim((string) $v), $featuresPost))
            : (string) $featuresPost;
        $old   = [
            'id'                => $id,
            'title'             => $title,
            'slug'              => trim((string) $this->request->getPost('slug')),
            'category'          => trim((string) $this->request->getPost('category')),
            'short_description' => trim((string) $this->request->getPost('short_description')),
            'description'       => (string) $this->request->getPost('description'),
            'image'             => trim((string) ($this->request->getPost('existing_image') ?? ($existing['image'] ?? ''))),
            'gallery'           => [],
            'price'             => trim((string) $this->request->getPost('price')),
            'license_enabled'   => $this->request->getPost('license_enabled') ? 1 : 0,
            'license_days'      => (int) $this->request->getPost('license_days'),
            'max_activations'   => (int) $this->request->getPost('max_activations'),
            'demo_url'          => trim((string) $this->request->getPost('demo_url')),
            'resource_url'      => trim((string) $this->request->getPost('resource_url')),
            'github_repo'       => trim((string) $this->request->getPost('github_repo')),
            'github_ref'        => trim((string) $this->request->getPost('github_ref')) ?: 'main',
            'github_token'      => trim((string) $this->request->getPost('github_token')),
            'version'           => trim((string) $this->request->getPost('version')),
            'tags'              => trim((string) $this->request->getPost('tags')),
            'features'          => $featuresText,
            'meta_title'        => trim((string) $this->request->getPost('meta_title')),
            'meta_description'  => trim((string) $this->request->getPost('meta_description')),
            'meta_keywords'     => trim((string) $this->request->getPost('meta_keywords')),
            'meta_robots'       => trim((string) $this->request->getPost('meta_robots')),
            'og_image'          => trim((string) $this->request->getPost('og_image')),
            'status'            => strtolower(trim((string) $this->request->getPost('status'))) === 'inactive' ? 'inactive' : 'active',
            'display_order'     => (int) $this->request->getPost('display_order'),
        ];

        $existingGallery = $isEdit ? $this->decodeGallery($existing['gallery'] ?? '') : [];
        $postedGallery   = $this->request->getPost('existing_gallery');
        if ($postedGallery !== null) {
            $postedGallery = trim((string) $postedGallery);
            $decodedPosted = $postedGallery !== '' ? json_decode($postedGallery, true) : [];
            if (is_array($decodedPosted)) {
                $existingGallery = $this->decodeGallery($decodedPosted);
            }
        }
        $old['gallery'] = $existingGallery;

        if ($title === '') {
            return ['ok' => false, 'error' => 'Resource title is required.', 'old' => $old];
        }

        $price = (float) $old['price'];
        if ($price < 0) {
            return ['ok' => false, 'error' => 'Price cannot be negative.', 'old' => $old];
        }
        $old['price'] = $price;

        if ($old['category'] === '') {
            $old['category'] = 'General';
        }
        if ($old['version'] === '') {
            $old['version'] = '1.0.0';
        }
        if ($old['license_days'] < 0) {
            $old['license_days'] = 0;
        }
        if ($old['max_activations'] < 0) {
            $old['max_activations'] = 0;
        }
        if ($old['demo_url'] !== '' && ! filter_var($old['demo_url'], FILTER_VALIDATE_URL)) {
            return ['ok' => false, 'error' => 'Demo URL must be a valid URL (e.g. https://example.com).', 'old' => $old];
        }
        if ($old['resource_url'] !== '' && ! $this->isValidResourceLink($old['resource_url'])) {
            return ['ok' => false, 'error' => 'Resource link must be a valid URL (https://...) or a file path (e.g. uploads/resources/file.zip).', 'old' => $old];
        }
        $normalizedRepo = resource_normalize_github_repo($old['github_repo']);
        if ($old['github_repo'] !== '' && $normalizedRepo === '') {
            return ['ok' => false, 'error' => 'GitHub repo must be owner/repo or https://github.com/owner/repo.', 'old' => $old];
        }
        $githubTokenToSave = $old['github_token'] !== ''
            ? $old['github_token']
            : ($isEdit ? (string) ($existing['github_token'] ?? '') : '');

        // Features: one per line (or features[] array) -> JSON array
        $featureLines = preg_split('/\r\n|\r|\n/', $old['features']) ?: [];
        $featureLines = array_values(array_filter(array_map(static fn ($l) => mb_substr(trim($l), 0, 200), $featureLines), static fn ($l) => $l !== ''));
        $featureLines = array_slice($featureLines, 0, 50);
        $featuresJson = $featureLines !== [] ? json_encode($featureLines, JSON_UNESCAPED_UNICODE) : null;

        // Image handling: upload > image_url > existing_image (saved image or File Manager pick)
        $oldImage      = (string) ($existing['image'] ?? '');
        $existingImage = trim((string) $this->request->getPost('existing_image'));
        $imageUrl      = trim((string) $this->request->getPost('image_url'));
        $imagePath     = $oldImage;

        if ($existingImage !== '' && ! $this->isValidImageReference($existingImage)) {
            return ['ok' => false, 'error' => 'Invalid image path selected. Please choose the image again.', 'old' => $old];
        }

        $file = $this->request->getFile('image_file');
        $hasUpload = $file && method_exists($file, 'isValid') && $file->isValid() && $file->getError() !== UPLOAD_ERR_NO_FILE;

        if ($hasUpload) {
            $valErr = null;
            $ext = security_validate_image_upload((string) $file->getTempName(), (string) $file->getName(), 5 * 1024 * 1024, $valErr);
            if ($ext === null) {
                return ['ok' => false, 'error' => $valErr ?: 'Invalid image file. Allowed: JPG, PNG, WEBP, GIF.', 'old' => $old];
            }
            $dir = FCPATH . 'uploads/resources/';
            if (! is_dir($dir) && ! @mkdir($dir, 0755, true)) {
                return ['ok' => false, 'error' => 'Could not create the resource upload directory.', 'old' => $old];
            }
            $newName = security_random_filename('resource', $ext);
            try {
                $file->move($dir, $newName);
            } catch (\Throwable $e) {
                return ['ok' => false, 'error' => 'Could not save the uploaded image.', 'old' => $old];
            }
            $imagePath = 'uploads/resources/' . $newName;
        } elseif ($imageUrl !== '') {
            if (! filter_var($imageUrl, FILTER_VALIDATE_URL) && ! str_starts_with($imageUrl, '/')) {
                return ['ok' => false, 'error' => 'Image URL must be a valid URL or absolute path.', 'old' => $old];
            }
            $imagePath = $imageUrl;
        } elseif ($existingImage !== '') {
            $imagePath = $existingImage;
        } else {
            $imagePath = '';
        }

        if ($imagePath !== $oldImage) {
            $this->deleteLocalImage($oldImage);
        }
        $old['image'] = $imagePath;

        // Gallery: existing/picked images + multiple newly uploaded files (max 30)
        $gallery      = $existingGallery;
        $galleryFiles = $this->request->getFileMultiple('gallery_files');
        $validGallery = [];
        if (is_array($galleryFiles)) {
            foreach ($galleryFiles as $galleryFile) {
                if (! $galleryFile || ! method_exists($galleryFile, 'isValid') || ! $galleryFile->isValid() || $galleryFile->getError() === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $galleryValErr = null;
                $galleryExt    = security_validate_image_upload((string) $galleryFile->getTempName(), (string) $galleryFile->getName(), 5 * 1024 * 1024, $galleryValErr);
                if ($galleryExt === null) {
                    $old['gallery'] = $gallery;

                    return ['ok' => false, 'error' => $galleryValErr ?: 'Invalid gallery image file. Allowed: JPG, PNG, WEBP, GIF.', 'old' => $old];
                }
                $validGallery[] = ['file' => $galleryFile, 'ext' => $galleryExt];
            }
        }
        if (count($gallery) + count($validGallery) > 30) {
            $old['gallery'] = $gallery;

            return ['ok' => false, 'error' => 'You can add up to 30 gallery images.', 'old' => $old];
        }
        if ($validGallery !== []) {
            $galleryDir = FCPATH . 'uploads/resources/';
            if (! is_dir($galleryDir) && ! @mkdir($galleryDir, 0755, true)) {
                $old['gallery'] = $gallery;

                return ['ok' => false, 'error' => 'Could not create the resource upload directory.', 'old' => $old];
            }
            $movedGallery = [];
            foreach ($validGallery as $item) {
                $galleryNewName = security_random_filename('resource', $item['ext']);
                try {
                    $item['file']->move($galleryDir, $galleryNewName);
                } catch (\Throwable $e) {
                    foreach ($movedGallery as $movedPath) {
                        $this->deleteLocalImage($movedPath);
                    }
                    $old['gallery'] = $gallery;

                    return ['ok' => false, 'error' => 'Could not save the gallery image.', 'old' => $old];
                }
                $movedPath    = 'uploads/resources/' . $galleryNewName;
                $movedGallery[] = $movedPath;
                $gallery[]    = $movedPath;
            }
        }
        $gallery = array_values(array_unique($gallery));
        if (count($gallery) > 30) {
            $gallery = array_slice($gallery, 0, 30);
        }
        $old['gallery'] = $gallery;

        $slugSource = $old['slug'] !== '' ? $old['slug'] : $title;
        $slug       = resource_slugify($slugSource, $id);

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $row = [
            'title'             => $title,
            'slug'              => $slug,
            'category'          => $old['category'],
            'short_description' => $old['short_description'] !== '' ? mb_substr($old['short_description'], 0, 500) : null,
            'description'       => $old['description'] !== '' ? $old['description'] : null,
            'image'             => $imagePath !== '' ? $imagePath : null,
            'gallery'           => $gallery !== [] ? json_encode($gallery, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'price'             => $price,
            'license_enabled'   => (int) $old['license_enabled'],
            'license_days'      => (int) $old['license_days'],
            'max_activations'   => (int) $old['max_activations'],
            'demo_url'          => $old['demo_url'] !== '' ? $old['demo_url'] : null,
            'resource_url'      => $old['resource_url'] !== '' ? mb_substr($old['resource_url'], 0, 1000) : null,
            'github_repo'       => $normalizedRepo !== '' ? $normalizedRepo : null,
            'github_ref'        => $normalizedRepo !== '' ? mb_substr($old['github_ref'] ?: 'main', 0, 100) : null,
            'github_token'      => $githubTokenToSave !== '' ? mb_substr($githubTokenToSave, 0, 255) : null,
            'version'           => $old['version'],
            'tags'              => $old['tags'] !== '' ? mb_substr($old['tags'], 0, 500) : null,
            'features'          => $featuresJson,
            'meta_title'        => $old['meta_title'] !== '' ? mb_substr($old['meta_title'], 0, 255) : null,
            'meta_description'  => $old['meta_description'] !== '' ? mb_substr($old['meta_description'], 0, 500) : null,
            'meta_keywords'     => $old['meta_keywords'] !== '' ? mb_substr($old['meta_keywords'], 0, 500) : null,
            'meta_robots'       => $old['meta_robots'] !== '' ? mb_substr($old['meta_robots'], 0, 100) : null,
            'og_image'          => $old['og_image'] !== '' ? mb_substr($old['og_image'], 0, 500) : null,
            'status'            => $old['status'],
            'display_order'     => (int) $old['display_order'],
            'updated_at'        => $now,
        ];

        try {
            if ($isEdit) {
                $db->table('resources')->where('id', $id)->update($row);
            } else {
                $row['created_at'] = $now;
                $db->table('resources')->insert($row);
            }
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Database error: ' . $e->getMessage(), 'old' => $old];
        }

        if (function_exists('site_cache_bump')) {
            site_cache_bump();
        }
        if (function_exists('resource_sync_sitemap_xml')) {
            resource_sync_sitemap_xml();
        }

        if ($isEdit) {
            $oldGallery = $this->decodeGallery($existing['gallery'] ?? '');
            $keepImages = array_merge($gallery, [$imagePath]);
            foreach (array_diff($oldGallery, $gallery) as $removedImage) {
                if (! in_array($removedImage, $keepImages, true)) {
                    $this->deleteLocalImage($removedImage);
                }
            }
        }

        return ['ok' => true, 'title' => $title];
    }

    private function isValidResourceLink(string $link): bool
    {
        $link = trim($link);
        if ($link === '') {
            return true;
        }
        if (preg_match('#^https?://#i', $link)) {
            return filter_var($link, FILTER_VALIDATE_URL) !== false;
        }
        if (str_starts_with($link, '/')) {
            return ! str_starts_with($link, '//') && ! preg_match('/[\r\n"\'<>]/', $link);
        }
        if (! preg_match('#^[A-Za-z0-9][A-Za-z0-9_\-/.]*$#', $link)) {
            return false;
        }

        return ! str_contains($link, '..') && ! str_contains($link, '\\');
    }

    private function isValidImageReference(string $path): bool
    {
        $path = trim($path);
        if ($path === '') {
            return true;
        }
        if (preg_match('#^https?://#i', $path)) {
            return filter_var($path, FILTER_VALIDATE_URL) !== false;
        }
        if (str_starts_with($path, '/')) {
            return ! str_starts_with($path, '//') && ! preg_match('/[\r\n"\'<>]/', $path);
        }
        if (str_contains($path, '..') || str_contains($path, '\\')) {
            return false;
        }

        return preg_match('#^[A-Za-z0-9][A-Za-z0-9_\-/\.]*$#', $path) === 1;
    }

    /**
     * Decode a resource gallery value (JSON string or array) into a clean list of image references.
     *
     * @param mixed $raw
     * @return list<string>
     */
    private function decodeGallery($raw): array
    {
        if (is_array($raw)) {
            $items = $raw;
        } else {
            $decoded = json_decode((string) $raw, true);
            $items   = is_array($decoded) ? $decoded : [];
        }

        $out = [];
        foreach ($items as $item) {
            $item = trim((string) $item);
            if ($item !== '' && $this->isValidImageReference($item) && ! in_array($item, $out, true)) {
                $out[] = $item;
            }
        }

        return array_slice($out, 0, 10);
    }

    private function deleteLocalImage(?string $path): void
    {
        $path = trim((string) $path);
        if ($path === '' || ! str_starts_with($path, 'uploads/resources/')) {
            return;
        }
        $full = FCPATH . ltrim($path, '/');
        if (is_file($full) && security_path_within_root($full, FCPATH . 'uploads/resources')) {
            @unlink($full);
        }
    }

    public function delete(int $id)
    {
        helper('resource');
        resource_ensure_schema();

        $resource = resource_find($id);
        if (! $resource) {
            session()->setFlashdata('resource_error', 'Resource not found.');

            return redirect()->to(site_url('admin/resources'));
        }

        $db = db_connect();
        try {
            $licenseIds = array_map(
                static fn ($r) => (int) $r['id'],
                $db->table('resource_licenses')->select('id')->where('resource_id', $id)->get()->getResultArray()
            );
            if ($licenseIds !== []) {
                $db->table('resource_license_logs')->whereIn('license_id', $licenseIds)->delete();
            }
            $db->table('resource_license_logs')->where('resource_id', $id)->delete();
            $db->table('resource_licenses')->where('resource_id', $id)->delete();
            $db->table('resource_orders')->where('resource_id', $id)->delete();
            $db->table('resources')->where('id', $id)->delete();
            if (function_exists('site_cache_bump')) {
                site_cache_bump();
            }
            $this->deleteLocalImage($resource['image'] ?? '');
            foreach ($this->decodeGallery($resource['gallery'] ?? '') as $galleryImage) {
                if ($galleryImage !== (string) ($resource['image'] ?? '')) {
                    $this->deleteLocalImage($galleryImage);
                }
            }
            session()->setFlashdata('resource_msg', 'Resource "' . $resource['title'] . '" and its orders/licenses were deleted.');
        } catch (\Throwable $e) {
            session()->setFlashdata('resource_error', 'Could not delete the resource: ' . $e->getMessage());
        }

        return redirect()->to(site_url('admin/resources'));
    }

    public function toggle(int $id)
    {
        helper('resource');
        resource_ensure_schema();

        $resource = resource_find($id);
        if (! $resource) {
            session()->setFlashdata('resource_error', 'Resource not found.');

            return redirect()->to(site_url('admin/resources'));
        }

        $newStatus = ($resource['status'] ?? '') === 'active' ? 'inactive' : 'active';
        db_connect()->table('resources')->where('id', $id)->update([
            'status'     => $newStatus,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        if (function_exists('site_cache_bump')) {
            site_cache_bump();
        }
        if (function_exists('resource_sync_sitemap_xml')) {
            resource_sync_sitemap_xml();
        }
        session()->setFlashdata('resource_msg', 'Resource "' . $resource['title'] . '" is now ' . $newStatus . '.');

        return redirect()->to(site_url('admin/resources'));
    }

    public function updateOrder(int $id)
    {
        helper('resource');
        resource_ensure_schema();

        $resource = resource_find($id);
        if (! $resource) {
            session()->setFlashdata('resource_error', 'Resource not found.');

            return redirect()->to(site_url('admin/resources'));
        }

        $displayOrder = (int) $this->request->getPost('display_order');
        db_connect()->table('resources')->where('id', $id)->update([
            'display_order' => $displayOrder,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        if (function_exists('site_cache_bump')) {
            site_cache_bump();
        }
        if (function_exists('resource_sync_sitemap_xml')) {
            resource_sync_sitemap_xml();
        }
        session()->setFlashdata('resource_msg', 'Display order for "' . $resource['title'] . '" set to ' . $displayOrder . '.');

        $return = trim((string) $this->request->getPost('return'));
        if ($return !== '' && preg_match('#^admin/resources(\?[^\r\n]*)?$#', $return)) {
            return redirect()->to(site_url($return));
        }

        return redirect()->to(site_url('admin/resources'));
    }

    public function orders()
    {
        helper('resource');
        resource_ensure_schema();

        $db     = db_connect();
        $search = trim((string) ($this->request->getGet('q') ?? ''));
        $filter = strtolower(trim((string) ($this->request->getGet('status') ?? 'all')));

        $all = [];
        try {
            $all = $db->table('resource_orders ro')
                ->select('ro.*, r.slug AS resource_slug, r.status AS resource_status, r.version AS resource_version, r.resource_url AS resource_url')
                ->join('resources r', 'r.id = ro.resource_id', 'left')
                ->orderBy('ro.id', 'DESC')
                ->limit(1000)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            $all = [];
        }

        $licensesByOrder = [];
        $orderIds        = array_map(static fn ($o) => (int) $o['id'], $all);
        if ($orderIds !== []) {
            try {
                $licenses = $db->table('resource_licenses')
                    ->whereIn('order_id', $orderIds)
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getResultArray();
                foreach ($licenses as $lic) {
                    $oid = (int) $lic['order_id'];
                    if (! isset($licensesByOrder[$oid])) {
                        $licensesByOrder[$oid] = $lic;
                    }
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }

        $stats = [
            'total'     => 0,
            'paid'      => 0,
            'pending'   => 0,
            'failed'    => 0,
            'completed' => 0,
            'revenue'   => 0.0,
        ];
        $orders = [];
        foreach ($all as $o) {
            $oid       = (int) $o['id'];
            $payStatus = strtolower((string) ($o['payment_status'] ?? 'pending'));
            $ordStatus = strtolower((string) ($o['order_status'] ?? 'pending'));
            $o['license'] = $licensesByOrder[$oid] ?? null;

            $stats['total']++;
            if (in_array($payStatus, ['paid', 'pending', 'failed'], true)) {
                $stats[$payStatus]++;
            }
            if ($ordStatus === 'completed') {
                $stats['completed']++;
            }
            if ($payStatus === 'paid') {
                $stats['revenue'] += (float) ($o['price'] ?? 0);
            }

            if (in_array($filter, ['paid', 'pending', 'failed'], true) && $payStatus !== $filter) {
                continue;
            }
            if ($filter === 'completed' && $ordStatus !== 'completed') {
                continue;
            }
            if ($search !== '') {
                $hay = strtolower(implode(' ', [
                    '#' . $oid,
                    (string) ($o['resource_name'] ?? ''),
                    (string) ($o['customer_name'] ?? ''),
                    (string) ($o['customer_email'] ?? ''),
                    (string) ($o['customer_phone'] ?? ''),
                    (string) ($o['transaction_id'] ?? ''),
                    (string) ($o['payment_method'] ?? ''),
                    (string) ($o['license']['license_key'] ?? ''),
                ]));
                if (! str_contains($hay, strtolower($search))) {
                    continue;
                }
            }
            $orders[] = $o;
        }

        return $this->renderAdmin('Resource Orders', 'admin/resources/orders', [
            'orders'  => $orders,
            'stats'   => $stats,
            'filter'  => $filter,
            'search'  => $search,
            'message' => (string) session()->getFlashdata('resource_msg'),
            'error'   => (string) session()->getFlashdata('resource_error'),
        ]);
    }

    public function orderShow(int $id)
    {
        helper('resource');
        resource_ensure_schema();

        $db    = db_connect();
        $order = $db->table('resource_orders')->where('id', $id)->get()->getRowArray();
        if (! $order) {
            session()->setFlashdata('resource_error', 'Resource order not found.');

            return redirect()->to(site_url('admin/resources/orders'));
        }

        $resource = null;
        try {
            $resource = $db->table('resources')->where('id', (int) ($order['resource_id'] ?? 0))->get()->getRowArray() ?: null;
        } catch (\Throwable $e) {
            // ignore
        }

        $license = null;
        try {
            $license = $db->table('resource_licenses')->where('order_id', $id)->orderBy('id', 'DESC')->get()->getRowArray() ?: null;
        } catch (\Throwable $e) {
            // ignore
        }

        $user = null;
        if (! empty($order['user_id'])) {
            try {
                $user = $db->table('users')->select('id, username, full_name, email, phone')->where('id', (int) $order['user_id'])->get()->getRowArray() ?: null;
            } catch (\Throwable $e) {
                // ignore
            }
        }

        return $this->renderAdmin('Resource Order #' . $id, 'admin/resources/order_show', [
            'order'    => $order,
            'resource' => $resource,
            'license'  => $license,
            'user'     => $user,
            'message'  => (string) session()->getFlashdata('resource_msg'),
            'error'    => (string) session()->getFlashdata('resource_error'),
        ]);
    }

    public function orderStatus(int $id)
    {
        helper('resource');
        resource_ensure_schema();

        $db    = db_connect();
        $order = $db->table('resource_orders')->where('id', $id)->get()->getRowArray();
        if (! $order) {
            session()->setFlashdata('resource_error', 'Resource order not found.');

            return redirect()->to(site_url('admin/resources/orders'));
        }

        $paymentStatus = strtolower(trim((string) $this->request->getPost('payment_status')));
        $orderStatus   = strtolower(trim((string) $this->request->getPost('order_status')));
        $allowedPay    = ['pending', 'paid', 'failed', 'refunded'];
        $allowedOrder  = ['pending', 'confirmed', 'processing', 'completed', 'cancelled'];

        $update = [];
        if ($paymentStatus !== '') {
            if (! in_array($paymentStatus, $allowedPay, true)) {
                session()->setFlashdata('resource_error', 'Invalid payment status.');

                return redirect()->to(site_url('admin/resources/orders/' . $id));
            }
            $update['payment_status'] = $paymentStatus;
        }
        if ($orderStatus !== '') {
            if (! in_array($orderStatus, $allowedOrder, true)) {
                session()->setFlashdata('resource_error', 'Invalid order status.');

                return redirect()->to(site_url('admin/resources/orders/' . $id));
            }
            $update['order_status'] = $orderStatus;
        }
        if ($update === []) {
            session()->setFlashdata('resource_error', 'No status changes were submitted.');

            return redirect()->to(site_url('admin/resources/orders/' . $id));
        }

        $update['updated_at'] = date('Y-m-d H:i:s');
        $db->table('resource_orders')->where('id', $id)->update($update);

        // If manually marked paid, auto-generate a license when enabled and missing.
        $newPayment = $update['payment_status'] ?? strtolower((string) ($order['payment_status'] ?? ''));
        if ($newPayment === 'paid' && (int) ($order['license_enabled'] ?? 0) === 1 && ! resource_order_license($id)) {
            $resource = resource_find((int) ($order['resource_id'] ?? 0));
            if ($resource) {
                $fresh = $db->table('resource_orders')->where('id', $id)->get()->getRowArray();
                if ($fresh) {
                    resource_generate_license_for_order($fresh, $resource);
                }
            }
        }

        session()->setFlashdata('resource_msg', 'Order #' . $id . ' status updated.');

        if (trim((string) $this->request->getPost('return')) === 'detail') {
            return redirect()->to(site_url('admin/resources/orders/' . $id));
        }

        return redirect()->to(site_url('admin/resources/orders'));
    }

    public function orderDelete(int $id)
    {
        helper('resource');
        resource_ensure_schema();

        $db    = db_connect();
        $order = $db->table('resource_orders')->where('id', $id)->get()->getRowArray();
        if (! $order) {
            session()->setFlashdata('resource_error', 'Resource order not found.');

            return redirect()->to(site_url('admin/resources/orders'));
        }

        try {
            $licenseIds = array_map(
                static fn ($r) => (int) $r['id'],
                $db->table('resource_licenses')->select('id')->where('order_id', $id)->get()->getResultArray()
            );
            if ($licenseIds !== []) {
                $db->table('resource_license_logs')->whereIn('license_id', $licenseIds)->delete();
                $db->table('resource_licenses')->whereIn('id', $licenseIds)->delete();
            }
            $db->table('resource_orders')->where('id', $id)->delete();
            session()->setFlashdata('resource_msg', 'Resource order #' . $id . ' has been deleted.');
        } catch (\Throwable $e) {
            session()->setFlashdata('resource_error', 'Could not delete the order: ' . $e->getMessage());
        }

        return redirect()->to(site_url('admin/resources/orders'));
    }

    public function licenses()
    {
        helper('resource');
        resource_ensure_schema();

        $db     = db_connect();
        $search = trim((string) ($this->request->getGet('q') ?? ''));
        $status = strtolower(trim((string) ($this->request->getGet('status') ?? '')));

        $licenses = resource_all_licenses(['q' => $search, 'status' => $status]);

        $stats = ['total' => 0, 'active' => 0, 'suspended' => 0, 'revoked' => 0, 'expired' => 0];
        try {
            foreach ($db->query('SELECT status, COUNT(*) AS c FROM resource_licenses GROUP BY status')->getResultArray() as $row) {
                $key = strtolower((string) $row['status']);
                $stats['total'] += (int) $row['c'];
                if (isset($stats[$key])) {
                    $stats[$key] = (int) $row['c'];
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        $logs = [];
        try {
            $logs = $db->table('resource_license_logs l')
                ->select('l.*, r.title AS resource_title')
                ->join('resources r', 'r.id = l.resource_id', 'left')
                ->orderBy('l.id', 'DESC')
                ->limit(40)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            // ignore
        }

        return $this->renderAdmin('Resource Licenses', 'admin/resources/licenses', [
            'licenses' => $licenses,
            'stats'    => $stats,
            'logs'     => $logs,
            'search'   => $search,
            'status'   => $status,
            'message'  => (string) session()->getFlashdata('resource_msg'),
            'error'    => (string) session()->getFlashdata('resource_error'),
        ]);
    }

    public function licenseCreate()
    {
        helper('resource');
        resource_ensure_schema();

        $db        = db_connect();
        $resources = $db->table('resources')->orderBy('display_order', 'ASC')->orderBy('id', 'DESC')->get()->getResultArray();

        $error = '';
        $old   = [
            'resource_id'     => (int) ($this->request->getGet('resource_id') ?? 0),
            'key_mode'        => 'generate',
            'license_key'     => '',
            'client_name'     => '',
            'client_email'    => '',
            'status'          => 'active',
            'allowed_domain'  => '',
            'max_activations' => 1,
            'expiry_type'     => 'lifetime',
            'expiry_days'     => 365,
            'expires_at'      => '',
            'notes'           => '',
        ];

        if ($this->request->getMethod() === 'POST') {
            $keyMode = strtolower(trim((string) $this->request->getPost('key_mode'))) === 'manual' ? 'manual' : 'generate';
            $old = [
                'resource_id'     => (int) $this->request->getPost('resource_id'),
                'key_mode'        => $keyMode,
                'license_key'     => $keyMode === 'manual' ? strtoupper(trim((string) $this->request->getPost('license_key'))) : '',
                'client_name'     => trim((string) $this->request->getPost('client_name')),
                'client_email'    => trim((string) $this->request->getPost('client_email')),
                'status'          => strtolower(trim((string) $this->request->getPost('status'))),
                'allowed_domain'  => trim((string) $this->request->getPost('allowed_domain')),
                'max_activations' => (int) $this->request->getPost('max_activations'),
                'expiry_type'     => strtolower(trim((string) $this->request->getPost('expiry_type'))),
                'expiry_days'     => (int) $this->request->getPost('expiry_days'),
                'expires_at'      => trim((string) $this->request->getPost('expires_at')),
                'notes'           => trim((string) $this->request->getPost('notes')),
            ];

            if (! in_array($old['status'], ['active', 'suspended', 'revoked'], true)) {
                $old['status'] = 'active';
            }
            if (! in_array($old['expiry_type'], ['lifetime', 'days', 'date'], true)) {
                $old['expiry_type'] = 'lifetime';
            }
            if ($old['max_activations'] < 0) {
                $old['max_activations'] = 0;
            }

            $resource = $old['resource_id'] > 0 ? resource_find($old['resource_id']) : null;
            if (! $resource) {
                $error = 'Please select a valid resource.';
            } elseif ((int) ($resource['license_enabled'] ?? 0) !== 1) {
                $error = 'Licensing is disabled for "' . $resource['title'] . '". Enable "Generate license key automatically when purchased" on the resource first.';
            }

            if ($error === '' && $old['key_mode'] === 'manual') {
                $key = $old['license_key'];
                if ($key === '') {
                    $error = 'Please enter a license key or choose auto-generate.';
                } elseif (! preg_match('/^[A-Z0-9][A-Z0-9\-_]{5,119}$/', $key)) {
                    $error = 'License key must be 6–120 characters using only letters (A–Z), numbers (0–9), hyphens (-) and underscores (_).';
                } elseif ($db->table('resource_licenses')->where('license_key', $key)->get()->getRowArray()) {
                    $error = 'This license key already exists. Please use a different key.';
                }
            }

            if ($error === '' && $old['client_email'] !== '' && (! filter_var($old['client_email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['client_email']) > 200)) {
                $error = 'Please enter a valid client email address.';
            }

            $expiresAt = null;
            if ($error === '') {
                if ($old['expiry_type'] === 'days') {
                    if ($old['expiry_days'] < 1 || $old['expiry_days'] > 3650) {
                        $error = 'Expiry days must be between 1 and 3650.';
                    } else {
                        $expiresAt = date('Y-m-d H:i:s', time() + ($old['expiry_days'] * 86400));
                    }
                } elseif ($old['expiry_type'] === 'date') {
                    $dateRaw   = $old['expires_at'];
                    $dt        = \DateTime::createFromFormat('Y-m-d', $dateRaw);
                    $validDate = $dt && $dt->format('Y-m-d') === $dateRaw;
                    if (! $validDate) {
                        $error = 'Please enter a valid expiry date (YYYY-MM-DD).';
                    } elseif ($dateRaw < date('Y-m-d')) {
                        $error = 'Expiry date cannot be in the past.';
                    } else {
                        $expiresAt = $dateRaw . ' 23:59:59';
                    }
                }
            }

            if ($error === '') {
                $licenseKey = $old['key_mode'] === 'manual' ? $old['license_key'] : resource_generate_license_key();
                $now        = date('Y-m-d H:i:s');
                $row        = [
                    'resource_id'         => (int) $resource['id'],
                    'order_id'            => null,
                    'user_id'             => null,
                    'license_key'         => $licenseKey,
                    'client_name'         => $old['client_name'] !== '' ? mb_substr($old['client_name'], 0, 180) : null,
                    'client_email'        => $old['client_email'] !== '' ? mb_substr($old['client_email'], 0, 200) : null,
                    'status'              => $old['status'],
                    'allowed_domain'      => $old['allowed_domain'] !== '' ? mb_substr($old['allowed_domain'], 0, 500) : null,
                    'max_activations'     => (int) $old['max_activations'],
                    'active_domains_json' => '[]',
                    'expires_at'          => $expiresAt,
                    'last_verified_at'    => null,
                    'verification_count'  => 0,
                    'notes'               => $old['notes'] !== '' ? mb_substr($old['notes'], 0, 2000) : null,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ];

                try {
                    $db->table('resource_licenses')->insert($row);
                    session()->setFlashdata('resource_msg', 'License key ' . $licenseKey . ' has been created for "' . $resource['title'] . '".');

                    return redirect()->to(site_url('admin/resources/licenses'));
                } catch (\Throwable $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        }

        return $this->renderAdmin('Add License', 'admin/resources/license_form', [
            'resources' => $resources,
            'old'       => $old,
            'error'     => $error,
        ]);
    }

    public function licenseStatus(int $id)
    {
        helper('resource');
        resource_ensure_schema();

        $status = strtolower(trim((string) $this->request->getPost('status')));
        if (! in_array($status, ['active', 'suspended', 'revoked'], true)) {
            session()->setFlashdata('resource_error', 'Invalid license status.');

            return redirect()->to(site_url('admin/resources/licenses'));
        }

        $db = db_connect();
        $license = $db->table('resource_licenses')->where('id', $id)->get()->getRowArray();
        if (! $license) {
            session()->setFlashdata('resource_error', 'License not found.');

            return redirect()->to(site_url('admin/resources/licenses'));
        }

        $db->table('resource_licenses')->where('id', $id)->update([
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        session()->setFlashdata('resource_msg', 'License ' . $license['license_key'] . ' status changed to ' . $status . '.');

        return redirect()->to(site_url('admin/resources/licenses'));
    }

    public function licenseDelete(int $id)
    {
        helper('resource');
        resource_ensure_schema();

        $db = db_connect();
        $license = $db->table('resource_licenses')->where('id', $id)->get()->getRowArray();
        if (! $license) {
            session()->setFlashdata('resource_error', 'License not found.');

            return redirect()->to(site_url('admin/resources/licenses'));
        }

        $db->table('resource_license_logs')->where('license_id', $id)->delete();
        $db->table('resource_licenses')->where('id', $id)->delete();
        session()->setFlashdata('resource_msg', 'License ' . $license['license_key'] . ' has been deleted.');

        return redirect()->to(site_url('admin/resources/licenses'));
    }

    public function apiDocs()
    {
        helper('resource');
        resource_ensure_schema();

        return $this->renderAdmin('Resource License API Docs', 'admin/resources/api_docs', [
            'baseUrl' => rtrim(site_url('api/license'), '/'),
        ]);
    }

    public function githubConnect()
    {
        helper('resource');
        resource_ensure_schema();

        if ($this->request->getMethod() === 'POST') {
            $cfg          = resource_github_config();
            $clientId     = trim((string) $this->request->getPost('client_id'));
            $clientSecret = trim((string) $this->request->getPost('client_secret'));
            $webhookSec   = trim((string) $this->request->getPost('webhook_secret'));

            resource_github_save_config([
                'client_id'      => $clientId !== '' ? $clientId : $cfg['client_id'],
                'client_secret'  => $clientSecret !== '' ? $clientSecret : $cfg['client_secret'],
                'webhook_secret' => $webhookSec !== '' ? $webhookSec : $cfg['webhook_secret'],
            ]);

            return redirect()->to(site_url('admin/resources/github'))->with('success', 'GitHub OAuth settings saved.');
        }

        $cfg   = resource_github_config();
        $repos = ! empty($cfg['access_token']) ? resource_github_list_repos() : [];

        return $this->renderAdmin('GitHub Connect', 'admin/resources/github', [
            'cfg'         => $cfg,
            'repos'       => $repos,
            'callbackUrl' => site_url('admin/resources/github/callback'),
            'webhookUrl'  => site_url('api/license/github-webhook'),
            'message'     => (string) (session()->getFlashdata('success') ?? ''),
            'error'       => (string) (session()->getFlashdata('error') ?? ''),
        ]);
    }

    public function githubOAuthStart()
    {
        helper('resource');
        $cfg = resource_github_config();
        if (empty($cfg['client_id'])) {
            return redirect()->to(site_url('admin/resources/github'))->with('error', 'Please save your GitHub OAuth Client ID and Client Secret first.');
        }

        $state = bin2hex(random_bytes(16));
        session()->set('gh_oauth_state', $state);

        $url = 'https://github.com/login/oauth/authorize?' . http_build_query([
            'client_id'    => $cfg['client_id'],
            'redirect_uri' => site_url('admin/resources/github/callback'),
            'scope'        => 'repo read:user',
            'state'        => $state,
        ]);

        return redirect()->to($url);
    }

    public function githubOAuthCallback()
    {
        helper('resource');
        $state    = (string) $this->request->getGet('state');
        $code     = (string) $this->request->getGet('code');
        $expected = (string) session()->get('gh_oauth_state');
        session()->remove('gh_oauth_state');

        if ($code === '' || $expected === '' || ! hash_equals($expected, $state)) {
            return redirect()->to(site_url('admin/resources/github'))->with('error', 'Invalid OAuth state. Please try connecting again.');
        }

        $cfg = resource_github_config();
        $ch  = curl_init('https://github.com/login/oauth/access_token');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            CURLOPT_POSTFIELDS     => http_build_query([
                'client_id'     => $cfg['client_id'],
                'client_secret' => $cfg['client_secret'],
                'code'          => $code,
                'redirect_uri'  => site_url('admin/resources/github/callback'),
            ]),
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);

        $data  = json_decode((string) $raw, true);
        $token = (string) ($data['access_token'] ?? '');
        if ($token === '') {
            $errMsg = (string) ($data['error_description'] ?? 'Failed to exchange OAuth code for token.');
            return redirect()->to(site_url('admin/resources/github'))->with('error', $errMsg);
        }

        // Fetch GitHub username & avatar
        $uch = curl_init('https://api.github.com/user');
        curl_setopt_array($uch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/vnd.github+json',
                'User-Agent: NurLab-Resource-Updater',
                'Authorization: Bearer ' . $token,
            ],
        ]);
        $uData = json_decode((string) curl_exec($uch), true);
        curl_close($uch);

        resource_github_save_config([
            'access_token' => $token,
            'username'     => (string) ($uData['login'] ?? ''),
            'avatar_url'   => (string) ($uData['avatar_url'] ?? ''),
            'connected_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/resources/github'))->with('success', 'GitHub account connected successfully!');
    }

    public function githubDisconnect()
    {
        helper('resource');
        resource_github_save_config([
            'access_token' => '',
            'username'     => '',
            'avatar_url'   => '',
            'connected_at' => '',
        ]);
        return redirect()->to(site_url('admin/resources/github'))->with('success', 'GitHub account disconnected.');
    }

    public function githubReposJson()
    {
        helper('resource');
        return $this->response->setJSON([
            'ok'    => true,
            'repos' => resource_github_list_repos(),
        ]);
    }

    public function categories()
    {
        helper('resource');
        resource_ensure_schema();
        $db = db_connect();

        if ($this->request->getMethod() === 'POST') {
            $id    = (int) $this->request->getPost('id');
            $name  = mb_substr(trim((string) $this->request->getPost('name')), 0, 120);
            $icon  = mb_substr(trim((string) $this->request->getPost('icon')), 0, 80) ?: 'fas fa-folder';
            $order = (int) $this->request->getPost('display_order');
            $active = $this->request->getPost('is_active') ? 1 : 0;

            if ($name === '') {
                session()->setFlashdata('resource_error', 'Category name is required.');
            } else {
                $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
                if ($slug === '') {
                    $slug = 'cat-' . time();
                }
                $data = [
                    'name'          => $name,
                    'slug'          => $slug,
                    'icon'          => $icon,
                    'display_order' => $order,
                    'is_active'     => $active,
                ];
                try {
                    if ($id > 0) {
                        $db->table('resource_categories')->where('id', $id)->update($data);
                        session()->setFlashdata('resource_msg', 'Category "' . $name . '" updated.');
                    } else {
                        $data['created_at'] = date('Y-m-d H:i:s');
                        $db->table('resource_categories')->insert($data);
                        session()->setFlashdata('resource_msg', 'Category "' . $name . '" created.');
                    }
                    if (function_exists('site_cache_bump')) {
                        site_cache_bump();
                    }
                } catch (\Throwable $e) {
                    session()->setFlashdata('resource_error', 'Could not save category: ' . $e->getMessage());
                }
            }

            return redirect()->to(site_url('admin/resources/categories'));
        }

        $editId   = (int) ($this->request->getGet('edit') ?? 0);
        $editRow  = null;
        $cats     = resource_category_rows(false);
        if ($editId > 0) {
            foreach ($cats as $c) {
                if ((int) ($c['id'] ?? 0) === $editId) {
                    $editRow = $c;
                    break;
                }
            }
        }

        return $this->renderAdmin('Resource Categories', 'admin/resources/categories', [
            'categories' => $cats,
            'editCat'    => $editRow,
            'message'    => (string) session()->getFlashdata('resource_msg'),
            'error'      => (string) session()->getFlashdata('resource_error'),
        ]);
    }

    public function categoryDelete(int $id)
    {
        helper('resource');
        resource_ensure_schema();
        $db = db_connect();
        $row = $db->table('resource_categories')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            session()->setFlashdata('resource_error', 'Category not found.');
        } else {
            $db->table('resource_categories')->where('id', $id)->delete();
            if (function_exists('site_cache_bump')) {
                site_cache_bump();
            }
            session()->setFlashdata('resource_msg', 'Category "' . $row['name'] . '" deleted.');
        }

        return redirect()->to(site_url('admin/resources/categories'));
    }
}
