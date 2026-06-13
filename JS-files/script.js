/**
 * Guithub — Guitar Store Chatbot
 * script.js — Client-side interaction layer
 *
 * Responsibilities:
 *  - Sending messages via fetch() to index.php
 *  - Rendering user and bot bubbles into the DOM
 *  - Auto-scroll and scroll-back button
 *  - Typing indicator management
 *  - Textarea auto-grow
 *  - Sidebar toggle (mobile)
 *  - Toast notifications
 *  - Character count display
 *  - Quick-message chips
 *  - Keyboard shortcuts
 */

'use strict';

// ─── DOM References ────────────────────────────────────────────
const chatArea       = document.getElementById('chatArea');
const messageInput   = document.getElementById('messageInput');
const sendBtn        = document.getElementById('sendBtn');
const typingIndicator= document.getElementById('typingIndicator');
const scrollbackBtn  = document.getElementById('scrollbackBtn');
const charCount      = document.getElementById('charCount');
const toast          = document.getElementById('toast');
const sidebar        = document.getElementById('sidebar');
const sidebarOverlay = document.getElementById('sidebarOverlay');
const emptyState     = document.getElementById('emptyState');

// ─── State ────────────────────────────────────────────────────
let isWaitingForBot  = false;
let toastTimer       = null;
let scrollTimer      = null;
const MAX_CHARS      = 500;

// ─── Init ─────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    scrollToBottom(false);
    messageInput.focus();
    updateSendButton();
});

// ═══════════════════════════════════════════════════════════════
//  SEND MESSAGE FLOW
// ═══════════════════════════════════════════════════════════════

/**
 * Sends the current input value as a user message.
 * Renders the user bubble immediately, shows typing indicator,
 * then fires the server request.
 */
async function sendMessage() {
    const text = messageInput.value.trim();
    if (!text || isWaitingForBot) return;

    // Hide empty state on first message
    if (emptyState) {
        emptyState.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        emptyState.style.opacity    = '0';
        emptyState.style.transform  = 'translateY(-10px)';
        setTimeout(() => emptyState.remove(), 300);
    }

    // Add date divider if this is the very first message
    if (!document.querySelector('.date-divider')) {
        appendDateDivider('Today');
    }

    // Render user bubble immediately
    appendMessageGroup('user', [{ message: text, timestamp: Date.now() / 1000 }]);

    // Clear + reset input
    messageInput.value = '';
    autoGrowTextarea();
    updateSendButton();
    updateCharCount();

    // Lock UI while waiting
    setWaiting(true);
    showTypingIndicator();
    scrollToBottom();

    try {
        const body = new URLSearchParams({ action: 'send_message', message: text });
        const res  = await fetch('index.php', { method: 'POST', body });

        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const data = await res.json();

        hideTypingIndicator();

        if (data.success) {
            // Render bot reply
            appendMessageGroup('bot', [{ message: data.bot.message, timestamp: data.bot.timestamp }]);
        } else {
            appendErrorBubble(data.error || 'Something went wrong. Please try again.');
        }

    } catch (err) {
        hideTypingIndicator();
        appendErrorBubble('Connection error — please check your network and try again.');
        console.error('[Guithub] sendMessage error:', err);
    }

    setWaiting(false);
    scrollToBottom();
    messageInput.focus();
}

/**
 * Sends a predefined message from a quick-reply chip.
 * @param {string} text
 */
function sendQuickMessage(text) {
    messageInput.value = text;
    sendMessage();
}

// ═══════════════════════════════════════════════════════════════
//  DOM RENDERING
// ═══════════════════════════════════════════════════════════════

/**
 * Appends a full message group (avatar + bubble stack + meta)
 * to the chat area.
 *
 * @param {'user'|'bot'} role
 * @param {Array}        messages  Array of {message, timestamp}
 */
