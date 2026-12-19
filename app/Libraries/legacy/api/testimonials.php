<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
}

// Output buffering to catch any unexpected output
ob_start();

require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

require_once dirname(__DIR__) . '/models/Testimonial.php';

header('Content-Type: application/json');

// Clean any output that happened during includes
ob_end_clean();

try {
    $testimonialModel = new Testimonial();
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'create':
            $data = [
                'name' => sanitize($_POST['name'] ?? ''),
                'company' => sanitize($_POST['company'] ?? ''),
                'position' => sanitize($_POST['position'] ?? ''),
                'quote' => sanitize($_POST['quote'] ?? ''),
                'photo' => sanitize($_POST['photo'] ?? ''),
                'rating' => intval($_POST['rating'] ?? 5),
                'display_order' => intval($_POST['display_order'] ?? 0),
                'is_active' => intval($_POST['is_active'] ?? 1)
            ];
            
            if (empty($data['name']) || empty($data['quote'])) {
                echo json_encode(['success' => false, 'message' => 'Name and quote are required']);
                exit;
            }
            
            error_log("Creating testimonial: " . json_encode($data));
            $result = $testimonialModel->createTestimonial($data);
            error_log("Create result: " . ($result ? 'true' : 'false'));
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Testimonial created successfully' : 'Failed to create testimonial',
                'debug' => $data
            ]);
            break;
            
        case 'update':
            $id = intval($_POST['id'] ?? 0);
            
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'Invalid testimonial ID']);
                exit;
            }
            
            $data = [
                'name' => sanitize($_POST['name'] ?? ''),
                'company' => sanitize($_POST['company'] ?? ''),
                'position' => sanitize($_POST['position'] ?? ''),
                'quote' => sanitize($_POST['quote'] ?? ''),
                'photo' => sanitize($_POST['photo'] ?? ''),
                'rating' => intval($_POST['rating'] ?? 5),
                'display_order' => intval($_POST['display_order'] ?? 0),
                'is_active' => intval($_POST['is_active'] ?? 1)
            ];
            
            if (empty($data['name']) || empty($data['quote'])) {
                echo json_encode(['success' => false, 'message' => 'Name and quote are required']);
                exit;
            }
            
            $result = $testimonialModel->updateTestimonial($id, $data);
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Testimonial updated successfully' : 'Failed to update testimonial'
            ]);
            break;
            
        case 'delete':
            $id = intval($_POST['id'] ?? 0);
            
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'Invalid testimonial ID']);
                exit;
            }
            
            $result = $testimonialModel->deleteTestimonial($id);
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Testimonial deleted successfully' : 'Failed to delete testimonial'
            ]);
            break;
            
        case 'get':
            $id = intval($_POST['id'] ?? 0);
            
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'Invalid testimonial ID']);
                exit;
            }
            
            $testimonial = $testimonialModel->getTestimonialById($id);
            
            if ($testimonial) {
                echo json_encode(['success' => true, 'data' => $testimonial]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Testimonial not found']);
            }
            break;
            
        case 'getAll':
            $active_only = isset($_POST['active_only']) && $_POST['active_only'] == '1';
            $testimonials = $testimonialModel->getAllTestimonials($active_only);
            echo json_encode(['success' => true, 'data' => $testimonials]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    // Clear any output buffer
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    error_log("Testimonials API Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    echo json_encode(['success' => false, 'message' => 'An error occurred while processing the request']);
}
