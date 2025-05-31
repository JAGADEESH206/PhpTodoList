/**
 * JavaScript functionality for PHP Simple To-Do List Application
 * Handles client-side interactions, form validation, and modal management
 * 
 * @author Internship Submission
 * @version 1.0
 */

// Application constants
const APP = {
    MODAL_EDIT_ID: 'editModal',
    FORM_ADD_ID: 'addTaskForm',
    FORM_EDIT_ID: 'editTaskForm',
    MAX_TITLE_LENGTH: 100,
    MAX_DESCRIPTION_LENGTH: 500
};

/**
 * Initialize application when DOM is loaded
 */
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

/**
 * Initialize all application functionality
 */
function initializeApp() {
    setupFormValidation();
    setupModalHandlers();
    setupKeyboardShortcuts();
    setupAutoHideMessages();
    
    console.log('PHP To-Do List Application initialized successfully');
}

/**
 * Setup form validation for add task form
 */
function setupFormValidation() {
    const addForm = document.getElementById(APP.FORM_ADD_ID);
    const editForm = document.getElementById(APP.FORM_EDIT_ID);
    
    if (addForm) {
        addForm.addEventListener('submit', function(e) {
            if (!validateTaskForm(this)) {
                e.preventDefault();
                return false;
            }
        });
        
        // Real-time validation
        const titleInput = addForm.querySelector('[name="task_title"]');
        const descriptionInput = addForm.querySelector('[name="task_description"]');
        
        if (titleInput) {
            titleInput.addEventListener('input', function() {
                validateTitleInput(this);
            });
        }
        
        if (descriptionInput) {
            descriptionInput.addEventListener('input', function() {
                validateDescriptionInput(this);
            });
        }
    }
    
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            if (!validateTaskForm(this)) {
                e.preventDefault();
                return false;
            }
        });
    }
}

/**
 * Validate task form before submission
 * @param {HTMLFormElement} form - The form to validate
 * @returns {boolean} True if form is valid, false otherwise
 */
function validateTaskForm(form) {
    const titleInput = form.querySelector('[name="task_title"]');
    const descriptionInput = form.querySelector('[name="task_description"]');
    
    let isValid = true;
    
    // Clear previous error states
    clearFieldErrors(form);
    
    // Validate title
    if (!validateTitleInput(titleInput)) {
        isValid = false;
    }
    
    // Validate description
    if (!validateDescriptionInput(descriptionInput)) {
        isValid = false;
    }
    
    return isValid;
}

/**
 * Validate title input field
 * @param {HTMLInputElement} input - Title input element
 * @returns {boolean} True if valid, false otherwise
 */
function validateTitleInput(input) {
    if (!input) return true;
    
    const value = input.value.trim();
    const errorMessages = [];
    
    // Check if title is empty
    if (value.length === 0) {
        errorMessages.push('Task title is required');
    }
    
    // Check minimum length
    if (value.length > 0 && value.length < 1) {
        errorMessages.push('Task title must be at least 1 character long');
    }
    
    // Check maximum length
    if (value.length > APP.MAX_TITLE_LENGTH) {
        errorMessages.push(`Task title cannot exceed ${APP.MAX_TITLE_LENGTH} characters`);
    }
    
    // Display validation results
    if (errorMessages.length > 0) {
        showFieldError(input, errorMessages[0]);
        return false;
    } else {
        clearFieldError(input);
        return true;
    }
}

/**
 * Validate description input field
 * @param {HTMLTextAreaElement} input - Description input element
 * @returns {boolean} True if valid, false otherwise
 */
function validateDescriptionInput(input) {
    if (!input) return true;
    
    const value = input.value.trim();
    
    // Check maximum length
    if (value.length > APP.MAX_DESCRIPTION_LENGTH) {
        showFieldError(input, `Description cannot exceed ${APP.MAX_DESCRIPTION_LENGTH} characters`);
        return false;
    } else {
        clearFieldError(input);
        return true;
    }
}

/**
 * Show error message for a form field
 * @param {HTMLElement} input - Input element
 * @param {string} message - Error message
 */