function appendMessageGroup(role, messages) {
    const isBot       = role === 'bot';
    const avatarClass = isBot ? 'bot-av' : 'user-av';
    const avatarHtml  = isBot ? '🎸' : 'U';
    const lastMsg     = messages[messages.length - 1];

    const group = document.createElement('div');
    group.className = `msg-group ${role}`;
    group.setAttribute('aria-label', `${isBot ? 'Chord' : 'You'} said`);

    // Animate in
    group.style.animationDelay = '0ms';

    const row = document.createElement('div');
    row.className = 'msg-row';

    // Avatar
    const avatar = document.createElement('div');
    avatar.className = `msg-avatar ${avatarClass}`;
    avatar.textContent = avatarHtml;

    // Bubbles wrapper
    const bubblesWrap = document.createElement('div');
    bubblesWrap.className = 'msg-bubbles';

    messages.forEach((entry, idx) => {
        const bubble = document.createElement('div');
        bubble.className = 'bubble';

        // Render newlines as <br>
        bubble.innerHTML = escapeHtml(entry.message).replace(/\n/g, '<br>');

        // Stagger multi-bubble groups
        if (idx > 0) {
            bubble.style.animationDelay = `${idx * 80}ms`;
        }

        bubblesWrap.appendChild(bubble);
    });

    // Assemble row
    row.appendChild(avatar);
    row.appendChild(bubblesWrap);

    // Meta row (timestamp + status)
    const meta = document.createElement('div');
    meta.className = 'msg-meta';

    const timeEl = document.createElement('span');
    timeEl.className = 'msg-time';
    timeEl.textContent = formatTime(lastMsg.timestamp);
    meta.appendChild(timeEl);

    if (!isBot) {
        const statusEl = document.createElement('span');
        statusEl.className = 'msg-status';
        statusEl.title = 'Delivered';
        statusEl.textContent = '✓✓';
        meta.appendChild(statusEl);
    }

    group.appendChild(row);
    group.appendChild(meta);

    chatArea.appendChild(group);
}

/**
 * Renders a date separator divider.
 * @param {string} label  e.g. 'Today', 'Yesterday', 'Jun 5'
 */
function appendDateDivider(label) {
    const divider = document.createElement('div');
    divider.className = 'date-divider';
    divider.innerHTML = `<span>${escapeHtml(label)}</span>`;
    chatArea.appendChild(divider);
}

/**
 * Renders a styled error message in a bot-style bubble.
 * @param {string} message
 */
function appendErrorBubble(message) {
    const group = document.createElement('div');
    group.className = 'msg-group bot';
    group.innerHTML = `
      <div class="msg-row">
        <div class="msg-avatar bot-av">⚠</div>
        <div class="msg-bubbles">
          <div class="bubble" style="border-color:rgba(192,57,43,0.35);background:rgba(192,57,43,0.1);">
            ${escapeHtml(message)}
          </div>
        </div>
      </div>
      <div class="msg-meta">
        <span class="msg-time" style="color:var(--color-danger)">Error</span>
      </div>
    `;
    chatArea.appendChild(group);
}

// ═══════════════════════════════════════════════════════════════
//  TYPING INDICATOR
// ═══════════════════════════════════════════════════════════════

function showTypingIndicator() {
    typingIndicator.classList.remove('hidden');
    chatArea.appendChild(typingIndicator); // move to bottom
    scrollToBottom();
}

function hideTypingIndicator() {
    typingIndicator.classList.add('hidden');
}

// ═══════════════════════════════════════════════════════════════
//  INPUT HANDLING
// ═══════════════════════════════════════════════════════════════

/**
 * Keyboard shortcut handler on the textarea.
 * Enter → send, Shift+Enter → new line.
 */
function handleInputKeydown(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        if (!sendBtn.disabled) sendMessage();
    }
}

/**
 * Fires on every input event: grow the textarea,
 * update the send button state, and refresh char count.
 */
function handleInputChange() {
    autoGrowTextarea();
    updateSendButton();
    updateCharCount();
}

/**
 * Auto-grows the textarea to fit its content (up to CSS max-height).
 */
function autoGrowTextarea() {
    messageInput.style.height = 'auto';
    messageInput.style.height = messageInput.scrollHeight + 'px';
}

/**
 * Enables / disables the send button based on input content and wait state.
 */
function updateSendButton() {
    const hasText = messageInput.value.trim().length > 0;
    sendBtn.disabled = !hasText || isWaitingForBot;
}

/**
 * Updates the character counter display.
 */
function updateCharCount() {
    const len = messageInput.value.length;

    if (len > 0) {
        charCount.textContent = `${len} / ${MAX_CHARS}`;
        charCount.classList.add('visible');
        charCount.classList.toggle('warn', len > MAX_CHARS * 0.9);
    } else {
        charCount.classList.remove('visible', 'warn');
    }
}

/**
 * Locks / unlocks the entire input UI.
 * @param {boolean} waiting
 */
function setWaiting(waiting) {
    isWaitingForBot       = waiting;
    messageInput.disabled = waiting;
    sendBtn.disabled      = waiting;
    if (!waiting) updateSendButton();
}

// ═══════════════════════════════════════════════════════════════
//  SCROLL
// ═══════════════════════════════════════════════════════════════

/**
 * Scrolls the chat area to the very bottom.
 * @param {boolean} smooth  Use smooth scroll (default: true)
 */
function scrollToBottom(smooth = true) {
    chatArea.scrollTo({
        top: chatArea.scrollHeight,
        behavior: smooth ? 'smooth' : 'instant',
    });
}

