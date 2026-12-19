<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

require_once dirname(__DIR__) . '/models/Team.php';
$team = new Team();

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_all':
        $members = $team->getAllMembers();
        echo json_encode(['success' => true, 'data' => $members]);
        break;
        
    case 'get':
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $member = $team->getMemberById($id);
            if ($member) {
                echo json_encode(['success' => true, 'data' => $member]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Member not found']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
        }
        break;
        
    case 'create':
        $data = [
            'name' => sanitize($_POST['name'] ?? ''),
            'designation' => sanitize($_POST['designation'] ?? ''),
            'department' => sanitize($_POST['department'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'phone' => sanitize($_POST['phone'] ?? ''),
            'location' => sanitize($_POST['location'] ?? ''),
            'bio' => sanitize($_POST['bio'] ?? ''),
            'skills' => sanitize($_POST['skills'] ?? ''),
            'photo' => sanitize($_POST['photo'] ?? ''),
            'linkedin' => sanitize($_POST['linkedin'] ?? ''),
            'twitter' => sanitize($_POST['twitter'] ?? ''),
            'facebook' => sanitize($_POST['facebook'] ?? ''),
            'instagram' => sanitize($_POST['instagram'] ?? ''),
            'youtube' => sanitize($_POST['youtube'] ?? ''),
            'skype' => sanitize($_POST['skype'] ?? ''),
            'website' => sanitize($_POST['website'] ?? ''),
            'joining_date' => sanitize($_POST['joining_date'] ?? ''),
            'display_order' => intval($_POST['display_order'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? intval($_POST['is_active']) : 1
        ];
        
        try {
            if ($team->createMember($data)) {
                echo json_encode(['success' => true, 'message' => 'Team member created successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to create team member']);
            }
        } catch (Exception $e) {
            error_log('Team API error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'An error occurred while saving the team member']);
        }
        break;
        
    case 'update':
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $data = [
                'name' => sanitize($_POST['name'] ?? ''),
                'designation' => sanitize($_POST['designation'] ?? ''),
                'department' => sanitize($_POST['department'] ?? ''),
                'email' => sanitize($_POST['email'] ?? ''),
                'phone' => sanitize($_POST['phone'] ?? ''),
                'location' => sanitize($_POST['location'] ?? ''),
                'bio' => sanitize($_POST['bio'] ?? ''),
                'skills' => sanitize($_POST['skills'] ?? ''),
                'photo' => sanitize($_POST['photo'] ?? ''),
                'linkedin' => sanitize($_POST['linkedin'] ?? ''),
                'twitter' => sanitize($_POST['twitter'] ?? ''),
                'facebook' => sanitize($_POST['facebook'] ?? ''),
                'instagram' => sanitize($_POST['instagram'] ?? ''),
                'youtube' => sanitize($_POST['youtube'] ?? ''),
                'skype' => sanitize($_POST['skype'] ?? ''),
                'website' => sanitize($_POST['website'] ?? ''),
                'joining_date' => sanitize($_POST['joining_date'] ?? ''),
                'display_order' => intval($_POST['display_order'] ?? 0),
                'is_active' => isset($_POST['is_active']) ? intval($_POST['is_active']) : 1
            ];
            
            try {
                if ($team->updateMember($id, $data)) {
                    echo json_encode(['success' => true, 'message' => 'Team member updated successfully']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to update team member']);
                }
            } catch (Exception $e) {
                error_log('Team API error: ' . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'An error occurred while updating the team member']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
        }
        break;
        
    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            if ($team->deleteMember($id)) {
                echo json_encode(['success' => true, 'message' => 'Team member deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete team member']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
