<?php
/**
 * Guithub — Guitar Store Chatbot
 * chatbot.php — Backend chat engine
 *
 * Responsibilities:
 *  - Session-based message persistence
 *  - Message validation & sanitization
 *  - Chat history retrieval
 *  - HTML rendering of chat bubbles
 *  - Framework hooks for future AI integration
 */

// ─── Constants ────────────────────────────────────────────────
define('MAX_MESSAGE_LENGTH', 500);
define('MAX_HISTORY_ITEMS',  200);
define('BOT_NAME',           'Chord');
define('STORE_NAME',         'Guithub');
define('SESSION_KEY',        'chat_messages');

// ─── Core: Handle an incoming user message ────────────────────
/**
 * Validates the user's message, stores it, generates a bot reply,
 * stores that too, and returns a JSON-ready response array.
 *
 * @param  string $userMessage  Raw input from the user
 * @return array                Response payload for the front end
 */
function handleChatMessage(string $userMessage): array {
    // 1. Validate
    $validation = validateMessage($userMessage);
    if (!$validation['valid']) {
        return ['success' => false, 'error' => $validation['error']];
    }

    $clean = $validation['message'];
    $now   = getCurrentTimestamp();

    // 2. Store user message
    $userEntry = [
        'role'      => 'user',
        'message'   => $clean,
        'timestamp' => $now,
        'id'        => generateMessageId(),
    ];
    storeMessage($userEntry);

    // 3. Generate bot response
    //    ── FRAMEWORK HOOK ──────────────────────────────────────
    //    Replace generateBotResponse() with your AI call here.
    //    e.g. $botText = callClaudeAPI($clean, getChatHistory());
    //    ────────────────────────────────────────────────────────
    $botText = generateBotResponse($clean);

    $botEntry = [
        'role'      => 'bot',
        'message'   => $botText,
        'timestamp' => getCurrentTimestamp(),
        'id'        => generateMessageId(),
    ];
    storeMessage($botEntry);

    // 4. Return both entries to the front end
    return [
        'success'  => true,
        'user'     => $userEntry,
        'bot'      => $botEntry,
    ];
}

// ─── Validation ───────────────────────────────────────────────
/**
 * Sanitizes and validates a raw message string.
 *
 * @param  string $raw   Untrusted input
 * @return array         ['valid' => bool, 'message' => string, 'error' => string]
 */
