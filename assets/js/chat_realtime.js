// Real-time chat functionality
document.addEventListener('DOMContentLoaded', function() {
    // Check if we're on a chat page
    const chatForm = document.getElementById('chatForm');
    if (!chatForm) return;
    
    const messageInput = document.getElementById('messageInput');
    const recipientId = document.getElementById('recipientId');
    const chatMessages = document.getElementById('chatMessages');
    const submitButton = document.querySelector('#chatForm button[type="submit"]');
    const typingIndicator = document.getElementById('typingIndicator');
    const typingUser = document.getElementById('typingUser');
    const replyToId = document.getElementById('replyToId');
    const replyPreview = document.getElementById('replyPreview');
    const replyPreviewText = document.getElementById('replyPreviewText');
    const cancelReply = document.getElementById('cancelReply');
    
    // Check if we have all required elements
    if (!messageInput || !recipientId || !chatMessages) return;
    
    // Scroll to bottom of chat
    chatMessages.scrollTop = chatMessages.scrollHeight;
    
    // Variables for real-time updates
    let lastMessageId = 0;
    let typingTimeout;
    
    // Get recipient name from the header
    let recipientName = '';
    const chatHeader = document.querySelector('.chat-header h6');
    if (chatHeader) {
        recipientName = chatHeader.textContent.replace('Chat with ', '');
    }
    
    // Handle form submission
    chatForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const message = messageInput.value.trim();
        const recipient = recipientId.value;
        
        if (message && recipient) {
            // Disable submit button during sending
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            }
            
            // Send typing indicator stop
            sendTypingIndicator('stop');
            
            // Prepare form data
            const formData = new FormData();
            formData.append('recipient_id', recipient);
            formData.append('message', message);
            if (replyToId && replyToId.value) {
                formData.append('reply_to_id', replyToId.value);
            }
            
            // Send message via AJAX
            fetch('send_message.php', {
                method: 'POST',
                body: new URLSearchParams(formData)
            })
            .then(response => {
                if (!response.ok) {
                    return response.text().then(text => {
                        throw new Error(text || 'Network response was not ok');
                    });
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Clear input and reply context
                    messageInput.value = '';
                    if (replyToId) replyToId.value = '';
                    if (replyPreview) replyPreview.style.display = 'none';
                    if (replyPreviewText) replyPreviewText.textContent = '';
                    
                    // Add message to chat
                    addMessageToChat({
                        id: data.message_id,
                        sender_id: recipientId.value, // Current user is sender
                        message: message,
                        created_at: new Date().toISOString(),
                        first_name: 'You',
                        is_me: true
                    });
                    
                    // Update last message ID
                    if (data.message_id) {
                        lastMessageId = data.message_id;
                    }
                    
                    // Scroll to bottom
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                } else {
                    alert((data && data.error) ? ('Error: ' + data.error) : 'Failed to send message.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to send message. Please try again.');
            })
            .finally(() => {
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.innerHTML = '<i class="fas fa-paper-plane"></i> Send';
                }
            });
        }
    });
    
    // Send typing indicator when user types
    if (messageInput) {
        let typingTimer;
        messageInput.addEventListener('input', function() {
            if (messageInput.value.trim() !== '') {
                // Clear previous timer
                clearTimeout(typingTimer);
                
                // Send typing indicator
                sendTypingIndicator('start');
                
                // Set timer to stop typing indicator after 2 seconds of inactivity
                typingTimer = setTimeout(() => {
                    sendTypingIndicator('stop');
                }, 2000);
            } else {
                // Stop typing indicator if input is empty
                sendTypingIndicator('stop');
            }
        });
    }

    // Message actions: reply by clicking a message bubble
    if (chatMessages && replyToId && replyPreview && replyPreviewText) {
        chatMessages.addEventListener('click', function(e) {
            const bubble = e.target.closest('[data-message-id]');
            if (!bubble) return;
            const mid = bubble.getAttribute('data-message-id');
            const excerpt = bubble.innerText.trim().slice(0, 80) + (bubble.innerText.trim().length > 80 ? '…' : '');
            replyToId.value = mid;
            replyPreviewText.textContent = excerpt;
            replyPreview.style.display = 'block';
        });
    }

    // Cancel reply
    if (cancelReply && replyToId && replyPreview && replyPreviewText) {
        cancelReply.addEventListener('click', function(e){
            e.preventDefault();
            replyToId.value = '';
            replyPreview.style.display = 'none';
            replyPreviewText.textContent = '';
        });
    }
    
    // Hide contact functionality
    document.querySelectorAll('.hide-contact').forEach(btn => {
        btn.addEventListener('click', function(e){
            e.preventDefault();
            const id = this.getAttribute('data-user-id');
            if (!confirm('Hide this contact from your list?')) return;
            const params = new URLSearchParams();
            params.append('contact_id', id);
            params.append('action', 'hide');
            fetch('../chat_hide_contact.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: params.toString() })
                .then(r => r.json())
                .then(data => { if (data.success) { this.closest('a.list-group-item').remove(); } else { alert('Failed to hide contact'); } });
        });
    });
    
    // Function to send typing indicator
    function sendTypingIndicator(action) {
        const recipient = recipientId.value;
        if (recipient) {
            fetch(`../../api/typing_indicator.php?recipient_id=${encodeURIComponent(recipient)}&action=${action}`)
                .catch(error => console.error('Typing indicator error:', error));
        }
    }
    
    // Function to add a message to the chat display
    function addMessageToChat(message) {
        // Check if message already exists to avoid duplicates
        if (document.querySelector(`[data-message-id="${message.id}"]`)) {
            return;
        }
        
        const isMe = message.is_me || (parseInt(message.sender_id) === parseInt(recipientId.value));
        const messageDiv = document.createElement('div');
        messageDiv.className = 'mb-2 ' + (isMe ? 'text-end' : 'text-start');
        
        let messageContent = '';
        if (!isMe) {
            messageContent += `<small class='text-muted'>${message.first_name}:</small><br>`;
        }
        
        messageContent += `<div class='d-inline-block p-2 rounded ${isMe ? 'bg-primary text-white' : 'bg-light'}' data-message-id='${message.id}'>`;
        
        // Handle reply content if present
        if (message.reply_to_message_id) {
            // In a real implementation, you would fetch the replied message content
            messageContent += `<div class='mb-1 small text-muted border-start ps-2'>Replying to: ...</div>`;
        }
        
        messageContent += message.message.replace(/\n/g, '<br>');
        messageContent += `</div>`;
        
        // Format time
        const time = new Date(message.created_at);
        const timeString = time.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        messageContent += `<br><small class='text-muted'>${timeString}${(isMe ? " · Sent" : "")}</small>`;
        
        messageDiv.innerHTML = messageContent;
        chatMessages.appendChild(messageDiv);
        
        // Scroll to bottom only if we're near the bottom already
        if (chatMessages.scrollTop >= chatMessages.scrollHeight - chatMessages.clientHeight - 50) {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
    }
    
    // Function to fetch new messages
    function fetchNewMessages() {
        const recipient = recipientId.value;
        if (!recipient) return;
        
        let url = `../../api/fetch_messages.php?recipient_id=${encodeURIComponent(recipient)}`;
        if (lastMessageId > 0) {
            url += `&last_message_id=${lastMessageId}`;
        }
        
        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.messages && data.messages.length > 0) {
                    // Add new messages to chat
                    data.messages.forEach(message => {
                        addMessageToChat({
                            ...message,
                            is_me: false // These are received messages, so not from current user
                        });
                        
                        // Update last message ID
                        lastMessageId = Math.max(lastMessageId, parseInt(message.id));
                    });
                }
            })
            .catch(error => console.error('Error fetching messages:', error));
    }
    
    // Function to check if recipient is typing
    function checkTypingStatus() {
        const recipient = recipientId.value;
        if (!recipient || !typingIndicator || !typingUser) return;
        
        fetch(`../../api/check_typing.php?recipient_id=${encodeURIComponent(recipient)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (data.is_typing) {
                        typingUser.textContent = recipientName;
                        typingIndicator.style.display = 'block';
                    } else {
                        typingIndicator.style.display = 'none';
                    }
                }
            })
            .catch(error => console.error('Error checking typing status:', error));
    }
    
    // Start periodic checks if we're in a chat
    if (recipientId.value) {
        // Check for new messages every 2 seconds
        setInterval(fetchNewMessages, 2000);
        
        // Check typing status every 1 second
        setInterval(checkTypingStatus, 1000);
    }
});