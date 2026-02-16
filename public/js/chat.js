/**
 * Chat JS — Real-time-like polling for new messages.
 *
 * Looks for #chatMessages element with data attributes:
 *   data-partner-id, data-poll-url, data-current-user-id
 *
 * Also handles:
 *   - Auto-scroll to bottom on load & new messages
 *   - Textarea auto-resize
 *   - Submit on Enter (Shift+Enter for newline)
 *   - AJAX form submission to avoid full page reload
 */
(function () {
    'use strict';

    const chatMessages = document.getElementById('chatMessages');
    if (!chatMessages) return; // not on chat page

    const pollUrl      = chatMessages.dataset.pollUrl;
    const currentUserId = parseInt(chatMessages.dataset.currentUserId, 10);
    const chatForm     = document.getElementById('chatForm');
    const chatInput    = document.getElementById('chatInput');

    const POLL_INTERVAL = 3000; // 3 seconds
    let lastTimestamp   = getLastTimestamp();
    let polling         = true;

    // ── Scroll to bottom on load ──
    scrollToBottom();

    // ── Textarea auto-resize ──
    if (chatInput) {
        chatInput.addEventListener('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });

        // Submit on Enter, newline on Shift+Enter
        chatInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                if (this.value.trim() !== '') {
                    chatForm.requestSubmit();
                }
            }
        });
    }

    // ── AJAX form submit (avoid full reload) ──
    if (chatForm) {
        chatForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const content = chatInput.value.trim();
            if (content === '') return;

            const formData = new FormData(chatForm);

            // Optimistic: show bubble immediately
            appendBubble({
                content: escapeHtml(content),
                time: formatTime(new Date()),
                isMine: true,
                senderInitials: getMyInitials(),
                createdAt: new Date().toISOString().slice(0, 19).replace('T', ' '),
            });
            chatInput.value = '';
            chatInput.style.height = 'auto';
            scrollToBottom();

            fetch(chatForm.action, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            })
            .then(function (response) {
                if (!response.ok) {
                    console.error('Send failed:', response.status);
                }
                // After sending, poll immediately for server timestamp
                pollForMessages();
            })
            .catch(function (err) {
                console.error('Send error:', err);
            });
        });
    }

    // ── Polling loop ──
    function startPolling() {
        setInterval(function () {
            if (polling && document.visibilityState !== 'hidden') {
                pollForMessages();
            }
        }, POLL_INTERVAL);
    }

    function pollForMessages() {
        if (!pollUrl || !lastTimestamp) return;

        const url = pollUrl + '?after=' + encodeURIComponent(lastTimestamp);

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data.messages && data.messages.length > 0) {
                data.messages.forEach(function (msg) {
                    // Only append if we don't already have this message
                    if (!document.querySelector('[data-message-id="' + msg.id + '"]')) {
                        appendBubble(msg);
                    }
                    // Update lastTimestamp
                    if (msg.createdAt > lastTimestamp) {
                        lastTimestamp = msg.createdAt;
                    }
                });
                scrollToBottom();
            }
        })
        .catch(function (err) {
            console.error('Poll error:', err);
        });
    }

    startPolling();

    // ── Helpers ──

    function getLastTimestamp() {
        const bubbles = chatMessages.querySelectorAll('[data-timestamp]');
        if (bubbles.length === 0) {
            // Return current time minus 1 second as baseline
            const d = new Date();
            d.setSeconds(d.getSeconds() - 1);
            return d.toISOString().slice(0, 19).replace('T', ' ');
        }
        let latest = '';
        bubbles.forEach(function (b) {
            const ts = b.dataset.timestamp;
            if (ts > latest) latest = ts;
        });
        return latest;
    }

    function scrollToBottom() {
        requestAnimationFrame(function () {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        });
    }

    function appendBubble(msg) {
        // Remove "no messages" placeholder
        const startMsg = chatMessages.querySelector('.chat-start-msg');
        if (startMsg) startMsg.remove();

        const wrapper = document.createElement('div');
        wrapper.className = 'chat-bubble ' + (msg.isMine ? 'chat-bubble-mine' : 'chat-bubble-theirs');
        if (msg.id) {
            wrapper.dataset.messageId = msg.id;
        }
        if (msg.createdAt) {
            wrapper.dataset.timestamp = msg.createdAt;
            lastTimestamp = msg.createdAt;
        }

        let html = '';

        if (!msg.isMine && msg.senderInitials) {
            html += '<div class="chat-bubble-avatar">' + escapeHtml(msg.senderInitials) + '</div>';
        }

        html += '<div class="chat-bubble-body">';
        html += '<div class="chat-bubble-content">' + msg.content.replace(/\n/g, '<br>') + '</div>';
        html += '<div class="chat-bubble-time">' + escapeHtml(msg.time || '') + '</div>';
        html += '</div>';

        wrapper.innerHTML = html;
        chatMessages.appendChild(wrapper);
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function formatTime(date) {
        let h = date.getHours();
        const m = date.getMinutes().toString().padStart(2, '0');
        const ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        return h + ':' + m + ' ' + ampm;
    }

    function getMyInitials() {
        const avatarEl = document.querySelector('.user-nav-avatar');
        return avatarEl ? avatarEl.textContent.trim() : '';
    }

    // Pause polling when tab is hidden
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            pollForMessages(); // Catch up immediately
        }
    });
})();