function validateMessage(string $raw): array {
    $msg = trim($raw);

    if ($msg === '') {
        return ['valid' => false, 'error' => 'Message cannot be empty.', 'message' => ''];
    }

    if (mb_strlen($msg) > MAX_MESSAGE_LENGTH) {
        return ['valid' => false, 'error' => 'Message is too long (max 500 characters).', 'message' => ''];
    }

    // Strip all HTML tags, encode special characters
    $msg = htmlspecialchars(strip_tags($msg), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return ['valid' => true, 'error' => '', 'message' => $msg];
}

// ─── Session Storage ──────────────────────────────────────────
/**
 * Appends a single message entry to the session.
 * Enforces a rolling cap of MAX_HISTORY_ITEMS to prevent bloat.
 *
 * @param array $entry  A message array with role/message/timestamp/id keys
 */
function storeMessage(array $entry): void {
    if (!isset($_SESSION[SESSION_KEY])) {
        $_SESSION[SESSION_KEY] = [];
    }

    $_SESSION[SESSION_KEY][] = $entry;

    // Rolling cap
    if (count($_SESSION[SESSION_KEY]) > MAX_HISTORY_ITEMS) {
        $_SESSION[SESSION_KEY] = array_slice($_SESSION[SESSION_KEY], -MAX_HISTORY_ITEMS);
    }
}

/**
 * Returns all messages in the current session.
 *
 * @return array  Ordered list of message entries
 */
function getChatHistory(): array {
    return $_SESSION[SESSION_KEY] ?? [];
}

/**
 * Wipes the chat history from the session.
 */
function clearChatHistory(): void {
    $_SESSION[SESSION_KEY] = [];
}

// ─── Bot Response Framework ───────────────────────────────────
/**
 * Placeholder bot logic.
 *
 * This function is the single integration point for an AI backend.
 * Right now it returns friendly canned responses based on keyword
 * detection so the UI works end-to-end before AI is wired in.
 *
 * ── TO ADD AI ───────────────────────────────────────────────
 * Replace the body of this function with an HTTP request to your
 * preferred LLM API (Claude, OpenAI, etc.) and return the text.
 * ────────────────────────────────────────────────────────────
 *
 * @param  string $userMessage  Sanitized user text
 * @return string               Bot reply text (HTML-safe)
 */
function generateBotResponse(string $userMessage): string {
    $msg = mb_strtolower($userMessage);

    // Keyword-matched canned responses
    $patterns = [
        ['keywords' => ['hello','hi','hey','good morning','good afternoon','good evening','sup','yo'],
         'reply'    => "Hey there! 🎸 Welcome to " . STORE_NAME . "! I'm " . BOT_NAME . ", your guitar assistant. Whether you're hunting for your first acoustic or upgrading to a boutique electric, I'm here to help. What are you looking for today?"],

        ['keywords' => ['beginner','start','learn','first guitar','new to guitar','newbie'],
         'reply'    => "Great choice starting your guitar journey! For beginners we usually recommend a quality acoustic — something like a Yamaha FG800 or a Fender CD-60S. They're forgiving, well-built, and won't break the bank. Want me to walk you through what to look for?"],

        ['keywords' => ['acoustic','folk','classical','nylon'],
         'reply'    => "Our acoustic collection is one of our prides! We carry everything from entry-level Yamahas and Fenders to boutique Taylor and Martin guitars. Are you after steel-string or classical nylon? Fingerstyle or strumming? That helps me narrow it down for you."],

        ['keywords' => ['electric','stratocaster','telecaster','les paul','humbucker','single coil'],
         'reply'    => "Electric guitars — now we're talking! 🔥 We stock Fender, Gibson, PRS, and a curated selection of boutique brands. What genre are you playing? Blues, rock, jazz, and metal all have their sweet spots when it comes to pickups and body wood."],

        ['keywords' => ['bass','bass guitar'],
         'reply'    => "Bass is the backbone of any band! We carry Fender Precision and Jazz basses, Musicman StingRays, and a solid selection of starter basses from Squier and Ibanez. 4-string or 5-string? Active or passive pickups?"],

        ['keywords' => ['price','cost','how much','budget','cheap','affordable','expensive'],
         'reply'    => "We have options across every budget! Starter packs from ₱4,500, mid-range quality guitars from ₱12,000–₱35,000, and pro-grade instruments above ₱50,000. What's your budget range? I'll point you to the best value at that level."],

        ['keywords' => ['repair','fix','setup','luthier','broken','crack','fret','intonation','truss','nut'],
         'reply'    => "We have an in-house luthier for repairs and setups! 🔧 Services include: full setup (₱800–₱1,500), fret leveling, nut replacement, electronics work, and crack repairs. Turnaround is usually 3–5 business days. Want to schedule a drop-off?"],

        ['keywords' => ['brand','brands','fender','gibson','taylor','martin','prs','yamaha','ibanez','epiphone'],
         'reply'    => "We're authorized dealers for Fender, Gibson, Epiphone, Yamaha, Taylor, Martin, PRS, Ibanez, and Schecter — among others. Any brand you're curious about? I can tell you what we have in stock or help you compare."],

        ['keywords' => ['accessory','accessories','strap','capo','tuner','pick','string','strings','cable','pedal','amp','amplifier'],
         'reply'    => "Our accessories wall is stocked! 🎵 Picks from ₱15, quality straps from ₱250, clip-on tuners, capos, all major string brands (Elixir, D'Addario, Ernie Ball), cables, pedals, and a curated amp selection. Anything specific you need?"],

        ['keywords' => ['contact','call','phone','email','address','location','store','visit','hours','open','close'],
         'reply'    => "You can reach us at: 📍 123 Riff Street, Music City · 📞 (02) 8-GUITHUB · 📧 hello@guithub.ph · ⏰ Mon–Sat 9AM–7PM, Sun 10AM–5PM. Walk-ins are always welcome! Want directions?"],

        ['keywords' => ['warranty','guarantee','return','refund','exchange','policy'],
         'reply'    => "All new guitars come with the manufacturer's warranty (usually 1 year). We also offer a 7-day exchange if the instrument has a factory defect. For used gear, we offer a 3-day satisfaction guarantee. Is there a specific item you're concerned about?"],

        ['keywords' => ['layaway','installment','loan','credit','payment','gcash','maya','cash'],
         'reply'    => "We accept cash, GCash, Maya, and credit/debit cards. We also offer in-store layaway: put 30% down and pay the balance over 60 days interest-free. For orders above ₱20,000 we can arrange 0% installment via BPI or BDO. Want to know more?"],

        ['keywords' => ['pickup','delivery','ship','shipping','online order'],
         'reply'    => "We ship nationwide via J&T and Ninja Van! Standard delivery takes 3–7 business days. Metro Manila orders above ₱5,000 ship free. We also offer same-day local pickup — just order online and collect at the store within 2 hours."],

        ['keywords' => ['thank','thanks','salamat','appreciate'],
         'reply'    => "You're very welcome! 🎶 Don't hesitate to ask if you have more questions. Good luck on your musical journey — we're always here at " . STORE_NAME . "!"],

        ['keywords' => ['bye','goodbye','see you','take care'],
         'reply'    => "Thanks for chatting with us! 🎸 Come visit the store anytime — we'd love to put a guitar in your hands. Rock on! 🤘"],
    ];

    foreach ($patterns as $pattern) {
        foreach ($pattern['keywords'] as $keyword) {
            if (str_contains($msg, $keyword)) {
                return $pattern['reply'];
            }
        }
    }

    // Fallback — generic helpful response
    return "That's a great question! I want to make sure I give you accurate information. Could you tell me a bit more about what you're looking for? You can also visit us in-store at 123 Riff Street, or call us at (02) 8-GUITHUB — our staff would be happy to help. 🎸";
}

// ─── HTML Rendering ───────────────────────────────────────────
/**
 * Renders a full chat history to HTML output.
 * Groups consecutive messages from the same sender into a single
 * message group (fewer avatars, cleaner look).
 *
 * @param array $messages  Array of message entries from getChatHistory()
 */
function renderChatHistory(array $messages): void {
    if (empty($messages)) return;

    $i     = 0;
    $count = count($messages);

    while ($i < $count) {
        $currentRole = $messages[$i]['role'];

        // Collect consecutive messages from the same role into one group
        $group = [];
        while ($i < $count && $messages[$i]['role'] === $currentRole) {
            $group[] = $messages[$i];
            $i++;
        }

        renderMessageGroup($currentRole, $group);
    }
}

/**
 * Renders a single message group (one avatar + multiple bubbles).
 *
 * @param string $role   'bot' or 'user'
 * @param array  $group  Array of consecutive messages from the same sender
 */
function renderMessageGroup(string $role, array $group): void {
    $isBotClass  = ($role === 'bot') ? 'bot' : 'user';
    $avatarClass = ($role === 'bot') ? 'bot-av' : 'user-av';
    $avatarContent = ($role === 'bot') ? '🎸' : 'U';
    $lastMsg     = end($group);

    echo '<div class="msg-group ' . $isBotClass . '">';
    echo '<div class="msg-row">';

    // Avatar
    echo '<div class="msg-avatar ' . $avatarClass . '">' . $avatarContent . '</div>';

    // Bubble stack
    echo '<div class="msg-bubbles">';
    foreach ($group as $entry) {
        $safe = htmlspecialchars($entry['message'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Allow newlines to render as line breaks
        $safe = nl2br($safe);
        echo '<div class="bubble" data-id="' . htmlspecialchars($entry['id']) . '">' . $safe . '</div>';
    }
    echo '</div>'; // .msg-bubbles

    echo '</div>'; // .msg-row

    // Timestamp + read status below the group
    echo '<div class="msg-meta">';
    echo '<span class="msg-time">' . htmlspecialchars(formatTimestamp($lastMsg['timestamp'])) . '</span>';
    if ($role === 'user') {
        echo '<span class="msg-status" title="Delivered">✓✓</span>';
    }
    echo '</div>';

    echo '</div>'; // .msg-group
}

// ─── Utilities ────────────────────────────────────────────────
/**
 * Returns the current Unix timestamp as an integer.
 */
function getCurrentTimestamp(): int {
    return time();
}

/**
 * Generates a unique message ID string.
 */
function generateMessageId(): string {
    return 'msg_' . uniqid('', true);
}

/**
 * Formats a Unix timestamp into a human-readable time string.
 * Shows "Today HH:MM AM/PM" for today's messages,
 * or "Mon DD, HH:MM AM/PM" for older ones.
 *
 * @param  int    $timestamp  Unix timestamp
 * @return string             Formatted time string
 */
function formatTimestamp(int $timestamp): string {
    $now   = time();
    $today = strtotime('today midnight');

    if ($timestamp >= $today) {
        return date('g:i A', $timestamp);
    }

    $yesterday = strtotime('yesterday midnight');
    if ($timestamp >= $yesterday) {
        return 'Yesterday ' . date('g:i A', $timestamp);
    }

    return date('M j, g:i A', $timestamp);
}
