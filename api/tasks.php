<?php
/**
 * API Endpoint for Task Operations
 * Handles AJAX requests for task management operations
 * 
 * This file provides a RESTful API interface for the to-do list application
 * allowing for asynchronous task operations without page reloads.
 * 
 * @author Internship Submission
 * @version 1.0
 */

// Set content type to JSON
header('Content-Type: application/json');

// Enable CORS for local development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Start session
session_start();

// Include required files
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Initialize data file
initializeDataFile();

/**
 * Send JSON response
 * @param array $data Response data
 * @param int $statusCode HTTP status code
 */
function sendJsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit();
}

/**
 * Send error response
 * @param string $message Error message
 * @param int $statusCode HTTP status code
 */
function sendErrorResponse($message, $statusCode = 400) {
    sendJsonResponse([
        'success' => false,
        'error' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ], $statusCode);
}

/**
 * Get request input data
 * @return array Decoded JSON data or empty array
 */
function getRequestInput() {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        return [];
    }
    
    return is_array($data) ? $data : [];
}

/**
 * Validate request method
 * @param string|array $allowedMethods Allowed HTTP methods
 */
function validateRequestMethod($allowedMethods) {
    $allowedMethods = is_array($allowedMethods) ? $allowedMethods : [$allowedMethods];
    
    if (!in_array($_SERVER['REQUEST_METHOD'], $allowedMethods)) {
        sendErrorResponse('Method not allowed', 405);
    }
}

/**
 * Get task ID from URL or request data
 * @return int Task ID
 */
function getTaskId() {
    // Try to get from URL path
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $pathParts = explode('/', trim($path, '/'));
    
    // Look for numeric ID in path
    foreach ($pathParts as $part) {
        if (is_numeric($part)) {
            return (int)$part;
        }
    }
    
    // Try to get from query string
    if (isset($_GET['id'])) {
        return (int)$_GET['id'];
    }
    
    // Try to get from POST data
    if (isset($_POST['id'])) {
        return (int)$_POST['id'];
    }
    
    // Try to get from JSON input
    $input = getRequestInput();
    if (isset($input['id'])) {
        return (int)$input['id'];
    }
    
    return 0;
}

// Main API routing
try {
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';
    
    switch ($method) {
        case 'GET':
            handleGetRequest($action);
            break;
            
        case 'POST':
            handlePostRequest($action);
            break;
            
        case 'PUT':
            handlePutRequest();
            break;
            
        case 'DELETE':
            handleDeleteRequest();
            break;
            
        default:
            sendErrorResponse('Unsupported request method', 405);
    }
    
} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    sendErrorResponse('Internal server error', 500);
}

/**
 * Handle GET requests
 * @param string $action Action to perform
 */
function handleGetRequest($action) {
    switch ($action) {
        case 'list':
        case '':
            // Get all tasks
            $tasks = getAllTasks();
            $stats = getTaskStatistics();
            
            sendJsonResponse([
                'success' => true,
                'data' => [
                    'tasks' => $tasks,
                    'statistics' => $stats
                ],
                'count' => count($tasks)
            ]);
            break;
            
        case 'task':
            // Get single task
            $taskId = getTaskId();
            if ($taskId <= 0) {
                sendErrorResponse('Invalid task ID');
            }
            
            $task = getTaskById($taskId);
            if (!$task) {
                sendErrorResponse('Task not found', 404);
            }
            
            sendJsonResponse([
                'success' => true,
                'data' => $task
            ]);
            break;
            
        case 'search':
            // Search tasks
            $query = $_GET['q'] ?? '';
            $results = searchTasks($query);
            
            sendJsonResponse([
                'success' => true,
                'data' => $results,
                'query' => $query,
                'count' => count($results)
            ]);
            break;
            
        case 'stats':
            // Get statistics only
            $stats = getTaskStatistics();
            sendJsonResponse([
                'success' => true,
                'data' => $stats
            ]);
            break;
            
        default:
            sendErrorResponse('Unknown action');
    }
}

/**
 * Handle POST requests
 * @param string $action Action to perform
 */
function handlePostRequest($action) {
    switch ($action) {
        case 'add':
        case 'create':
            // Add new task
            $input = array_merge($_POST, getRequestInput());
            
            $title = $input['title'] ?? $input['task_title'] ?? '';
            $description = $input['description'] ?? $input['task_description'] ?? '';
            
            $result = addTask($title, $description);
            
            if ($result['success']) {
                sendJsonResponse([
                    'success' => true,
                    'message' => $result['message'],
                    'task_id' => $result['task_id']
                ], 201);
            } else {
                sendErrorResponse($result['message']);
            }
            break;
            
        case 'toggle':
            // Toggle task completion
            $input = array_merge($_POST, getRequestInput());
            $taskId = $input['task_id'] ?? $input['id'] ?? getTaskId();
            
            if ($taskId <= 0) {
                sendErrorResponse('Invalid task ID');
            }
            
            $result = toggleTaskStatus($taskId);
            
            if ($result['success']) {
                sendJsonResponse([
                    'success' => true,
                    'message' => $result['message']
                ]);
            } else {
                sendErrorResponse($result['message']);
            }
            break;
            
        default:
            sendErrorResponse('Unknown action');
    }
}

/**
 * Handle PUT requests (update task)
 */
function handlePutRequest() {
    $taskId = getTaskId();
    if ($taskId <= 0) {
        sendErrorResponse('Invalid task ID');
    }
    
    $input = getRequestInput();
    $title = $input['title'] ?? $input['task_title'] ?? '';
    $description = $input['description'] ?? $input['task_description'] ?? '';
    
    $result = editTask($taskId, $title, $description);
    
    if ($result['success']) {
        sendJsonResponse([
            'success' => true,
            'message' => $result['message']
        ]);
    } else {
        sendErrorResponse($result['message']);
    }
}

/**
 * Handle DELETE requests
 */
function handleDeleteRequest() {
    $taskId = getTaskId();
    if ($taskId <= 0) {
        sendErrorResponse('Invalid task ID');
    }
    
    $result = deleteTask($taskId);
    
    if ($result['success']) {
        sendJsonResponse([
            'success' => true,
            'message' => $result['message']
        ]);
    } else {
        sendErrorResponse($result['message']);
    }
}

/**
 * API Documentation endpoint
 */
function showApiDocumentation() {
    $documentation = [
        'name' => 'PHP To-Do List API',
        'version' => '1.0',
        'description' => 'RESTful API for managing to-do tasks',
        'endpoints' => [
            'GET /api/tasks.php?action=list' => 'Get all tasks with statistics',
            'GET /api/tasks.php?action=task&id={id}' => 'Get single task by ID',
            'GET /api/tasks.php?action=search&q={query}' => 'Search tasks',
            'GET /api/tasks.php?action=stats' => 'Get task statistics',
            'POST /api/tasks.php?action=add' => 'Add new task',
            'POST /api/tasks.php?action=toggle' => 'Toggle task completion',
            'PUT /api/tasks.php?id={id}' => 'Update task',
            'DELETE /api/tasks.php?id={id}' => 'Delete task'
        ],
        'authentication' => 'None (session-based)',
        'response_format' => 'JSON'
    ];
    
    sendJsonResponse($documentation);
}

// Show API documentation if no action specified and it's a GET request
if ($_SERVER['REQUEST_METHOD'] === 'GET' && empty($_GET['action']) && empty(getTaskId())) {
    showApiDocumentation();
}
?>
