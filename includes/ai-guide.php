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

.ai-message-content {
    color: var(--text-primary);
    line-height: 1.6;
}

.ai-message-content strong {
    color: var(--primary-color);
    font-weight: 600;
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

function getAIResponse(message) {
    const lowerMessage = message.toLowerCase();
    const basePath = '<?php echo getBasePath(); ?>';
    
    // Create quotation / Add quotation / How to create quotation
    if (lowerMessage.match(/(create|add|make|new|generate).*quotation|how.*quotation|quotation.*create/)) {
        return `To create a quotation:<br><br>
1. Go to the <strong>Dashboard</strong><br>
2. Click on <strong>"Create Quotation"</strong> action card<br>
3. <strong>Search and select items</strong> from the Item Master:<br>
   • Use the search box to find items by code or name<br>
   • Click on items from search results to add them<br>
4. <strong>Enter quantities</strong> for each item<br>
5. <strong>Review the auto-calculated totals</strong> - all calculations happen automatically!<br>
6. Click <strong>"Generate Quotation"</strong> to save or download<br><br>
💡 <strong>Tip:</strong> Make sure you have items in your Item Master first. If you need help adding items or editing a quotation, just ask me!`;
    }
    
    // Add item / Create item / How to add item
    if (lowerMessage.match(/(add|create|new|insert).*item|how.*add.*item|item.*add|item.*master/)) {
        return `To add an item to your <strong>Item Master</strong> catalog:<br><br>
1. After logging in, click on <strong>"📦 Items"</strong> in the navigation menu (or use the <strong>"Item Master"</strong> action card on your dashboard)<br>
2. Click the <strong>"Add New Item"</strong> button at the top right<br>
3. Fill in the form:<br>
   • <strong>Item Code</strong>: Unique code for this item (required)<br>
   • <strong>Item Name</strong>: Name of the item (required)<br>
   • <strong>Purchase Price</strong>: What you paid for it (required)<br>
   • <strong>Profit Percentage</strong>: Choose 5%, 10%, or 15% (required)<br>
   • <strong>Category</strong>: Optional category for organization<br>
4. Click <strong>"Save Item"</strong><br><br>
💡 <strong>Important:</strong> All items you add here go into your Item Master. When creating quotations, you'll search and select from this Item Master catalog. The selling price is calculated automatically based on your purchase price and profit percentage!`;
    }
    
    // Bulk upload / CSV upload
    if (lowerMessage.match(/(bulk|upload|csv|import|multiple).*item|item.*upload/)) {
        return `To upload multiple items via CSV:<br><br>
1. Go to <strong>"📦 Items"</strong> in the navigation menu<br>
2. Click <strong>"📤 Bulk Upload"</strong> from the dashboard, or go to Items page and click <strong>"Upload CSV"</strong><br>
3. Download the sample CSV format if needed<br>
4. Prepare your CSV with these columns: <strong>item_code, item_name, purchase_price, profit_percentage, category</strong><br>
5. Profit percentage must be 5, 10, or 15<br>
6. Click <strong>"Choose File"</strong> and select your CSV<br>
7. Click <strong>"Upload"</strong><br><br>
The system will show you a preview before importing. Duplicate item codes will be skipped.`;
    }
    
    // View quotations / List quotations
    if (lowerMessage.match(/(view|see|list|show|find).*quotation|quotation.*list|all.*quotation/)) {
        return `To view all your quotations:<br><br>
1. Click <strong>"📊 Quotations"</strong> in the navigation menu<br>
2. You'll see a table with all quotations showing:<br>
   • Quotation Number<br>
   • Customer Name<br>
   • Total Amount<br>
   • Created By<br>
   • Date<br>
3. Use the <strong>"View"</strong> button to see full details of any quotation<br>
4. Click <strong>"Print"</strong> on the view page to print a quotation<br><br>
You can also see your recent quotations on the dashboard!`;
    }
    
    // Edit quotation / Update quotation
    if (lowerMessage.match(/(edit|update|modify|change).*quotation|quotation.*edit/)) {
        return `To edit a quotation:<br><br>
1. Go to <strong>"📊 Quotations"</strong> in the navigation menu to view all quotations<br>
2. Find the quotation you want to edit in the list<br>
3. Click the <strong>"View"</strong> button to open the quotation details<br>
4. On the quotation view page, you can:<br>
   • Review all items and quantities<br>
   • See the auto-calculated totals<br>
   • Print or download the quotation<br><br>
💡 <strong>Note:</strong> If you need to make changes to a saved quotation, you may need to create a new quotation or contact your administrator for editing capabilities.`;
    }
    
    // Edit item / Update item
    if (lowerMessage.match(/(edit|update|modify|change).*item|item.*edit/)) {
        return `To edit an item:<br><br>
1. Go to <strong>"📦 Items"</strong> in the navigation menu<br>
2. Find the item you want to edit in the table<br>
3. Click the <strong>"Edit"</strong> button (pencil icon) in the Actions column<br>
4. Update any fields you need to change<br>
5. Click <strong>"Update Item"</strong> to save changes<br><br>
Note: Changing purchase price or profit percentage will automatically recalculate the selling price.`;
    }
    
    // Delete item / Remove item
    if (lowerMessage.match(/(delete|remove|erase).*item|item.*delete/)) {
        return `To delete an item:<br><br>
1. Go to <strong>"📦 Items"</strong> in the navigation menu<br>
2. Find the item in the table<br>
3. Click the <strong>"Delete"</strong> button (trash icon) in the Actions column<br>
4. Confirm the deletion in the popup dialog<br><br>
⚠️ Note: Be careful - this action cannot be undone. Items that are part of quotations cannot be deleted.`;
    }
    
    // Kits / Create kit
    if (lowerMessage.match(/(kit|package|bundle).*create|create.*kit|add.*kit/)) {
        return `To create a kit (package of multiple items):<br><br>
1. Click <strong>"🧰 Kits"</strong> in the navigation menu<br>
2. Click the <strong>"Add New Kit"</strong> button<br>
3. Enter:<br>
   • <strong>Kit Code</strong>: Unique identifier<br>
   • <strong>Kit Name</strong>: Name for this kit<br>
   • <strong>Description</strong>: Optional description<br>
   • <strong>Category</strong>: Optional category<br>
4. Click <strong>"Add Items to Kit"</strong> and search for items to include<br>
5. Set quantities for each item<br>
6. Click <strong>"Save Kit"</strong><br><br>
Kits let you quickly add multiple items to a quotation at once!`;
    }
    
    // Search item
    if (lowerMessage.match(/(search|find|look).*item|item.*search/)) {
        return `To search for items:<br><br>
<strong>In the Quotation Builder:</strong><br>
• When creating a quotation, use the <strong>search box</strong> in the quotation builder<br>
• Type the item code or item name to search your <strong>Item Master</strong><br>
• Results appear as you type - all items come from your Item Master catalog<br>
• Click on an item from the results to add it to your quotation<br>
• Quantities automatically calculate totals - no manual math needed!<br><br>
<strong>In the Item Master page:</strong><br>
• Use the <strong>search box</strong> at the top to filter items in your catalog<br>
• You can also filter by category using the dropdown<br><br>
💡 <strong>Note:</strong> Items must be added to Item Master first before they appear in quotation search results!`;
    }
    
    // Dashboard / Home
    if (lowerMessage.match(/(dashboard|home|main|overview|login)/)) {
        if (lowerMessage.match(/login/)) {
            return `To access the system:<br><br>
1. <strong>Log in first</strong> using your username and password<br>
2. After logging in, you'll see your <strong>dashboard</strong> with:<br>
   • Statistics cards showing totals and counts<br>
   • <strong>Action cards</strong> for quick access to main features<br>
   • Recent quotations list<br><br>
💡 <strong>Remember:</strong> You must be logged in to use any features of the system. Your session stays active for 30 minutes.`;
        }
        return `After logging in, your <strong>dashboard</strong> shows:<br><br>
📊 <strong>Statistics Cards:</strong><br>
• Total Items in your Item Master catalog<br>
• Total Quotations created<br>
• Total Kits available<br>
• Today's Quotations count<br><br>
📋 <strong>Action Cards (Quick Actions):</strong><br>
• <strong>"Item Master"</strong> card: Manage your item catalog<br>
• <strong>"Create Quotation"</strong> card: Opens the quotation builder<br>
• <strong>"View Quotations"</strong> card: Browse all quotations<br>
• <strong>"Bulk Upload"</strong> card: Import items via CSV<br><br>
📄 <strong>Recent Quotations:</strong><br>
The bottom section shows your 5 most recent quotations with quick access to view them.<br><br>
💡 <strong>Tip:</strong> Click any action card to quickly access that feature!`;
    }
    
    // Price / Selling price / Calculate price
    if (lowerMessage.match(/(price|selling|calculate|profit|total|quantity)/)) {
        return `How pricing and totals work in the system:<br><br>
<strong>Item Pricing (in Item Master):</strong><br>
1. Enter the <strong>Purchase Price</strong> (what you paid)<br>
2. Choose a <strong>Profit Percentage</strong> (5%, 10%, or 15%)<br>
3. The system automatically calculates the <strong>Selling Price</strong>:<br>
   <strong>Selling Price = Purchase Price + (Purchase Price × Profit % ÷ 100)</strong><br><br>
<strong>Quotation Totals:</strong><br>
• When you add items from Item Master to a quotation, the system uses the selling price<br>
• When you change the <strong>Quantity</strong> of an item, <strong>totals calculate automatically</strong><br>
• No manual calculation needed - everything updates instantly!<br><br>
Example:<br>
• Item selling price: ₹110<br>
• Quantity: 3<br>
• Total: ₹330 (calculated automatically)<br><br>
💡 <strong>Tip:</strong> Just focus on adding items and setting quantities - the system handles all the math!`;
    }
    
    // General help / How to use / What can I do
    if (lowerMessage.match(/(help|how|what|guide|tutorial|assist|start|begin)/)) {
        return `Welcome! I'm here to guide you step-by-step. Here's how the system works:<br><br>
🔐 <strong>First Steps:</strong><br>
• <strong>Log in first</strong> to access the system<br>
• After login, you'll see your dashboard with action cards<br><br>
📋 <strong>Main Features:</strong><br>
✅ <strong>Item Master</strong> - Manage your product catalog (items come from here)<br>
✅ <strong>Create Quotation</strong> - Opens quotation builder to create new quotations<br>
✅ <strong>View Quotations</strong> - Browse all your saved quotations<br>
✅ <strong>Bulk Upload</strong> - Import multiple items via CSV<br>
✅ <strong>Kits</strong> - Create packages of multiple items<br><br>
💡 <strong>Quick Tips:</strong><br>
• Use action cards on the dashboard for quick access<br>
• Items in quotations come from your Item Master<br>
• Quantities auto-calculate totals - no manual math needed!<br><br>
Ask me: "How do I create a quotation?" or "How to add an item?" and I'll guide you step-by-step!`;
    }
    
    // Default response
    return `I'm here to help! I can assist you with:<br><br>
• Creating quotations<br>
• Adding and managing items<br>
• Bulk uploading items via CSV<br>
• Viewing quotations<br>
• Creating kits<br>
• Understanding pricing<br><br>
Try asking: "How do I create a quotation?" or "How to add an item?" and I'll guide you step by step!`;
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
                <p style="margin: 0;">${message}</p>
            </div>
        </div>
    `;
    messagesDiv.insertAdjacentHTML('beforeend', userMessage);
    
    // Clear input
    input.value = '';
    messagesDiv.scrollTop = messagesDiv.scrollHeight;
    
    // Get intelligent response
    setTimeout(() => {
        const response = getAIResponse(message);
        const responseMessage = `
            <div class="ai-message">
                <div class="ai-message-content">
                    ${response}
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

