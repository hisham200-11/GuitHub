<?php
/**
 * Guithub — Guitar Store Chatbot
 * index.php — Main entry point & HTML shell
 */

session_start();
require_once '../php/chatbot.php';

// Initialize session chat history if not set
if (!isset($_SESSION['chat_messages'])) {
    $_SESSION['chat_messages'] = [];
}

// Handle AJAX message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'send_message') {
        $userMessage = trim($_POST['message'] ?? '');
        $response    = handleChatMessage($userMessage);
        echo json_encode($response);
        exit;
    }

    if ($_POST['action'] === 'clear_chat') {
        clearChatHistory();
        echo json_encode(['success' => true]);
        exit;
    }
}

// Load existing messages for initial render
$messages = getChatHistory();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Guithub — Your premium guitar store assistant" />
  <title>Guithub · Guitar Store</title>
  <link rel="stylesheet" href="style.css" />
  <!-- Favicon: guitar emoji as SVG data URI -->
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎸</text></svg>" />
</head>
<body>

<!-- ============================================================
     APP SHELL
     ============================================================ -->
<div class="app-shell">

  <!-- ===========================
       SIDEBAR
       =========================== -->
  <aside class="sidebar" id="sidebar" role="navigation" aria-label="Store navigation">

    <!-- Logo -->
    <div class="sidebar-logo">
      <a href="#" class="logo-mark" aria-label="Guithub home">
        <div class="logo-icon">🎸</div>
        <div>
          <div class="logo-wordmark">Guit<span>hub</span></div>
          <div class="logo-tagline">Premium Guitar Store</div>
        </div>
      </a>
    </div>

    <!-- Nav links -->
    <nav class="sidebar-nav">
      <div class="nav-section-label">Menu</div>

      <a href="#" class="nav-item" data-page="home" onclick="navigateTo(event,'home')">
        <span class="nav-icon">🏠</span> Home
      </a>
      <a href="#" class="nav-item" data-page="shop" onclick="navigateTo(event,'shop')">
        <span class="nav-icon">🛍️</span> Shop
      </a>
      <a href="#" class="nav-item" data-page="guitars" onclick="navigateTo(event,'guitars')">
        <span class="nav-icon">🎸</span> Guitars
      </a>
      <a href="#" class="nav-item" data-page="accessories" onclick="navigateTo(event,'accessories')">
        <span class="nav-icon">🎵</span> Accessories
      </a>
      <a href="#" class="nav-item" data-page="contact" onclick="navigateTo(event,'contact')">
        <span class="nav-icon">📞</span> Contact Us
      </a>

      <div class="nav-section-label" style="margin-top:16px;">Support</div>

      <a href="#" class="nav-item active" data-page="chat">
        <span class="nav-icon">💬</span> Live Chat
      </a>
      <a href="#" class="nav-item" data-page="faq" onclick="navigateTo(event,'faq')">
        <span class="nav-icon">❓</span> FAQ
      </a>
    </nav>

    <!-- Store status footer -->
    <div class="sidebar-footer">
      <div class="store-status">
        <span class="status-dot"></span>
        <span>Store is open · Mon–Sat 9AM–7PM</span>
      </div>
    </div>
  </aside>

  <!-- Sidebar overlay (mobile) -->
  <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

  <!-- ===========================
       MAIN PANEL
       =========================== -->
  <main class="main-panel">

    <!-- Chat Header -->
    <header class="chat-header">
      <!-- Mobile toggle -->
      <button class="mobile-sidebar-toggle"
              id="mobileSidebarToggle"
              onclick="openSidebar()"
              aria-label="Open navigation menu">
        ☰
      </button>

      <!-- Bot identity -->
      <div class="header-identity">
        <div class="bot-avatar-ring">
          <div class="bot-avatar">🎸</div>
        </div>
        <div class="header-info">
          <div class="header-name">Chord — Guithub Assistant</div>
          <div class="header-status">
            <span class="dot"></span>
            Online &amp; ready to help
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="header-actions">
        <button class="header-btn" title="Clear chat history" onclick="confirmClearChat()" aria-label="Clear chat">
          🗑
        </button>
        <button class="header-btn" title="Store info" onclick="showToast('📍 Visit us at 123 Riff Street, Music City')" aria-label="Store information">
          ℹ
        </button>
      </div>
    </header>

    <!-- Chat messages area -->
    <div class="chat-area" id="chatArea" role="log" aria-live="polite" aria-label="Chat conversation">

      <?php if (empty($messages)): ?>
        <!-- Empty state — shown when no conversation exists -->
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
        </div>

      <?php else: ?>
        <!-- Render existing chat history from session -->
        <div class="date-divider"><span>Today</span></div>
        <?php renderChatHistory($messages); ?>
      <?php endif; ?>

      <!-- Typing indicator (hidden by default) -->
      <div class="typing-indicator hidden" id="typingIndicator" aria-label="Chord is typing">
        <div class="msg-avatar bot-av">🎸</div>
        <div class="typing-bubble">
          <span class="typing-dot"></span>
          <span class="typing-dot"></span>
          <span class="typing-dot"></span>
        </div>
      </div>
    </div>

    <!-- Scroll-to-bottom button -->
    <button class="scrollback-btn" id="scrollbackBtn" onclick="scrollToBottom()" aria-label="Scroll to latest message">
      ↓
    </button>

    <!-- Input area -->
    <div class="input-area">
      <div class="input-bar" id="inputBar">
        <!-- Attachment icon (UI only — future feature) -->
        <button class="attach-btn" title="Attach file (coming soon)" onclick="showToast('📎 Attachments coming soon!')" aria-label="Attach file">
          📎
        </button>

        <!-- Message textarea (auto-grows) -->
        <textarea
          id="messageInput"
          class="message-input"
          placeholder="Ask about guitars, gear, pricing, repairs…"
          rows="1"
          maxlength="500"
          aria-label="Type your message"
          onkeydown="handleInputKeydown(event)"
          oninput="handleInputChange()"
        ></textarea>

        <!-- Send button -->
        <button class="send-btn" id="sendBtn" onclick="sendMessage()" disabled aria-label="Send message">
          ➤
        </button>
      </div>

      <div class="input-footer">
        <span class="input-hint">Press <kbd style="font-family:inherit;background:rgba(255,255,255,0.07);padding:1px 5px;border-radius:4px;font-size:11px;">Enter</kbd> to send · <kbd style="font-family:inherit;background:rgba(255,255,255,0.07);padding:1px 5px;border-radius:4px;font-size:11px;">Shift+Enter</kbd> for new line</span>
        <span class="char-count" id="charCount">0 / 500</span>
      </div>
    </div>
  </main>
</div>

<!-- Feedback toast -->
<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script src="../JS-files/script.js"></script>
</body>
</html>
