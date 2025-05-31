<?php
/**
 * PHP Simple To-Do List Application
 * Main interface file for the to-do list application
 * 
 * This file serves as the primary entry point for the application,
 * providing the HTML interface and handling basic task operations.
 * 
 * @author Internship Submission
 * @version 1.0
 */

// Start session for user feedback messages
session_start();

// Include required functions and configuration
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Initialize tasks data file if it doesn't exist
initializeDataFile();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add':
            $result = addTask($_POST['task_title'] ?? '', $_POST['task_description'] ?? '');
            $_SESSION['message'] = $result['message'];
            $_SESSION['message_type'] = $result['success'] ? 'success' : 'error';
            break;
            
        case 'toggle':
            $taskId = $_POST['task_id'] ?? 0;
            $result = toggleTaskStatus($taskId);
            $_SESSION['message'] = $result['message'];
            $_SESSION['message_type'] = $result['success'] ? 'success' : 'error';
            break;
            
        case 'delete':
            $taskId = $_POST['task_id'] ?? 0;
            $result = deleteTask($taskId);
            $_SESSION['message'] = $result['message'];
            $_SESSION['message_type'] = $result['success'] ? 'success' : 'error';
            break;
            
        case 'edit':
            $taskId = $_POST['task_id'] ?? 0;
            $title = $_POST['task_title'] ?? '';
            $description = $_POST['task_description'] ?? '';
            $result = editTask($taskId, $title, $description);
            $_SESSION['message'] = $result['message'];
            $_SESSION['message_type'] = $result['success'] ? 'success' : 'error';
            break;
    }
    
    // Redirect to prevent form resubmission
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Get all tasks for display
$tasks = getAllTasks();
$pendingTasks = array_filter($tasks, function($task) { return !$task['completed']; });
$completedTasks = array_filter($tasks, function($task) { return $task['completed']; });
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP Simple To-Do List</title>
    <link rel="stylesheet" href="assets/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <header class="app-header">
            <h1><i class="fas fa-tasks"></i> PHP To-Do List</h1>
            <p>Manage your daily tasks efficiently</p>
        </header>

        <main class="main-content">
            <!-- Message Display Section -->
            <?php if (isset($_SESSION['message'])): ?>
                <div class="message <?php echo $_SESSION['message_type']; ?>">
                    <i class="fas <?php echo $_SESSION['message_type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
                    <?php echo htmlspecialchars($_SESSION['message']); ?>
                    <button class="close-message" onclick="this.parentElement.style.display='none'">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <?php 
                unset($_SESSION['message']); 
                unset($_SESSION['message_type']); 
                ?>
            <?php endif; ?>

            <!-- Add New Task Section -->
            <section class="add-task-section">
                <h2>Add New Task</h2>
                <form id="addTaskForm" method="POST" class="task-form">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group">
                        <label for="task_title">Task Title *</label>
                        <input type="text" id="task_title" name="task_title" required 
                               placeholder="Enter task title..." maxlength="100">
                    </div>
                    
                    <div class="form-group">
                        <label for="task_description">Description</label>
                        <textarea id="task_description" name="task_description" 
                                  placeholder="Enter task description..." maxlength="500"></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Task
                    </button>
                </form>
            </section>

            <!-- Tasks Display Section -->
            <section class="tasks-section">
                <!-- Pending Tasks -->
                <article class="task-category">
                    <h3><i class="fas fa-clock"></i> Pending Tasks (<?php echo count($pendingTasks); ?>)</h3>
                    
                    <?php if (empty($pendingTasks)): ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <p>No pending tasks! Add a new task to get started.</p>
                        </div>
                    <?php else: ?>
                        <div class="tasks-grid">
                            <?php foreach ($pendingTasks as $task): ?>
                                <div class="task-card pending" data-task-id="<?php echo $task['id']; ?>">
                                    <div class="task-header">
                                        <h4><?php echo htmlspecialchars($task['title']); ?></h4>
                                        <div class="task-actions">
                                            <button class="btn-icon edit-btn" onclick="editTask(<?php echo $task['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                                <button type="submit" class="btn-icon complete-btn" title="Mark as complete">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Are you sure you want to delete this task?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                                <button type="submit" class="btn-icon delete-btn" title="Delete task">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($task['description'])): ?>
                                        <p class="task-description"><?php echo htmlspecialchars($task['description']); ?></p>
                                    <?php endif; ?>
                                    
                                    <div class="task-meta">
                                        <small>Created: <?php echo date('M j, Y g:i A', strtotime($task['created_at'])); ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </article>

                <!-- Completed Tasks -->
                <article class="task-category">
                    <h3><i class="fas fa-check-circle"></i> Completed Tasks (<?php echo count($completedTasks); ?>)</h3>
                    
                    <?php if (empty($completedTasks)): ?>
                        <div class="empty-state">
                            <i class="fas fa-list"></i>
                            <p>No completed tasks yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="tasks-grid">
                            <?php foreach ($completedTasks as $task): ?>
                                <div class="task-card completed" data-task-id="<?php echo $task['id']; ?>">
                                    <div class="task-header">
                                        <h4><?php echo htmlspecialchars($task['title']); ?></h4>
                                        <div class="task-actions">
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                                <button type="submit" class="btn-icon undo-btn" title="Mark as pending">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            </form>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Are you sure you want to delete this task?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                                <button type="submit" class="btn-icon delete-btn" title="Delete task">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($task['description'])): ?>
                                        <p class="task-description"><?php echo htmlspecialchars($task['description']); ?></p>
                                    <?php endif; ?>
                                    
                                    <div class="task-meta">
                                        <small>Completed: <?php echo date('M j, Y g:i A', strtotime($task['completed_at'])); ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </article>
            </section>
        </main>

        <!-- Edit Task Modal -->
        <div id="editModal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="closeEditModal()">&times;</span>
                <h3>Edit Task</h3>
                <form id="editTaskForm" method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="task_id" id="edit_task_id">
                    
                    <div class="form-group">
                        <label for="edit_task_title">Task Title *</label>
                        <input type="text" id="edit_task_title" name="task_title" required maxlength="100">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_task_description">Description</label>
                        <textarea id="edit_task_description" name="task_description" maxlength="500"></textarea>
                    </div>
                    
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Task</button>
                    </div>
                </form>
            </div>
        </div>

        <footer class="app-footer">
            <p>&copy; 2024 PHP To-Do List Application. Built for 1Stop Internship Submission.</p>
        </footer>
    </div>

    <script src="assets/script.js"></script>
</body>
</html>
