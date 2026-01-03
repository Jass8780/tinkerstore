<?php
/**
 * AI Guide Component
 * Floating chat assistant for user guidance
 */

if (!function_exists('getAIGuideSuggestions')) {
    return; // Config not loaded
}

$suggestions = getAIGuideSuggestions();
$currentSuggestion = !empty($suggestions) ? $suggestions[0] : null;
?>
<div id="ai-guide-container" class="ai-guide-container">
    <div id="ai-guide-button" class="ai-guide-button" onclick="toggleAIGuide()">
        <span class="ai-icon">💡</span>
        <span class="ai-pulse"></span>
    </div>
    
    <div id="ai-guide-panel" class="ai-guide-panel">
        <div class="ai-guide-header">
            <h3>Assistant</h3>
            <button class="ai-close-btn" onclick="toggleAIGuide()">×</button>
        </div>
        
        <div id="ai-guide-messages" class="ai-guide-messages">
            <?php if ($currentSuggestion): ?>
                <div class="ai-message ai-suggestion" data-rule-id="<?php echo $currentSuggestion['id']; ?>">
                    <div class="ai-message-content">
                        <p><?php echo htmlspecialchars($currentSuggestion['message']); ?></p>
                        <?php if ($currentSuggestion['action']): ?>
                            <a href="<?php echo getBasePath() . $currentSuggestion['action']; ?>" class="ai-action-link">
                                Let's do it →
                            </a>
                        <?php endif; ?>
                    </div>
                    <button class="ai-dismiss-btn" onclick="dismissAITip(<?php echo $currentSuggestion['id']; ?>, this)">
                        Dismiss
                    </button>
                </div>
            <?php else: ?>
                <div class="ai-message">
                    <div class="ai-message-content">
                        <p>Hi! I'm here to help. Ask me anything about using the system!</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="ai-guide-input">
            <input type="text" id="ai-guide-input-field" placeholder="Ask a question..." 
                   onkeypress="handleAIInput(event)">
            <button onclick="sendAIMessage()">Send</button>
        </div>
    </div>
</div>

<style>
.ai-guide-container {
    position: fixed;
    bottom: 24px;
    right: 24px;
    z-index: 999;
}

.ai-guide-button {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.4);
    transition: transform 0.3s, box-shadow 0.3s;
    position: relative;
}

.ai-guide-button:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 16px rgba(37, 99, 235, 0.5);
}

.ai-icon {
    font-size: 28px;
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
}

.ai-pulse {
    position: absolute;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: var(--primary-color);
    opacity: 0.6;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        transform: scale(1);
        opacity: 0.6;
    }
    50% {
        transform: scale(1.2);
        opacity: 0;
    }
    100% {
        transform: scale(1);
        opacity: 0;
    }
}

.ai-guide-panel {
    position: absolute;
    bottom: 80px;
    right: 0;
    width: 350px;
    max-width: calc(100vw - 40px);
    background: white;
    border-radius: var(--radius-lg);
    box-shadow: 0 10px 40px rgba(0,0,0,0.2);
    display: none;
    flex-direction: column;
    max-height: 500px;
}

.ai-guide-panel.active {
    display: flex;
}

.ai-guide-header {
    padding: 1rem;
    border-bottom: 1px solid var(--border-color);
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: var(--primary-color);
    color: white;
    border-radius: var(--radius-lg) var(--radius-lg) 0 0;
}

.ai-guide-header h3 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 600;
}

.ai-close-btn {
    background: none;
    border: none;
    color: white;
    font-size: 24px;
    cursor: pointer;
    padding: 0;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: background 0.2s;
}

.ai-close-btn:hover {
    background: rgba(255,255,255,0.2);
}

.ai-guide-messages {
    padding: 1rem;
    overflow-y: auto;
    flex: 1;
    max-height: 350px;
}

.ai-message {
    margin-bottom: 1rem;
    padding: 0.75rem;
    background: var(--bg-color);
    border-radius: var(--radius);
    border-left: 3px solid var(--primary-color);
}

.ai-message-content p {
    margin: 0 0 0.5rem 0;
    color: var(--text-primary);
    line-height: 1.5;
}

.ai-action-link {
    display: inline-block;
    color: var(--primary-color);
    text-decoration: none;
    font-weight: 600;
    margin-top: 0.5rem;
}