// Show/hide scroll-back button based on scroll position
chatArea.addEventListener('scroll', () => {
    clearTimeout(scrollTimer);
    scrollTimer = setTimeout(() => {
        const distanceFromBottom = chatArea.scrollHeight - chatArea.scrollTop - chatArea.clientHeight;
        scrollbackBtn.classList.toggle('visible', distanceFromBottom > 120);
    }, 80);
});

// ═══════════════════════════════════════════════════════════════
//  SIDEBAR (MOBILE)
// ═══════════════════════════════════════════════════════════════

function openSidebar() {
    sidebar.classList.add('open');
    sidebarOverlay.classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeSidebar() {
    sidebar.classList.remove('open');
    sidebarOverlay.classList.remove('open');
    document.body.style.overflow = '';
}

// Close sidebar when navigating (mobile UX)
function navigateTo(e, page) {
    e.preventDefault();
    closeSidebar();

    // Remove active from all, set on clicked
    document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
    const target = document.querySelector(`.nav-item[data-page="${page}"]`);
    if (target) target.classList.add('active');

    showToast(`📍 ${page.charAt(0).toUpperCase() + page.slice(1)} — coming soon!`);
}

// ═══════════════════════════════════════════════════════════════
//  CLEAR CHAT
// ═══════════════════════════════════════════════════════════════

/**
 * Asks the user to confirm before clearing the chat history.
 */
async function confirmClearChat() {
    // Simple inline confirm — swap for a modal in production
    const ok = window.confirm('Clear the entire conversation? This cannot be undone.');
    if (!ok) return;

    try {
        const body = new URLSearchParams({ action: 'clear_chat' });
        const res  = await fetch('index.php', { method: 'POST', body });
        const data = await res.json();

        if (data.success) {
            // Wipe the DOM and restore empty state
            chatArea.innerHTML = '';
            restoreEmptyState();
            showToast('🗑 Conversation cleared.');
        }
    } catch (err) {
        showToast('❌ Could not clear chat. Please try again.');
        console.error('[Guithub] clearChat error:', err);
    }
}

/**
 * Rebuilds the empty state HTML after a clear.
 */
function restoreEmptyState() {
    const emptyHtml = `
      <div class="empty-state" id="emptyState">
        <div class="empty-icon">🎸</div>
        <h1 class="empty-headline">How can I help you<br>find your sound?</h1>
        <p class="empty-sub">
          Ask me anything about guitars, gear, pricing,
          repairs, or finding the perfect instrument for your style.
        </p>
        <div class="empty-chips">
          <button class="chip" onclick="sendQuickMessage('What guitars do you recommend for beginners?')">Beginner guitars</button>
          <button class="chip" onclick="sendQuickMessage('Do you offer guitar repair services?')">Repair services</button>
          <button class="chip" onclick="sendQuickMessage('What guitar brands do you carry?')">Brands we carry</button>
          <button class="chip" onclick="sendQuickMessage('Tell me about your acoustic guitar collection.')">Acoustic guitars</button>
          <button class="chip" onclick="sendQuickMessage('What accessories do you have for electric guitars?')">Electric accessories</button>
        </div>
      </div>`;
    chatArea.insertAdjacentHTML('beforeend', emptyHtml);
}

// ═══════════════════════════════════════════════════════════════
//  TOAST NOTIFICATIONS
// ═══════════════════════════════════════════════════════════════

/**
 * Shows a transient toast message.
 * @param {string}  message       Text to display
 * @param {number}  duration      Auto-dismiss delay in ms (default: 3000)
 */
function showToast(message, duration = 3000) {
    clearTimeout(toastTimer);
    toast.textContent = message;
    toast.classList.add('show');

    toastTimer = setTimeout(() => {
        toast.classList.remove('show');
    }, duration);
}

// ═══════════════════════════════════════════════════════════════
//  UTILITIES
// ═══════════════════════════════════════════════════════════════

/**
 * Escapes a string for safe HTML insertion.
 * @param  {string} str
 * @return {string}
 */
function escapeHtml(str) {
    return String(str)
        .replace(/&/g,  '&amp;')
        .replace(/</g,  '&lt;')
        .replace(/>/g,  '&gt;')
        .replace(/"/g,  '&quot;')
        .replace(/'/g,  '&#039;');
}

/**
 * Formats a Unix timestamp (seconds) into a human-readable time.
 * @param  {number} ts  Unix timestamp in seconds
 * @return {string}     e.g. "3:45 PM"
 */
function formatTime(ts) {
    const d = new Date(ts * 1000);
    return d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
}
