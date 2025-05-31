<?php
/**
 * Configuration File for PHP To-Do List Application
 * 
 * This file contains all the configuration constants and settings
 * used throughout the application.
 * 
 * @author Internship Submission
 * @version 1.0
 */

// Application Configuration
define('APP_NAME', 'PHP Simple To-Do List');
define('APP_VERSION', '1.0');

// Data Storage Configuration
define('DATA_DIR', __DIR__ . '/../data/');
define('TASKS_FILE', DATA_DIR . 'tasks.json');

// Application Settings
define('MAX_TASK_TITLE_LENGTH', 100);
define('MAX_TASK_DESCRIPTION_LENGTH', 500);
define('TIMEZONE', 'UTC');

// Set default timezone
date_default_timezone_set(TIMEZONE);

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

/**
 * Application Constants
 */
class AppConstants {
    const STATUS_SUCCESS = 'success';
    const STATUS_ERROR = 'error';
    const STATUS_WARNING = 'warning';
    const STATUS_INFO = 'info';
    
    const ACTION_ADD = 'add';
    const ACTION_EDIT = 'edit';
    const ACTION_DELETE = 'delete';
    const ACTION_TOGGLE = 'toggle';
}

/**
 * Validation Rules
 */
class ValidationRules {
    const TASK_TITLE_MIN_LENGTH = 1;
    const TASK_TITLE_MAX_LENGTH = MAX_TASK_TITLE_LENGTH;
    const TASK_DESCRIPTION_MAX_LENGTH = MAX_TASK_DESCRIPTION_LENGTH;
}
?>
