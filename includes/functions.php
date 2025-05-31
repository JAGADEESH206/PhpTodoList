<?php
/**
 * Core Functions for PHP To-Do List Application
 * 
 * This file contains all the core functionality for managing tasks
 * including CRUD operations, validation, and file handling.
 * 
 * @author Internship Submission
 * @version 1.0
 */

/**
 * Initialize the data file if it doesn't exist
 * Creates the data directory and tasks.json file with empty array
 * 
 * @return bool True if initialization successful, false otherwise
 */
function initializeDataFile() {
    try {
        // Create data directory if it doesn't exist
        if (!is_dir(DATA_DIR)) {
            if (!mkdir(DATA_DIR, 0755, true)) {
                error_log("Failed to create data directory: " . DATA_DIR);
                return false;
            }
        }
        
        // Create tasks file if it doesn't exist
        if (!file_exists(TASKS_FILE)) {
            $emptyData = json_encode([], JSON_PRETTY_PRINT);
            if (file_put_contents(TASKS_FILE, $emptyData, LOCK_EX) === false) {
                error_log("Failed to create tasks file: " . TASKS_FILE);
                return false;
            }
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error initializing data file: " . $e->getMessage());
        return false;
    }
}

/**
 * Read tasks from JSON file
 * 
 * @return array Array of tasks or empty array if file doesn't exist/error
 */
function readTasksFromFile() {
    try {
        if (!file_exists(TASKS_FILE)) {
            return [];
        }
        
        $jsonData = file_get_contents(TASKS_FILE);
        if ($jsonData === false) {
            error_log("Failed to read tasks file: " . TASKS_FILE);
            return [];
        }
        
        $tasks = json_decode($jsonData, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("JSON decode error: " . json_last_error_msg());
            return [];
        }
        
        return is_array($tasks) ? $tasks : [];
    } catch (Exception $e) {
        error_log("Error reading tasks from file: " . $e->getMessage());
        return [];
    }
}

/**
 * Write tasks to JSON file
 * 
 * @param array $tasks Array of tasks to write
 * @return bool True if successful, false otherwise
 */
function writeTasksToFile($tasks) {
    try {
        $jsonData = json_encode($tasks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($jsonData === false) {
            error_log("JSON encode error: " . json_last_error_msg());
            return false;
        }
        
        $result = file_put_contents(TASKS_FILE, $jsonData, LOCK_EX);
        if ($result === false) {
            error_log("Failed to write tasks to file: " . TASKS_FILE);
            return false;
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error writing tasks to file: " . $e->getMessage());
        return false;
    }
}

/**
 * Validate task input data
 * 
 * @param string $title Task title
 * @param string $description Task description
 * @return array Validation result with success flag and errors array
 */
function validateTaskInput($title, $description = '') {
    $errors = [];
    
    // Validate title
    $title = trim($title);
    if (empty($title)) {
        $errors[] = "Task title is required.";
    } elseif (strlen($title) < ValidationRules::TASK_TITLE_MIN_LENGTH) {
        $errors[] = "Task title must be at least " . ValidationRules::TASK_TITLE_MIN_LENGTH . " character long.";
    } elseif (strlen($title) > ValidationRules::TASK_TITLE_MAX_LENGTH) {
        $errors[] = "Task title cannot exceed " . ValidationRules::TASK_TITLE_MAX_LENGTH . " characters.";
    }
    
    // Validate description
    $description = trim($description);
    if (strlen($description) > ValidationRules::TASK_DESCRIPTION_MAX_LENGTH) {
        $errors[] = "Task description cannot exceed " . ValidationRules::TASK_DESCRIPTION_MAX_LENGTH . " characters.";
    }
    
    return [
        'success' => empty($errors),
        'errors' => $errors,
        'title' => $title,
        'description' => $description
    ];
}

/**
 * Generate unique task ID
 * 
 * @param array $tasks Existing tasks array
 * @return int Unique task ID
 */
function generateTaskId($tasks) {
    if (empty($tasks)) {
        return 1;
    }
    
    $maxId = 0;
    foreach ($tasks as $task) {
        if (isset($task['id']) && $task['id'] > $maxId) {
            $maxId = $task['id'];
        }
    }
    
    return $maxId + 1;
}

/**
 * Add a new task
 * 
 * @param string $title Task title
 * @param string $description Task description
 * @return array Result with success flag and message
 */
function addTask($title, $description = '') {
    // Validate input
    $validation = validateTaskInput($title, $description);
    if (!$validation['success']) {
        return [
            'success' => false,
            'message' => 'Validation failed: ' . implode(' ', $validation['errors'])
        ];
    }
    
    try {
        // Read existing tasks
        $tasks = readTasksFromFile();
        
        // Create new task
        $newTask = [
            'id' => generateTaskId($tasks),
            'title' => $validation['title'],
            'description' => $validation['description'],
            'completed' => false,
            'created_at' => date('Y-m-d H:i:s'),
            'completed_at' => null
        ];
        
        // Add to tasks array
        $tasks[] = $newTask;
        
        // Save to file
        if (writeTasksToFile($tasks)) {
            return [
                'success' => true,
                'message' => 'Task added successfully!',
                'task_id' => $newTask['id']
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Failed to save task. Please try again.'
            ];
        }
    } catch (Exception $e) {
        error_log("Error adding task: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'An error occurred while adding the task.'
        ];
    }
}

/**
 * Get all tasks
 * 
 * @return array Array of all tasks
 */
function getAllTasks() {
    return readTasksFromFile();
}

/**
 * Get task by ID
 * 
 * @param int $taskId Task ID
 * @return array|null Task data or null if not found
 */
function getTaskById($taskId) {
    $tasks = readTasksFromFile();
    
    foreach ($tasks as $task) {
        if ($task['id'] == $taskId) {
            return $task;
        }
    }
    
    return null;
}

/**
 * Toggle task completion status
 * 
 * @param int $taskId Task ID
 * @return array Result with success flag and message
 */
function toggleTaskStatus($taskId) {
    try {
        $tasks = readTasksFromFile();
        $taskFound = false;
        
        for ($i = 0; $i < count($tasks); $i++) {
            if ($tasks[$i]['id'] == $taskId) {
                $taskFound = true;
                $tasks[$i]['completed'] = !$tasks[$i]['completed'];
                $tasks[$i]['completed_at'] = $tasks[$i]['completed'] ? date('Y-m-d H:i:s') : null;
                break;
            }
        }
        
        if (!$taskFound) {
            return [
                'success' => false,
                'message' => 'Task not found.'
            ];
        }
        
        if (writeTasksToFile($tasks)) {
            $status = $tasks[$i]['completed'] ? 'completed' : 'pending';
            return [
                'success' => true,
                'message' => "Task marked as {$status}!"
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Failed to update task status. Please try again.'
            ];
        }
    } catch (Exception $e) {
        error_log("Error toggling task status: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'An error occurred while updating the task.'
        ];
    }
}

/**
 * Delete a task
 * 
 * @param int $taskId Task ID
 * @return array Result with success flag and message
 */
function deleteTask($taskId) {
    try {
        $tasks = readTasksFromFile();
        $taskFound = false;
        $taskTitle = '';
        
        for ($i = 0; $i < count($tasks); $i++) {
            if ($tasks[$i]['id'] == $taskId) {
                $taskFound = true;
                $taskTitle = $tasks[$i]['title'];
                array_splice($tasks, $i, 1);
                break;
            }
        }
        
        if (!$taskFound) {
            return [
                'success' => false,
                'message' => 'Task not found.'
            ];
        }
        
        if (writeTasksToFile($tasks)) {
            return [
                'success' => true,
                'message' => "Task '{$taskTitle}' deleted successfully!"
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Failed to delete task. Please try again.'
            ];
        }
    } catch (Exception $e) {
        error_log("Error deleting task: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'An error occurred while deleting the task.'
        ];
    }
}

/**
 * Edit an existing task
 * 
 * @param int $taskId Task ID
 * @param string $title New task title
 * @param string $description New task description
 * @return array Result with success flag and message
 */
function editTask($taskId, $title, $description = '') {
    // Validate input
    $validation = validateTaskInput($title, $description);
    if (!$validation['success']) {
        return [
            'success' => false,
            'message' => 'Validation failed: ' . implode(' ', $validation['errors'])
        ];
    }
    
    try {
        $tasks = readTasksFromFile();
        $taskFound = false;
        
        for ($i = 0; $i < count($tasks); $i++) {
            if ($tasks[$i]['id'] == $taskId) {
                $taskFound = true;
                $tasks[$i]['title'] = $validation['title'];
                $tasks[$i]['description'] = $validation['description'];
                break;
            }
        }
        
        if (!$taskFound) {
            return [
                'success' => false,
                'message' => 'Task not found.'
            ];
        }
        
        if (writeTasksToFile($tasks)) {
            return [
                'success' => true,
                'message' => 'Task updated successfully!'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Failed to update task. Please try again.'
            ];
        }
    } catch (Exception $e) {
        error_log("Error editing task: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'An error occurred while updating the task.'
        ];
    }
}

/**
 * Get task statistics
 * 
 * @return array Statistics about tasks
 */
function getTaskStatistics() {
    $tasks = readTasksFromFile();
    $total = count($tasks);
    $completed = 0;
    $pending = 0;
    
    foreach ($tasks as $task) {
        if ($task['completed']) {
            $completed++;
        } else {
            $pending++;
        }
    }
    
    return [
        'total' => $total,
        'completed' => $completed,
        'pending' => $pending,
        'completion_rate' => $total > 0 ? round(($completed / $total) * 100, 1) : 0
    ];
}

/**
 * Search tasks by title or description
 * 
 * @param string $query Search query
 * @return array Array of matching tasks
 */
function searchTasks($query) {
    $tasks = readTasksFromFile();
    $results = [];
    $query = strtolower(trim($query));
    
    if (empty($query)) {
        return $tasks;
    }
    
    foreach ($tasks as $task) {
        $titleMatch = strpos(strtolower($task['title']), $query) !== false;
        $descriptionMatch = strpos(strtolower($task['description']), $query) !== false;
        
        if ($titleMatch || $descriptionMatch) {
            $results[] = $task;
        }
    }
    
    return $results;
}
?>