.ai-action-link:hover {
    text-decoration: underline;
}

.ai-dismiss-btn {
    background: none;
    border: none;
    color: var(--text-secondary);
    font-size: 0.75rem;
    cursor: pointer;
    padding: 0.25rem 0.5rem;
    margin-top: 0.5rem;
}

.ai-dismiss-btn:hover {
    color: var(--error-color);
}

.ai-guide-input {
    padding: 1rem;
    border-top: 1px solid var(--border-color);
    display: flex;
    gap: 0.5rem;
}

.ai-guide-input input {
    flex: 1;
    padding: 0.5rem;
    border: 1px solid var(--border-color);
    border-radius: var(--radius);
    font-size: 0.875rem;
}

.ai-guide-input button {
    padding: 0.5rem 1rem;
    background: var(--primary-color);
    color: white;
    border: none;
    border-radius: var(--radius);
    cursor: pointer;
    font-weight: 500;
}

.ai-guide-input button:hover {
    background: var(--primary-dark);
}

@media (max-width: 768px) {
    .ai-guide-panel {
        width: calc(100vw - 40px);
        right: -10px;
    }
}
</style>

<script>
let aiGuideOpen = false;

function toggleAIGuide() {
    const panel = document.getElementById('ai-guide-panel');
    aiGuideOpen = !aiGuideOpen;
    
    if (aiGuideOpen) {
        panel.classList.add('active');
        loadAISuggestions();
    } else {
        panel.classList.remove('active');
    }
}

function dismissAITip(ruleId, button) {
    const messageDiv = button.closest('.ai-message');
    
    fetch('<?php echo getBasePath(); ?>api/ai-guide.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=dismiss&rule_id=' + ruleId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            messageDiv.style.opacity = '0';
            setTimeout(() => {
                messageDiv.remove();
            }, 300);
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

function loadAISuggestions() {
    fetch('<?php echo getBasePath(); ?>api/ai-guide.php?action=get_suggestions')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.suggestions.length > 0) {
                const messagesDiv = document.getElementById('ai-guide-messages');
                const suggestion = data.suggestions[0];
                
                // Check if suggestion already exists
                if (!messagesDiv.querySelector(`[data-rule-id="${suggestion.id}"]`)) {
                    const messageHtml = `
                        <div class="ai-message ai-suggestion" data-rule-id="${suggestion.id}">
                            <div class="ai-message-content">
                                <p>${suggestion.message}</p>
                                ${suggestion.action ? `<a href="<?php echo getBasePath(); ?>${suggestion.action}" class="ai-action-link">Let's do it →</a>` : ''}
                            </div>
                            <button class="ai-dismiss-btn" onclick="dismissAITip(${suggestion.id}, this)">Dismiss</button>
                        </div>
                    `;
                    messagesDiv.insertAdjacentHTML('afterbegin', messageHtml);
                }
            }
        })
        .catch(error => {
            console.error('Error loading suggestions:', error);
        });
}

function handleAIInput(event) {
    if (event.key === 'Enter') {
        sendAIMessage();
    }
}

function sendAIMessage() {
    const input = document.getElementById('ai-guide-input-field');
    const message = input.value.trim();
    
    if (!message) return;
    
    // Add user message to chat
    const messagesDiv = document.getElementById('ai-guide-messages');
    const userMessage = `
        <div class="ai-message" style="background: var(--primary-color); color: white; margin-left: 20%;">
            <div class="ai-message-content">
                <p>${message}</p>
            </div>
        </div>
    `;
    messagesDiv.insertAdjacentHTML('beforeend', userMessage);
    
    // Clear input
    input.value = '';
    
    // Simple response (can be enhanced with AI API)
    setTimeout(() => {
        const responseMessage = `
            <div class="ai-message">
                <div class="ai-message-content">
                    <p>I understand you're asking about "${message}". For detailed help, please refer to the user guide or contact support. Is there a specific feature you'd like help with?</p>
                </div>
            </div>
        `;
        messagesDiv.insertAdjacentHTML('beforeend', responseMessage);
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }, 500);
}

// Auto-load suggestions on page load
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(loadAISuggestions, 1000);
});
</script>