function showFieldError(input, message) {
    clearFieldError(input);
    
    input.classList.add('error');
    input.style.borderColor = 'hsl(0 84% 60%)';
    
    const errorElement = document.createElement('div');
    errorElement.className = 'field-error';
    errorElement.style.cssText = `
        color: hsl(0 84% 60%);
        font-size: 0.875rem;
        margin-top: 0.25rem;
        display: flex;
        align-items: center;
        gap: 0.25rem;
    `;
    errorElement.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${message}`;
    
    input.parentNode.appendChild(errorElement);
}

/**
 * Clear error message for a form field
 * @param {HTMLElement} input - Input element
 */
function clearFieldError(input) {
    input.classList.remove('error');
    input.style.borderColor = '';
    
    const errorElement = input.parentNode.querySelector('.field-error');
    if (errorElement) {
        errorElement.remove();
    }
}

/**
 * Clear all field errors in a form
 * @param {HTMLFormElement} form - Form element
 */
function clearFieldErrors(form) {
    const errorElements = form.querySelectorAll('.field-error');
    errorElements.forEach(element => element.remove());
    
    const inputElements = form.querySelectorAll('input, textarea');
    inputElements.forEach(input => {
        input.classList.remove('error');
        input.style.borderColor = '';
    });
}

/**
 * Setup modal event handlers
 */
function setupModalHandlers() {
    const modal = document.getElementById(APP.MODAL_EDIT_ID);
    
    if (modal) {
        // Close modal when clicking outside
        window.addEventListener('click', function(event) {
            if (event.target === modal) {
                closeEditModal();
            }
        });
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && modal.style.display === 'block') {
                closeEditModal();
            }
        });
    }
}

/**
 * Open edit modal for a specific task
 * @param {number} taskId - ID of the task to edit
 */
function editTask(taskId) {
    // Find the task card
    const taskCard = document.querySelector(`[data-task-id="${taskId}"]`);
    if (!taskCard) {
        console.error('Task card not found for ID:', taskId);
        return;
    }
    
    // Extract current task data
    const title = taskCard.querySelector('h4').textContent.trim();
    const descriptionElement = taskCard.querySelector('.task-description');
    const description = descriptionElement ? descriptionElement.textContent.trim() : '';
    
    // Populate edit form
    document.getElementById('edit_task_id').value = taskId;
    document.getElementById('edit_task_title').value = title;
    document.getElementById('edit_task_description').value = description;
    
    // Show modal
    const modal = document.getElementById(APP.MODAL_EDIT_ID);
    modal.style.display = 'block';
    
    // Focus on title input
    setTimeout(() => {
        document.getElementById('edit_task_title').focus();
    }, 100);
}

/**
 * Close edit modal
 */
function closeEditModal() {
    const modal = document.getElementById(APP.MODAL_EDIT_ID);
    const form = document.getElementById(APP.FORM_EDIT_ID);
    
    modal.style.display = 'none';
    
    // Clear form and errors
    if (form) {
        form.reset();
        clearFieldErrors(form);
    }
}

/**
 * Setup keyboard shortcuts
 */
function setupKeyboardShortcuts() {
    document.addEventListener('keydown', function(event) {
        // Ctrl/Cmd + N: Focus on new task input
        if ((event.ctrlKey || event.metaKey) && event.key === 'n') {
            event.preventDefault();
            const titleInput = document.getElementById('task_title');
            if (titleInput) {
                titleInput.focus();
                titleInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
        
        // Ctrl/Cmd + Enter: Submit focused form
        if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
            const activeElement = document.activeElement;
            const form = activeElement.closest('form');
            if (form && (form.id === APP.FORM_ADD_ID || form.id === APP.FORM_EDIT_ID)) {
                event.preventDefault();
                if (validateTaskForm(form)) {
                    form.submit();
                }
            }
        }
    });
}

/**
 * Setup auto-hide for success messages
 */
function setupAutoHideMessages() {
    const messages = document.querySelectorAll('.message.success');
    messages.forEach(message => {
        setTimeout(() => {
            if (message.parentNode) {
                message.style.opacity = '0';
                setTimeout(() => {
                    if (message.parentNode) {
                        message.style.display = 'none';
                    }
                }, 300);
            }
        }, 5000); // Hide after 5 seconds
    });
}

/**
 * Utility function to show confirmation dialog
 * @param {string} message - Confirmation message
 * @returns {boolean} User's choice
 */
function confirmAction(message) {
    return confirm(message);
}

/**
 * Utility function to format date/time
 * @param {string} dateString - Date string to format
 * @returns {string} Formatted date string
 */
function formatDateTime(dateString) {
    try {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    } catch (error) {
        return dateString;
    }
}

/**
 * Add smooth scrolling to task after adding
 */
function scrollToLatestTask() {
    const taskCards = document.querySelectorAll('.task-card.pending');
    if (taskCards.length > 0) {
        const latestTask = taskCards[taskCards.length - 1];
        latestTask.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        // Add highlight animation
        latestTask.style.animation = 'highlightTask 2s ease-out';
    }
}

/**
 * Character counter for textarea fields
 * @param {HTMLTextAreaElement} textarea - Textarea element
 * @param {number} maxLength - Maximum allowed length
 */
function updateCharacterCount(textarea, maxLength) {
    const currentLength = textarea.value.length;
    const remaining = maxLength - currentLength;
    
    let counter = textarea.parentNode.querySelector('.char-counter');
    if (!counter) {
        counter = document.createElement('div');
        counter.className = 'char-counter';
        counter.style.cssText = `
            font-size: 0.75rem;
            color: hsl(210 8% 52%);
            text-align: right;
            margin-top: 0.25rem;
        `;
        textarea.parentNode.appendChild(counter);
    }
    
    counter.textContent = `${remaining} characters remaining`;
    
    if (remaining < 0) {
        counter.style.color = 'hsl(0 84% 60%)';
        textarea.style.borderColor = 'hsl(0 84% 60%)';
    } else if (remaining < 50) {
        counter.style.color = 'hsl(45 100% 60%)';
        textarea.style.borderColor = '';
    } else {
        counter.style.color = 'hsl(210 8% 52%)';
        textarea.style.borderColor = '';
    }
}

/**
 * Initialize character counters for all textarea fields
 */
function initializeCharacterCounters() {
    const textareas = document.querySelectorAll('textarea[name="task_description"]');
    textareas.forEach(textarea => {
        textarea.addEventListener('input', function() {
            updateCharacterCount(this, APP.MAX_DESCRIPTION_LENGTH);
        });
        
        // Initialize counter on page load
        updateCharacterCount(textarea, APP.MAX_DESCRIPTION_LENGTH);
    });
}

// Call initialization functions
document.addEventListener('DOMContentLoaded', function() {
    initializeCharacterCounters();
});

/**
 * Task statistics update
 */
function updateTaskStatistics() {
    const pendingTasks = document.querySelectorAll('.task-card.pending').length;
    const completedTasks = document.querySelectorAll('.task-card.completed').length;
    const totalTasks = pendingTasks + completedTasks;
    
    // Update counters in headings
    const pendingHeading = document.querySelector('.task-category h3');
    if (pendingHeading && pendingHeading.textContent.includes('Pending')) {
        pendingHeading.innerHTML = `<i class="fas fa-clock"></i> Pending Tasks (${pendingTasks})`;
    }
    
    const completedHeading = document.querySelectorAll('.task-category h3')[1];
    if (completedHeading && completedHeading.textContent.includes('Completed')) {
        completedHeading.innerHTML = `<i class="fas fa-check-circle"></i> Completed Tasks (${completedTasks})`;
    }
}

// Global functions for inline event handlers
window.editTask = editTask;
window.closeEditModal = closeEditModal;
window.confirmAction = confirmAction;

// Additional CSS for animations
const additionalStyles = `
@keyframes highlightTask {
    0% { background-color: hsla(220, 100%, 60%, 0.1); }
    100% { background-color: transparent; }
}

.field-error {
    animation: fadeInError 0.3s ease-out;
}

@keyframes fadeInError {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}
`;

// Inject additional styles
const styleSheet = document.createElement('style');
styleSheet.textContent = additionalStyles;
document.head.appendChild(styleSheet);
