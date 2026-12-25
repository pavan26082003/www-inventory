<?php

/**
 * HRMS Messages — Redesigned
 * File: app/Views/Hrms/pages/messages.php
 *
 * Changes from previous version:
 *  - Sidebar tabs: Messages (with unread badge) | Announcements (with unread badge)
 *  - Compose button (pencil icon) replaces the filter button
 *  - Announcement list in sidebar (second tab)
 *  - Announcement viewer in right panel (replaces chat when viewing an announcement)
 *  - "New Announcement" button in sidebar footer (permission-gated, messages.send)
 *  - Announcement compose modal: title, body, scope picker, pin toggle, expiry date
 *  - All CSS uses global --ems-* variables — blends with the app shell
 *  - Layout is fixed-height: only thread list + message area scroll
 *  - Browser alerts replaced with scoped popup notifications
 *  - UI radius normalized to 5px–8px and mobile responsiveness improved
 *
 * PHP 7.4 compatible.
 */

if (!function_exists('hrms_msg_esc')) {
    function hrms_msg_esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$permissions     = isset($permissions) && is_array($permissions) ? $permissions : array();
$canSendMessages = in_array('*', $permissions, true) || in_array('messages.send', $permissions, true);
$canAnnounce     = in_array('*', $permissions, true) || in_array('messages.announcements.manage', $permissions, true);

// Use HRMS-local Messages API (hrms_db + Factor BR… brand keys).
// Do NOT call shared api/v1/messaging here: messaging_db.brand_id is still
// bigint unsigned and MessagingIdentityService casts brand_id to int, which
// zeros Factor brands and leaves Messages permanently unavailable.
$messagesApiBase      = site_url('hrms/messages');
$announcementsApiBase = site_url('hrms/announcements');
$appBaseUrl           = rtrim(base_url('/'), '/') . '/';
$authQuery            = (string) ($hrms_auth_query ?? '');
$currentUserName      = (string) ($appusername ?? 'Admin');
$currentFactorUserId  = (int) ($factor_user_id ?? 0);
$currentUserId        = $currentFactorUserId;

try {
    $messagingBrandKey = \App\Services\HRMS\FactorOrganizationKey::id($brand_id ?? '');
    if ($messagingBrandKey !== '' && $currentFactorUserId <= 0) {
        log_message(
            'warning',
            'HRMS Messages: Factor brand=' . $messagingBrandKey . ' but factor_user_id is not linked on this HRMS user.'
        );
    }
} catch (\Throwable $e) {
    log_message('warning', 'HRMS Messages identity check failed: ' . $e->getMessage());
}

$realtimeConfig = array(
    'factorUserId' => 0,
    'realtimeEnabled' => false,
    'realtimeDebug' => false,
    'websocketUrl' => 'wss://efactor.tech:33060',
    'authNote' => 'development/internal factor_user_id registration — not final production WS authentication',
);
try {
    if (class_exists('\\Config\\Messaging\\Realtime')) {
        $realtimeConfig = (new \App\Services\Messaging\MessagingRealtimeService())->clientConfig($currentFactorUserId);
    }
} catch (\Throwable $e) {
    // Keep polling-only fallback.
}

$csrfTokenName = '';
$csrfHash      = '';
try {
    if (function_exists('csrf_token')) {
        $csrfTokenName = (string) csrf_token();
    }
    if (function_exists('csrf_hash')) {
        $csrfHash = (string) csrf_hash();
    }
    if (($csrfTokenName === '' || $csrfHash === '') && class_exists('Config\\Services')) {
        $security = \Config\Services::security();
        if ($csrfTokenName === '' && is_object($security) && method_exists($security, 'getTokenName')) {
            $csrfTokenName = (string) $security->getTokenName();
        }
        if ($csrfHash === '' && is_object($security) && method_exists($security, 'getHash')) {
            $csrfHash = (string) $security->getHash();
        }
    }
} catch (\Throwable $e) {
    $csrfTokenName = '';
    $csrfHash      = '';
}
?>

<script>
window.HRMS_MESSAGES_CONFIG = <?= json_encode($realtimeConfig, JSON_UNESCAPED_SLASHES); ?>;
window.EFACTOR_MESSAGING_CONFIG = window.HRMS_MESSAGES_CONFIG;
</script>
<?php
// Live delivery script is served from HRMS_Assets so the HRMS deployment
// includes it. REST polling below stays active when realtime is off.
if (!empty($realtimeConfig['realtimeEnabled'])):
?>
<script src="<?= hrms_msg_esc(base_url('HRMS_Assets/js/hrms-messaging-realtime.js')); ?>?v=<?= (int) time(); ?>"></script>
<?php endif; ?>

<section class="hm-page" data-simple-messages>

  <header class="hm-banner">
    <div class="hm-banner-copy">
      <span class="hm-workspace-kicker">Collaboration</span>
      <h1>Messages</h1>
      <p>Connect, collaborate and stay aligned across your organization.</p>
    </div>
    <div class="hm-banner-art" aria-hidden="true"></div>
    <div class="hm-banner-tools">
        <button type="button" class="hm-hero-ann" data-thread-filter="announcements" aria-pressed="false">
          <i data-lucide="megaphone"></i><span>Announcements</span><span data-filter-count="announcements"></span>
        </button>
        <label class="hm-search-box hm-toolbar-search">
          <i data-lucide="search"></i>
          <input type="search" data-thread-search data-workspace-search placeholder="Search conversations..." autocomplete="off">
        </label>
        <div class="hm-new-chat-menu">
          <button type="button" class="hm-new-chat-btn" data-new-chat-toggle aria-expanded="false" aria-haspopup="menu">
            <i data-lucide="plus"></i><span>New chat</span>
          </button>
          <div class="hm-new-chat-pop" data-new-chat-menu hidden role="menu">
            <button type="button" role="menuitem" data-open-new-message data-compose-preset="direct"><i data-lucide="user"></i> Direct message</button>
            <button type="button" role="menuitem" data-open-new-message data-compose-preset="group"><i data-lucide="users"></i> Group chat</button>
            <?php if ($canAnnounce): ?>
            <button type="button" role="menuitem" data-open-ann-modal><i data-lucide="megaphone"></i> Announcement</button>
            <?php endif; ?>
          </div>
        </div>
        <span data-filter-count="all" hidden></span>
        <span data-filter-count="starred" hidden></span>
        <span data-ann-unread-count hidden></span>
      </div>
  </header>

  <!-- ══════════ MAIN LAYOUT ══════════ -->
  <div class="hm-layout">

    <!-- ── LEFT SIDEBAR ── -->
    <aside class="hm-sidebar" data-left-panel>

      <div class="hm-sidebar-head">
        <strong data-list-title>Conversations</strong>
        <div class="hm-list-menu">
          <button type="button" class="hm-icon-btn" data-list-menu-toggle aria-label="Conversation options" aria-expanded="false"><i data-lucide="more-horizontal"></i></button>
          <div class="hm-list-pop" data-list-menu hidden role="menu">
            <button type="button" data-thread-filter="unread"><i data-lucide="mail"></i> Unread <span data-msg-unread-count></span></button>
            <button type="button" data-thread-filter="starred"><i data-lucide="star"></i> Starred</button>
            <button type="button" data-refresh-thread><i data-lucide="rotate-cw"></i> Refresh</button>
          </div>
        </div>
      </div>
      <div class="hm-side-filters" role="tablist" aria-label="Conversation filters">
        <button type="button" class="hm-side-filter" data-thread-filter="direct" aria-pressed="false"><i data-lucide="user"></i> Direct <span data-filter-count="direct"></span></button>
        <button type="button" class="hm-side-filter" data-thread-filter="groups" aria-pressed="false"><i data-lucide="users"></i> Groups <span data-filter-count="groups"></span></button>
        <button type="button" class="hm-side-filter" data-thread-filter="archived" aria-pressed="false"><i data-lucide="archive"></i> Archived</button>
      </div>

      <!-- Thread list (messages tab) -->
      <div class="hm-thread-list" data-thread-list>
        <?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading conversations']); ?>
      </div>

      <!-- Announcement list (announcements tab, hidden by default) -->
      <div class="hm-ann-list" data-ann-list hidden>
        <?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading announcements']); ?>
      </div>

    </aside>

    <!-- ── RIGHT PANEL ── -->
    <main class="hm-chat-panel" data-chat-panel>

      <!-- Empty state -->
      <div class="hm-empty-state" data-empty-chat>
        <div class="hm-empty-icon"><i data-lucide="message-circle"></i></div>
        <h2 data-empty-title>No conversation selected</h2>
        <p data-empty-desc>Choose a conversation from the left or start a new message.</p>
      </div>

      <!-- ── Active chat shell ── -->
      <div class="hm-chat-shell" data-chat-shell hidden>

        <!-- Chat header -->
        <header class="hm-chat-header">
          <button type="button" class="hm-icon-btn hm-back-btn" data-mobile-back aria-label="Back">
            <i data-lucide="arrow-left"></i>
          </button>
          <div class="hm-chat-avatar" data-chat-avatar>U</div>
          <div class="hm-chat-info">
            <strong data-chat-title>Conversation</strong>
            <span data-chat-subtitle>HRMS user</span>
          </div>
          <div class="hm-chat-header-actions">
            <button type="button" class="hm-icon-btn" data-unavailable="call" title="Voice calls are not available yet"><i data-lucide="phone"></i></button>
            <button type="button" class="hm-icon-btn" data-unavailable="video" title="Video calls are not available yet"><i data-lucide="video"></i></button>
            <button type="button" class="hm-icon-btn" data-toggle-thread-search title="Search this chat"><i data-lucide="search"></i></button>
            <button type="button" class="hm-icon-btn" data-toggle-contact-panel title="Conversation details"><i data-lucide="more-horizontal"></i></button>
            <label class="hm-search-box hm-in-thread-search">
              <i data-lucide="search"></i>
              <input type="search" data-in-thread-search placeholder="Search this chat" autocomplete="off">
            </label>
          </div>
        </header>

        <!-- Messages area (ONLY this scrolls) -->
        <div class="hm-messages" data-message-list>
          <div class="hm-list-note">Open a chat to load messages.</div>
        </div>

        <!-- Composer -->
        <?php if ($canSendMessages): ?>
        <div class="hm-composer-wrap">
          <div class="hm-reply-bar" data-reply-bar hidden>
            <div class="hm-reply-bar-text">
              <span class="hm-reply-bar-label">Replying to</span>
              <strong data-reply-bar-name></strong>
              <span class="hm-reply-bar-preview" data-reply-bar-preview></span>
            </div>
            <button type="button" class="hm-reply-bar-cancel" data-cancel-reply aria-label="Cancel reply">
              <i data-lucide="x"></i>
            </button>
          </div>
          <div class="hm-file-preview" data-file-preview hidden></div>
          <form class="hm-composer" data-message-form enctype="multipart/form-data">
            <button type="button" class="hm-composer-attach" data-attach-trigger title="Attach file">
              <i data-lucide="paperclip"></i>
            </button>
            <input type="file" data-message-files name="attachments[]" multiple hidden
                   accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt">
            <div class="hm-composer-type-wrap"></div>
            <input type="text" class="hm-composer-input" data-message-input
                   placeholder="Type a message..." maxlength="5000" autocomplete="off">
            <button type="button" class="hm-emoji-btn" data-emoji-trigger title="Emoji">
              <i data-lucide="smile"></i>
            </button>
            <button type="submit" class="hm-send-btn" data-send-message aria-label="Send">
              <i data-lucide="send"></i>
            </button>
          </form>
          <div class="hm-emoji-panel" data-emoji-panel hidden>
            <input type="search" class="hm-emoji-search" data-emoji-search placeholder="Search emoji" autocomplete="off">
            <div class="hm-emoji-tabs" data-emoji-tabs></div>
            <div class="hm-emoji-grid" data-emoji-grid></div>
          </div>
        </div>
        <?php else: ?>
        <div class="hm-readonly-bar">You have view access only. Sending messages is disabled.</div>
        <?php endif; ?>

        <aside class="hm-group-drawer" data-group-drawer hidden aria-label="Group details">
          <div class="hm-group-drawer-head">
            <strong>Group details</strong>
            <button type="button" class="hm-icon-btn" data-close-group-drawer aria-label="Close"><i data-lucide="x"></i></button>
          </div>
          <div class="hm-group-drawer-body">
            <label class="hm-modal-field">
              <span>Group name</span>
              <input type="text" class="hm-modal-input" data-group-rename-input maxlength="180" autocomplete="off">
            </label>
            <button type="button" class="hm-invite-btn primary" data-group-rename-save>Save name</button>
            <div class="hm-group-drawer-section">
              <span class="hm-selected-label">Members</span>
              <div class="hm-group-member-list" data-group-member-list></div>
            </div>
            <label class="hm-search-box hm-modal-search">
              <i data-lucide="search"></i>
              <input type="search" data-group-add-search placeholder="Add member..." autocomplete="off">
            </label>
            <div class="hm-user-results hm-group-add-results" data-group-add-results></div>
            <button type="button" class="hm-invite-btn danger" data-group-leave>Leave group</button>
          </div>
        </aside>
      </div><!-- /hm-chat-shell -->

      <!-- ── Announcement viewer ── -->
      <div class="hm-ann-viewer" data-ann-viewer hidden>
        <header class="hm-ann-viewer-header">
          <button type="button" class="hm-icon-btn hm-back-btn" data-mobile-back-ann aria-label="Back">
            <i data-lucide="arrow-left"></i>
          </button>
          <div class="hm-ann-viewer-icon">
            <i data-lucide="megaphone"></i>
          </div>
          <div class="hm-ann-viewer-info">
            <h2 class="hm-ann-viewer-title" data-ann-viewer-title>Announcement</h2>
            <div class="hm-ann-viewer-badges" data-ann-viewer-badges></div>
            <div class="hm-ann-viewer-meta" data-ann-viewer-meta></div>
          </div>
        </header>
        <div class="hm-ann-viewer-body" data-ann-viewer-body>
          <p class="hm-ann-viewer-body-text"></p>
        </div>
        <footer class="hm-ann-viewer-footer" data-ann-viewer-stats></footer>
      </div><!-- /hm-ann-viewer -->

      <aside class="hm-ann-banner" data-ann-banner hidden>
        <span class="hm-ann-banner-mark" aria-hidden="true"><i data-lucide="megaphone"></i></span>
        <div class="hm-ann-banner-copy">
          <strong><span>Announcement</span> <em data-ann-banner-title></em></strong>
          <p data-ann-banner-body></p>
        </div>
        <button type="button" class="hm-ann-banner-view" data-ann-banner-open>View Details</button>
        <button type="button" class="hm-icon-btn hm-ann-banner-close" data-dismiss-ann-banner aria-label="Dismiss announcement"><i data-lucide="x"></i></button>
      </aside>

    </main>

    <aside class="hm-contact-panel" data-contact-panel hidden aria-label="Conversation details">
      <div class="hm-contact-tabs" role="tablist" aria-label="Conversation details">
        <button type="button" class="hm-contact-tab active" data-contact-tab="about" role="tab">Details</button>
        <button type="button" class="hm-contact-tab" data-contact-tab="files" role="tab">Shared Files</button>
        <button type="button" class="hm-contact-tab" data-contact-tab="media" role="tab">Media</button>
        <button type="button" class="hm-contact-tab" data-contact-tab="tasks" role="tab">Tasks</button>
      </div>
      <div class="hm-contact-profile" data-contact-profile>
        <button type="button" class="hm-icon-btn hm-contact-close" data-toggle-contact-panel aria-label="Close details"><i data-lucide="x"></i></button>
        <div class="hm-contact-avatar" data-contact-avatar>U</div>
        <strong data-contact-title>Conversation</strong>
        <span data-contact-subtitle>Select a conversation</span>
        <div class="hm-contact-quick">
          <button type="button" data-focus-composer><i data-lucide="message-circle"></i><span>Chat</span></button>
          <button type="button" data-unavailable="call"><i data-lucide="phone"></i><span>Call</span></button>
          <button type="button" data-unavailable="video"><i data-lucide="video"></i><span>Video</span></button>
          <button type="button" data-contact-more><i data-lucide="more-horizontal"></i><span>More</span></button>
        </div>
      </div>
      <div class="hm-contact-content" data-contact-content>
        <p class="hm-contact-note">Choose a conversation to see contact details, shared files, and actions.</p>
      </div>
    </aside>
  </div><!-- /hm-layout -->

  <!-- ══════════ NEW MESSAGE MODAL ══════════ -->
  <div class="hm-modal-backdrop" data-modal-backdrop hidden>
    <div class="hm-modal" data-new-message-modal role="dialog" aria-modal="true" hidden>
      <div class="hm-modal-header">
        <strong>New Message</strong>
        <button type="button" class="hm-icon-btn" data-close-modal><i data-lucide="x"></i></button>
      </div>
      <div class="hm-modal-body">
        <div class="hm-compose-tabs" role="tablist" aria-label="Message type">
          <button type="button" class="hm-compose-tab active" data-compose-mode="direct">
            <i data-lucide="user"></i> Direct Message
          </button>
          <button type="button" class="hm-compose-tab" data-compose-mode="group">
            <i data-lucide="users"></i> Group Chat
          </button>
        </div>

        <div class="hm-group-panel" data-group-panel hidden>
          <label class="hm-modal-field">
            <span>Group name</span>
            <input type="text" class="hm-modal-input" data-group-title placeholder="Example: HR Operations" maxlength="180" autocomplete="off">
          </label>
          <div class="hm-selected-wrap">
            <span class="hm-selected-label">Selected members</span>
            <div class="hm-selected-members" data-selected-members>
              <span class="hm-selected-empty">No members selected yet.</span>
            </div>
          </div>
        </div>

        <label class="hm-search-box hm-modal-search">
          <i data-lucide="search"></i>
          <input type="search" data-user-search placeholder="Search employees, email..." autocomplete="off">
        </label>
        <div class="hm-user-results" data-user-results>
          <?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading users']); ?>
        </div>

        <div class="hm-group-actions" data-group-actions hidden>
          <button type="button" class="hm-modal-submit" data-create-group>
            <i data-lucide="messages-square"></i> Create Group Chat
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- ══════════ NEW ANNOUNCEMENT MODAL ══════════ -->
  <?php if ($canAnnounce): ?>
  <div class="hm-modal-backdrop" data-ann-modal-backdrop hidden>
    <div class="hm-modal hm-ann-modal" data-ann-modal role="dialog" aria-modal="true" aria-label="New Announcement" hidden>

      <div class="hm-modal-header">
        <div class="hm-modal-header-icon"><i data-lucide="megaphone"></i></div>
        <strong>New Announcement</strong>
        <button type="button" class="hm-icon-btn" data-close-ann-modal><i data-lucide="x"></i></button>
      </div>

      <div class="hm-modal-body hm-ann-modal-body">

        <!-- Title -->
        <div class="hm-modal-field">
          <label for="ann-title-input">Title</label>
          <input type="text" id="ann-title-input" class="hm-modal-input"
                 data-ann-title placeholder="What is this announcement about?" maxlength="255">
        </div>

        <!-- Body -->
        <div class="hm-modal-field">
          <label for="ann-body-input">Message</label>
          <textarea id="ann-body-input" class="hm-modal-textarea"
                    data-ann-body placeholder="Write your announcement here..." rows="4" maxlength="8000"></textarea>
        </div>

        <!-- Scope selector -->
        <div class="hm-modal-field">
          <label>Send to</label>
          <div class="hm-scope-selector">
            <button type="button" class="hm-scope-btn active" data-scope-btn="all">
              <i data-lucide="users"></i> Everyone
            </button>
            <button type="button" class="hm-scope-btn" data-scope-btn="department">
              <i data-lucide="building-2"></i> Department
            </button>
            <button type="button" class="hm-scope-btn" data-scope-btn="designation">
              <i data-lucide="id-card"></i> Designation
            </button>
            <button type="button" class="hm-scope-btn" data-scope-btn="branch">
              <i data-lucide="map-pin"></i> Branch
            </button>
          </div>
        </div>

        <!-- Scope items (shown when not 'all') -->
        <div class="hm-scope-items-wrap" data-scope-select-wrap hidden>
          <div class="hm-scope-items" data-scope-items>
            <div class="hm-list-note hm-list-note--compact">Loading...</div>
          </div>
        </div>

        <!-- Options row -->
        <div class="hm-ann-options">
          <label class="hm-toggle-wrap">
            <input type="checkbox" data-ann-pin>
            <i data-lucide="pin"></i>
            <span>Pin to top</span>
          </label>
          <div class="hm-expiry-wrap">
            <i data-lucide="clock"></i>
            <span>Expires</span>
            <input type="date" class="hm-expiry-input" data-ann-expires>
          </div>
        </div>

        <!-- Submit -->
        <button type="button" class="hm-modal-submit" data-ann-submit>
          <i data-lucide="send"></i>
          Send Announcement
        </button>

      </div><!-- /hm-ann-modal-body -->
    </div><!-- /hm-ann-modal -->
  </div><!-- /data-ann-modal-backdrop -->
  <?php endif; ?>

</section>

<!-- ══════════════════════════════════════
     STYLES
══════════════════════════════════════ -->
<style>
  @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600&display=swap');

  /* ─────────────────────────────────────────────────────
     HRMS Messages — polished workspace UI
     Uses global HRMS variables only; scoped to .hm-page.
  ───────────────────────────────────────────────────── */
  .content:has(.hm-page) {
    overflow: hidden !important;
  }

  .hm-page,
  .hm-page *,
  .hm-page *::before,
  .hm-page *::after {
    box-sizing: border-box;
  }

  .hm-page [hidden] {
    display: none !important;
  }

  .hm-page {
    --hm-primary: var(--ems-primary);
    --hm-primary-dark: var(--ems-primary-dark);
    --hm-primary-soft: var(--ems-primary-soft);
    --hm-primary-grad: var(--ems-primary-gradient);
    --hm-surface: var(--ems-surface);
    --hm-surface-soft: var(--ems-surface-soft);
    --hm-control: var(--ems-control-bg);
    --hm-control-hover: var(--ems-control-hover-bg);
    --hm-text: var(--ems-text);
    --hm-text-deep: var(--ems-text-deep);
    --hm-muted: var(--ems-muted);
    --hm-muted-2: var(--ems-muted-2);
    --hm-border: var(--ems-border-card);
    --hm-border-light: var(--ems-border-light);
    --hm-border-ctrl: var(--ems-border-control);
    --hm-border-hover: var(--ems-border-control-hover);
    --hm-border-focus: var(--ems-border-focus);
    --hm-shadow: var(--ems-shadow-card);
    --hm-shadow-hover: var(--ems-shadow-card-hover);
    --hm-radius-chip: 5px;
    --hm-radius-control: 6px;
    --hm-radius-card: 8px;
    --hm-radius-media: 8px;
    --hm-radius-round: 999px;
    --hm-orange: var(--ems-orange);
    --hm-blue: var(--ems-blue);
    --hm-purple: var(--ems-purple);
    --hm-red: var(--ems-red);
    --hm-green: var(--ems-green);
    --hm-ann-soft: color-mix(in srgb, var(--ems-orange) 12%, transparent);
    --hm-ann-border: color-mix(in srgb, var(--ems-orange) 24%, transparent);
    --hm-soft-shadow: 0 18px 48px color-mix(in srgb, var(--hm-text-deep) 8%, transparent);

    width: 100%;
    height: auto;
    min-height: 0;
    flex: 1 1 auto;
    padding: 10px 12px 0;
    display: flex;
    flex-direction: column;
    color: var(--hm-text);
    font-family: 'Outfit', var(--ems-font, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif);
    overflow: hidden;
  }

  body[data-theme="dark"] .hm-page {
    --hm-soft-shadow: 0 20px 48px color-mix(in srgb, var(--hm-text-deep) 18%, transparent);
    --hm-ann-soft: color-mix(in srgb, var(--ems-orange) 16%, transparent);
    --hm-ann-border: color-mix(in srgb, var(--ems-orange) 30%, transparent);
  }

  /* ─── Main premium shell ─── */
  .hm-layout {
    flex: 1 1 auto;
    min-height: 0;
    display: grid;
    grid-template-columns: minmax(280px, 352px) minmax(0, 1fr);
    overflow: hidden;
    background: var(--hm-surface);
    border: 1px solid var(--hm-border);
    border-radius: var(--hm-radius-card);
    box-shadow: none;
  }

  /* ─── Left panel ─── */
  .hm-sidebar {
    min-width: 0;
    min-height: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    background:
      linear-gradient(180deg, var(--hm-surface), var(--hm-surface-soft));
    border-right: 1px solid var(--hm-border-light);
  }

  .hm-sidebar-head {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 14px 10px;
  }

  .hm-search-box {
    flex: 1;
    min-width: 0;
    height: 44px;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0 13px;
    border: 1px solid var(--hm-border-ctrl);
    border-radius: var(--hm-radius-card);
    background: var(--hm-control);
    color: var(--hm-muted);
    cursor: text;
    transition: background .16s ease, border-color .16s ease, box-shadow .16s ease, transform .16s ease;
  }

  .hm-search-box:hover {
    background: var(--hm-surface);
    border-color: var(--hm-border-hover);
  }

  .hm-search-box:focus-within {
    background: var(--hm-surface);
    border-color: var(--hm-border-focus);
    box-shadow: 0 0 0 4px var(--hm-primary-soft);
    transform: translateY(-1px);
  }

  .hm-search-box svg {
    width: 17px;
    height: 17px;
    flex: 0 0 auto;
    stroke-width: 2.2;
    color: var(--hm-muted);
  }

  .hm-search-box input {
    flex: 1;
    min-width: 0;
    width: 100%;
    height: 100%;
    border: 0 !important;
    outline: 0 !important;
    box-shadow: none !important;
    background: transparent;
    color: var(--hm-text-deep);
    font-size: 13.5px;
    font-weight: 550;
  }

  .hm-search-box input:focus,
  .hm-search-box input:focus-visible,
  .hm-search-box input:active {
    border: 0 !important;
    outline: 0 !important;
    box-shadow: none !important;
    background: transparent !important;
  }

  .hm-search-box input::placeholder {
    color: var(--hm-muted);
    font-weight: 550;
  }

  .hm-compose-btn,
  .hm-icon-btn,
  .hm-composer-attach,
  .hm-emoji-btn {
    flex: 0 0 auto;
    border: 1px solid var(--hm-border-ctrl);
    background: var(--hm-surface);
    color: var(--hm-muted);
    cursor: pointer;
    transition: background .16s ease, border-color .16s ease, color .16s ease, transform .16s ease, box-shadow .16s ease;
        display: flex;
    justify-content: center;
    align-items: center;
  }

  .hm-compose-btn {
    width: 44px;
    height: 44px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: var(--hm-radius-card);
  }

  .hm-compose-btn:hover,
  .hm-icon-btn:hover,
  .hm-composer-attach:hover,
  .hm-emoji-btn:hover {
    background: var(--hm-primary-soft);
    border-color: var(--hm-border-focus);
    color: var(--hm-primary);
    transform: translateY(-1px);
  }

  .hm-compose-btn svg,
  .hm-icon-btn svg,
  .hm-composer-attach svg,
  .hm-emoji-btn svg {
    width: 17px;
    height: 17px;
    stroke-width: 2.15;
  }

  .hm-page button:focus-visible,
  .hm-page input:focus-visible,
  .hm-page textarea:focus-visible {
    outline: 0 !important;
    box-shadow: none !important;
  }

  /* ─── Tabs ─── */
  .hm-tabs {
    flex: 0 0 auto;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    padding: 0 14px 14px;
    border-bottom: 1px solid var(--hm-border-light);
  }

  .hm-tab {
    min-width: 0;
    height: 42px;
    padding: 0 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    border: 1px solid transparent;
    border-radius: var(--hm-radius-card);
    background: transparent;
    color: var(--hm-muted);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background .16s ease, border-color .16s ease, color .16s ease, transform .16s ease;
  }

  .hm-tab:hover {
    color: var(--hm-text-deep);
    background: var(--hm-control-hover);
  }

  .hm-tab.active {
    color: var(--hm-primary);
    background: var(--hm-primary-soft);
    border-color: color-mix(in srgb, var(--hm-primary) 20%, transparent);
  }

  .hm-tab[data-tab="announcements"].active {
    color: var(--hm-orange);
    background: var(--hm-ann-soft);
    border-color: var(--hm-ann-border);
  }

  .hm-tab-badge {
    display: none;
    min-width: 18px;
    height: 18px;
    padding: 0 6px;
    align-items: center;
    justify-content: center;
    border-radius: var(--hm-radius-chip);
    background: var(--hm-primary);
    color: var(--hm-surface);
    font-size: 10px;
    font-weight: 600;
    line-height: 1;
  }

  .hm-tab-badge:not(:empty) {
    display: inline-flex;
  }

  .hm-tab-badge--ann {
    background: var(--hm-orange);
  }

  /* ─── Lists ─── */
  .hm-thread-list,
  .hm-ann-list {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 12px 10px 12px;
    scrollbar-width: thin;
    scrollbar-color: color-mix(in srgb, var(--hm-muted-2) 34%, transparent) transparent;
  }

  .hm-thread-list::-webkit-scrollbar,
  .hm-ann-list::-webkit-scrollbar,
  .hm-messages::-webkit-scrollbar,
  .hm-ann-viewer-body::-webkit-scrollbar,
  .hm-modal-body::-webkit-scrollbar,
  .hm-user-results::-webkit-scrollbar,
  .hm-ann-modal-body::-webkit-scrollbar,
  .hm-scope-items::-webkit-scrollbar {
    width: 5px;
    height: 5px;
  }

  .hm-thread-list::-webkit-scrollbar-track,
  .hm-ann-list::-webkit-scrollbar-track,
  .hm-messages::-webkit-scrollbar-track,
  .hm-ann-viewer-body::-webkit-scrollbar-track,
  .hm-modal-body::-webkit-scrollbar-track,
  .hm-user-results::-webkit-scrollbar-track,
  .hm-ann-modal-body::-webkit-scrollbar-track,
  .hm-scope-items::-webkit-scrollbar-track {
    background: transparent;
  }

  .hm-thread-list::-webkit-scrollbar-thumb,
  .hm-ann-list::-webkit-scrollbar-thumb,
  .hm-messages::-webkit-scrollbar-thumb,
  .hm-ann-viewer-body::-webkit-scrollbar-thumb,
  .hm-modal-body::-webkit-scrollbar-thumb,
  .hm-user-results::-webkit-scrollbar-thumb,
  .hm-ann-modal-body::-webkit-scrollbar-thumb,
  .hm-scope-items::-webkit-scrollbar-thumb {
    border-radius: var(--hm-radius-round);
    background: color-mix(in srgb, var(--hm-muted-2) 35%, transparent);
  }

  .hm-thread-list::-webkit-scrollbar-button,
  .hm-ann-list::-webkit-scrollbar-button,
  .hm-messages::-webkit-scrollbar-button,
  .hm-ann-viewer-body::-webkit-scrollbar-button,
  .hm-modal-body::-webkit-scrollbar-button,
  .hm-user-results::-webkit-scrollbar-button,
  .hm-ann-modal-body::-webkit-scrollbar-button,
  .hm-scope-items::-webkit-scrollbar-button {
    width: 0 !important;
    height: 0 !important;
    display: none !important;
  }

  .hm-thread-item,
  .hm-ann-item {
    width: 100%;
    border: 1px solid transparent;
    border-radius: var(--hm-radius-card);
    background: transparent;
    color: var(--hm-text);
    text-align: left;
    cursor: pointer;
    transition: background .16s ease, border-color .16s ease, transform .16s ease, box-shadow .16s ease;
  }

  .hm-thread-item {
    display: grid;
    grid-template-columns: 48px minmax(0, 1fr) auto;
    align-items: center;
    gap: 11px;
    padding: 10px 9px;
  }

  .hm-ann-item {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    padding: 11px 10px;
  }

  .hm-thread-item:hover,
  .hm-ann-item:hover {
    background: var(--hm-control);
    border-color: var(--hm-border-light);
    transform: translateY(-1px);
  }

  .hm-thread-item.active {
    background: var(--hm-primary-soft);
    border-color: color-mix(in srgb, var(--hm-primary) 20%, transparent);
    box-shadow: 0 10px 24px color-mix(in srgb, var(--hm-primary) 8%, transparent);
  }

  .hm-ann-item.active {
    background: var(--hm-ann-soft);
    border-color: var(--hm-ann-border);
    box-shadow: 0 10px 24px color-mix(in srgb, var(--hm-orange) 8%, transparent);
  }

  .hm-thread-avatar,
  .hm-user-avatar,
  .hm-chat-avatar,
  .hm-msg-avatar {
    position: relative;
    display: grid;
    place-items: center;
    flex: 0 0 auto;
    overflow: hidden;
    background: var(--hm-primary-grad);
    color: var(--hm-surface);
    font-weight: 600;
    letter-spacing: -0.02em;
  }

  .hm-thread-avatar {
    width: 48px;
    height: 48px;
    border-radius: var(--hm-radius-card);
    font-size: 14px;
  }

  .hm-thread-avatar .hm-online-dot {
    position: absolute;
    right: -1px;
    bottom: -1px;
    width: 12px;
    height: 12px;
    border-radius: var(--hm-radius-round);
    border: 2px solid var(--hm-surface);
    background: var(--hm-green);
  }

  .hm-thread-body,
  .hm-ann-item-body {
    min-width: 0;
  }

  .hm-thread-name,
  .hm-user-name {
    overflow: hidden;
    color: var(--hm-text-deep);
    font-size: 13.5px;
    font-weight: 600;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .hm-thread-meta,
  .hm-thread-preview,
  .hm-user-meta,
  .hm-ann-item-preview,
  .hm-ann-item-time,
  .hm-thread-time {
    overflow: hidden;
    color: var(--hm-muted);
    font-weight: 550;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .hm-thread-meta,
  .hm-user-meta {
    margin-top: 2px;
    font-size: 11.5px;
  }

  .hm-thread-preview,
  .hm-ann-item-preview {
    margin-top: 4px;
    font-size: 12px;
  }

  .hm-thread-side {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 6px;
    flex: 0 0 auto;
  }

  .hm-thread-time,
  .hm-ann-item-time {
    font-size: 11px;
  }

  .hm-unread-badge {
    min-width: 20px;
    height: 20px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 6px;
    border-radius: var(--hm-radius-chip);
    background: var(--hm-primary);
    color: var(--hm-surface);
    font-size: 11px;
    font-weight: 600;
  }

  .hm-ann-item-icon {
    width: 42px;
    height: 42px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 auto;
    border-radius: var(--hm-radius-card);
    background: var(--hm-ann-soft);
    color: var(--hm-orange);
  }

  .hm-ann-item-icon svg {
    width: 18px;
    height: 18px;
    stroke-width: 2.1;
  }

  .hm-ann-item-top {
    min-width: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
  }

  .hm-ann-item-title {
    min-width: 0;
    overflow: hidden;
    color: var(--hm-text-deep);
    font-size: 13px;
    font-weight: 600;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .hm-ann-item.unread .hm-ann-item-title {
    color: var(--hm-text-deep);
    font-weight: 600;
  }

  .hm-ann-item-meta {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 4px;
  }

  .hm-ann-scope-label,
  .hm-ann-pin-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    max-width: 100%;
    height: 22px;
    padding: 0 8px;
    border-radius: var(--hm-radius-chip);
    font-size: 10.5px;
    font-weight: 600;
  }

  .hm-ann-scope-label {
    background: var(--hm-ann-soft);
    color: var(--hm-orange);
  }

  .hm-ann-pin-badge {
    background: var(--hm-primary-soft);
    color: var(--hm-primary);
  }

  .hm-ann-pin-badge svg {
    width: 11px;
    height: 11px;
  }

  .hm-ann-unread-dot {
    width: 7px;
    height: 7px;
    border-radius: var(--hm-radius-round);
    background: var(--hm-primary);
  }

  .hm-sidebar-footer {
    flex: 0 0 auto;
    padding: 12px 14px 14px;
    border-top: 1px solid var(--hm-border-light);
    background: color-mix(in srgb, var(--hm-surface) 90%, var(--hm-orange) 10%);
  }

  .hm-new-ann-btn {
    width: 100%;
    height: 42px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: 1px solid var(--hm-ann-border);
    border-radius: var(--hm-radius-card);
    background: var(--hm-ann-soft);
    color: var(--hm-orange);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background .16s ease, border-color .16s ease, transform .16s ease;
  }

  .hm-new-ann-btn:hover {
    background: color-mix(in srgb, var(--hm-orange) 16%, transparent);
    transform: translateY(-1px);
  }

  .hm-new-ann-btn svg {
    width: 16px;
    height: 16px;
  }

  /* ─── Right panel ─── */
  .hm-chat-panel {
    min-width: 0;
    min-height: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    background:
      radial-gradient(circle at 78% 18%, color-mix(in srgb, var(--hm-primary) 9%, transparent), transparent 36%),
      radial-gradient(circle at 14% 82%, color-mix(in srgb, var(--hm-blue) 8%, transparent), transparent 32%),
      var(--hm-surface-soft);
  }

  .hm-empty-state {
    flex: 1 1 auto;
    min-height: 0;
    display: grid;
    place-items: center;
    align-content: center;
    gap: 14px;
    padding: 34px;
    text-align: center;
  }

  .hm-empty-icon {
    width: 84px;
    height: 84px;
    display: grid;
    place-items: center;
    margin: 0 auto;
    border: 1px solid color-mix(in srgb, var(--hm-primary) 16%, transparent);
    border-radius: var(--hm-radius-card);
    background:
      radial-gradient(circle at 28% 24%, color-mix(in srgb, var(--hm-primary) 20%, transparent), transparent 34%),
      var(--hm-primary-soft);
    color: var(--hm-primary);
    box-shadow: 0 14px 30px color-mix(in srgb, var(--hm-primary) 10%, transparent);
  }

  .hm-empty-icon svg {
    width: 36px;
    height: 36px;
    stroke-width: 1.75;
  }

  .hm-empty-state h2 {
    margin: 0;
    color: var(--hm-text-deep);
    font-size: clamp(21px, 2vw, 28px);
    font-weight: 600;
    letter-spacing: -0.035em;
  }

  .hm-empty-state p {
    max-width: 430px;
    margin: 0;
    color: var(--hm-muted);
    font-size: 13.5px;
    font-weight: 550;
    line-height: 1.65;
  }

  .hm-chat-shell,
  .hm-ann-viewer {
    position: relative;
    flex: 1 1 auto;
    min-height: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
  }

  .hm-chat-header,
  .hm-ann-viewer-header {
    flex: 0 0 auto;
    border-bottom: 1px solid var(--hm-border-light);
    background: color-mix(in srgb, var(--hm-surface) 88%, transparent);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
  }

  .hm-chat-header {
    height: 72px;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 18px;
  }

  .hm-back-btn {
    display: none;
  }

  .hm-chat-avatar {
    width: 48px;
    height: 48px;
    border-radius: var(--hm-radius-card);
    font-size: 14px;
  }

  .hm-chat-info {
    min-width: 0;
    flex: 1;
  }

  .hm-chat-info strong {
    display: block;
    overflow: hidden;
    color: var(--hm-text-deep);
    font-size: 15px;
    font-weight: 600;
    letter-spacing: -0.02em;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .hm-chat-info span {
    display: block;
    margin-top: 3px;
    overflow: hidden;
    color: var(--hm-muted);
    font-size: 12px;
    font-weight: 550;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .hm-chat-header-actions {
    display: flex;
    align-items: center;
    gap: 7px;
    flex: 0 0 auto;
  }

  .hm-icon-btn {
    width: 36px;
    height: 36px;
    border-radius: var(--hm-radius-control);
  }

  .hm-messages,
  .hm-ann-viewer-body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    overflow-x: hidden;
    scrollbar-width: thin;
    scrollbar-color: color-mix(in srgb, var(--hm-muted-2) 34%, transparent) transparent;
  }

  .hm-messages {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 22px 22px 18px;
  }

  .hm-messages > :first-child {
    margin-top: auto;
  }

  .hm-msg-row {
    max-width: min(76%, 690px);
    display: flex;
    align-items: flex-end;
    gap: 9px;
  }

  .hm-msg-row.mine {
    margin-left: auto;
    flex-direction: row-reverse;
  }

  .hm-msg-avatar {
    width: 32px;
    height: 32px;
    border-radius: var(--hm-radius-card);
    font-size: 11px;
  }

  .hm-bubble {
    min-width: 0;
    max-width: 100%;
  }

  .hm-plain-bubble {
    padding: 11px 14px;
    border: 1px solid var(--hm-border-light);
    border-radius: var(--hm-radius-card) var(--hm-radius-card) var(--hm-radius-card) var(--hm-radius-control);
    background: var(--hm-surface);
    color: var(--hm-text);
    box-shadow: 0 6px 18px color-mix(in srgb, var(--hm-text-deep) 4%, transparent);
  }

  .hm-msg-row.mine .hm-plain-bubble {
    border-color: transparent;
    border-radius: var(--hm-radius-card) var(--hm-radius-card) var(--hm-radius-control) var(--hm-radius-card);
    background: var(--hm-primary-grad);
    color: var(--hm-surface);
  }

  .hm-bubble-body {
    font-size: 13.5px;
    font-weight: 550;
    line-height: 1.55;
    white-space: pre-wrap;
    word-break: break-word;
  }

  .hm-bubble-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 5px;
    margin-top: 6px;
  }

  .hm-bubble-sender {
    margin-right: auto;
    color: var(--hm-muted);
    font-size: 11.5px;
    font-weight: 600;
  }

  .hm-msg-row.mine .hm-bubble-sender {
    display: none;
  }

  .hm-bubble-time {
    color: var(--hm-muted);
    font-size: 10.5px;
    font-weight: 550;
  }

  .hm-msg-row.mine .hm-bubble-time {
    color: color-mix(in srgb, var(--hm-surface) 76%, transparent);
  }

  .hm-bubble-ticks {
    display: inline-flex;
    gap: 1px;
  }

  .hm-bubble-ticks svg {
    width: 14px;
    height: 14px;
    color: color-mix(in srgb, var(--hm-surface) 76%, transparent);
  }

  /* Attachments */
  .hm-request-card {
    min-width: 260px;
    max-width: 410px;
    overflow: hidden;
    border: 1px solid var(--hm-border);
    border-radius: var(--hm-radius-card);
    background: var(--hm-surface);
    box-shadow: var(--hm-shadow);
  }

  .hm-request-card-header,
  .hm-request-card-body {
    padding: 12px 14px;
  }

  .hm-request-card-header {
    display: flex;
    align-items: center;
    gap: 10px;
    border-bottom: 1px solid var(--hm-border-light);
  }

  .hm-rc-icon {
    width: 34px;
    height: 34px;
    display: grid;
    place-items: center;
    border-radius: var(--hm-radius-card);
    background: color-mix(in srgb, var(--hm-blue) 14%, transparent);
    color: var(--hm-blue);
  }

  .hm-rc-title {
    color: var(--hm-text-deep);
    font-size: 13.5px;
    font-weight: 600;
  }

  .hm-request-card-body {
    display: flex;
    flex-direction: column;
    gap: 7px;
  }

  .hm-rc-attachment {
    display: flex;
    align-items: center;
    gap: 9px;
    min-width: 0;
    padding: 9px 10px;
    border: 1px solid var(--hm-border-light);
    border-radius: var(--hm-radius-card);
    background: var(--hm-control);
    color: inherit;
    text-decoration: none;
    transition: background .14s ease, transform .14s ease;
  }

  .hm-rc-attachment:hover {
    background: var(--hm-control-hover);
    transform: translateY(-1px);
  }

  .hm-rc-attachment svg {
    width: 16px;
    height: 16px;
    flex: 0 0 auto;
    color: var(--hm-blue);
  }

  .hm-rc-image-link {
    display: block;
    overflow: hidden;
    border: 1px solid var(--hm-border-light);
    border-radius: var(--hm-radius-card);
    background: var(--hm-control);
    color: inherit;
    text-decoration: none;
  }

  .hm-rc-image-preview {
    display: block;
    width: 100%;
    max-height: 260px;
    object-fit: contain;
    background: var(--hm-control);
  }

  .hm-rc-image-meta {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
    padding: 8px 10px;
    border-top: 1px solid var(--hm-border-light);
  }

  .hm-rc-att-name {
    flex: 1;
    min-width: 0;
    overflow: hidden;
    color: var(--hm-text-deep);
    font-size: 12.5px;
    font-weight: 600;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .hm-rc-att-size {
    flex: 0 0 auto;
    color: var(--hm-muted);
    font-size: 11px;
    font-weight: 550;
  }

  .hm-rc-att-dl {
    width: 28px;
    height: 28px;
    display: grid;
    place-items: center;
    flex: 0 0 auto;
    border: 1px solid var(--hm-border-ctrl);
    border-radius: var(--hm-radius-control);
    background: var(--hm-surface);
    color: var(--hm-blue);
  }

  /* Composer */
  .hm-composer-wrap {
    position: relative;
    flex: 0 0 auto;
    padding: 12px 16px 14px;
    border-top: 1px solid var(--hm-border-light);
    background: color-mix(in srgb, var(--hm-surface) 92%, transparent);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
  }

  .hm-composer {
    min-height: 48px;
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 6px;
    border: 1px solid var(--hm-border-light);
    border-radius: var(--hm-radius-card);
    background: var(--hm-surface);
    box-shadow: 0 8px 24px color-mix(in srgb, var(--hm-text-deep) 5%, transparent);
  }

  .hm-composer-attach,
  .hm-emoji-btn {
    width: 38px;
    height: 38px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: var(--hm-radius-card);
  }

  .hm-composer-type-wrap {
    flex: 0 0 auto;
  }

  .hm-composer-input {
    flex: 1;
    min-width: 0;
    height: 38px;
    padding: 0 12px;
    border: 0 !important;
    outline: 0 !important;
    box-shadow: none !important;
    border-radius: var(--hm-radius-card);
    background: transparent;
    color: var(--hm-text-deep);
    font-size: 13.5px;
    font-weight: 550;
  }

  .hm-composer-input:focus,
  .hm-composer-input:focus-visible {
    border: 0 !important;
    outline: 0 !important;
    box-shadow: none !important;
    background: transparent;
  }

  .hm-composer-input::placeholder {
    color: var(--hm-muted);
  }

  .hm-send-btn {
    width: 40px;
    height: 40px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 auto;
    border: 0;
    border-radius: var(--hm-radius-card);
    background: var(--hm-primary-grad);
    color: var(--hm-surface);
    cursor: pointer;
    transition: filter .15s ease, transform .15s ease;
  }

  .hm-send-btn:hover {
    filter: brightness(1.08);
    transform: translateY(-1px);
  }

  .hm-send-btn:disabled {
    opacity: .55;
    cursor: not-allowed;
    transform: none;
  }

  .hm-file-preview {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 10px;
  }

  .hm-file-chip {
    max-width: 260px;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 10px;
    border: 1px solid var(--hm-border-light);
    border-radius: var(--hm-radius-chip);
    background: var(--hm-control);
    color: var(--hm-text-deep);
    font-size: 12px;
    font-weight: 550;
  }

  .hm-file-chip i {
    width: 14px;
    height: 14px;
    color: var(--hm-blue);
  }

  .hm-file-chip-name {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .hm-file-chip-size {
    flex: 0 0 auto;
    color: var(--hm-muted);
    font-size: 11px;
  }

  .hm-file-remove {
    padding: 0 2px;
    border: 0;
    background: transparent;
    color: var(--hm-muted);
    cursor: pointer;
    font-weight: 600;
    line-height: 1;
  }

  .hm-file-remove:hover {
    color: var(--hm-red);
  }

  .hm-emoji-panel {
    position: absolute;
    right: 66px;
    bottom: 76px;
    z-index: 20;
    width: 244px;
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 7px;
    padding: 12px;
    border: 1px solid var(--hm-border);
    border-radius: var(--hm-radius-card);
    background: var(--hm-surface);
    box-shadow: 0 20px 48px color-mix(in srgb, var(--hm-text-deep) 18%, transparent);
  }

  .hm-emoji-panel button {
    width: 30px;
    height: 30px;
    border: 0;
    border-radius: var(--hm-radius-control);
    background: var(--hm-control);
    cursor: pointer;
    font-size: 17px;
    transition: background .14s ease, transform .14s ease;
  }

  .hm-emoji-panel button:hover {
    background: var(--hm-control-hover);
    transform: translateY(-1px);
  }

  .hm-readonly-bar {
    flex: 0 0 auto;
    margin: 12px 16px;
    padding: 12px 14px;
    border: 1px solid var(--hm-border-light);
    border-radius: var(--hm-radius-card);
    background: var(--hm-control);
    color: var(--hm-muted);
    font-size: 13px;
    font-weight: 550;
  }

  /* Announcement viewer */
  .hm-ann-viewer {
    background:
      radial-gradient(circle at 72% 12%, color-mix(in srgb, var(--hm-orange) 10%, transparent), transparent 34%),
      var(--hm-surface-soft);
  }

  .hm-ann-viewer-header {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 22px 22px 18px;
  }

  .hm-ann-viewer-icon {
    width: 50px;
    height: 50px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 auto;
    border: 1px solid var(--hm-ann-border);
    border-radius: var(--hm-radius-card);
    background: var(--hm-ann-soft);
    color: var(--hm-orange);
  }

  .hm-ann-viewer-icon svg {
    width: 22px;
    height: 22px;
    stroke-width: 1.9;
  }

  .hm-ann-viewer-info {
    min-width: 0;
    flex: 1;
  }

  .hm-ann-viewer-title {
    margin: 0 0 7px;
    color: var(--hm-text-deep);
    font-size: 19px;
    font-weight: 600;
    letter-spacing: -0.025em;
    line-height: 1.3;
    word-break: break-word;
  }

  .hm-ann-viewer-badges {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 7px;
    margin-bottom: 7px;
  }

  .hm-ann-viewer-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 24px;
    padding: 0 10px;
    border-radius: var(--hm-radius-round);
    font-size: 11.5px;
    font-weight: 600;
  }

  .hm-ann-viewer-badge.scope {
    background: var(--hm-ann-soft);
    color: var(--hm-orange);
  }

  .hm-ann-viewer-badge.pinned {
    background: var(--hm-primary-soft);
    color: var(--hm-primary);
  }

  .hm-ann-viewer-badge svg {
    width: 12px;
    height: 12px;
  }

  .hm-ann-viewer-meta {
    color: var(--hm-muted);
    font-size: 12.5px;
    font-weight: 550;
    line-height: 1.5;
  }

  .hm-ann-viewer-body {
    padding: 26px 30px;
  }

  .hm-ann-viewer-body-text {
    margin: 0;
    color: var(--hm-text);
    font-size: 14.5px;
    font-weight: 550;
    line-height: 1.75;
    white-space: pre-wrap;
    word-break: break-word;
  }

  .hm-ann-viewer-footer {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    padding: 13px 24px;
    border-top: 1px solid var(--hm-border-light);
    background: var(--hm-surface);
  }

  .hm-ann-stat {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: var(--hm-muted);
    font-size: 12.5px;
    font-weight: 550;
  }

  .hm-ann-stat svg {
    width: 14px;
    height: 14px;
    color: var(--hm-primary);
  }

  .hm-ann-stat strong {
    color: var(--hm-text-deep);
    font-weight: 600;
  }

  /* Modals */
  .hm-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: grid;
    place-items: center;
    padding: 20px;
    background: color-mix(in srgb, var(--hm-text-deep) 42%, transparent);
    backdrop-filter: blur(5px);
  }

  body[data-theme="dark"] .hm-modal-backdrop {
    background: color-mix(in srgb, var(--hm-text-deep) 56%, transparent);
  }

  .hm-modal {
    width: min(100%, 560px);
    max-height: min(82vh, 720px);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid var(--hm-border);
    border-radius: var(--hm-radius-card);
    background: var(--hm-surface);
    box-shadow: 0 26px 70px color-mix(in srgb, var(--hm-text-deep) 22%, transparent);
  }

  .hm-ann-modal {
    width: min(100%, 540px);
  }

  .hm-modal-header {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 17px 18px 14px;
    border-bottom: 1px solid var(--hm-border-light);
  }

  .hm-modal-header strong {
    min-width: 0;
    flex: 1;
    color: var(--hm-text-deep);
    font-size: 16px;
    font-weight: 600;
    letter-spacing: -0.02em;
  }

  .hm-modal-header-icon {
    width: 34px;
    height: 34px;
    display: grid;
    place-items: center;
    flex: 0 0 auto;
    border-radius: var(--hm-radius-control);
    background: var(--hm-ann-soft);
    color: var(--hm-orange);
  }

  .hm-modal-body {
    flex: 1 1 auto;
    min-height: 0;
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 14px;
    overflow: hidden;
  }

  .hm-ann-modal-body {
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: color-mix(in srgb, var(--hm-muted-2) 34%, transparent) transparent;
  }

  .hm-modal-search {
    flex: 0 0 auto;
    margin: 0;
  }

  .hm-user-results {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: color-mix(in srgb, var(--hm-muted-2) 34%, transparent) transparent;
  }

  .hm-user-item {
    width: 100%;
    display: grid;
    grid-template-columns: 44px minmax(0, 1fr) auto;
    align-items: center;
    gap: 11px;
    padding: 10px;
    border: 1px solid transparent;
    border-radius: var(--hm-radius-card);
    background: transparent;
    color: var(--hm-text);
    text-align: left;
    cursor: pointer;
    transition: background .15s ease, border-color .15s ease, transform .15s ease;
  }

  .hm-user-item:hover {
    background: var(--hm-control);
    border-color: var(--hm-border-light);
    transform: translateY(-1px);
  }

  .hm-user-avatar {
    width: 44px;
    height: 44px;
    border-radius: var(--hm-radius-card);
    font-size: 14px;
  }

  .hm-user-chat-btn {
    height: 34px;
    padding: 0 13px;
    border: 0;
    border-radius: var(--hm-radius-control);
    background: var(--hm-primary-grad);
    color: var(--hm-surface);
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: filter .15s ease, transform .15s ease;
  }

  .hm-user-chat-btn:hover {
    filter: brightness(1.08);
    transform: translateY(-1px);
  }

  .hm-compose-tabs {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 7px;
    padding: 4px;
    border: 1px solid var(--hm-border-light);
    border-radius: var(--hm-radius-card);
    background: var(--hm-control);
  }

  .hm-compose-tab {
    min-height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    border: 1px solid transparent;
    border-radius: var(--hm-radius-control);
    background: transparent;
    color: var(--hm-muted);
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
  }

  .hm-compose-tab.active {
    background: var(--hm-surface);
    border-color: var(--hm-border-light);
    color: var(--hm-text-deep);
    box-shadow: var(--hm-shadow);
  }

  .hm-compose-tab svg {
    width: 15px;
    height: 15px;
  }

  .hm-group-panel {
    display: grid;
    gap: 10px;
  }

  .hm-modal-field span,
  .hm-selected-label {
    display: block;
    margin-bottom: 6px;
    color: var(--hm-muted);
    font-size: 11.5px;
    font-weight: 600;
    letter-spacing: .025em;
    text-transform: uppercase;
  }

  .hm-selected-members {
    min-height: 38px;
    max-height: 92px;
    overflow-y: auto;
    display: flex;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 7px;
    padding: 8px;
    border: 1px solid var(--hm-border-light);
    border-radius: var(--hm-radius-card);
    background: var(--hm-control);
    scrollbar-width: thin;
    scrollbar-color: color-mix(in srgb, var(--hm-muted-2) 34%, transparent) transparent;
  }

  .hm-selected-empty {
    color: var(--hm-muted);
    font-size: 12.5px;
    font-weight: 550;
    line-height: 20px;
  }

  .hm-selected-chip {
    min-height: 24px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 7px;
    border: 1px solid var(--hm-border-light);
    border-radius: var(--hm-radius-chip);
    background: var(--hm-surface);
    color: var(--hm-text-deep);
    font-size: 11.5px;
    font-weight: 600;
  }

  .hm-selected-chip button {
    width: 18px;
    height: 18px;
    border: 0;
    border-radius: var(--hm-radius-chip);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--hm-control-hover);
    color: var(--hm-muted);
    cursor: pointer;
  }

  .hm-user-item.is-selected {
    background: var(--hm-primary-soft);
    border-color: color-mix(in srgb, var(--hm-primary) 24%, transparent);
  }

  .hm-user-chat-btn.is-secondary {
    border: 1px solid var(--hm-border-ctrl);
    background: var(--hm-surface);
    color: var(--hm-text-deep);
  }

  .hm-group-actions {
    flex: 0 0 auto;
  }

  .hm-group-avatar {
    display: grid;
    place-items: center;
    background: var(--hm-primary-soft) !important;
    color: var(--hm-primary) !important;
  }

  .hm-bubble-read {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    color: var(--hm-muted);
    font-size: 10.5px;
    font-weight: 600;
    line-height: 1;
  }

  .hm-msg-row.mine .hm-bubble-read {
    color: color-mix(in srgb, var(--hm-surface) 82%, transparent);
  }

  .hm-bubble-read.is-read {
    color: var(--hm-green);
  }

  .hm-msg-row.mine .hm-bubble-read.is-read {
    color: color-mix(in srgb, var(--hm-surface) 92%, transparent);
  }

  .hm-bubble-read svg {
    width: 13px;
    height: 13px;
  }

  .hm-modal-field {
    margin: 0 0 2px;
  }

  .hm-modal-field label {
    display: block;
    margin: 0 0 6px;
    color: var(--hm-muted);
    font-size: 11.5px;
    font-weight: 600;
    letter-spacing: .025em;
    text-transform: uppercase;
  }

  .hm-modal-input,
  .hm-modal-textarea,
  .hm-expiry-input {
    width: 100%;
    border: 1px solid var(--hm-border-ctrl);
    outline: 0 !important;
    border-radius: var(--hm-radius-card);
    background: var(--hm-control);
    color: var(--hm-text-deep);
    font-family: 'Outfit', var(--ems-font, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif);
    font-size: 13.5px;
    font-weight: 550;
    transition: background .15s ease, border-color .15s ease, box-shadow .15s ease;
  }

  .hm-modal-input {
    height: 42px;
    padding: 0 13px;
  }

  .hm-modal-textarea {
    min-height: 100px;
    padding: 12px 13px;
    resize: vertical;
    line-height: 1.55;
  }

  .hm-modal-input:focus,
  .hm-modal-input:focus-visible,
  .hm-modal-textarea:focus,
  .hm-modal-textarea:focus-visible,
  .hm-expiry-input:focus,
  .hm-expiry-input:focus-visible {
    background: var(--hm-surface);
    border-color: var(--hm-border-focus);
    outline: 0 !important;
    box-shadow: 0 0 0 4px var(--hm-primary-soft) !important;
  }

  .hm-modal-input::placeholder,
  .hm-modal-textarea::placeholder {
    color: var(--hm-muted);
  }

  .hm-scope-selector {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
  }

  .hm-scope-btn,
  .hm-scope-chip {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--hm-border-ctrl);
    background: var(--hm-control);
    color: var(--hm-muted);
    cursor: pointer;
    transition: background .15s ease, border-color .15s ease, color .15s ease, transform .15s ease;
  }

  .hm-scope-btn {
    height: 34px;
    gap: 6px;
    padding: 0 12px;
    border-radius: var(--hm-radius-control);
    font-size: 12.5px;
    font-weight: 600;
  }

  .hm-scope-btn:hover,
  .hm-scope-chip:hover {
    background: var(--hm-control-hover);
    color: var(--hm-text-deep);
    transform: translateY(-1px);
  }

  .hm-scope-btn.active,
  .hm-scope-chip.selected {
    background: var(--hm-primary-soft);
    border-color: color-mix(in srgb, var(--hm-primary) 22%, transparent);
    color: var(--hm-primary);
  }

  .hm-scope-btn svg {
    width: 14px;
    height: 14px;
  }

  .hm-scope-items-wrap {
    margin: 0;
    padding: 9px;
    border: 1px solid var(--hm-border-ctrl);
    border-radius: var(--hm-radius-card);
    background: var(--hm-surface);
  }

  .hm-scope-items {
    max-height: 144px;
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
    overflow-y: auto;
    scrollbar-width: thin;
  }

  .hm-scope-chip {
    min-height: 28px;
    padding: 0 11px;
    border-radius: var(--hm-radius-chip);
    font-size: 12px;
    font-weight: 600;
    user-select: none;
  }

  .hm-ann-options {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin: 2px 0 4px;
  }

  .hm-toggle-wrap,
  .hm-expiry-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--hm-muted);
    font-size: 12.5px;
    font-weight: 600;
  }

  .hm-toggle-wrap {
    cursor: pointer;
  }

  .hm-toggle-wrap input[type="checkbox"] {
    width: 15px;
    height: 15px;
    accent-color: var(--hm-primary);
  }

  .hm-toggle-wrap svg,
  .hm-expiry-wrap svg {
    width: 14px;
    height: 14px;
    color: var(--hm-primary);
  }

  .hm-expiry-wrap {
    flex: 1;
    min-width: 180px;
  }

  .hm-expiry-input {
    flex: 1;
    min-width: 0;
    height: 34px;
    padding: 0 10px;
    border-radius: var(--hm-radius-control);
    font-size: 12.5px;
  }

  .hm-modal-submit {
    width: 100%;
    height: 46px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: 0;
    border-radius: var(--hm-radius-card);
    background: var(--hm-primary-grad);
    color: var(--hm-surface);
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: filter .15s ease, transform .15s ease;
  }

  .hm-modal-submit:hover {
    filter: brightness(1.08);
    transform: translateY(-1px);
  }

  .hm-modal-submit:disabled {
    opacity: .55;
    cursor: not-allowed;
    transform: none;
  }

  .hm-list-note,
  .hm-list-error {
    margin: 7px 5px;
    padding: 12px 13px;
    border-radius: var(--hm-radius-card);
    font-size: 12.5px;
    font-weight: 550;
    line-height: 1.45;
  }

  .hm-list-note {
    border: 1px solid var(--hm-border-light);
    background: var(--hm-control);
    color: var(--hm-muted);
  }

  .hm-list-error {
    border: 1px solid color-mix(in srgb, var(--hm-red) 22%, transparent);
    background: color-mix(in srgb, var(--hm-red) 8%, transparent);
    color: var(--hm-red);
  }

  /* Avatar photos */
  .hm-thread-avatar img,
  .hm-user-avatar img,
  .hm-chat-avatar img,
  .hm-msg-avatar img {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: cover;
    border-radius: inherit;
  }

  .hm-thread-avatar.has-photo,
  .hm-user-avatar.has-photo,
  .hm-chat-avatar.has-photo,
  .hm-msg-avatar.has-photo {
    background: transparent;
    color: transparent;
  }

  .hm-thread-avatar.has-photo .hm-avatar-fallback,
  .hm-user-avatar.has-photo .hm-avatar-fallback,
  .hm-chat-avatar.has-photo .hm-avatar-fallback,
  .hm-msg-avatar.has-photo .hm-avatar-fallback {
    display: none;
  }


  .hm-list-note--compact {
    margin: 0;
    padding: 6px 8px;
  }

  .hm-bubble-body--spaced {
    margin-bottom: 8px;
  }

  .hm-bubble-footer--spaced {
    margin-top: 6px;
  }

  .hm-popup-overlay {
    position: fixed;
    inset: 0;
    z-index: 10000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 18px;
    background: color-mix(in srgb, var(--hm-text-deep) 34%, transparent);
  }

  .hm-popup {
    width: min(100%, 430px);
    max-height: min(78vh, 440px);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid var(--hm-border);
    border-radius: var(--hm-radius-card);
    background: var(--hm-surface);
    color: var(--hm-text);
    box-shadow: 0 18px 46px color-mix(in srgb, var(--hm-text-deep) 18%, transparent);
  }

  .hm-popup-head {
    display: grid;
    grid-template-columns: 38px minmax(0, 1fr) 34px;
    align-items: center;
    gap: 10px;
    padding: 14px 14px 12px;
    border-bottom: 1px solid var(--hm-border-light);
    background: var(--hm-surface);
  }

  .hm-popup-icon {
    width: 38px;
    height: 38px;
    display: grid;
    place-items: center;
    border-radius: var(--hm-radius-control);
    background: var(--hm-primary-soft);
    color: var(--hm-primary);
  }

  .hm-popup-icon svg {
    width: 18px;
    height: 18px;
  }

  .hm-popup.is-error .hm-popup-icon {
    background: var(--ems-red-soft);
    color: var(--hm-red);
  }

  .hm-popup.is-warning .hm-popup-icon {
    background: var(--ems-orange-soft);
    color: var(--hm-orange);
  }

  .hm-popup-title {
    min-width: 0;
    margin: 0;
    color: var(--hm-text-deep);
    font-size: 14px;
    font-weight: 600;
    line-height: 1.3;
  }

  .hm-popup-body {
    padding: 14px 16px 8px 62px;
    color: var(--hm-muted);
    font-size: 13px;
    font-weight: 500;
    line-height: 1.55;
    overflow-y: auto;
  }

  .hm-popup-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding: 0 16px 16px;
    background: var(--hm-surface);
  }

  .hm-popup-ok {
    min-width: 88px;
    height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--hm-primary);
    border-radius: var(--hm-radius-control);
    background: var(--hm-primary-grad);
    color: var(--hm-surface);
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
  }

  .hm-popup-ok:hover {
    filter: brightness(0.97);
  }

  @media (max-width: 560px) {
    .hm-popup-overlay {
      align-items: flex-end;
      padding: 14px;
    }

    .hm-popup {
      width: 100%;
      max-height: 72vh;
    }
  }

  @media (max-width: 1240px) {
    .hm-layout {
      grid-template-columns: minmax(280px, 330px) minmax(0, 1fr);
    }
  }

  @media (max-width: 920px) {
    .hm-page {
      height: calc(100vh - var(--ems-navbar-h, 78px) - 48px);
      padding: 8px;
    }

    .hm-layout {
      grid-template-columns: minmax(260px, 300px) minmax(0, 1fr);
      border-radius: var(--hm-radius-card);
    }
  }

  @media (max-width: 720px) {
    .content:has(.hm-page) {
      overflow: hidden !important;
    }

    .hm-page {
      height: calc(100vh - var(--ems-navbar-mobile-h, 72px) - 40px);
      min-height: 440px;
    }

    .hm-layout {
      grid-template-columns: 1fr;
    }

    .hm-chat-panel {
      display: none;
      position: absolute;
      inset: 0;
      z-index: 100;
    }

    .hm-page.chat-open .hm-sidebar {
      display: none;
    }

    .hm-page.chat-open .hm-chat-panel {
      display: flex;
      position: static;
    }

    .hm-back-btn,
    .hm-ann-viewer-header .hm-back-btn {
      display: inline-flex !important;
    }
  }

  @media (max-width: 480px) {
    .hm-sidebar-head {
      padding: 12px 12px 8px;
    }

    .hm-tabs {
      padding: 0 12px 12px;
    }

    .hm-chat-header-actions .hm-icon-btn:nth-child(n+3) {
      display: none;
    }

    .hm-scope-selector {
      gap: 6px;
    }

    .hm-scope-btn {
      flex: 1 1 calc(50% - 6px);
    }

    .hm-msg-row {
      max-width: 88%;
    }
  }


  .hm-thread-item.is-invite {
    border-color: var(--ems-orange-soft);
    background: var(--ems-orange-soft);
  }

  .hm-thread-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: max-content;
    margin-top: 0.375rem;
    padding: 0.125rem 0.45rem;
    border-radius: 5px;
    background: var(--ems-orange-soft);
    color: var(--ems-orange);
    font-size: 0.6875rem;
    font-weight: 600;
  }

  .hm-invite-card {
    width: min(520px, 100%);
    margin: auto;
    padding: 1.125rem;
    border: 1px solid var(--ems-border-card);
    border-radius: var(--ems-radius-md);
    background: var(--ems-surface);
    box-shadow: none;
    text-align: center;
    display: grid;
    gap: 0.75rem;
  }

  .hm-invite-icon {
    width: 3rem;
    height: 3rem;
    margin: 0 auto;
    border-radius: var(--ems-radius-md);
    background: var(--ems-primary-soft);
    color: var(--ems-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }

  .hm-invite-icon svg {
    width: 1.25rem;
    height: 1.25rem;
  }

  .hm-invite-card strong {
    color: var(--ems-text-deep);
    font-size: 1rem;
    font-weight: 600;
  }

  .hm-invite-card p {
    margin: 0;
    color: var(--ems-muted);
    font-size: 0.8125rem;
    line-height: 1.55;
    font-weight: 500;
  }

  .hm-invite-actions {
    display: flex;
    justify-content: center;
    gap: 0.5rem;
    flex-wrap: wrap;
  }

  .hm-invite-btn {
    min-height: 2.375rem;
    padding: 0 0.875rem;
    border: 1px solid var(--ems-border-control);
    border-radius: var(--ems-radius-sm);
    background: var(--ems-surface);
    color: var(--ems-text-deep);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    font-size: 0.8125rem;
    font-weight: 600;
  }

  .hm-invite-btn.primary {
    background: var(--ems-primary-gradient);
    border-color: transparent;
    color: var(--ems-surface);
  }

  .hm-invite-btn.danger {
    background: var(--ems-red-soft);
    border-color: transparent;
    color: var(--ems-red);
  }

  .hm-sidebar-filters {
    flex: 0 0 auto;
    padding: 0 14px 10px;
  }

  .hm-filter-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-height: 30px;
    padding: 0 10px;
    border: 1px solid var(--hm-border-ctrl);
    border-radius: var(--hm-radius-round);
    background: var(--hm-control);
    color: var(--hm-muted);
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
  }

  .hm-filter-chip[aria-pressed="true"] {
    background: var(--hm-primary-soft);
    border-color: var(--hm-border-focus);
    color: var(--hm-primary);
  }

  .hm-filter-chip svg {
    width: 14px;
    height: 14px;
  }

  .hm-in-thread-search {
    width: min(168px, 22vw);
    height: 36px;
    padding: 0 10px;
  }

  .hm-in-thread-search input {
    font-size: 12px;
  }

  .hm-icon-btn.is-active {
    background: var(--hm-primary-soft);
    border-color: var(--hm-border-focus);
    color: var(--hm-primary);
  }

  .hm-thread-pin {
    display: inline-flex;
    margin-right: 4px;
    color: var(--hm-primary);
    vertical-align: middle;
  }

  .hm-thread-pin svg {
    width: 12px;
    height: 12px;
  }

  .hm-unread-badge.is-muted {
    opacity: 0.72;
    background: var(--hm-muted-2);
  }

  .hm-load-earlier {
    display: flex;
    justify-content: center;
    padding: 8px 0 12px;
  }

  .hm-load-earlier-btn {
    min-height: 32px;
    padding: 0 14px;
    border: 1px solid var(--hm-border-ctrl);
    border-radius: var(--hm-radius-round);
    background: var(--hm-control);
    color: var(--hm-muted);
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
  }

  .hm-load-earlier-btn:hover {
    border-color: var(--hm-border-focus);
    color: var(--hm-primary);
  }

  .hm-reply-bar {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 12px 8px;
    padding: 8px 10px;
    border-left: 3px solid var(--hm-primary);
    border-radius: var(--hm-radius-control);
    background: var(--hm-primary-soft);
  }

  .hm-reply-bar-text {
    flex: 1;
    min-width: 0;
    font-size: 12px;
    color: var(--hm-muted);
  }

  .hm-reply-bar-text strong {
    color: var(--hm-text-deep);
    font-weight: 600;
    margin-right: 6px;
  }

  .hm-reply-bar-preview {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    margin-top: 2px;
    color: var(--hm-muted);
  }

  .hm-reply-bar-cancel {
    flex: 0 0 auto;
    border: 0;
    background: transparent;
    color: var(--hm-muted);
    cursor: pointer;
    padding: 4px;
  }

  .hm-msg-quote {
    margin-bottom: 6px;
    padding: 6px 8px;
    border-left: 3px solid var(--hm-primary);
    border-radius: var(--hm-radius-chip);
    background: color-mix(in srgb, var(--hm-primary-soft) 65%, transparent);
    font-size: 12px;
  }

  .hm-msg-quote strong {
    display: block;
    font-size: 11px;
    color: var(--hm-primary);
    margin-bottom: 2px;
  }

  .hm-msg-row.is-deleted .hm-bubble-body {
    font-style: italic;
    color: var(--hm-muted);
  }

  .hm-msg-row.is-search-hit .hm-bubble {
    outline: 2px solid var(--hm-primary);
    outline-offset: 2px;
  }

  .hm-msg-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px;
    margin-top: 4px;
    opacity: 0;
    transition: opacity .12s ease;
  }

  .hm-msg-row:hover .hm-msg-actions,
  .hm-msg-row:focus-within .hm-msg-actions {
    opacity: 1;
  }

  .hm-msg-action-btn {
    border: 0;
    background: transparent;
    color: var(--hm-muted);
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    padding: 2px 4px;
  }

  .hm-msg-action-btn:hover {
    color: var(--hm-primary);
  }

  .hm-msg-reactions {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    margin-top: 6px;
  }

  .hm-reaction-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    min-height: 24px;
    padding: 2px 8px;
    border: 1px solid var(--hm-border-ctrl);
    border-radius: var(--hm-radius-round);
    background: var(--hm-control);
    font-size: 12px;
    cursor: pointer;
  }

  .hm-reaction-pill.is-mine {
    border-color: var(--hm-border-focus);
    background: var(--hm-primary-soft);
  }

  .hm-reaction-add {
    min-width: 24px;
    justify-content: center;
    font-size: 14px;
  }

  .hm-delivery-status {
    display: block;
    margin-top: 2px;
    font-size: 10px;
    font-weight: 550;
    color: var(--hm-muted);
    text-transform: capitalize;
  }

  .hm-msg-row.mine .hm-delivery-status {
    color: color-mix(in srgb, var(--hm-surface) 75%, transparent);
  }

  .hm-group-drawer {
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    z-index: 6;
    width: min(320px, 92vw);
    display: flex;
    flex-direction: column;
    border-left: 1px solid var(--hm-border-light);
    background: var(--hm-surface);
    box-shadow: var(--hm-soft-shadow);
  }

  .hm-group-drawer-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 14px 10px;
    border-bottom: 1px solid var(--hm-border-light);
  }

  .hm-group-drawer-body {
    flex: 1;
    min-height: 0;
    overflow: auto;
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  .hm-group-drawer-section {
    margin-top: 4px;
  }

  .hm-group-member-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-top: 8px;
  }

  .hm-group-member-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 6px 8px;
    border: 1px solid var(--hm-border-light);
    border-radius: var(--hm-radius-control);
    font-size: 12.5px;
  }

  .hm-group-add-results {
    max-height: 160px;
    overflow: auto;
  }

  @media (max-width: 900px) {
    .hm-in-thread-search {
      display: none;
    }
  }

  /* Build 01 workspace refinement: dense three-column conversation view. */
  .hm-page {
    gap: 12px;
  }

  .hm-workspace-head {
    flex: 0 0 auto;
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 18px;
    min-height: 68px;
    padding: 2px 2px 0;
  }

  .hm-workspace-intro h1 {
    margin: 2px 0 2px;
    color: var(--hm-text-deep);
    font-size: 25px;
    font-weight: 600;
    letter-spacing: -0.035em;
    line-height: 1.15;
  }

  .hm-workspace-intro p {
    margin: 0;
    color: var(--hm-muted);
    font-size: 13px;
    font-weight: 500;
  }

  .hm-workspace-kicker {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--hm-primary);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .02em;
    text-transform: uppercase;
  }

  .hm-workspace-kicker svg { width: 14px; height: 14px; }

  .hm-workspace-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    min-width: 0;
  }

  .hm-workspace-search {
    width: min(330px, 31vw);
    height: 42px;
  }

  .hm-workspace-action { width: 42px; height: 42px; }

  .hm-new-chat-btn {
    height: 42px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 0 15px;
    border: 1px solid transparent;
    border-radius: var(--hm-radius-control);
    background: var(--hm-primary-grad);
    color: var(--hm-surface);
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: transform .16s ease, filter .16s ease;
  }

  .hm-new-chat-btn:hover { filter: brightness(1.06); transform: translateY(-1px); }
  .hm-new-chat-btn svg { width: 17px; height: 17px; }

  .hm-layout {
    grid-template-columns: minmax(292px, 330px) minmax(420px, 1fr) minmax(280px, 316px);
  }

  .hm-sidebar-head { padding-bottom: 8px; }
  .hm-sidebar-head .hm-search-box { height: 40px; }

  .hm-tabs {
    gap: 2px;
    padding: 0 12px 8px;
  }

  .hm-tab {
    height: 36px;
    justify-content: flex-start;
    padding: 0 10px;
    border-radius: var(--hm-radius-control);
  }

  .hm-sidebar-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    padding: 0 12px 10px;
  }

  .hm-filter-chip {
    min-height: 28px;
    padding: 0 9px;
    border-radius: var(--hm-radius-control);
  }

  .hm-filter-chip.active {
    background: var(--hm-primary-soft);
    border-color: var(--hm-border-focus);
    color: var(--hm-primary);
  }

  .hm-filter-chip span:not(:empty) {
    display: inline-flex;
    min-width: 16px;
    height: 16px;
    align-items: center;
    justify-content: center;
    padding: 0 4px;
    border-radius: var(--hm-radius-chip);
    background: var(--hm-primary);
    color: var(--hm-surface);
    font-size: 10px;
  }

  .hm-thread-list { padding: 6px 8px 10px; }
  .hm-thread-item { grid-template-columns: 42px minmax(0, 1fr) auto; gap: 9px; padding: 9px 8px; }
  .hm-thread-avatar { width: 42px; height: 42px; font-size: 12px; }
  .hm-thread-name, .hm-user-name { font-size: 13px; }
  .hm-thread-preview { font-size: 11.5px; }

  .hm-chat-header { height: 70px; padding: 0 16px; }
  .hm-chat-header-actions { gap: 5px; }
  .hm-chat-header-actions .hm-icon-btn { width: 34px; height: 34px; }

  .hm-contact-panel {
    min-width: 0;
    min-height: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border-left: 1px solid var(--hm-border-light);
    background: var(--hm-surface);
  }

  .hm-contact-head {
    display: grid;
    grid-template-columns: 48px minmax(0, 1fr) auto;
    align-items: center;
    gap: 10px;
    min-height: 82px;
    padding: 16px 14px;
    border-bottom: 1px solid var(--hm-border-light);
  }

  .hm-contact-avatar {
    width: 48px;
    height: 48px;
    display: grid;
    place-items: center;
    overflow: hidden;
    border-radius: var(--hm-radius-card);
    background: var(--hm-primary-grad);
    color: var(--hm-surface);
    font-size: 14px;
    font-weight: 600;
  }

  .hm-contact-avatar img { width: 100%; height: 100%; object-fit: cover; }
  .hm-contact-title-wrap { min-width: 0; }
  .hm-contact-title-wrap strong, .hm-contact-title-wrap span { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .hm-contact-title-wrap strong { color: var(--hm-text-deep); font-size: 14px; font-weight: 600; }
  .hm-contact-title-wrap span { margin-top: 3px; color: var(--hm-muted); font-size: 11.5px; font-weight: 500; }
  .hm-contact-close { display: none; }

  .hm-contact-tabs {
    display: flex;
    gap: 2px;
    padding: 8px 10px 0;
    border-bottom: 1px solid var(--hm-border-light);
  }

  .hm-contact-tab {
    flex: 1 1 auto;
    min-width: 0;
    height: 34px;
    padding: 0 7px;
    border: 0;
    border-bottom: 2px solid transparent;
    background: transparent;
    color: var(--hm-muted);
    font-family: inherit;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
  }

  .hm-contact-tab.active { border-bottom-color: var(--hm-primary); color: var(--hm-primary); }

  .hm-contact-content {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    padding: 16px 14px;
    scrollbar-width: thin;
  }

  .hm-contact-section { margin-bottom: 20px; }
  .hm-contact-section-title { margin: 0 0 9px; color: var(--hm-text-deep); font-size: 12.5px; font-weight: 600; }
  .hm-contact-fields { display: grid; gap: 10px; }
  .hm-contact-field { display: grid; grid-template-columns: minmax(76px, .85fr) minmax(0, 1.15fr); gap: 8px; font-size: 12px; line-height: 1.45; }
  .hm-contact-field span { color: var(--hm-muted); font-weight: 500; }
  .hm-contact-field strong { min-width: 0; overflow-wrap: anywhere; color: var(--hm-text-deep); font-weight: 600; text-align: right; }
  .hm-contact-note { margin: 0; color: var(--hm-muted); font-size: 12px; font-weight: 500; line-height: 1.55; }
  .hm-contact-file { display: grid; grid-template-columns: 34px minmax(0, 1fr); gap: 9px; align-items: center; padding: 9px 0; border-bottom: 1px solid var(--hm-border-light); color: inherit; text-decoration: none; }
  .hm-contact-file:last-child { border-bottom: 0; }
  .hm-contact-file-icon { width: 34px; height: 34px; display: grid; place-items: center; border-radius: var(--hm-radius-control); background: var(--hm-primary-soft); color: var(--hm-primary); }
  .hm-contact-file-icon svg { width: 16px; height: 16px; }
  .hm-contact-file strong, .hm-contact-file span { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .hm-contact-file strong { color: var(--hm-text-deep); font-size: 12px; font-weight: 600; }
  .hm-contact-file span { margin-top: 2px; color: var(--hm-muted); font-size: 11px; font-weight: 500; }
  .hm-contact-manage { width: 100%; min-height: 36px; margin-top: 4px; }

  @media (max-width: 1280px) {
    .hm-layout { position: relative; grid-template-columns: minmax(280px, 330px) minmax(0, 1fr); }
    .hm-contact-panel { position: absolute; inset: 0 0 0 auto; z-index: 10; width: min(316px, 90vw); box-shadow: var(--hm-soft-shadow); }
    .hm-page.hm-contact-expanded .hm-contact-panel { display: flex !important; }
    .hm-contact-close { display: inline-flex; }
  }

  @media (max-width: 920px) {
    .hm-workspace-head { align-items: flex-start; min-height: 0; }
    .hm-workspace-intro p { display: none; }
    .hm-workspace-search { width: min(280px, 35vw); }
  }

  @media (max-width: 720px) {
    .hm-page { gap: 8px; }
    .hm-layout { grid-template-columns: 1fr; }
    .hm-workspace-head { padding: 0; }
    .hm-workspace-kicker { display: none; }
    .hm-workspace-intro h1 { margin: 6px 0 0; font-size: 21px; }
    .hm-workspace-search, .hm-workspace-action { display: none; }
    .hm-new-chat-btn { height: 38px; padding: 0 11px; }
    .hm-contact-panel { position: absolute; inset: 0; z-index: 150; width: auto; }
  }

  .hm-workspace-intro {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
  }

  .hm-workspace-mark {
    width: 42px;
    height: 42px;
    display: grid;
    place-items: center;
    flex: 0 0 auto;
    border-radius: var(--hm-radius-card);
    background: var(--hm-primary-soft);
    color: var(--hm-primary);
  }

  .hm-workspace-mark svg { width: 20px; height: 20px; }

  .hm-new-chat-menu { position: relative; }

  .hm-new-chat-pop {
    position: absolute;
    top: calc(100% + 6px);
    right: 0;
    z-index: 30;
    min-width: 196px;
    padding: 6px;
    display: grid;
    gap: 2px;
    border: 1px solid var(--hm-border);
    border-radius: var(--hm-radius-card);
    background: var(--hm-surface);
    box-shadow: var(--hm-shadow);
  }

  .hm-new-chat-pop button {
    height: 36px;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 10px;
    border: 0;
    border-radius: var(--hm-radius-control);
    background: transparent;
    color: var(--hm-text-deep);
    font-family: inherit;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    text-align: left;
  }

  .hm-new-chat-pop button:hover { background: var(--hm-control-hover); }
  .hm-new-chat-pop svg { width: 16px; height: 16px; color: var(--hm-primary); }

  .hm-filter-bar {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
    overflow-x: auto;
    padding: 0 2px 2px;
    scrollbar-width: none;
  }

  .hm-filter-bar::-webkit-scrollbar { display: none; }

  .hm-filter-bar .hm-filter-chip {
    height: 34px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0 12px;
    border: 1px solid var(--hm-border-ctrl);
    border-radius: var(--hm-radius-round);
    background: var(--hm-surface);
    color: var(--hm-muted);
    font-family: inherit;
    font-size: 12.5px;
    font-weight: 600;
    white-space: nowrap;
    cursor: pointer;
  }

  .hm-filter-bar .hm-filter-chip svg { width: 14px; height: 14px; }

  .hm-filter-bar .hm-filter-chip.active,
  .hm-filter-bar .hm-filter-chip[aria-pressed="true"] {
    border-color: transparent;
    background: var(--hm-primary);
    color: var(--hm-surface);
  }

  .hm-filter-bar .hm-filter-chip span:not(:empty):not(.hm-tab-badge) {
    min-width: 18px;
    height: 18px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 5px;
    border-radius: var(--hm-radius-round);
    background: color-mix(in srgb, var(--hm-surface) 22%, transparent);
    color: inherit;
    font-size: 11px;
  }

  .hm-filter-bar .hm-filter-chip:not(.active) span:not(:empty):not(.hm-tab-badge) {
    background: var(--hm-control);
    color: var(--hm-text);
  }

  .hm-page:not(.hm-contact-expanded) .hm-details-toggle { display: none; }

  @media (max-width: 1280px) {
    .hm-page:not(.hm-contact-expanded) .hm-contact-panel { display: none !important; }
    .hm-details-toggle { display: inline-flex !important; }
  }

  .hm-contact-profile {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    padding: 18px 16px 12px;
    text-align: center;
  }

  .hm-contact-profile .hm-contact-avatar {
    width: 72px;
    height: 72px;
    margin-bottom: 6px;
    border-radius: var(--hm-radius-card);
    font-size: 20px;
  }

  .hm-contact-profile .hm-contact-close {
    position: absolute;
    top: 8px;
    right: 8px;
  }

  .hm-contact-profile strong {
    max-width: 100%;
    color: var(--hm-text-deep);
    font-size: 16px;
    font-weight: 600;
  }

  .hm-contact-profile > span {
    max-width: 100%;
    color: var(--hm-muted);
    font-size: 12px;
    font-weight: 500;
  }

  .hm-contact-quick {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
    width: 100%;
    margin-top: 12px;
  }

  .hm-contact-quick button {
    min-width: 0;
    height: 58px;
    display: grid;
    place-items: center;
    gap: 4px;
    padding: 8px 4px;
    border: 1px solid var(--hm-border-light);
    border-radius: var(--hm-radius-card);
    background: var(--hm-surface-soft);
    color: var(--hm-text);
    font-family: inherit;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
  }

  .hm-contact-quick button:hover {
    border-color: var(--hm-border-focus);
    color: var(--hm-primary);
  }

  .hm-contact-quick svg { width: 16px; height: 16px; }

  .hm-contact-section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 8px;
  }

  .hm-contact-section-head h3 { margin: 0; }
  .hm-contact-section-head a {
    color: var(--hm-primary);
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
  }

  .hm-contact-line {
    display: grid;
    grid-template-columns: 16px minmax(0, 1fr);
    gap: 8px;
    align-items: start;
    padding: 7px 0;
    color: var(--hm-text-deep);
    font-size: 12.5px;
    font-weight: 500;
  }

  .hm-contact-line svg { width: 15px; height: 15px; margin-top: 1px; color: var(--hm-muted); }
  .hm-contact-line span { display: block; color: var(--hm-muted); font-size: 11px; font-weight: 500; }
  .hm-contact-line strong { display: block; font-weight: 600; overflow-wrap: anywhere; }

  .hm-action-row {
    width: 100%;
    min-height: 40px;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 2px;
    border: 0;
    border-bottom: 1px solid var(--hm-border-light);
    background: transparent;
    color: var(--hm-text-deep);
    font-family: inherit;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    text-align: left;
  }

  .hm-action-row svg { width: 16px; height: 16px; color: var(--hm-muted); }
  .hm-action-row span { flex: 1; }
  .hm-action-row .hm-action-chevron { margin-left: auto; }
  .hm-action-row.is-active { color: var(--hm-primary); }
  .hm-action-row.is-active svg { color: var(--hm-primary); }
  .hm-action-row.is-danger { color: var(--hm-red); }

  .hm-day-chip {
    display: flex;
    justify-content: center;
    margin: 8px 0 12px;
  }

  .hm-day-chip span {
    padding: 4px 10px;
    border-radius: var(--hm-radius-round);
    background: var(--hm-surface-soft);
    color: var(--hm-muted);
    font-size: 11px;
    font-weight: 600;
  }

  .hm-media-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 6px;
  }

  .hm-media-grid a {
    aspect-ratio: 1;
    overflow: hidden;
    border-radius: var(--hm-radius-control);
    background: var(--hm-surface-soft);
  }

  .hm-media-grid img { width: 100%; height: 100%; object-fit: cover; }

  /* Collaboration workspace — matches the messages reference layout. */
  .content:has(> .hm-page) {
    display: flex;
    flex-direction: column;
    padding-bottom: 14px !important;
    overflow: hidden !important;
  }

  .hm-page {
    gap: 12px;
    padding: 4px 2px 0;
    background:
      linear-gradient(180deg, color-mix(in srgb, var(--hm-primary) 7%, transparent), transparent 220px);
  }

  .hm-banner {
    flex: 0 0 auto;
    min-height: 108px;
    display: flex;
    align-items: stretch;
    justify-content: space-between;
    gap: 18px;
    overflow: hidden;
    border: 1px solid var(--hm-border);
    border-radius: var(--hm-radius-card);
    background: var(--hm-surface);
  }

  .hm-banner-copy {
    min-width: 0;
    padding: 18px 8px 18px 22px;
  }

  .hm-banner-copy h1 {
    margin: 2px 0 4px;
    color: var(--hm-text-deep);
    font-size: 28px;
    font-weight: 600;
    letter-spacing: -0.03em;
    line-height: 1.1;
  }

  .hm-banner-copy p {
    margin: 0;
    max-width: 460px;
    color: var(--hm-muted);
    font-size: 13.5px;
    font-weight: 500;
  }

  .hm-banner-art {
    width: min(42%, 460px);
    display: flex;
    align-items: flex-end;
    justify-content: flex-end;
    padding: 16px 22px;
    background:
      linear-gradient(180deg, transparent 0 28%, color-mix(in srgb, var(--hm-surface) 10%, transparent) 28% 100%),
      linear-gradient(160deg, color-mix(in srgb, var(--ems-blue) 28%, var(--hm-surface)) 0%, color-mix(in srgb, var(--hm-primary) 18%, var(--hm-surface)) 42%, color-mix(in srgb, var(--ems-cyan) 16%, var(--hm-surface)) 100%);
    clip-path: polygon(18% 0, 100% 0, 100% 100%, 0 100%);
  }

  .hm-banner-art p {
    margin: 0;
    color: var(--hm-text-deep);
    font-size: 18px;
    font-weight: 500;
    line-height: 1.25;
    text-align: right;
  }

  .hm-toolbar {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    padding: 12px 14px 0;
    border: 1px solid var(--hm-border);
    border-bottom: 0;
    border-radius: var(--hm-radius-card) var(--hm-radius-card) 0 0;
    background: var(--hm-surface);
  }

  .hm-toolbar .hm-filter-bar {
    flex: 1 1 auto;
    padding: 0;
  }

  .hm-toolbar .hm-filter-chip {
    height: 36px;
    border: 0;
    border-radius: var(--hm-radius-card);
    background: var(--hm-surface-soft);
    color: var(--hm-text);
  }

  .hm-toolbar .hm-filter-chip.active,
  .hm-toolbar .hm-filter-chip[aria-pressed="true"] {
    background: var(--hm-text-deep);
    color: var(--hm-surface);
  }

  .hm-toolbar .hm-filter-chip span:not(:empty):not(.hm-filter-dot) {
    background: color-mix(in srgb, var(--hm-surface) 18%, transparent);
    color: inherit;
  }

  .hm-filter-dot:not(:empty) {
    width: 7px;
    height: 7px;
    min-width: 7px;
    padding: 0;
    border-radius: 50%;
    background: var(--hm-red);
    color: transparent;
    font-size: 0;
  }

  .hm-toolbar-search {
    width: min(280px, 28vw);
    height: 38px;
    flex: 0 1 280px;
    border-radius: var(--hm-radius-card);
    background: var(--hm-surface-soft);
  }

  .hm-toolbar .hm-new-chat-btn {
    height: 38px;
    border-radius: var(--hm-radius-card);
    background: var(--hm-text-deep);
    color: var(--hm-surface);
  }

  .hm-page .hm-layout {
    position: relative;
    grid-template-columns: minmax(300px, 360px) minmax(0, 1fr) !important;
    border-radius: var(--hm-radius-card);
  }

  .hm-sidebar-head {
    justify-content: space-between;
    min-height: 52px;
    padding: 8px 14px 4px;
  }

  .hm-sidebar-head strong {
    color: var(--hm-text-deep);
    font-size: 15px;
    font-weight: 600;
  }

  .hm-list-menu { position: relative; }

  .hm-list-pop {
    position: absolute;
    top: calc(100% + 6px);
    right: 0;
    z-index: 20;
    min-width: 168px;
    display: grid;
    gap: 2px;
    padding: 6px;
    border: 1px solid var(--hm-border);
    border-radius: var(--hm-radius-card);
    background: var(--hm-surface);
    box-shadow: var(--hm-shadow);
  }

  .hm-list-pop button {
    height: 34px;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 8px;
    border: 0;
    border-radius: var(--hm-radius-control);
    background: transparent;
    color: var(--hm-text-deep);
    font-family: inherit;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    text-align: left;
  }

  .hm-list-pop button:hover,
  .hm-list-pop button.active { background: var(--hm-control-hover); }
  .hm-list-pop svg { width: 15px; height: 15px; }

  .hm-thread-item.active {
    background: var(--hm-primary-soft);
  }

  .hm-thread-ann .hm-thread-avatar {
    background: var(--ems-orange-soft);
    color: var(--ems-orange);
  }

  .hm-page .hm-contact-panel {
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    left: auto;
    z-index: 6;
    width: min(300px, 46%);
    display: none;
    border-left: 1px solid var(--hm-border-light);
    background: var(--hm-surface);
    box-shadow: var(--hm-soft-shadow);
  }

  .hm-page .hm-contact-close { display: inline-flex; }

  .hm-page.hm-contact-expanded .hm-contact-panel { display: flex !important; }

  .hm-chat-header .hm-in-thread-search { display: none; width: min(220px, 30vw); height: 36px; }
  .hm-chat-header.hm-search-open .hm-in-thread-search { display: flex; }

  .hm-msg-row.mine .hm-msg-avatar { display: none; }

  .hm-msg-row.mine .hm-plain-bubble,
  .hm-msg-row.mine .hm-request-card,
  .hm-msg-row.mine .hm-file-bubble {
    background: var(--hm-primary-soft);
    color: var(--hm-text-deep);
    border: 1px solid color-mix(in srgb, var(--hm-primary) 16%, transparent);
  }

  .hm-msg-row.mine .hm-bubble-time,
  .hm-msg-row.mine .hm-bubble-read { color: var(--hm-muted); }

  .hm-ann-banner {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 0 14px 14px;
    padding: 10px 12px;
    border: 1px solid color-mix(in srgb, var(--ems-orange) 35%, var(--hm-border));
    border-radius: var(--hm-radius-card);
    background: var(--ems-orange-soft);
  }

  .hm-ann-banner-mark {
    width: 34px;
    height: 34px;
    display: grid;
    place-items: center;
    flex: 0 0 auto;
    border-radius: var(--hm-radius-control);
    background: var(--hm-surface);
    color: var(--ems-orange);
  }

  .hm-ann-banner-mark svg { width: 16px; height: 16px; }

  .hm-ann-banner-copy { min-width: 0; flex: 1 1 auto; }
  .hm-ann-banner-copy strong { display: block; color: var(--hm-text-deep); font-size: 13px; font-weight: 600; }
  .hm-ann-banner-copy strong span {
    margin-right: 6px;
    color: var(--ems-orange);
    font-size: 10px;
    font-weight: 600;
    letter-spacing: .04em;
    text-transform: uppercase;
  }
  .hm-ann-banner-copy em { font-style: normal; }
  .hm-ann-banner-copy p {
    margin: 2px 0 0;
    overflow: hidden;
    color: var(--hm-text);
    font-size: 12px;
    font-weight: 500;
    white-space: nowrap;
    text-overflow: ellipsis;
  }

  .hm-ann-banner-view {
    flex: 0 0 auto;
    height: 32px;
    padding: 0 12px;
    border: 1px solid color-mix(in srgb, var(--ems-orange) 40%, var(--hm-border));
    border-radius: var(--hm-radius-control);
    background: var(--hm-surface);
    color: var(--hm-text-deep);
    font-family: inherit;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
  }

  .hm-ann-item {
    display: grid;
    grid-template-columns: 42px minmax(0, 1fr);
    gap: 10px;
    width: 100%;
    padding: 10px 8px;
    border: 0;
    border-radius: var(--hm-radius-card);
    background: transparent;
    text-align: left;
    cursor: pointer;
  }

  .hm-ann-item.active,
  .hm-ann-item:hover { background: var(--hm-primary-soft); }

  .hm-ann-viewer {
    background: var(--hm-surface-soft);
  }

  .hm-page.hm-reading-ann .hm-ann-banner { display: none !important; }

  .hm-banner {
    display: grid;
    grid-template-columns: minmax(180px, 1fr) auto minmax(180px, 32%);
    align-items: center;
  }

  .hm-banner-tools {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    min-width: 0;
    padding: 12px 10px;
  }

  .hm-hero-ann {
    height: 36px;
    padding: 0 10px;
    border: 1px solid var(--hm-border);
    border-radius: var(--hm-radius-card);
    background: color-mix(in srgb, var(--hm-surface) 88%, transparent);
    color: var(--hm-text-deep);
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-family: inherit;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
  }

  .hm-hero-ann svg { width: 15px; height: 15px; }

  .hm-hero-ann.active,
  .hm-hero-ann[aria-pressed="true"] {
    background: var(--hm-primary-soft);
    border-color: transparent;
    color: var(--hm-primary);
  }

  .hm-hero-ann [data-filter-count]:not(:empty) {
    min-width: 16px;
    height: 16px;
    padding: 0 4px;
    border-radius: 999px;
    background: var(--hm-primary);
    color: var(--hm-surface);
    font-size: 10px;
    line-height: 16px;
    text-align: center;
  }

  .hm-banner-tools .hm-toolbar-search {
    width: 210px;
    height: 36px;
    background: color-mix(in srgb, var(--hm-surface) 88%, transparent);
  }

  .hm-side-filters {
    display: flex;
    gap: 4px;
    padding: 0 10px 8px;
  }

  .hm-side-filter {
    min-height: 30px;
    padding: 0 8px;
    border: 0;
    border-radius: var(--hm-radius-control);
    background: transparent;
    color: var(--hm-muted);
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
  }

  .hm-side-filter svg { width: 14px; height: 14px; }

  .hm-side-filter.active,
  .hm-side-filter[aria-pressed="true"] {
    background: var(--hm-primary-soft);
    color: var(--hm-primary);
  }

  .hm-side-filter [data-filter-count]:not(:empty),
  .hm-list-pop [data-msg-unread-count]:not(:empty) {
    min-width: 16px;
    height: 16px;
    padding: 0 4px;
    border-radius: 999px;
    background: var(--hm-primary-soft);
    color: var(--hm-primary);
    font-size: 10px;
    line-height: 16px;
    text-align: center;
  }

  .hm-messages { gap: 2px; }

  .hm-msg-row { max-width: min(78%, 460px); gap: 6px; }
  .hm-msg-row.hm-run-start { margin-top: 8px; }
  .hm-msg-avatar.is-spacer { visibility: hidden; }

  .hm-plain-bubble {
    width: fit-content;
    max-width: 100%;
    position: relative;
    padding: 3px 7px 2px 8px;
    border-radius: 8px 8px 8px 4px;
    box-shadow: none;
  }

  .hm-msg-row.mine .hm-plain-bubble {
    border-radius: 8px 8px 4px 8px;
  }

  .hm-bubble-sender {
    display: block;
    margin: 1px 0 0;
    font-size: 12px;
  }

  .hm-bubble-body {
    font-size: 13.5px;
    font-weight: 450;
    line-height: 1.35;
  }

  .hm-bubble-body::after {
    content: "";
    display: table;
    clear: both;
  }

  .hm-bubble-meta {
    float: right;
    display: inline-flex;
    align-items: center;
    gap: 2px;
    margin: 6px 0 -4px 8px;
    position: relative;
    top: 4px;
  }

  .hm-page .hm-plain-bubble {
    padding: 6px 8px 5px 9px;
    box-shadow: 0 1px 0.5px color-mix(in srgb, var(--hm-text-deep) 10%, transparent);
  }

  .hm-page .hm-msg-row.mine .hm-plain-bubble { box-shadow: none; }

  .hm-page .hm-bubble-time {
    font-size: 10.5px;
    font-weight: 500;
    letter-spacing: 0;
  }

  .hm-page .hm-bubble-read {
    gap: 0;
    font-size: 0;
  }

  .hm-page .hm-bubble-read svg { width: 15px; height: 15px; }

  .hm-page .hm-bubble-read.is-read,
  .hm-page .hm-msg-row.mine .hm-bubble-read.is-read { color: var(--hm-primary); }

  .hm-page .hm-delivery-status {
    display: inline;
    margin: 0;
    font-size: 10px;
    text-transform: none;
  }

  .hm-page .hm-day-chip { margin: 12px 0 8px; }

  .hm-page .hm-day-chip span {
    min-height: 22px;
    display: inline-flex;
    align-items: center;
    padding: 0 10px;
    border: 1px solid var(--hm-border-light);
    background: var(--hm-surface);
    color: var(--hm-muted);
    box-shadow: 0 1px 1px color-mix(in srgb, var(--hm-text-deep) 5%, transparent);
    font-size: 11px;
    font-weight: 500;
  }

  .hm-page .hm-messages { gap: 1px; }
  .hm-page .hm-msg-row.hm-run-start { margin-top: 8px; }

  .hm-file-bubble {
    width: min(280px, 100%);
    padding: 4px 4px 2px;
    border: 1px solid var(--hm-border-light);
    border-radius: 8px;
    background: var(--hm-surface);
  }

  .hm-file-row {
    display: grid;
    grid-template-columns: 36px minmax(0, 1fr) 22px;
    grid-template-areas: "shot shot shot" "ico copy dl";
    gap: 8px;
    align-items: center;
    padding: 6px;
    border-radius: 6px;
    background: color-mix(in srgb, var(--hm-surface) 72%, var(--hm-primary) 8%);
    color: inherit;
    text-decoration: none;
  }

  .hm-file-shot {
    grid-area: shot;
    display: block;
    width: 100%;
    max-height: 180px;
    object-fit: cover;
    border-radius: 6px;
    background: var(--hm-surface-soft);
  }

  .hm-file-row:not(:has(.hm-file-shot)) { grid-template-areas: "ico copy dl"; }

  .hm-file-ico {
    grid-area: ico;
    width: 36px;
    height: 36px;
    display: grid;
    place-items: center;
    border-radius: 6px;
    background: var(--hm-primary);
    color: var(--ems-on-primary, #fff);
  }

  .hm-file-ico svg,
  .hm-file-dl svg { width: 16px; height: 16px; }

  .hm-file-copy { grid-area: copy; min-width: 0; }
  .hm-file-copy strong,
  .hm-file-copy small { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .hm-file-copy strong { color: var(--hm-text-deep); font-size: 12.5px; font-weight: 600; }
  .hm-file-copy small { margin-top: 2px; color: var(--hm-muted); font-size: 11px; font-weight: 500; }
  .hm-file-dl { grid-area: dl; color: var(--hm-muted); }
  .hm-file-bubble .hm-bubble-body { padding: 4px 6px 0; }
  .hm-file-bubble .hm-bubble-meta { margin-right: 4px; }

  .hm-bubble-footer { display: none; }
  .hm-request-card .hm-bubble-footer,
  .hm-bubble-footer--spaced { display: flex; }

  .hm-msg-reactions { margin-top: 2px; }
  .hm-reaction-add { display: none; }

  .hm-plain-bubble,
  .hm-request-card { position: relative; }

  .hm-msg-actions {
    position: absolute;
    bottom: calc(100% + 4px);
    left: 0;
    z-index: 6;
    margin: 0;
    padding: 2px;
    border: 1px solid var(--hm-border);
    border-radius: 8px;
    background: var(--hm-surface);
    box-shadow: var(--hm-shadow);
    flex-wrap: nowrap;
    pointer-events: none;
  }

  .hm-msg-row.mine .hm-msg-actions { left: auto; right: 0; }

  .hm-msg-row:hover .hm-msg-actions,
  .hm-msg-row:focus-within .hm-msg-actions { pointer-events: auto; }

  .hm-emoji-panel {
    width: 320px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    right: 12px;
    bottom: 68px;
    padding: 10px;
  }

  .hm-emoji-search {
    width: 100%;
    height: 34px;
    padding: 0 10px;
    border: 1px solid var(--hm-border);
    border-radius: 6px;
    background: var(--hm-surface-soft);
    color: var(--hm-text-deep);
    font: inherit;
    font-size: 12.5px;
    outline: 0;
  }

  .hm-emoji-tabs {
    display: flex;
    gap: 2px;
    overflow-x: auto;
  }

  .hm-emoji-tab {
    width: 30px;
    height: 30px;
    flex: 0 0 auto;
    border: 0;
    border-radius: 6px;
    background: transparent;
    cursor: pointer;
    font-size: 16px;
  }

  .hm-emoji-tab.active { background: var(--hm-primary-soft); }

  .hm-emoji-grid {
    display: grid;
    grid-template-columns: repeat(8, 1fr);
    gap: 2px;
    max-height: 220px;
    overflow-y: auto;
  }

  .hm-emoji-grid button {
    width: 32px;
    height: 32px;
    border: 0;
    border-radius: 6px;
    background: transparent;
    cursor: pointer;
    font-size: 20px;
  }

  .hm-emoji-grid button:hover { background: var(--hm-control-hover); }

  @media (max-width: 980px) {
    .hm-banner { grid-template-columns: minmax(0, 1fr); }
    .hm-banner-tools { justify-content: flex-start; }
  }

  @media (max-width: 900px) {
    .hm-banner-art p { display: none; }
    .hm-toolbar { flex-wrap: wrap; }
    .hm-toolbar-search { width: 100%; flex-basis: 100%; }
    .hm-page .hm-layout { grid-template-columns: 1fr !important; }
    .content:has(> .hm-page) { overflow-y: auto !important; }
    .hm-page { min-height: calc(100dvh - var(--ems-navbar-h, 78px) - 56px); }
  }


  /* =====================================================================
     HRMS Messages — 2026-10-16 premium visual refinement
     No behavior changes. Every surface/accent uses the active HRMS theme.
     ===================================================================== */
  .hm-page {
    gap: 12px;
    background: transparent;
  }

  /* Title on the left. Actions sit on the diagonal gradient at the right. */
  .hm-page .hm-banner {
    position: relative;
    isolation: isolate;
    min-height: 104px;
    display: grid;
    grid-template-columns: minmax(240px, 1fr) minmax(460px, 1.15fr);
    align-items: stretch;
    gap: 0;
    border: 1px solid var(--hm-border);
    border-radius: var(--hm-radius-card);
    background: var(--hm-surface);
    box-shadow: 0 5px 18px color-mix(in srgb, var(--hm-text-deep) 3%, transparent);
    overflow: visible;
    z-index: 5;
  }
  .hm-page .hm-banner::before { content: none; }
  .hm-page .hm-banner-copy {
    padding: 18px 4px 18px 20px;
    align-self: center;
  }
  .hm-page .hm-banner-copy h1 {
    font-size: clamp(23px, 2vw, 27px);
    font-weight: 650;
    line-height: 1.12;
    margin: 4px 0 7px;
  }
  .hm-page .hm-banner-copy p { max-width: 320px; font-size: 12.5px; line-height: 1.5; }
  .hm-page .hm-banner-tools {
    position: absolute;
    z-index: 4;
    top: 50%;
    right: 22px;
    transform: translateY(-50%);
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: nowrap;
    gap: 8px;
    width: auto;
    max-width: calc(100% - 280px);
    padding: 0;
    transform: none;
  }
  .hm-page .hm-banner-tools .hm-toolbar-search {
    width: clamp(160px, 16vw, 210px);
    height: 34px;
    border: 1px solid var(--hm-border-ctrl);
    border-radius: var(--hm-radius-control);
    background: var(--hm-surface);
  }
  .hm-page .hm-hero-ann,
  .hm-page .hm-banner-tools .hm-new-chat-btn {
    min-height: 34px;
    height: 34px;
    padding-inline: 12px;
    border-radius: 8px;
    font-size: 12.5px;
  }
  .hm-page .hm-hero-ann {
    background: var(--hm-surface);
    border-color: var(--hm-border-ctrl);
  }
  .hm-page .hm-hero-ann.active,
  .hm-page .hm-hero-ann[aria-pressed="true"] {
    background: var(--hm-primary-grad);
    border-color: transparent;
    color: var(--ems-on-primary, #fff);
  }
  .hm-page .hm-hero-ann.active [data-filter-count]:not(:empty),
  .hm-page .hm-hero-ann[aria-pressed="true"] [data-filter-count]:not(:empty) {
    background: color-mix(in srgb, var(--ems-on-primary, #fff) 24%, transparent);
    color: var(--ems-on-primary, #fff);
  }
  .hm-page .hm-banner-tools .hm-new-chat-btn {
    flex: 0 0 auto;
    white-space: nowrap;
    background: var(--hm-primary-grad);
    color: var(--hm-surface);
    box-shadow: 0 5px 11px color-mix(in srgb, var(--hm-primary) 12%, transparent);
  }
  .hm-page .hm-banner-tools .hm-new-chat-btn span { white-space: nowrap; }
  .hm-page .hm-banner-art {
    position: relative;
    width: auto;
    min-height: 104px;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    justify-content: center;
    gap: 0;
    padding: 0;
    overflow: hidden;
    background:
      linear-gradient(160deg, color-mix(in srgb, var(--ems-blue) 22%, var(--hm-surface)) 0%, color-mix(in srgb, var(--hm-primary) 14%, var(--hm-surface)) 46%, color-mix(in srgb, var(--ems-cyan) 18%, var(--hm-surface)) 100%);
    clip-path: polygon(14% 0, 100% 0, 100% 100%, 0 100%);
  }
  .hm-page .hm-banner-art p { display: none; }

  /* Conversations: same behavior, calmer selected/invitation states and improved information hierarchy. */
  .hm-page .hm-sidebar { min-width: 0; }
  .hm-page .hm-sidebar-head { min-height: 56px; padding: 11px 14px 7px; }
  .hm-page .hm-sidebar-head strong { font-size: 16px; letter-spacing: -.015em; }
  .hm-page .hm-side-filters { padding: 1px 12px 10px; gap: 6px; }
  .hm-page .hm-side-filter {
    padding: 0 10px;
    min-height: 32px;
    border-radius: 8px;
    font-weight: 600;
  }
  .hm-page .hm-side-filter:hover { background: var(--hm-control-hover); }
  .hm-page .hm-side-filter.active,
  .hm-page .hm-side-filter[aria-pressed="true"] {
    background: var(--hm-primary-grad);
    color: var(--ems-on-primary, #fff);
    box-shadow: none;
  }
  .hm-page .hm-side-filter.active [data-filter-count]:not(:empty),
  .hm-page .hm-side-filter[aria-pressed="true"] [data-filter-count]:not(:empty) {
    background: color-mix(in srgb, var(--ems-on-primary, #fff) 24%, transparent);
    color: var(--ems-on-primary, #fff);
  }
  .hm-page .hm-thread-list { padding: 6px 10px 12px; }
  .hm-page .hm-thread-item {
    position: relative;
    grid-template-columns: 38px minmax(0,1fr) auto;
    gap: 10px;
    min-height: 56px;
    margin-bottom: 2px;
    padding: 7px 10px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    box-shadow: none;
    transition: background .15s ease;
  }
  .hm-page .hm-thread-item:hover {
    background: var(--hm-control-hover);
    border-color: transparent;
    transform: none;
  }
  .hm-page .hm-thread-item.active {
    background: var(--hm-primary-soft);
    border-color: transparent;
    box-shadow: none;
  }
  .hm-page .hm-thread-item.active::before { content: none; }
  .hm-page .hm-thread-item.is-invite,
  .hm-page .hm-thread-item.is-invite:hover {
    background: color-mix(in srgb, var(--hm-orange) 7%, var(--hm-surface));
    border-color: color-mix(in srgb, var(--hm-orange) 15%, var(--hm-border));
  }
  .hm-page .hm-thread-item.is-invite.active { border-color: var(--hm-border-focus); }
  .hm-page .hm-thread-avatar { width: 38px; height: 38px; border-radius: 8px; font-size: 12px; }
  .hm-page .hm-thread-name { font-size: 13.5px; font-weight: 600; letter-spacing: -.012em; line-height: 1.2; }
  .hm-page .hm-thread-preview { margin-top: 2px; font-size: 12px; font-weight: 450; line-height: 1.25; color: var(--hm-muted); }
  .hm-page .hm-thread-time { font-size: 11px; font-weight: 500; white-space: nowrap; color: var(--hm-muted); }
  .hm-page .hm-thread-side { align-self: start; gap: 4px; padding-top: 2px; }
  .hm-page .hm-unread-badge { min-width: 18px; height: 18px; padding: 0; font-size: 10px; border-radius: 999px; }
  .hm-page .hm-thread-status {
    margin-top: 4px;
    padding: 0;
    border-radius: 0;
    background: transparent;
    color: var(--hm-orange);
    font-size: 10.5px;
  }
  .hm-page .hm-thread-item:focus-visible,
  .hm-page .hm-side-filter:focus-visible,
  .hm-page .hm-hero-ann:focus-visible,
  .hm-page .hm-new-chat-btn:focus-visible {
    box-shadow: 0 0 0 3px var(--hm-primary-soft) !important;
  }

  /* No nested white input frame: an integrated, compact composer with accessible actions. */
  .hm-page .hm-composer-wrap {
    padding: 6px 10px 8px;
    background: var(--hm-surface);
    border-top: 1px solid var(--hm-border-light);
    backdrop-filter: none;
    -webkit-backdrop-filter: none;
  }
  .hm-page .hm-composer {
    min-height: 36px;
    padding: 0;
    gap: 8px;
    border: 0;
    border-radius: 0;
    background: transparent;
    box-shadow: none;
  }
  .hm-page .hm-composer-attach,
  .hm-page .hm-emoji-btn {
    width: 32px;
    height: 32px;
    border: 1px solid transparent;
    border-radius: var(--hm-radius-control);
    background: var(--hm-surface-soft);
    color: var(--hm-muted);
  }
  .hm-page .hm-composer-input {
    min-height: 34px;
    height: 34px;
    padding: 0 5px;
    border: 0 !important;
    border-radius: 0;
    background: transparent !important;
    box-shadow: none !important;
    font-size: 13px;
    font-weight: 450;
  }
  .hm-page .hm-composer-input:focus,
  .hm-page .hm-composer-input:focus-visible { box-shadow: none !important; }
  .hm-page .hm-send-btn {
    width: 34px;
    height: 34px;
    border-radius: var(--hm-radius-control);
    box-shadow: 0 5px 11px color-mix(in srgb, var(--hm-primary) 13%, transparent);
  }
  .hm-page .hm-composer-attach:focus-visible,
  .hm-page .hm-emoji-btn:focus-visible,
  .hm-page .hm-send-btn:focus-visible {
    box-shadow: 0 0 0 3px var(--hm-primary-soft) !important;
  }
  .hm-page .hm-send-btn svg { width: 19px; height: 19px; }

  /* Dense desktop: keep header buttons readable without clipping the decorative area. */
  @media (max-width: 1420px) {
    .hm-page .hm-banner { grid-template-columns: minmax(210px, .8fr) minmax(420px, 1.2fr); }
    .hm-page .hm-banner-tools .hm-toolbar-search { width: 180px; }
  }
  @media (max-width: 1120px) {
    .hm-page .hm-banner { grid-template-columns: 1fr; }
    .hm-page .hm-banner-art { display: none; }
    .hm-page .hm-banner-tools {
      position: static;
      transform: none;
      max-width: none;
      justify-content: flex-start;
      padding: 0 16px 14px;
    }
  }
  @media (max-width: 920px) {
    .hm-page .hm-banner { grid-template-columns: 1fr; min-height: auto; gap: 0; }
    .hm-page .hm-banner-copy { padding: 15px 15px 8px; }
    .hm-page .hm-banner-copy p { max-width: 100%; }
    .hm-page .hm-banner-tools { padding: 0 15px 14px; justify-content: flex-start; transform: none; flex-wrap: wrap; }
    .hm-page .hm-banner-tools .hm-toolbar-search { width: min(260px, 44vw); flex: 1 1 150px; }
  }
  @media (max-width: 480px) {
    .hm-page .hm-banner-tools { gap: 6px; }
    .hm-page .hm-banner-tools .hm-toolbar-search { order: 3; flex-basis: 100%; width: 100%; }
    .hm-page .hm-thread-list { padding-inline: 7px; }
    .hm-page .hm-thread-item { padding: 8px; grid-template-columns: 40px minmax(0,1fr) auto; min-height: 62px; gap: 8px; }
    .hm-page .hm-thread-avatar { width: 40px; height: 40px; }
    .hm-page .hm-composer-wrap { padding: 7px 8px; }
    .hm-page .hm-composer { gap: 4px; }
    .hm-page .hm-composer-attach,.hm-page .hm-emoji-btn { width: 36px; height: 36px; }
    .hm-page .hm-send-btn { width: 39px; height: 39px; }
  }

</style>

<script>
(function () {
  'use strict';

  var root = document.querySelector('[data-simple-messages]');
  if (!root) return;

  var config = {
    apiBase: <?= json_encode($messagesApiBase); ?>,
    annApiBase: <?= json_encode($announcementsApiBase); ?>,
    baseUrl: <?= json_encode($appBaseUrl); ?>,
    authQuery: (<?= json_encode($authQuery); ?> || String(window.location.search || '').replace(/^\?/, '')),
    csrfName: <?= json_encode($csrfTokenName); ?>,
    csrfHash: <?= json_encode($csrfHash); ?>,
    currentUserId: <?= json_encode($currentUserId); ?>,
    currentFactorUserId: <?= json_encode($currentFactorUserId); ?>,
    canSend: <?= $canSendMessages ? 'true' : 'false'; ?>,
    canAnnounce: <?= $canAnnounce ? 'true' : 'false'; ?>,
    employeesPageUrl: <?= json_encode(site_url('hrms/admin/employees')); ?>,
    realtimeEnabled: <?= !empty($realtimeConfig['realtimeEnabled']) ? 'true' : 'false'; ?>,
    realtimeDebug: <?= !empty($realtimeConfig['realtimeDebug']) ? 'true' : 'false'; ?>,
    websocketUrl: <?= json_encode((string) ($realtimeConfig['websocketUrl'] ?? 'wss://efactor.tech:33060')); ?>,
    gridId: <?= json_encode((string) ($realtimeConfig['gridId'] ?? '')); ?>,
    gridDirectory: <?= json_encode(isset($realtimeConfig['gridDirectory']) && is_array($realtimeConfig['gridDirectory']) ? $realtimeConfig['gridDirectory'] : array(), JSON_UNESCAPED_SLASHES); ?>,
    realtimeDisabledReason: <?= json_encode((string) ($realtimeConfig['realtimeDisabledReason'] ?? '')); ?>
  };

  if (window.HRMS_MESSAGES_CONFIG && typeof window.HRMS_MESSAGES_CONFIG === 'object') {
    config.realtimeEnabled = !!window.HRMS_MESSAGES_CONFIG.realtimeEnabled;
    config.realtimeDebug = !!window.HRMS_MESSAGES_CONFIG.realtimeDebug;
    if (window.HRMS_MESSAGES_CONFIG.websocketUrl) {
      config.websocketUrl = String(window.HRMS_MESSAGES_CONFIG.websocketUrl);
    }
    if (Number(window.HRMS_MESSAGES_CONFIG.factorUserId || 0) > 0) {
      config.currentFactorUserId = Number(window.HRMS_MESSAGES_CONFIG.factorUserId);
      config.currentUserId = config.currentFactorUserId;
    }
    config.gridId = String(window.HRMS_MESSAGES_CONFIG.gridId || '');
    config.gridDirectory = window.HRMS_MESSAGES_CONFIG.gridDirectory && typeof window.HRMS_MESSAGES_CONFIG.gridDirectory === 'object'
      ? window.HRMS_MESSAGES_CONFIG.gridDirectory
      : {};
    config.realtimeDisabledReason = String(window.HRMS_MESSAGES_CONFIG.realtimeDisabledReason || '');
  }

  try {
    console.info('[HRMS Messaging] page', {
      realtimeEnabled: !!config.realtimeEnabled,
      factorUserId: Number(config.currentFactorUserId || 0),
      hasGridId: String(config.gridId || '') !== '',
      websocketUrl: String(config.websocketUrl || ''),
      reason: String(config.realtimeDisabledReason || '')
    });
    if (config.realtimeDisabledReason) {
      console.warn('[HRMS Messaging]', config.realtimeDisabledReason);
    }
  } catch (e) {}

  var els = {
    threadSearch: root.querySelector('[data-thread-search]'),
    workspaceSearch: root.querySelector('[data-workspace-search]'),
    threadList: root.querySelector('[data-thread-list]'),
    annList: root.querySelector('[data-ann-list]'),
    msgUnreadCount: root.querySelector('[data-msg-unread-count]'),
    annUnreadCount: root.querySelector('[data-ann-unread-count]'),
    emptyChat: root.querySelector('[data-empty-chat]'),
    emptyTitle: root.querySelector('[data-empty-title]'),
    emptyDesc: root.querySelector('[data-empty-desc]'),
    chatShell: root.querySelector('[data-chat-shell]'),
    chatAvatar: root.querySelector('[data-chat-avatar]'),
    chatTitle: root.querySelector('[data-chat-title]'),
    chatSubtitle: root.querySelector('[data-chat-subtitle]'),
    messageList: root.querySelector('[data-message-list]'),
    messageForm: root.querySelector('[data-message-form]'),
    messageInput: root.querySelector('[data-message-input]'),
    sendButton: root.querySelector('[data-send-message]'),
    userSearch: root.querySelector('[data-user-search]'),
    userResults: root.querySelector('[data-user-results]'),
    composeTabs: root.querySelectorAll('[data-compose-mode]'),
    groupPanel: root.querySelector('[data-group-panel]'),
    groupTitle: root.querySelector('[data-group-title]'),
    selectedMembers: root.querySelector('[data-selected-members]'),
    groupActions: root.querySelector('[data-group-actions]'),
    modalBackdrop: root.querySelector('[data-modal-backdrop]'),
    newMsgModal: root.querySelector('[data-new-message-modal]'),
    tabs: root.querySelectorAll('[data-tab]'),
    fileInput: root.querySelector('[data-message-files]'),
    filePreview: root.querySelector('[data-file-preview]'),
    emojiPanel: root.querySelector('[data-emoji-panel]'),
    annViewer: root.querySelector('[data-ann-viewer]'),
    annViewerTitle: root.querySelector('[data-ann-viewer-title]'),
    annViewerBadges: root.querySelector('[data-ann-viewer-badges]'),
    annViewerMeta: root.querySelector('[data-ann-viewer-meta]'),
    annViewerBody: root.querySelector('[data-ann-viewer-body]'),
    annViewerStats: root.querySelector('[data-ann-viewer-stats]'),
    annModalBackdrop: root.querySelector('[data-ann-modal-backdrop]'),
    annModal: root.querySelector('[data-ann-modal]'),
    annTitle: root.querySelector('[data-ann-title]'),
    annBody: root.querySelector('[data-ann-body]'),
    annPin: root.querySelector('[data-ann-pin]'),
    annExpires: root.querySelector('[data-ann-expires]'),
    annSubmit: root.querySelector('[data-ann-submit]'),
    scopeSelectWrap: root.querySelector('[data-scope-select-wrap]'),
    scopeItems: root.querySelector('[data-scope-items]'),
    inThreadSearch: root.querySelector('[data-in-thread-search]'),
    replyBar: root.querySelector('[data-reply-bar]'),
    replyBarName: root.querySelector('[data-reply-bar-name]'),
    replyBarPreview: root.querySelector('[data-reply-bar-preview]'),
    threadFlagPin: root.querySelector('[data-thread-flag-pin]'),
    threadFlagMute: root.querySelector('[data-thread-flag-mute]'),
    threadFlagArchive: root.querySelector('[data-thread-flag-archive]'),
    groupDetailsBtn: root.querySelector('[data-open-group-details]'),
    groupDrawer: root.querySelector('[data-group-drawer]'),
    groupRenameInput: root.querySelector('[data-group-rename-input]'),
    groupMemberList: root.querySelector('[data-group-member-list]'),
    groupAddSearch: root.querySelector('[data-group-add-search]'),
    groupAddResults: root.querySelector('[data-group-add-results]'),
    showArchivedBtn: root.querySelector('[data-show-archived]'),
    threadFilterButtons: root.querySelectorAll('[data-thread-filter]'),
    filterCounts: root.querySelectorAll('[data-filter-count]'),
    contactPanel: root.querySelector('[data-contact-panel]'),
    contactAvatar: root.querySelector('[data-contact-avatar]'),
    contactTitle: root.querySelector('[data-contact-title]'),
    contactSubtitle: root.querySelector('[data-contact-subtitle]'),
    contactContent: root.querySelector('[data-contact-content]'),
    contactTabs: root.querySelectorAll('[data-contact-tab]'),
    contactMembersTab: root.querySelector('[data-contact-members-tab]'),
    contactProfile: root.querySelector('[data-contact-profile]'),
    newChatMenu: root.querySelector('[data-new-chat-menu]'),
    newChatToggle: root.querySelector('[data-new-chat-toggle]'),
    listTitle: root.querySelector('[data-list-title]'),
    listMenu: root.querySelector('[data-list-menu]'),
    listMenuToggle: root.querySelector('[data-list-menu-toggle]'),
    annBanner: root.querySelector('[data-ann-banner]'),
    annBannerTitle: root.querySelector('[data-ann-banner-title]'),
    annBannerBody: root.querySelector('[data-ann-banner-body]')
  };

  var state = {
    users: [],
    threads: [],
    inboxThreads: [],
    messages: [],
    announcements: [],
    scopeData: { departments: [], designations: [], branches: [] },
    scopeType: 'all',
    selectedScopeIds: [],
    composeMode: 'direct',
    selectedGroupMembers: [],
    activeTab: 'messages',
    activeThreadId: 0,
    activeThread: null,
    activeAnnouncementId: 0,
    pendingFiles: [],
    busy: false,
    messagingReady: false,
    messagingInitError: '',
    pollBusy: false,
    pollTimer: null,
    threadPollTimer: null,
    annPollTimer: null,
    /** message id string → true (dedupe REST + WS + poll) */
    seenMessageIds: {},
    realtimePublishStatus: {},
    replyTo: null,
    hasMore: false,
    showArchived: false,
    threadFilter: 'all',
    contactTab: 'about',
    contactPanelVisible: false,
    contactPanelInitialized: false,
    searchHitMessageId: '',
    groupDrawerMembers: []
  };

  var REACTION_EMOJIS = ['👍', '❤️', '😂', '😮', '😢', '🙏'];
  var EMOJI_CATALOG = [
    { id: 'smileys', glyph: '😀', items: [
      ['😀','grin'],['😁','beam'],['😂','joy laugh'],['🤣','rofl'],['😊','blush'],['😍','heart eyes love'],['😘','kiss'],['😎','cool'],
      ['🤔','think'],['😅','sweat'],['😢','cry sad'],['😭','sob'],['😡','angry'],['😴','sleep'],['🙄','roll'],['😮','wow'],
      ['🤗','hug'],['🙂','smile'],['😉','wink'],['😇','angel'],['😤','frustrated'],['🤯','mind blown'],['😬','grimace'],['😏','smirk']
    ]},
    { id: 'people', glyph: '👋', items: [
      ['👍','thumbs up yes'],['👎','thumbs down no'],['👏','clap'],['🙏','thanks pray'],['🤝','handshake deal'],['👋','wave hi'],['💪','strong'],['✌️','peace'],
      ['👌','ok'],['🤞','fingers crossed'],['👀','eyes look'],['🧠','brain'],['💬','chat'],['❤️','heart love'],['🔥','fire'],['⭐','star'],
      ['💯','hundred'],['✅','check done'],['❌','no cross'],['🎉','party'],['📌','pin'],['💡','idea']
    ]},
    { id: 'animals', glyph: '🐶', items: [
      ['🐶','dog'],['🐱','cat'],['🐭','mouse'],['🐰','rabbit'],['🦊','fox'],['🐻','bear'],['🐼','panda'],['🐨','koala'],
      ['🦁','lion'],['🐯','tiger'],['🐮','cow'],['🐷','pig'],['🐸','frog'],['🐵','monkey'],['🐔','chicken'],['🐦','bird'],
      ['🐟','fish'],['🐝','bee'],['🦋','butterfly'],['🌸','flower']
    ]},
    { id: 'food', glyph: '🍔', items: [
      ['🍏','apple'],['🍕','pizza'],['🍔','burger'],['🍟','fries'],['🌮','taco'],['🍣','sushi'],['🍜','noodles'],['🍩','donut'],
      ['🍪','cookie'],['🍰','cake'],['☕','coffee'],['🍵','tea'],['🍺','beer'],['🥤','drink'],['🥗','salad'],['🍦','ice cream']
    ]},
    { id: 'activity', glyph: '⚽', items: [
      ['⚽','football soccer'],['🏀','basketball'],['🎾','tennis'],['🏏','cricket'],['🎯','target'],['🎮','game'],['🎵','music'],['🎸','guitar'],
      ['🏆','trophy win'],['🥇','medal'],['🎬','film'],['🎨','art'],['📷','camera'],['✈️','flight travel'],['🚗','car'],['🏠','home']
    ]},
    { id: 'objects', glyph: '📎', items: [
      ['📎','clip attach'],['📁','folder'],['📅','calendar'],['⏰','clock time'],['📞','phone'],['💻','laptop'],['📧','email'],['🔒','lock'],
      ['🔑','key'],['📝','note'],['📊','chart'],['💰','money'],['🎁','gift'],['🔔','bell'],['📎','paperclip'],['🖊️','pen']
    ]},
    { id: 'symbols', glyph: '✳️', items: [
      ['✅','yes'],['❌','no'],['⚠️','warning'],['❓','question'],['❗','exclaim'],['♻️','recycle'],['➕','plus'],['➖','minus'],
      ['🔵','blue'],['🟢','green'],['🟡','yellow'],['🔴','red'],['⚫','black'],['⚪','white'],['💤','zzz'],['💥','boom']
    ]}
  ];
  var emojiCategory = 'recent';
  var markReadInflight = {};

  function esc(value) {
    return String(value === null || value === undefined ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function initials(name) {
    var clean = String(name || 'U').trim();
    if (!clean) return 'U';
    var parts = clean.split(/\s+/);
    if (parts.length === 1) return parts[0].charAt(0).toUpperCase();
    return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
  }

  function messageIdKey(id) {
    if (id === null || id === undefined || id === '') return '';
    return String(id);
  }

  function rememberMessageIds(messages) {
    messages = Array.isArray(messages) ? messages : [];
    messages.forEach(function (msg) {
      markMessageSeen(msg && msg.id);
    });
  }

  function hasSeenMessageId(id) {
    var key = messageIdKey(id);
    return !!(key && state.seenMessageIds[key]);
  }

  function markMessageSeen(id) {
    var key = messageIdKey(id);
    if (!key) return;
    state.seenMessageIds[key] = true;
  }

  function getLatestMessageId(messages) {
    messages = Array.isArray(messages) ? messages : [];
    if (!messages.length) return 0;
    return Number(messages[messages.length - 1].id || 0);
  }

  function markThreadReadExplicit(threadId, lastMessageId) {
    threadId = Number(threadId || 0);
    lastMessageId = Number(lastMessageId || 0);
    if (threadId <= 0 || lastMessageId <= 0) return Promise.resolve();
    if (document.visibilityState !== 'visible') return Promise.resolve();
    var inflightKey = threadId + ':' + lastMessageId;
    if (markReadInflight[inflightKey]) return markReadInflight[inflightKey];
    var fd = new FormData();
    fd.append('last_read_message_id', String(lastMessageId));
    var req = request('/thread/' + threadId + '/read', { method: 'POST', body: fd }).then(function (data) {
      var thread = findThreadInState(threadId);
      if (thread) thread.unread_count = 0;
      if (data.counts) setMessageCounts(data.counts);
      renderThreads();
    }).catch(function () { /* non-blocking */ }).finally(function () {
      delete markReadInflight[inflightKey];
    });
    markReadInflight[inflightKey] = req;
    return req;
  }

  function markActiveThreadReadIfVisible() {
    if (document.visibilityState !== 'visible') return;
    if (!state.activeThreadId || !state.messages || !state.messages.length) return;
    markThreadReadExplicit(state.activeThreadId, getLatestMessageId(state.messages));
  }

  function formatRealtimeClock(isoOrDate) {
    var raw = String(isoOrDate || '').trim();
    if (!raw) {
      var now = new Date();
      var h = now.getHours();
      var m = now.getMinutes();
      var ampm = h >= 12 ? 'PM' : 'AM';
      h = h % 12; if (h === 0) h = 12;
      return h + ':' + (m < 10 ? '0' : '') + m + ' ' + ampm;
    }
    var d = new Date(raw);
    if (isNaN(d.getTime())) return raw;
    var hh = d.getHours();
    var mm = d.getMinutes();
    var ap = hh >= 12 ? 'PM' : 'AM';
    hh = hh % 12; if (hh === 0) hh = 12;
    return hh + ':' + (mm < 10 ? '0' : '') + mm + ' ' + ap;
  }

  function messageDayLabel(msg) {
    var raw = String((msg && msg.created_at) || '').trim();
    if (!raw) return '';
    var parsed = new Date(raw.indexOf('T') === -1 ? raw.replace(' ', 'T') : raw);
    if (isNaN(parsed.getTime())) return '';
    var now = new Date();
    var sameDay = parsed.getFullYear() === now.getFullYear() && parsed.getMonth() === now.getMonth() && parsed.getDate() === now.getDate();
    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var label = months[parsed.getMonth()] + ' ' + parsed.getDate() + ', ' + parsed.getFullYear();
    return sameDay ? ('Today, ' + label) : label;
  }

  /**
   * Map protocol v1 / normalized WS event → existing HRMS message row shape.
   */
  function normalizeRealtimeMessageForUi(event) {
    event = event || {};
    var me = Number(config.currentFactorUserId || config.currentUserId || 0);
    var senderId = Number(event.senderFactorUserId || event.fromUserId || 0);
    var threadId = Number(event.threadId || event.conversationId || 0);
    var msgId = event.messageId;
    var numericId = Number(msgId);
    var id = (!isNaN(numericId) && numericId > 0) ? numericId : msgId;
    var body = String(event.body || '');
    var createdAt = String(event.createdAt || '');
    var attachments = Array.isArray(event.attachments) ? event.attachments : [];
    return {
      id: id,
      thread_id: threadId,
      sender_id: senderId,
      sender_factor_user_id: senderId,
      sender_name: senderId === me ? (<?= json_encode($currentUserName); ?> || 'You') : 'User',
      sender_initials: senderId === me ? initials(<?= json_encode($currentUserName); ?> || 'U') : 'U',
      sender_profile_photo_path: '',
      message_type: String(event.messageType || 'text'),
      body: body,
      has_attachments: attachments.length ? 1 : 0,
      attachments: attachments,
      created_at: createdAt,
      created_label: createdAt,
      created_time: formatRealtimeClock(createdAt),
      is_mine: me > 0 && senderId === me,
      read_receipt: {},
      realtime: true,
      realtime_status: String(event.status || 'sent'),
      reply_to_message_id: Number(event.replyToMessageId || event.reply_to_message_id || 0) || 0,
      reply_preview: String(event.replyPreview || event.reply_preview || ''),
      reply_sender_name: String(event.replySenderName || event.reply_sender || event.reply_sender_name || ''),
      reactions: Array.isArray(event.reactions) ? event.reactions : [],
      is_deleted: 0,
      delivery_status: String(event.status || 'saved')
    };
  }

  function findThreadInState(threadId) {
    threadId = Number(threadId || 0);
    for (var i = 0; i < state.threads.length; i++) {
      if (Number(state.threads[i].id || 0) === threadId) return state.threads[i];
    }
    return null;
  }

  function updateThreadPreviewFromRealtime(msg) {
    var threadId = Number(msg.thread_id || 0);
    if (threadId <= 0) return;
    var thread = findThreadInState(threadId);
    var me = Number(config.currentFactorUserId || config.currentUserId || 0);
    var preview = String(msg.body || '').trim();
    if (!preview && msg.has_attachments) {
      var attachmentCount = Array.isArray(msg.attachments) ? msg.attachments.length : 0;
      var firstAttachment = attachmentCount ? msg.attachments[0] : null;
      preview = attachmentCount > 1
        ? attachmentCount + ' attachments'
        : (firstAttachment && firstAttachment.is_image ? 'Photo' : 'Attachment');
    }
    if (!thread) {
      // Unknown conversation: lightweight list reconciliation only (not a full message GET).
      loadThreadsSilent('ws');
      return;
    }
    thread.last_message_preview = preview || thread.last_message_preview || '';
    thread.last_message_at = msg.created_at || thread.last_message_at;
    thread.last_message_label = 'Just now';
    if (me > 0 && Number(msg.sender_factor_user_id || 0) !== me && Number(state.activeThreadId || 0) !== threadId) {
      thread.unread_count = Number(thread.unread_count || 0) + 1;
    }
    // Move to top
    state.threads = [thread].concat(state.threads.filter(function (t) {
      return Number(t.id || 0) !== threadId;
    }));
    renderThreads();
    var unreadTotal = 0;
    state.threads.forEach(function (t) { unreadTotal += Number(t.unread_count || 0); });
    setMessageCounts({ unread: unreadTotal });
  }

  /**
   * Direct-render path for chat/message.new — no GET /thread for normal live messages.
   */
  function liveMessageTrace(action, event, extra) {
    try {
      console.info('[HRMS Messaging] live message', action, Object.assign({
        conversationId: Number(event.conversationId || event.threadId || 0),
        messageId: event.messageId != null ? String(event.messageId) : '',
        fromUserId: Number(event.fromUserId || event.senderFactorUserId || 0),
        toUserId: Number(event.toUserId || event.toFactorUserId || 0),
        raw: event.raw || null
      }, extra || {}));
    } catch (e) {}
  }

  function applyRealtimeMessage(event) {
    event = event || {};
    if (event.kind && event.kind !== 'message') return;
    liveMessageTrace('received', event);

    var msg = normalizeRealtimeMessageForUi(event);
    var threadId = Number(msg.thread_id || 0);
    var idKey = messageIdKey(msg.id);
    var me = Number(config.currentFactorUserId || config.currentUserId || 0);
    var activeThreadId = Number(state.activeThreadId || 0);

    if (!idKey || threadId <= 0) {
      liveMessageTrace('ignored', event, { reason: 'missing conversation or message id' });
      return;
    }

    // Soft filter: if to_user_id present and not me and not mine, ignore.
    var toId = Number(event.toFactorUserId || event.toUserId || 0);
    if (toId > 0 && me > 0 && String(toId) !== String(me) && Number(msg.sender_factor_user_id || 0) !== me) {
      liveMessageTrace('ignored', event, { reason: 'addressed to another user', factorUserId: me });
      return;
    }

    if (!Number(msg.sender_factor_user_id || 0)) {
      liveMessageTrace('sender grid was not mapped to a user id', event);
    }

    var knownThread = findThreadInState(threadId);
    if (!knownThread && threadId !== activeThreadId) {
      // WS routing privacy is infrastructure-owned; reconcile thread list only (no message body render).
      liveMessageTrace('list refresh only', event, { reason: 'conversation is not open on this page' });
      loadThreadsSilent('ws');
      return;
    }

    if (hasSeenMessageId(idKey)) {
      liveMessageTrace('already on screen', event, { reason: 'this message id was already loaded' });
      return;
    }
    markMessageSeen(idKey);

    if (threadId === activeThreadId) {
      // Prefer sender display name from open thread for peer messages.
      if (!msg.is_mine && state.activeThread && state.activeThread.other_user) {
        var ou = state.activeThread.other_user;
        if (ou.display_name) {
          msg.sender_name = ou.display_name;
          msg.sender_initials = ou.initials || initials(ou.display_name);
          msg.sender_profile_photo_path = ou.profile_photo_path || '';
        }
      }
      state.messages = (state.messages || []).concat([msg]);
      renderMessages(state.messages, { keepBottom: true });
      renderContactPanel();
      updateThreadPreviewFromRealtime(msg);
      liveMessageTrace('shown', event, { reason: 'added to the open conversation' });
      if (document.visibilityState === 'visible') {
        markThreadReadExplicit(threadId, Number(msg.id || 0));
      }
      return;
    }

    // Other conversation: preview/unread only — do not switch, do not GET thread.
    liveMessageTrace('shown in list', event, { reason: 'another conversation was updated' });
    updateThreadPreviewFromRealtime(msg);
  }

  function handleRealtimeMessageMutation(event) {
    event = event || {};
    var threadId = Number(event.threadId || event.conversationId || 0);
    if (threadId !== Number(state.activeThreadId || 0)) return;
    var mid = messageIdKey(event.messageId);
    if (!mid) return;
    var kind = String(event.kind || '');
    state.messages = (state.messages || []).map(function (msg) {
      if (messageIdKey(msg.id) !== mid) return msg;
      if (kind === 'message_deleted') {
        msg.is_deleted = 1;
        msg.body = '';
        msg.attachments = [];
        return msg;
      }
      if (kind === 'message_updated') {
        if (event.body != null && String(event.body) !== '') msg.body = String(event.body);
        msg.is_edited = true;
        return msg;
      }
      if (kind === 'reaction_updated' && event.reactions) {
        msg.reactions = event.reactions;
        return msg;
      }
      return msg;
    });
    renderMessages(state.messages, { keepBottom: true });
    renderContactPanel();
  }

  function reconcileAfterReconnect() {
    loadThreadsSilent('ws');
    if (state.activeThreadId) refreshActiveThreadSilent('ws');
  }

  function profilePhotoUrl(path) {
    path = String(path || '').trim();
    if (!path || path === 'null' || path === 'undefined') return '';
    if (/^(https?:)?\/\//i.test(path) || path.indexOf('data:') === 0) return path;
    var base = String(config.baseUrl || '').replace(/\/+$/, '');
    path = path.replace(/^\/+/, '');
    return base + '/' + path;
  }

  function avatarInnerHtml(name, photoPath, fallbackInitials) {
    var photo = profilePhotoUrl(photoPath);
    var ini = fallbackInitials || initials(name || 'User');
    var label = esc(name || 'User');
    if (!photo) return '<span class="hm-avatar-fallback">' + esc(ini) + '</span>';
    return '<img src="' + esc(photo) + '" alt="' + label + '" loading="lazy" onerror="this.parentNode.classList.remove(\'has-photo\');this.remove();">' +
      '<span class="hm-avatar-fallback">' + esc(ini) + '</span>';
  }

  function avatarBox(className, name, photoPath, fallbackInitials, extraHtml) {
    var photo = profilePhotoUrl(photoPath);
    return '<div class="' + className + (photo ? ' has-photo' : '') + '">' +
      avatarInnerHtml(name, photoPath, fallbackInitials) + (extraHtml || '') + '</div>';
  }

  function refreshIcons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }


  function showPopup(message, type, title) {
    type = type || 'info';
    message = message || 'Please try again.';

    if (/not active/i.test(String(message))) {
      title = 'User is inactive';
      message = 'This employee is inactive, so a conversation cannot be started. Activate the employee/app access first, then try again.';
    } else if (/does not have app login access/i.test(String(message))) {
      title = 'App login not enabled';
      message = 'This employee does not have app login access yet. Enable app access or send the registration link before starting a conversation.';
    } else {
      title = title || (type === 'error' ? 'Action needed' : (type === 'warning' ? 'Please check' : 'Message'));
    }

    var oldPopup = root.querySelector('.hm-popup-overlay') || document.querySelector('.hm-popup-overlay');
    if (oldPopup && oldPopup.parentNode) oldPopup.parentNode.removeChild(oldPopup);
    var icon = type === 'error' ? 'alert-circle' : (type === 'warning' ? 'alert-triangle' : 'info');
    var overlay = document.createElement('div');
    overlay.className = 'hm-popup-overlay';
    overlay.innerHTML = '<div class="hm-popup is-' + esc(type) + '" role="dialog" aria-modal="true">' +
      '<div class="hm-popup-head">' +
      '<span class="hm-popup-icon"><i data-lucide="' + icon + '"></i></span>' +
      '<h3 class="hm-popup-title">' + esc(title) + '</h3>' +
      '<button type="button" class="hm-icon-btn" data-hm-popup-close aria-label="Close"><i data-lucide="x"></i></button>' +
      '</div>' +
      '<div class="hm-popup-body">' + esc(message) + '</div>' +
      '<div class="hm-popup-actions"><button type="button" class="hm-popup-ok" data-hm-popup-close>OK</button></div>' +
      '</div>';
    root.appendChild(overlay);
    refreshIcons();
    var close = function () { if (overlay && overlay.parentNode) overlay.parentNode.removeChild(overlay); };
    overlay.addEventListener('click', function (event) {
      if (event.target === overlay || event.target.closest('[data-hm-popup-close]')) close();
    });
    document.addEventListener('keydown', function onKey(event) {
      if (event.key === 'Escape') {
        close();
        document.removeEventListener('keydown', onKey);
      }
    });
  }

  function debounce(fn, ms) {
    var timer = null;
    return function () {
      var args = arguments;
      clearTimeout(timer);
      timer = setTimeout(function () { fn.apply(null, args); }, ms);
    };
  }

  function baseApiUrl(base, path, params) {
    var url = new URL(String(base || '').replace(/\/$/, '') + path, window.location.origin);
    if (config.authQuery) {
      new URLSearchParams(config.authQuery).forEach(function (v, k) { url.searchParams.set(k, v); });
    }
    if (params) {
      Object.keys(params).forEach(function (key) {
        if (params[key] !== undefined && params[key] !== null && params[key] !== '') {
          url.searchParams.set(key, params[key]);
        }
      });
    }
    return url.toString();
  }

  function appendCsrf(opts) {
    opts = opts || {};
    var method = String(opts.method || 'GET').toUpperCase();
    if (method === 'GET' || method === 'HEAD') return opts;
    if (!config.csrfName || !config.csrfHash) return opts;
    opts.headers = opts.headers || {};
    opts.headers['X-CSRF-TOKEN'] = config.csrfHash;
    if (opts.body instanceof FormData) {
      if (!opts.body.has(config.csrfName)) opts.body.append(config.csrfName, config.csrfHash);
    }
    return opts;
  }

  function requestFrom(base, path, opts, params) {
    opts = appendCsrf(Object.assign({}, opts || {}));
    opts.headers = Object.assign({
      'X-Requested-With': 'XMLHttpRequest',
      'Accept': 'application/json'
    }, opts.headers || {});
    opts.credentials = 'same-origin';
    if (!opts.method || String(opts.method).toUpperCase() === 'GET') opts.cache = 'no-store';
    return fetch(baseApiUrl(base, path, params), opts).then(function (res) {
      var csrfHeader = res.headers ? res.headers.get('X-CSRF-TOKEN') : '';
      return res.text().then(function (text) {
        var json = null;
        try { json = text ? JSON.parse(text) : null; } catch (e) { json = null; }
        if (json && json.csrf_token_name) config.csrfName = json.csrf_token_name;
        if (json && json.csrf_hash) config.csrfHash = json.csrf_hash;
        if (csrfHeader) config.csrfHash = csrfHeader;
        if (!res.ok || !json || json.success !== true) {
          var failure = new Error((json && json.message) ? json.message : 'Request failed (' + res.status + ')');
          var debugDetail = json && json.data && json.data.debug ? String(json.data.debug) : '';
          try {
            console.error('[HRMS Messaging]', String(path || ''), res.status, failure.message, debugDetail);
          } catch (logError) {}
          throw failure;
        }
        return json.data || {};
      });
    });
  }

  function request(path, opts, params) {
    return requestFrom(config.apiBase, path, opts, params);
  }

  function annRequest(path, opts, params) {
    return requestFrom(config.annApiBase, path, opts, params);
  }

  function setMessageCounts(counts) {
    counts = counts || {};
    var unread = Number(counts.unread || 0);
    if (els.msgUnreadCount) els.msgUnreadCount.textContent = unread > 0 ? String(unread) : '';
    renderThreadFilterCounts();
  }

  function setAnnouncementCounts(counts) {
    counts = counts || {};
    var unread = Number(counts.unread || 0);
    if (els.annUnreadCount) els.annUnreadCount.textContent = unread > 0 ? String(unread) : '';
    if (typeof renderThreadFilterCounts === 'function') renderThreadFilterCounts();
    if (typeof renderAnnouncementBanner === 'function') renderAnnouncementBanner();
  }

  function showPane(kind) {
    state.activeTab = kind;
    Array.prototype.forEach.call(els.tabs || [], function (tab) {
      tab.classList.toggle('active', tab.getAttribute('data-tab') === kind);
    });
    if (els.listTitle) els.listTitle.textContent = kind === 'announcements' ? 'Announcements' : 'Conversations';
    root.classList.toggle('hm-reading-ann', kind === 'announcements');
    if (els.threadList) els.threadList.hidden = kind !== 'messages';
    if (els.annList) els.annList.hidden = kind !== 'announcements';
    if (kind === 'messages') {
      hideAnnouncementViewer();
      if (state.activeThread) renderChat(state.activeThread, state.messages);
      else renderEmptyChat('No conversation selected', 'Choose a conversation from the left or start a new message.');
    } else {
      if (els.contactPanel) els.contactPanel.hidden = true;
      root.classList.remove('hm-contact-expanded');
      if (els.chatShell) els.chatShell.hidden = true;
      renderAnnouncementList();
      if (state.activeAnnouncementId) {
        var active = findAnnouncement(state.activeAnnouncementId);
        if (active) renderAnnouncementViewer(active);
      } else {
        renderEmptyChat('No announcement selected', 'Choose an announcement from the left or create a new one.');
      }
    }
  }

  function isGroupThread(thread) {
    return String((thread && thread.thread_type) || '').toLowerCase() === 'group' || !!(thread && thread.is_group);
  }

  function rememberInboxThreads() {
    if (!state.showArchived) state.inboxThreads = (state.threads || []).slice();
  }

  function renderThreads() {
    if (!els.threadList) return;
    var visibleThreads = (state.threads || []).filter(function (thread) {
      var isGroup = isGroupThread(thread);
      if (state.threadFilter === 'unread') return Number(thread.unread_count || 0) > 0;
      if (state.threadFilter === 'direct') return !isGroup;
      if (state.threadFilter === 'groups') return isGroup;
      if (state.threadFilter === 'starred') return !!Number(thread.is_pinned || 0);
      return true;
    });
    renderThreadFilterCounts();
    var annRow = announcementInboxRow();
    if (!visibleThreads.length && !annRow) {
      var emptyCopy = state.threadFilter === 'starred'
        ? 'No pinned conversations. Pin a chat from its details panel.'
        : (state.threadFilter === 'direct' ? 'No direct conversations yet.' : (state.threadFilter === 'groups' ? 'No group conversations yet.' : 'No conversations yet. Use New Chat to start one.'));
      els.threadList.innerHTML = '<div class="hm-list-note">' + esc(emptyCopy) + '</div>';
      return;
    }
    els.threadList.innerHTML = visibleThreads.map(function (thread) {
      var user = thread.other_user || {};
      var isGroup = isGroupThread(thread);
      var name = thread.title || user.display_name || 'Conversation';
      var ini = user.initials || initials(name);
      var unread = Number(thread.unread_count || 0);
      var active = Number(thread.id || 0) === Number(state.activeThreadId || 0) ? ' active' : '';
      var isInvite = !!thread.is_pending_invite || (!thread.can_send && !!thread.requires_acceptance);
      var preview = isInvite ? (thread.is_pending_invite ? 'Invitation pending your response.' : 'Waiting for acceptance.') : (thread.last_message_preview || 'No messages yet.');
      var online = (!isGroup && user.is_online) ? '<span class="hm-online-dot"></span>' : '';
      var avatar = isGroup
        ? '<div class="hm-thread-avatar hm-group-avatar"><i data-lucide="users"></i></div>'
        : avatarBox('hm-thread-avatar', name, user.profile_photo_path || '', ini, online);
      var pinMark = thread.is_pinned ? '<span class="hm-thread-pin" title="Pinned"><i data-lucide="pin"></i></span>' : '';
      var unreadClass = thread.is_muted ? ' is-muted' : '';
      return '<button type="button" class="hm-thread-item' + active + (isInvite ? ' is-invite' : '') + '" data-open-thread="' + Number(thread.id || 0) + '">' +
        avatar +
        '<div class="hm-thread-body">' +
        '<div class="hm-thread-name">' + pinMark + esc(name) + '</div>' +
        '<div class="hm-thread-preview">' + esc(preview) + '</div>' +
        (isInvite ? '<span class="hm-thread-status">Invitation</span>' : '') +
        '</div>' +
        '<div class="hm-thread-side">' +
        '<span class="hm-thread-time">' + esc(thread.last_message_label || '') + '</span>' +
        (unread > 0 ? '<span class="hm-unread-badge' + unreadClass + '">' + unread + '</span>' : '') +
        '</div>' +
        '</button>';
    }).join('') + annRow;
    refreshIcons();
  }

  function announcementInboxRow() {
    if (state.threadFilter !== 'all' && state.threadFilter !== 'unread') return '';
    var list = state.announcements || [];
    if (!list.length) return '';
    var unread = list.filter(function (ann) { return ann && !ann.is_read; });
    if (state.threadFilter === 'unread' && !unread.length) return '';
    var ann = unread[0] || list[0];
    var count = unread.length;
    return '<button type="button" class="hm-thread-item hm-thread-ann" data-open-ann="' + Number(ann.id || 0) + '">' +
      '<div class="hm-thread-avatar hm-ann-avatar"><i data-lucide="megaphone"></i></div>' +
      '<div class="hm-thread-body">' +
      '<div class="hm-thread-name">Announcements</div>' +
      '<div class="hm-thread-preview">' + esc(ann.title || ann.body || 'Announcement') + '</div>' +
      '</div>' +
      '<div class="hm-thread-side">' +
      '<span class="hm-thread-time">' + esc(ann.created_label || '') + '</span>' +
      (count ? '<span class="hm-unread-badge">' + count + '</span>' : '') +
      '</div></button>';
  }

  function renderAnnouncementBanner() {
    if (!els.annBanner) return;
    var unread = (state.announcements || []).filter(function (ann) { return ann && !ann.is_read; });
    var ann = unread[0] || null;
    var dismissed = 0;
    try { dismissed = Number(window.sessionStorage.getItem('hm-ann-banner') || 0); } catch (e) { dismissed = 0; }
    if (!ann || Number(ann.id || 0) === dismissed || state.activeTab === 'announcements') {
      els.annBanner.hidden = true;
      return;
    }
    els.annBanner.hidden = false;
    els.annBanner.setAttribute('data-ann-id', String(ann.id || 0));
    if (els.annBannerTitle) els.annBannerTitle.textContent = ann.title || 'Update';
    if (els.annBannerBody) els.annBannerBody.textContent = ann.body || '';
    refreshIcons();
  }

  function renderThreadFilterCounts() {
    if (!els.filterCounts || !els.filterCounts.length) return;
    var source = (!state.showArchived && Array.isArray(state.threads) && state.threads.length)
      ? state.threads
      : (state.inboxThreads || []);
    var counts = { all: source.length, direct: 0, groups: 0, starred: 0, unread: 0, announcements: (state.announcements || []).length };
    source.forEach(function (thread) {
      if (isGroupThread(thread)) counts.groups += 1;
      else counts.direct += 1;
      if (Number(thread.is_pinned || 0)) counts.starred += 1;
      if (Number(thread.unread_count || 0) > 0) counts.unread = (counts.unread || 0) + 1;
    });
    Array.prototype.forEach.call(els.filterCounts, function (node) {
      var type = node.getAttribute('data-filter-count');
      var value = counts[type];
      node.textContent = value ? String(value) : '';
    });
  }

  function sharedAttachments(imagesOnly) {
    var files = [];
    var usedIds = {};
    (state.messages || []).forEach(function (message) {
      if (message && message.is_deleted) return;
      (message && Array.isArray(message.attachments) ? message.attachments : []).forEach(function (attachment) {
        var id = Number(attachment.id || 0);
        if (!id || usedIds[id]) return;
        var filename = attachment.original_name || attachment.name || 'Attachment';
        var ext = String(attachment.extension || getFileExtension(filename)).toLowerCase();
        var isImage = !!attachment.is_image || ['jpg', 'jpeg', 'png', 'webp', 'gif'].indexOf(ext) !== -1;
        if (imagesOnly && !isImage) return;
        if (!imagesOnly && isImage) return;
        usedIds[id] = true;
        files.push(attachment);
      });
    });
    return files.reverse();
  }

  function conversationActionsHtml() {
    return '<section class="hm-contact-section"><h3 class="hm-contact-section-title">Conversation Actions</h3>' +
      '<button type="button" class="hm-action-row" data-thread-flag-pin><i data-lucide="pin"></i><span>Pin Conversation</span><i class="hm-action-chevron" data-lucide="chevron-right"></i></button>' +
      '<button type="button" class="hm-action-row" data-thread-flag-mute><i data-lucide="bell-off"></i><span>Mute Notifications</span><i class="hm-action-chevron" data-lucide="chevron-right"></i></button>' +
      '<button type="button" class="hm-action-row" data-thread-flag-archive><i data-lucide="archive"></i><span>Archive Conversation</span><i class="hm-action-chevron" data-lucide="chevron-right"></i></button>' +
      '<button type="button" class="hm-action-row is-danger" data-clear-chat><i data-lucide="trash-2"></i><span>Clear Chat</span><i class="hm-action-chevron" data-lucide="chevron-right"></i></button>' +
      '</section>';
  }

  function syncContactVisibility() {
    if (!els.contactPanel) return;
    var show = !!state.contactPanelVisible && state.activeTab !== 'announcements' && !!state.activeThread;
    els.contactPanel.hidden = !show;
    root.classList.toggle('hm-contact-expanded', show);
  }

  function renderContactPanel() {
    if (!els.contactPanel) return;
    var thread = state.activeThread;
    if (state.activeTab === 'announcements') {
      els.contactPanel.hidden = true;
      root.classList.remove('hm-contact-expanded');
      return;
    }
    if (!thread) {
      if (els.contactProfile) els.contactProfile.hidden = true;
      if (els.contactContent) els.contactContent.innerHTML = '<p class="hm-contact-note">Choose a conversation to see contact details, shared files, and actions.</p>';
      syncContactVisibility();
      return;
    }
    if (els.contactProfile) els.contactProfile.hidden = false;

    var user = thread.other_user || {};
    var isGroup = isGroupThread(thread);
    var name = thread.title || user.display_name || 'Conversation';
    var subtitle = isGroup
      ? ((Number(thread.member_count || 0) || 1) + ' members · Group conversation')
      : [user.user_type, user.department_name, user.designation_name].filter(Boolean).join(' · ') || 'Direct conversation';
    var photo = !isGroup ? (user.profile_photo_path || '') : '';

    if (els.contactAvatar) {
      els.contactAvatar.innerHTML = isGroup
        ? '<i data-lucide="users"></i>'
        : avatarInnerHtml(name, photo, user.initials || initials(name));
    }
    if (els.contactTitle) els.contactTitle.textContent = name;
    if (els.contactSubtitle) els.contactSubtitle.textContent = subtitle;
    if (state.contactTab === 'members') state.contactTab = 'about';

    Array.prototype.forEach.call(els.contactTabs || [], function (tab) {
      tab.classList.toggle('active', tab.getAttribute('data-contact-tab') === state.contactTab);
    });

    var content = '';
    if (state.contactTab === 'files' || state.contactTab === 'media') {
      var imagesOnly = state.contactTab === 'media';
      var files = sharedAttachments(imagesOnly);
      if (imagesOnly) {
        content = '<section class="hm-contact-section"><h3 class="hm-contact-section-title">Media</h3>';
        if (!files.length) content += '<p class="hm-contact-note">Photos shared in this conversation will appear here.</p>';
        else {
          content += '<div class="hm-media-grid">' + files.slice(0, 12).map(function (attachment) {
            var id = Number(attachment.id || 0);
            var href = baseApiUrl(config.apiBase, '/attachments/' + id, { inline: 1 });
            return '<a href="' + esc(href) + '" target="_blank" rel="noopener"><img src="' + esc(href) + '" alt="' + esc(attachment.original_name || 'Image') + '"></a>';
          }).join('') + '</div>';
        }
        content += '</section>';
      } else {
        content = '<section class="hm-contact-section"><h3 class="hm-contact-section-title">Shared Files</h3>';
        if (!files.length) content += '<p class="hm-contact-note">Files shared in this conversation will appear here.</p>';
        else {
          content += files.slice(0, 12).map(function (attachment) {
            var id = Number(attachment.id || 0);
            var filename = attachment.original_name || attachment.name || 'Attachment';
            var ext = String(attachment.extension || getFileExtension(filename)).toUpperCase() || 'FILE';
            var size = Number(attachment.size_bytes || attachment.size || 0);
            var href = baseApiUrl(config.apiBase, '/attachments/' + id);
            return '<a class="hm-contact-file" href="' + esc(href) + '" target="_blank" rel="noopener">' +
              '<span class="hm-contact-file-icon"><i data-lucide="file-text"></i></span>' +
              '<span><strong>' + esc(filename) + '</strong><span>' + esc(ext + (size ? ' · ' + formatBytes(size) : '')) + '</span></span></a>';
          }).join('');
        }
        content += '</section>';
      }
    } else if (state.contactTab === 'tasks') {
      content = '<section class="hm-contact-section"><h3 class="hm-contact-section-title">Tasks</h3><p class="hm-contact-note">No tasks are linked to this conversation.</p></section>';
    } else if (isGroup) {
      content = '<section class="hm-contact-section"><h3 class="hm-contact-section-title">Group details</h3>' +
        '<div class="hm-contact-line"><i data-lucide="users"></i><div><span>Members</span><strong>' + Number(thread.member_count || 0) + '</strong></div></div>' +
        '<div class="hm-contact-line"><i data-lucide="user"></i><div><span>Created by</span><strong>' + esc(thread.created_by_name || 'Conversation owner') + '</strong></div></div>' +
        '<button type="button" class="hm-invite-btn hm-contact-manage" data-open-group-details><i data-lucide="settings-2"></i>Manage group</button></section>' +
        conversationActionsHtml();
    } else {
      var directory = config.employeesPageUrl ? '<a href="' + esc(config.employeesPageUrl) + '">Employees</a>' : '';
      content = '<section class="hm-contact-section"><div class="hm-contact-section-head"><h3 class="hm-contact-section-title">Contact Information</h3>' + directory + '</div>' +
        '<div class="hm-contact-line"><i data-lucide="mail"></i><div><span>Email</span><strong>' + esc(user.work_email || user.email || 'Not provided') + '</strong></div></div>' +
        '<div class="hm-contact-line"><i data-lucide="hash"></i><div><span>Employee ID</span><strong>' + esc(user.employee_code || 'Not provided') + '</strong></div></div>' +
        '<div class="hm-contact-line"><i data-lucide="building-2"></i><div><span>Department</span><strong>' + esc(user.department_name || 'Not provided') + '</strong></div></div>' +
        '<div class="hm-contact-line"><i data-lucide="id-card"></i><div><span>Designation</span><strong>' + esc(user.designation_name || user.user_type || 'Not provided') + '</strong></div></div>' +
        '</section>' + conversationActionsHtml();
    }

    if (els.contactContent) els.contactContent.innerHTML = content;
    syncThreadHeaderFlags(thread);
    syncContactVisibility();
    refreshIcons();
  }

  function toggleContactPanel() {
    if (!els.contactPanel) return;
    state.contactPanelVisible = !state.contactPanelVisible;
    renderContactPanel();
  }

  function findSelectedGroupMember(userId) {
    userId = Number(userId || 0);
    for (var i = 0; i < state.selectedGroupMembers.length; i++) {
      if (Number(state.selectedGroupMembers[i].id || 0) === userId) return state.selectedGroupMembers[i];
    }
    return null;
  }

  function renderUsers(users) {
    if (!els.userResults) return;
    users = Array.isArray(users) ? users : [];
    if (!users.length) {
      els.userResults.innerHTML = '<div class="hm-list-note">No users found.</div>';
      return;
    }
    els.userResults.innerHTML = users.map(function (user) {
      var name = user.display_name || user.name || 'User';
      var email = user.work_email || user.email || '';
      var meta = [user.user_type, user.department_name, user.designation_name].filter(Boolean).join(' · ');
      var ini = user.initials || initials(name);
      var id = Number(user.id || 0);
      var selected = !!findSelectedGroupMember(id);
      var isGroupMode = state.composeMode === 'group';
      var action = isGroupMode
        ? '<button type="button" class="hm-user-chat-btn is-secondary" data-toggle-group-user="' + id + '">' + (selected ? 'Selected' : 'Select') + '</button>'
        : '<button type="button" class="hm-user-chat-btn" data-start-chat="' + id + '">Request Chat</button>';
      return '<div class="hm-user-item' + (selected ? ' is-selected' : '') + '" data-user-row="' + id + '">' +
        avatarBox('hm-user-avatar', name, user.profile_photo_path || '', ini, '') +
        '<div>' +
        '<div class="hm-user-name">' + esc(name) + '</div>' +
        '<div class="hm-user-meta">' + esc(email || meta || 'HRMS user') + '</div>' +
        '</div>' +
        action +
        '</div>';
    }).join('');
    refreshIcons();
  }

  function renderSelectedGroupMembers() {
    if (!els.selectedMembers) return;
    if (!state.selectedGroupMembers.length) {
      els.selectedMembers.innerHTML = '<span class="hm-selected-empty">No members selected yet.</span>';
      return;
    }
    els.selectedMembers.innerHTML = state.selectedGroupMembers.map(function (user) {
      return '<span class="hm-selected-chip">' + esc(user.display_name || user.name || ('User #' + user.id)) +
        '<button type="button" data-remove-group-user="' + Number(user.id || 0) + '" aria-label="Remove member">×</button></span>';
    }).join('');
  }

  function setComposeMode(mode) {
    state.composeMode = mode === 'group' ? 'group' : 'direct';
    Array.prototype.forEach.call(els.composeTabs || [], function (tab) {
      tab.classList.toggle('active', tab.getAttribute('data-compose-mode') === state.composeMode);
    });
    if (els.groupPanel) els.groupPanel.hidden = state.composeMode !== 'group';
    if (els.groupActions) els.groupActions.hidden = state.composeMode !== 'group';
    renderUsers(state.users || []);
    renderSelectedGroupMembers();
    refreshIcons();
  }

  function toggleGroupMember(userId) {
    userId = Number(userId || 0);
    if (!userId) return;
    var existing = findSelectedGroupMember(userId);
    if (existing) {
      state.selectedGroupMembers = state.selectedGroupMembers.filter(function (user) { return Number(user.id || 0) !== userId; });
    } else {
      var user = null;
      (state.users || []).forEach(function (candidate) {
        if (Number(candidate.id || 0) === userId) user = candidate;
      });
      if (user) state.selectedGroupMembers.push(user);
    }
    renderUsers(state.users || []);
    renderSelectedGroupMembers();
  }

  function findMessageInState(messageId) {
    messageId = messageIdKey(messageId);
    if (!messageId) return null;
    for (var i = 0; i < (state.messages || []).length; i++) {
      if (messageIdKey(state.messages[i].id) === messageId) return state.messages[i];
    }
    return null;
  }

  function replyPreviewText(msg) {
    msg = msg || {};
    if (msg.is_deleted) return 'Message deleted';
    var body = String(msg.body || '').trim();
    if (body) return body.length > 80 ? body.substring(0, 80) + '…' : body;
    if (msg.has_attachments) return 'Attachment';
    return 'Message';
  }

  function setReplyTo(messageId) {
    var msg = findMessageInState(messageId);
    if (!msg) return;
    state.replyTo = {
      id: Number(msg.id || 0),
      sender_name: msg.sender_name || 'User',
      body: replyPreviewText(msg)
    };
    renderReplyBar();
    if (els.messageInput) els.messageInput.focus();
  }

  function clearReplyTo() {
    state.replyTo = null;
    renderReplyBar();
  }

  function renderReplyBar() {
    if (!els.replyBar) return;
    if (!state.replyTo || !state.replyTo.id) {
      els.replyBar.hidden = true;
      return;
    }
    els.replyBar.hidden = false;
    if (els.replyBarName) els.replyBarName.textContent = state.replyTo.sender_name || 'User';
    if (els.replyBarPreview) els.replyBarPreview.textContent = state.replyTo.body || '';
    refreshIcons();
  }

  function renderReplyQuote(msg) {
    var replyId = Number(msg.reply_to_message_id || 0);
    if (replyId <= 0) return '';
    var preview = String(msg.reply_preview || '').trim();
    var sender = String(msg.reply_sender_name || 'User');
    if (!preview) preview = 'Message';
    return '<div class="hm-msg-quote"><strong>' + esc(sender) + '</strong><span>' + esc(preview) + '</span></div>';
  }

  function renderDeliveryStatus(msg, isMine) {
    if (!isMine) return '';
    var status = String(msg.delivery_status || msg.realtime_status || '').toLowerCase();
    if (status === 'pending') return '<span class="hm-delivery-status" title="Sending">Sending</span>';
    if (status === 'failed') return '<span class="hm-delivery-status" title="Not sent">Failed</span>';
    return '';
  }

  function renderReactionPills(msg) {
    var reactions = Array.isArray(msg.reactions) ? msg.reactions : [];
    var mid = Number(msg.id || 0);
    if (!mid) return '';
    var pills = reactions.map(function (r) {
      var emoji = String(r.reaction || r.emoji || '');
      if (!emoji) return '';
      var count = Number(r.count || 0);
      var mine = !!r.reacted_by_me;
      return '<button type="button" class="hm-reaction-pill' + (mine ? ' is-mine' : '') + '" data-msg-reaction="' + mid + '" data-reaction-emoji="' + esc(emoji) + '">' +
        esc(emoji) + (count > 1 ? ' <span>' + count + '</span>' : '') + '</button>';
    }).join('');
    if (!pills) return '';
    return '<div class="hm-msg-reactions">' + pills + '</div>';
  }

  function renderMessageActions(msg, isMine) {
    if (!config.canSend || msg.is_deleted) return '';
    var mid = Number(msg.id || 0);
    if (!mid) return '';
    var parts = '<button type="button" class="hm-msg-action-btn" data-reply-message="' + mid + '">Reply</button>';
    if (isMine) {
      parts += '<button type="button" class="hm-msg-action-btn" data-edit-message="' + mid + '">Edit</button>' +
        '<button type="button" class="hm-msg-action-btn" data-delete-message="' + mid + '">Delete</button>';
    }
    REACTION_EMOJIS.forEach(function (emoji) {
      parts += '<button type="button" class="hm-msg-action-btn" data-msg-reaction="' + mid + '" data-reaction-emoji="' + esc(emoji) + '">' + esc(emoji) + '</button>';
    });
    parts += '<button type="button" class="hm-msg-action-btn" data-msg-reaction-picker="' + mid + '" title="More reactions">+</button>';
    return '<div class="hm-msg-actions">' + parts + '</div>';
  }

  function syncThreadHeaderFlags(thread) {
    thread = thread || state.activeThread || {};
    var isGroup = isGroupThread(thread);
    if (els.groupDetailsBtn) els.groupDetailsBtn.hidden = !isGroup;
    var pin = root.querySelector('[data-thread-flag-pin]');
    var mute = root.querySelector('[data-thread-flag-mute]');
    var archive = root.querySelector('[data-thread-flag-archive]');
    if (pin) {
      pin.classList.toggle('is-active', !!Number(thread.is_pinned || 0));
      var pinLabel = pin.querySelector('span');
      if (pinLabel) pinLabel.textContent = Number(thread.is_pinned || 0) ? 'Unpin Conversation' : 'Pin Conversation';
    }
    if (mute) {
      mute.classList.toggle('is-active', !!Number(thread.is_muted || 0));
      var muteLabel = mute.querySelector('span');
      if (muteLabel) muteLabel.textContent = Number(thread.is_muted || 0) ? 'Unmute Notifications' : 'Mute Notifications';
    }
    if (archive) {
      archive.classList.toggle('is-active', !!Number(thread.is_archived || 0));
      var archiveLabel = archive.querySelector('span');
      if (archiveLabel) archiveLabel.textContent = Number(thread.is_archived || 0) ? 'Unarchive Conversation' : 'Archive Conversation';
    }
    if (els.groupRenameInput && isGroup) els.groupRenameInput.value = thread.title || '';
  }

  function renderReadReceipt(msg, isMine) {
    if (!isMine) return '';
    var receipt = msg && msg.read_receipt ? msg.read_receipt : {};
    var label = receipt.label || 'Sent';
    var isRead = !!receipt.is_read;
    var icon = isRead ? 'check-check' : 'check';
    var title = '';
    if (Array.isArray(receipt.read_by) && receipt.read_by.length) {
      title = 'Read by: ' + receipt.read_by.map(function (user) { return user.display_name || 'User'; }).join(', ');
    } else {
      title = 'Sent';
    }
    return '<span class="hm-bubble-read' + (isRead ? ' is-read' : '') + '" title="' + esc(title || label) + '"><i data-lucide="' + icon + '"></i></span>';
  }

  function setComposerEnabled(enabled, placeholder) {
    enabled = !!enabled && !!config.canSend;
    if (els.messageForm) els.messageForm.hidden = !enabled;
    if (els.filePreview && !enabled) {
      els.filePreview.hidden = true;
      els.filePreview.innerHTML = '';
    }
    if (els.messageInput) {
      els.messageInput.disabled = !enabled;
      els.messageInput.placeholder = placeholder || 'Type a message...';
    }
    if (els.sendButton) els.sendButton.disabled = !enabled;
  }

  function renderConversationGate(thread) {
    if (!els.messageList) return;
    thread = thread || {};
    var isGroup = String(thread.thread_type || '').toLowerCase() === 'group' || !!thread.is_group;
    var isPendingInvite = !!thread.is_pending_invite || String(thread.my_member_status || '') === 'pending';
    var icon = isGroup ? 'users' : 'message-circle';
    var title = isPendingInvite ? (isGroup ? 'Group invitation' : 'Conversation request') : 'Waiting for acceptance';
    var desc = '';

    if (isPendingInvite) {
      desc = isGroup
        ? 'You were invited to this group chat. Accept the invitation to join and start messaging.'
        : 'This person wants to start a private conversation with you. Accept to unlock the chat.';
    } else {
      desc = isGroup
        ? 'Group messages will unlock after at least one invited member accepts the group invitation.'
        : 'Your request was sent. Messages will unlock after the recipient accepts the conversation.';
    }

    var actions = isPendingInvite
      ? '<div class="hm-invite-actions">' +
        '<button type="button" class="hm-invite-btn primary" data-accept-thread="' + Number(thread.id || 0) + '"><i data-lucide="check"></i>Accept</button>' +
        '<button type="button" class="hm-invite-btn danger" data-decline-thread="' + Number(thread.id || 0) + '"><i data-lucide="x"></i>Decline</button>' +
        '</div>'
      : '<div class="hm-invite-actions"><button type="button" class="hm-invite-btn" data-refresh-thread><i data-lucide="rotate-cw"></i>Check status</button></div>';

    els.messageList.innerHTML = '<div class="hm-invite-card">' +
      '<div class="hm-invite-icon"><i data-lucide="' + icon + '"></i></div>' +
      '<strong>' + esc(title) + '</strong>' +
      '<p>' + esc(desc) + '</p>' + actions + '</div>';
    setComposerEnabled(false, 'Waiting for acceptance');
    refreshIcons();
  }

  function renderMessages(messages, options) {
    var threadName = '';
    if (state.activeThread) {
      var threadUser = state.activeThread.other_user || {};
      threadName = state.activeThread.title || threadUser.display_name || '';
    }
    setComposerEnabled(true, threadName ? ('Type a message to ' + threadName + '...') : 'Type a message...');
    options = options || {};
    var keepBottom = options.keepBottom !== false;
    if (!els.messageList) return;
    messages = Array.isArray(messages) ? messages : [];
    rememberMessageIds(messages);
    if (!messages.length) {
      els.messageList.innerHTML = '<div class="hm-list-note">No messages yet. Send the first one.</div>';
      return;
    }
    var loadEarlierHtml = state.hasMore
      ? '<div class="hm-load-earlier"><button type="button" class="hm-load-earlier-btn" data-load-earlier>Load earlier messages</button></div>'
      : '';
    var hitId = messageIdKey(state.searchHitMessageId);
    var lastDayLabel = '';
    var groupChat = !!(state.activeThread && isGroupThread(state.activeThread));
    function sameRun(a, b) {
      if (!a || !b) return false;
      if (messageDayLabel(a) !== messageDayLabel(b)) return false;
      var aId = Number(a.sender_factor_user_id || a.sender_id || 0);
      var bId = Number(b.sender_factor_user_id || b.sender_id || 0);
      if (aId && bId) return aId === bId;
      return !!a.is_mine === !!b.is_mine;
    }
    els.messageList.innerHTML = loadEarlierHtml + messages.map(function (msg, index) {
      var dayLabel = messageDayLabel(msg);
      var dayHtml = '';
      if (dayLabel && dayLabel !== lastDayLabel) {
        lastDayLabel = dayLabel;
        dayHtml = '<div class="hm-day-chip"><span>' + esc(dayLabel) + '</span></div>';
      }
      var isMine = !!msg.is_mine;
      if (!isMine && Number(config.currentFactorUserId || config.currentUserId || 0) > 0) {
        var mineId = Number(config.currentFactorUserId || config.currentUserId || 0);
        isMine = Number(msg.sender_factor_user_id || msg.sender_id || 0) === mineId;
      }
      var isDeleted = !!msg.is_deleted;
      var runStart = !sameRun(messages[index - 1], msg);
      var showAvatar = !isMine && !sameRun(msg, messages[index + 1]);
      var showName = groupChat && !isMine && runStart && !isDeleted;
      var mineClass = isMine ? ' mine' : '';
      var runClass = runStart ? ' hm-run-start' : '';
      var hitClass = hitId && messageIdKey(msg.id) === hitId ? ' is-search-hit' : '';
      var deletedClass = isDeleted ? ' is-deleted' : '';
      var senderPhoto = msg.sender_profile_photo_path || '';
      var timeLabel = esc(msg.created_time || msg.created_label || '');
      var senderName = esc(msg.sender_name || '');
      var attachments = isDeleted ? [] : (Array.isArray(msg.attachments) ? msg.attachments : []);
      var hasBody = !isDeleted && !!(msg.body && String(msg.body).trim());
      var hasAttachments = attachments.length > 0;
      var quoteHtml = isDeleted ? '' : renderReplyQuote(msg);
      var bubbleHtml = '';
      var bodyContent = isDeleted ? 'This message was deleted' : esc(msg.body || '');

      var attHtml = attachments.map(function (att) {
        var rawName = att.original_name || att.name || 'File';
        var attName = esc(rawName);
        var rawSize = Number(att.size_bytes || att.size || 0);
        var attSize = rawSize ? formatBytes(rawSize) : '';
        var attId = Number(att.id || 0);
        var dlUrl = attId > 0 ? baseApiUrl(config.apiBase, '/attachments/' + attId) : '#';
        var inlineUrl = attId > 0 ? baseApiUrl(config.apiBase, '/attachments/' + attId, { inline: 1 }) : '#';
        var ext = String(att.extension || getFileExtension(rawName)).toLowerCase();
        var isImage = !!att.is_image || ['jpg', 'jpeg', 'png', 'webp', 'gif'].indexOf(ext) !== -1;
        var icon = isImage ? 'image' : (ext === 'pdf' ? 'file-text' : (['mp4', 'mov', 'webm'].indexOf(ext) !== -1 ? 'clapperboard' : 'file'));
        var meta = (ext ? ext.toUpperCase() : 'FILE') + (attSize ? ' · ' + attSize : '');
        var shot = (isImage && attId > 0)
          ? '<img class="hm-file-shot" src="' + esc(inlineUrl) + '" alt="" loading="lazy">'
          : '';
        return '<a class="hm-file-row" href="' + esc(dlUrl) + '" target="_blank" rel="noopener">' +
          shot +
          '<span class="hm-file-ico"><i data-lucide="' + icon + '"></i></span>' +
          '<span class="hm-file-copy"><strong>' + attName + '</strong><small>' + esc(meta) + '</small></span>' +
          '<span class="hm-file-dl"><i data-lucide="download"></i></span>' +
          '</a>';
      }).join('');

      if (hasAttachments && !isDeleted) {
        var rawBody = hasBody ? String(msg.body).trim() : '';
        var bodyIsName = attachments.length === 1 && rawBody.toLowerCase() === String(attachments[0].original_name || attachments[0].name || '').trim().toLowerCase();
        bubbleHtml = '<div class="hm-file-bubble">' +
          quoteHtml +
          attHtml +
          (hasBody && !bodyIsName ? '<div class="hm-bubble-body">' + esc(msg.body) + '</div>' : '') +
          renderReactionPills(msg) +
          renderMessageActions(msg, isMine) +
          '<span class="hm-bubble-meta"><span class="hm-bubble-time">' + timeLabel + '</span>' +
          renderReadReceipt(msg, isMine) +
          renderDeliveryStatus(msg, isMine) +
          '</span></div>';
      } else {
        bubbleHtml = '<div class="hm-plain-bubble">' +
          quoteHtml +
          (showName ? '<span class="hm-bubble-sender">' + senderName + '</span>' : '') +
          '<div class="hm-bubble-body">' + bodyContent +
          '<span class="hm-bubble-meta"><span class="hm-bubble-time">' + timeLabel + '</span>' +
          renderReadReceipt(msg, isMine) +
          renderDeliveryStatus(msg, isMine) +
          '</span></div>' +
          renderReactionPills(msg) +
          renderMessageActions(msg, isMine) +
          '</div>';
      }

      return dayHtml + '<div class="hm-msg-row' + mineClass + runClass + deletedClass + hitClass + '" data-message-id="' + esc(messageIdKey(msg.id)) + '">' +
        avatarBox('hm-msg-avatar' + (showAvatar ? '' : ' is-spacer'), msg.sender_name || 'User', showAvatar ? senderPhoto : '', msg.sender_initials || initials(msg.sender_name || 'U'), '') +
        '<div class="hm-bubble">' + bubbleHtml + '</div>' +
        '</div>';
    }).join('');
    refreshIcons();
    if (keepBottom) els.messageList.scrollTop = els.messageList.scrollHeight;
    else if (hitId) scrollMessageIntoView(hitId);
  }

  function scrollMessageIntoView(messageId) {
    if (!els.messageList) return;
    messageId = messageIdKey(messageId);
    if (!messageId) return;
    var rows = els.messageList.querySelectorAll('[data-message-id]');
    for (var i = 0; i < rows.length; i++) {
      if (rows[i].getAttribute('data-message-id') === messageId) {
        rows[i].scrollIntoView({ block: 'center' });
        break;
      }
    }
  }

  function renderEmptyChat(title, desc) {
    state.activeThread = null;
    state.activeThreadId = 0;
    state.hasMore = false;
    clearReplyTo();
    closeGroupDrawer();
    if (els.emptyChat) els.emptyChat.hidden = false;
    if (els.chatShell) els.chatShell.hidden = true;
    if (els.annViewer) els.annViewer.hidden = true;
    if (els.emptyTitle) els.emptyTitle.textContent = title || 'No conversation selected';
    if (els.emptyDesc) els.emptyDesc.textContent = desc || 'Choose a conversation from the left or start a new message.';
    root.classList.remove('chat-open');
    if (state.activeTab === 'announcements') {
      if (els.contactPanel) els.contactPanel.hidden = true;
      root.classList.remove('hm-contact-expanded');
    } else {
      renderContactPanel();
    }
    renderThreads();
  }

  function renderChat(thread, messages) {
    if (!thread) {
      renderEmptyChat();
      return;
    }
    state.activeThread = thread;
    state.activeThreadId = Number(thread.id || 0);
    state.activeAnnouncementId = 0;
    state.messages = Array.isArray(messages) ? messages : [];
    var user = thread.other_user || {};
    var isGroup = String(thread.thread_type || '').toLowerCase() === 'group' || !!thread.is_group;
    var name = thread.title || user.display_name || 'Conversation';
    var memberCount = Number(thread.member_count || 0);
    var pendingCount = Number(thread.pending_member_count || 0);
    var needsAcceptance = !!thread.is_pending_invite || !thread.can_send;
    var subtitle = isGroup ? ((memberCount || 1) + ' members' + (pendingCount ? ' · ' + pendingCount + ' pending' : '') + (needsAcceptance ? ' · Invitation' : ' · Group chat')) : [user.user_type, user.department_name, user.designation_name, user.work_email].filter(Boolean).join(' · ');
    if (els.emptyChat) els.emptyChat.hidden = true;
    if (els.annViewer) els.annViewer.hidden = true;
    if (els.chatShell) els.chatShell.hidden = false;
    if (els.chatAvatar) {
      var chatPhoto = isGroup ? '' : (user.profile_photo_path || '');
      els.chatAvatar.classList.toggle('has-photo', !isGroup && !!profilePhotoUrl(chatPhoto));
      els.chatAvatar.classList.toggle('hm-group-avatar', isGroup);
      els.chatAvatar.innerHTML = isGroup ? '<i data-lucide="users"></i>' : avatarInnerHtml(name, chatPhoto, user.initials || initials(name));
    }
    if (els.chatTitle) els.chatTitle.textContent = name;
    if (els.chatSubtitle) els.chatSubtitle.textContent = subtitle || (needsAcceptance ? 'Invitation pending' : 'Direct message');
    if (needsAcceptance) {
      renderConversationGate(thread);
    } else {
      renderMessages(state.messages, { keepBottom: true });
    }
    syncThreadHeaderFlags(thread);
    renderContactPanel();
    renderThreads();
    root.classList.add('chat-open');
  }

  function threadListRequestParams() {
    var q = els.threadSearch && state.activeTab === 'messages' ? els.threadSearch.value.trim() : '';
    if (q.length >= 2) {
      return { path: '/search', params: { q: q } };
    }
    var params = {};
    if (state.showArchived) params.archived = 1;
    if (q) params.q = q;
    return { path: '/threads', params: params };
  }

  function setThreadFilter(filter, fromClick) {
    var allowed = ['all', 'direct', 'groups', 'announcements', 'starred', 'archived', 'unread'];
    filter = allowed.indexOf(filter) !== -1 ? filter : 'all';
    if (fromClick && filter === state.threadFilter) filter = 'all';
    var previous = state.threadFilter;
    state.threadFilter = filter;
    var wasArchived = !!state.showArchived;
    state.showArchived = filter === 'archived';
    Array.prototype.forEach.call(els.threadFilterButtons || [], function (button) {
      var active = button.getAttribute('data-thread-filter') === filter;
      button.classList.toggle('active', active);
      button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    if (filter === 'announcements') {
      showPane('announcements');
      return;
    }
    if (previous === 'announcements' || state.activeTab !== 'messages') showPane('messages');
    if (wasArchived !== state.showArchived) loadThreads();
    else renderThreads();
  }

  var resumeThreadsPending = null, resumeThreadsKey = '', resumeAnnouncementsPending = null;
  function loadThreads() {
    var spec = threadListRequestParams();
    return request(spec.path, {}, spec.params).then(function (data) {
      if (!root.isConnected) return;
      state.threads = data.threads || [];
      rememberInboxThreads();
      setMessageCounts(data.counts || {});
      renderThreads();
    }).catch(function (err) {
      if (els.threadList) els.threadList.innerHTML = '<div class="hm-list-error">' + esc(err.message || 'Unable to load conversations.') + '</div>';
    });
  }

  function loadThreadsSilent(source) {
    if (!root.isConnected || (window.EFactorWebViewLifecycle ? window.EFactorWebViewLifecycle.isHidden() : document.hidden)) return Promise.resolve();
    var spec = threadListRequestParams(), key = JSON.stringify(spec);
    if (resumeThreadsPending && resumeThreadsKey === key) return resumeThreadsPending;
    resumeThreadsKey = key;
    var pending = request(spec.path, {}, spec.params).then(function (data) {
      if (!root.isConnected || JSON.stringify(threadListRequestParams()) !== key) return;
      state.threads = data.threads || [];
      rememberInboxThreads();
      if (data.counts) setMessageCounts(data.counts);
      renderThreads();
    }).catch(function () {}).finally(function () { if (resumeThreadsPending === pending) resumeThreadsPending = null; });
    resumeThreadsPending = pending;
    return pending;
  }

  function openThread(threadId) {
    threadId = Number(threadId || 0);
    if (!threadId) return Promise.resolve();
    state.busy = true;
    state.searchHitMessageId = '';
    if (els.inThreadSearch) els.inThreadSearch.value = '';
    showPane('messages');
    if (els.messageList) els.messageList.innerHTML = hrmsLoadingHtml('panel', 'Loading conversation');
    return request('/thread/' + threadId, {}, { limit: 50 }).then(function (data) {
      state.activeThreadId = threadId;
      state.activeThread = data.thread || null;
      state.messages = data.messages || [];
      state.hasMore = !!data.has_more;
      if (data.counts) setMessageCounts(data.counts);
      renderChat(state.activeThread, state.messages);
      markActiveThreadReadIfVisible();
      loadThreadsSilent();
    }).catch(function (err) {
      if (els.messageList) els.messageList.innerHTML = '<div class="hm-list-error">' + esc(err.message || 'Unable to load conversation.') + '</div>';
    }).finally(function () { state.busy = false; });
  }

  function loadEarlierMessages() {
    if (!state.activeThreadId || !state.messages.length || state.busy) return Promise.resolve();
    var beforeId = Number(state.messages[0].id || 0);
    if (!beforeId) return Promise.resolve();
    state.busy = true;
    var listEl = els.messageList;
    var prevHeight = listEl ? listEl.scrollHeight : 0;
    var prevTop = listEl ? listEl.scrollTop : 0;
    return request('/thread/' + state.activeThreadId, {}, { limit: 50, before_message_id: beforeId }).then(function (data) {
      var older = data.messages || [];
      state.hasMore = !!data.has_more;
      if (older.length) {
        rememberMessageIds(older);
        state.messages = older.concat(state.messages);
        renderMessages(state.messages, { keepBottom: false });
        if (listEl) listEl.scrollTop = listEl.scrollHeight - prevHeight + prevTop;
      } else {
        state.hasMore = false;
        renderMessages(state.messages, { keepBottom: false });
      }
    }).catch(function (err) {
      showPopup(err.message || 'Unable to load earlier messages.', 'error', 'Load failed');
    }).finally(function () { state.busy = false; });
  }

  function searchInActiveThread() {
    if (!state.activeThreadId || !els.inThreadSearch) return;
    var q = els.inThreadSearch.value.trim();
    if (q.length < 1) {
      state.searchHitMessageId = '';
      renderMessages(state.messages, { keepBottom: false });
      return;
    }
    request('/thread/' + state.activeThreadId + '/search', {}, { q: q }).then(function (data) {
      var results = data.messages || [];
      if (!results.length) {
        showPopup('No messages matched "' + q + '".', 'info', 'Search');
        return;
      }
      var firstId = Number(results[0].id || 0);
      var inDom = !!findMessageInState(firstId);
      if (inDom) {
        state.searchHitMessageId = firstId;
        renderMessages(state.messages, { keepBottom: false });
      } else if (results.length === 1) {
        showPopup(results[0].body || results[0].reply_preview || 'Match found.', 'info', 'Search result');
      } else {
        var preview = results.slice(0, 5).map(function (m, idx) {
          return (idx + 1) + '. ' + String(m.sender_name || 'User') + ': ' + String(m.body || m.reply_preview || '').substring(0, 60);
        }).join('\n');
        showPopup(preview, 'info', results.length + ' matches (load earlier to jump)');
      }
    }).catch(function (err) {
      showPopup(err.message || 'Unable to search conversation.', 'error', 'Search failed');
    });
  }

  function toggleThreadFlag(flagKey) {
    if (!state.activeThreadId || !state.activeThread) return;
    var thread = state.activeThread;
    var fd = new FormData();
    if (flagKey === 'is_pinned') fd.append('is_pinned', Number(thread.is_pinned || 0) ? '0' : '1');
    if (flagKey === 'is_muted') fd.append('is_muted', Number(thread.is_muted || 0) ? '0' : '1');
    if (flagKey === 'is_archived') fd.append('is_archived', Number(thread.is_archived || 0) ? '0' : '1');
    request('/thread/' + state.activeThreadId + '/flags', { method: 'POST', body: fd }).then(function (data) {
      if (data.thread && data.thread.id) state.activeThread = data.thread;
      else if (state.activeThread) state.activeThread[flagKey] = Number(thread[flagKey] || 0) ? 0 : 1;
      syncThreadHeaderFlags(state.activeThread);
      loadThreadsSilent();
    }).catch(function (err) {
      showPopup(err.message || 'Unable to update conversation settings.', 'error', 'Settings');
    });
  }

  function editMessageById(messageId) {
    messageId = Number(messageId || 0);
    var msg = findMessageInState(messageId);
    if (!msg || msg.is_deleted) return;
    var nextBody = window.prompt('Edit message', String(msg.body || ''));
    if (nextBody === null) return;
    nextBody = String(nextBody).trim();
    if (!nextBody || nextBody === String(msg.body || '').trim()) return;
    var fd = new FormData();
    fd.append('body', nextBody);
    request('/' + messageId + '/edit', { method: 'POST', body: fd }).then(function (data) {
      var row = data.message_row || {};
      state.messages = (state.messages || []).map(function (m) {
        if (Number(m.id || 0) !== messageId) return m;
        if (row && row.id) return row;
        m.body = data.body || nextBody;
        m.is_edited = true;
        return m;
      });
      renderMessages(state.messages, { keepBottom: true });
      renderContactPanel();
    }).catch(function (err) {
      showPopup(err.message || 'Unable to edit message.', 'error', 'Edit failed');
    });
  }

  function deleteMessageById(messageId) {
    messageId = Number(messageId || 0);
    var msg = findMessageInState(messageId);
    if (!msg || msg.is_deleted) return;
    if (!window.confirm('Delete this message?')) return;
    request('/' + messageId + '/delete', { method: 'POST', body: new FormData() }).then(function () {
      state.messages = (state.messages || []).map(function (m) {
        if (Number(m.id || 0) !== messageId) return m;
        m.is_deleted = 1;
        m.body = '';
        m.attachments = [];
        return m;
      });
      renderMessages(state.messages, { keepBottom: true });
      renderContactPanel();
    }).catch(function (err) {
      showPopup(err.message || 'Unable to delete message.', 'error', 'Delete failed');
    });
  }

  function toggleMessageReaction(messageId, emoji) {
    messageId = Number(messageId || 0);
    emoji = String(emoji || '').trim();
    if (!messageId || !emoji) return;
    var fd = new FormData();
    fd.append('reaction', emoji);
    request('/' + messageId + '/reaction', { method: 'POST', body: fd }).then(function (data) {
      state.messages = (state.messages || []).map(function (m) {
        if (Number(m.id || 0) !== messageId) return m;
        m.reactions = data.reactions || m.reactions || [];
        return m;
      });
      renderMessages(state.messages, { keepBottom: true });
    }).catch(function (err) {
      showPopup(err.message || 'Unable to update reaction.', 'error', 'Reaction');
    });
  }

  function openGroupDrawer() {
    if (!state.activeThreadId || !els.groupDrawer) return;
    var thread = state.activeThread || {};
    var isGroup = String(thread.thread_type || '').toLowerCase() === 'group' || !!thread.is_group;
    if (!isGroup) return;
    els.groupDrawer.hidden = false;
    if (els.groupRenameInput) els.groupRenameInput.value = thread.title || '';
    loadGroupDrawerMembers();
  }

  function closeGroupDrawer() {
    if (els.groupDrawer) els.groupDrawer.hidden = true;
    if (els.groupAddSearch) els.groupAddSearch.value = '';
    if (els.groupAddResults) els.groupAddResults.innerHTML = '';
  }

  function loadGroupDrawerMembers() {
    if (!state.activeThreadId || !els.groupMemberList) return;
    els.groupMemberList.innerHTML = '<div class="hm-list-note">Loading members...</div>';
    request('/group/' + state.activeThreadId + '/members').then(function (data) {
      state.groupDrawerMembers = data.members || [];
      renderGroupDrawerMembers();
    }).catch(function (err) {
      els.groupMemberList.innerHTML = '<div class="hm-list-error">' + esc(err.message || 'Unable to load members.') + '</div>';
    });
  }

  function renderGroupDrawerMembers() {
    if (!els.groupMemberList) return;
    var me = Number(config.currentFactorUserId || config.currentUserId || 0);
    var members = state.groupDrawerMembers || [];
    if (!members.length) {
      els.groupMemberList.innerHTML = '<div class="hm-list-note">No members listed.</div>';
      return;
    }
    els.groupMemberList.innerHTML = members.map(function (member) {
      var name = member.display_name || member.name || 'User';
      var fid = Number(member.factor_user_id || member.id || 0);
      var removeBtn = (fid > 0 && fid !== me)
        ? '<button type="button" class="hm-msg-action-btn" data-remove-group-member="' + fid + '">Remove</button>'
        : '';
      return '<div class="hm-group-member-row"><span>' + esc(name) + '</span>' + removeBtn + '</div>';
    }).join('');
  }

  function searchGroupAddUsers() {
    if (!state.messagingReady || !els.groupAddResults || !els.groupAddSearch) return;
    var q = els.groupAddSearch.value.trim();
    els.groupAddResults.innerHTML = '<div class="hm-list-note">Searching...</div>';
    request('/users/search', {}, { q: q }).then(function (data) {
      var users = data.users || [];
      if (!users.length) {
        els.groupAddResults.innerHTML = '<div class="hm-list-note">No users found.</div>';
        return;
      }
      els.groupAddResults.innerHTML = users.map(function (user) {
        var id = Number(user.factor_user_id || user.id || 0);
        var name = user.display_name || user.name || 'User';
        return '<div class="hm-user-item"><span>' + esc(name) + '</span>' +
          '<button type="button" class="hm-user-chat-btn" data-add-group-member="' + id + '">Add</button></div>';
      }).join('');
    }).catch(function () {
      els.groupAddResults.innerHTML = '<div class="hm-list-error">Search failed.</div>';
    });
  }

  function renameActiveGroup() {
    if (!state.activeThreadId || !els.groupRenameInput) return;
    var title = els.groupRenameInput.value.trim();
    if (title.length < 3) {
      showPopup('Group name must be at least 3 characters.', 'warning', 'Group name');
      return;
    }
    var fd = new FormData();
    fd.append('title', title);
    request('/group/' + state.activeThreadId + '/rename', { method: 'POST', body: fd }).then(function (data) {
      if (data.thread) state.activeThread = data.thread;
      else if (state.activeThread) state.activeThread.title = title;
      if (els.chatTitle) els.chatTitle.textContent = title;
      loadThreadsSilent();
    }).catch(function (err) {
      showPopup(err.message || 'Unable to rename group.', 'error', 'Rename failed');
    });
  }

  function addGroupMember(userId) {
    userId = Number(userId || 0);
    if (!state.activeThreadId || !userId) return;
    var fd = new FormData();
    fd.append('member_factor_user_ids', JSON.stringify([userId]));
    request('/group/' + state.activeThreadId + '/members/add', { method: 'POST', body: fd }).then(function () {
      if (els.groupAddSearch) els.groupAddSearch.value = '';
      if (els.groupAddResults) els.groupAddResults.innerHTML = '';
      loadGroupDrawerMembers();
      showPopup('Member added.', 'success', 'Group updated');
    }).catch(function (err) {
      showPopup(err.message || 'Unable to add member.', 'error', 'Add member');
    });
  }

  function removeGroupMember(userId) {
    userId = Number(userId || 0);
    if (!state.activeThreadId || !userId) return;
    var fd = new FormData();
    fd.append('target_factor_user_id', String(userId));
    request('/group/' + state.activeThreadId + '/members/remove', { method: 'POST', body: fd }).then(function () {
      loadGroupDrawerMembers();
    }).catch(function (err) {
      showPopup(err.message || 'Unable to remove member.', 'error', 'Remove member');
    });
  }

  function leaveActiveGroup() {
    if (!state.activeThreadId) return;
    if (!window.confirm('Leave this group?')) return;
    request('/group/' + state.activeThreadId + '/leave', { method: 'POST', body: new FormData() }).then(function (data) {
      closeGroupDrawer();
      state.threads = data.threads || state.threads;
      if (data.counts) setMessageCounts(data.counts);
      renderEmptyChat('Left group', 'You are no longer a member of this group.');
      renderThreads();
    }).catch(function (err) {
      showPopup(err.message || 'Unable to leave group.', 'error', 'Leave group');
    });
  }

  function startDirect(userId) {
    if (!state.messagingReady) return Promise.resolve();
    userId = Number(userId || 0);
    if (!userId || state.busy) return Promise.resolve();
    state.busy = true;
    var fd = new FormData();
    // Messaging identity is Factor user id (API also accepts legacy target_user_id alias).
    fd.append('target_factor_user_id', String(userId));
    fd.append('target_user_id', String(userId));
    return request('/start-direct', { method: 'POST', body: fd }).then(function (data) {
      closeNewMsgModal();
      if (data.notice_message || data.message) showPopup(data.notice_message || data.message, 'success', 'Conversation request');
      state.threads = data.threads || state.threads;
      if (data.counts) setMessageCounts(data.counts);
      if (data.thread) renderChat(data.thread, data.messages || []);
      else if (data.thread_id) return openThread(data.thread_id);
      renderThreads();
    }).catch(function (err) {
      showPopup(err.message || 'Unable to start conversation.', 'error', 'Conversation not started');
    }).finally(function () { state.busy = false; });
  }

  function startGroup() {
    if (state.busy) return Promise.resolve();
    var title = els.groupTitle ? els.groupTitle.value.trim() : '';
    if (!title || title.length < 3) {
      showPopup('Please enter a group name with at least 3 characters.', 'warning', 'Group name required');
      if (els.groupTitle) els.groupTitle.focus();
      return Promise.resolve();
    }
    if (!state.selectedGroupMembers.length) {
      showPopup('Select at least one member to create a group chat.', 'warning', 'Members required');
      return Promise.resolve();
    }
    state.busy = true;
    var fd = new FormData();
    fd.append('title', title);
    fd.append('member_factor_user_ids', JSON.stringify(state.selectedGroupMembers.map(function (user) {
      return Number(user.factor_user_id || user.id || 0);
    })));
    fd.append('member_ids', JSON.stringify(state.selectedGroupMembers.map(function (user) {
      return Number(user.factor_user_id || user.id || 0);
    })));
    return request('/start-group', { method: 'POST', body: fd }).then(function (data) {
      closeNewMsgModal();
      if (data.notice_message || data.message) showPopup(data.notice_message || data.message, 'success', 'Group invitation');
      state.threads = data.threads || state.threads;
      if (data.counts) setMessageCounts(data.counts);
      if (data.thread) renderChat(data.thread, data.messages || []);
      else if (data.thread_id) return openThread(data.thread_id);
      renderThreads();
    }).catch(function (err) {
      showPopup(err.message || 'Unable to create group chat.', 'error', 'Group chat not created');
    }).finally(function () { state.busy = false; });
  }

  function searchUsers() {
    if (!state.messagingReady) {
      if (els.userResults) {
        var detail = state.messagingInitError
          ? esc(state.messagingInitError)
          : 'Messages could not initialize for this company. Refresh the page or confirm your Factor user is linked.';
        els.userResults.innerHTML = '<div class="hm-list-error">Messages are unavailable right now.<div class="hm-list-note" style="margin-top:6px">' + detail + '</div></div>';
      }
      return;
    }
    if (!els.userResults) return;
    var q = els.userSearch ? els.userSearch.value.trim() : '';
    els.userResults.innerHTML = '<div class="hm-list-note">Searching users...</div>';
    request('/users/search', {}, { q: q }).then(function (data) {
      state.users = data.users || [];
      renderUsers(state.users);
    }).catch(function (err) {
      els.userResults.innerHTML = '<div class="hm-list-error">' + esc(err.message || 'Unable to search users.') + '</div>';
    });
  }

  function formatBytes(bytes) {
    bytes = Number(bytes || 0);
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1048576) return Math.round(bytes / 1024) + ' KB';
    return (bytes / 1048576).toFixed(1) + ' MB';
  }

  function getFileExtension(name) {
    var idx = String(name || '').lastIndexOf('.');
    return idx >= 0 ? String(name).substring(idx + 1).toLowerCase() : '';
  }

  function renderPendingFiles() {
    if (!els.filePreview) return;
    if (!state.pendingFiles.length) {
      els.filePreview.hidden = true;
      els.filePreview.innerHTML = '';
      return;
    }
    els.filePreview.hidden = false;
    els.filePreview.innerHTML = state.pendingFiles.map(function (file, index) {
      return '<span class="hm-file-chip">' +
        '<i data-lucide="paperclip"></i>' +
        '<span class="hm-file-chip-name">' + esc(file.name || 'file') + '</span>' +
        '<span class="hm-file-chip-size">' + esc(formatBytes(file.size || 0)) + '</span>' +
        '<button type="button" class="hm-file-remove" data-remove-file="' + index + '">×</button>' +
        '</span>';
    }).join('');
    refreshIcons();
  }

  function addPendingFiles(fileList) {
    var allowed = ['jpg','jpeg','png','webp','pdf','doc','docx','xls','xlsx','csv','txt'];
    Array.prototype.forEach.call(fileList || [], function (file) {
      var ext = getFileExtension(file.name || '');
      if (allowed.indexOf(ext) === -1) {
        showPopup('Unsupported file type: ' + (file.name || 'file'), 'warning', 'Attachment not allowed');
        return;
      }
      if (Number(file.size || 0) > 15728640) {
        showPopup('File too large: ' + (file.name || 'file'), 'warning', 'Attachment too large');
        return;
      }
      if (state.pendingFiles.length >= 8) {
        showPopup('You can attach up to 8 files per message.', 'warning', 'Attachment limit reached');
        return;
      }
      state.pendingFiles.push(file);
    });
    renderPendingFiles();
  }

  function clearPendingFiles() {
    state.pendingFiles = [];
    renderPendingFiles();
  }

  var emojiMode = 'compose';
  var reactionMessageId = '';

  function recentEmojis() {
    try {
      var list = JSON.parse(window.localStorage.getItem('hrms-msg-emoji-recent') || '[]');
      return Array.isArray(list) ? list.slice(0, 16) : [];
    } catch (e) {
      return [];
    }
  }

  function rememberEmoji(emoji) {
    if (!emoji) return;
    var list = [emoji].concat(recentEmojis().filter(function (item) { return item !== emoji; })).slice(0, 16);
    try { window.localStorage.setItem('hrms-msg-emoji-recent', JSON.stringify(list)); } catch (e) {}
  }

  function emojiItems(query) {
    query = String(query || '').trim().toLowerCase();
    var pool = [];
    if (!query && emojiCategory === 'recent') {
      var recent = recentEmojis();
      if (!recent.length) return EMOJI_CATALOG[0].items.slice();
      return recent.map(function (emoji) { return [emoji, '']; });
    }
    EMOJI_CATALOG.forEach(function (cat) {
      if (!query && cat.id !== emojiCategory) return;
      cat.items.forEach(function (item) {
        if (!query || String(item[1]).indexOf(query) !== -1) pool.push(item);
      });
    });
    return pool;
  }

  function renderEmojiPanel() {
    if (!els.emojiPanel) return;
    var tabs = els.emojiPanel.querySelector('[data-emoji-tabs]');
    var grid = els.emojiPanel.querySelector('[data-emoji-grid]');
    var search = els.emojiPanel.querySelector('[data-emoji-search]');
    if (tabs && !tabs.childElementCount) {
      var tabHtml = '<button type="button" class="hm-emoji-tab" data-emoji-cat="recent" title="Recent">🕘</button>';
      EMOJI_CATALOG.forEach(function (cat) {
        tabHtml += '<button type="button" class="hm-emoji-tab" data-emoji-cat="' + cat.id + '" title="' + cat.id + '">' + cat.glyph + '</button>';
      });
      tabs.innerHTML = tabHtml;
    }
    if (tabs) {
      Array.prototype.forEach.call(tabs.querySelectorAll('[data-emoji-cat]'), function (btn) {
        var searching = !!(search && search.value.trim());
        btn.classList.toggle('active', !searching && btn.getAttribute('data-emoji-cat') === emojiCategory);
      });
    }
    if (!grid) return;
    var items = emojiItems(search ? search.value : '');
    grid.innerHTML = items.length
      ? items.map(function (item) {
        return '<button type="button" data-emoji="' + item[0] + '" title="' + esc(item[1]) + '">' + item[0] + '</button>';
      }).join('')
      : '<div class="hm-list-note">No emoji found.</div>';
  }

  function placeEmojiPanel(anchor) {
    if (!els.emojiPanel) return;
    if (!anchor) {
      els.emojiPanel.style.position = '';
      els.emojiPanel.style.top = '';
      els.emojiPanel.style.left = '';
      els.emojiPanel.style.right = '';
      els.emojiPanel.style.bottom = '';
      return;
    }
    var rect = anchor.getBoundingClientRect();
    els.emojiPanel.style.position = 'fixed';
    els.emojiPanel.style.top = Math.max(8, rect.top - 300) + 'px';
    els.emojiPanel.style.left = Math.min(window.innerWidth - 336, Math.max(8, rect.right - 320)) + 'px';
    els.emojiPanel.style.right = 'auto';
    els.emojiPanel.style.bottom = 'auto';
  }

  function openEmojiPanel(mode, messageId, anchor) {
    emojiMode = mode || 'compose';
    reactionMessageId = messageId || '';
    renderEmojiPanel();
    placeEmojiPanel(emojiMode === 'reaction' ? anchor : null);
    if (els.emojiPanel) els.emojiPanel.hidden = false;
  }

  function insertEmojiAtCursor(emoji) {
    if (!els.messageInput || !emoji) return;
    var input = els.messageInput;
    var start = input.selectionStart || input.value.length;
    var end = input.selectionEnd || input.value.length;
    input.value = input.value.substring(0, start) + emoji + input.value.substring(end);
    input.focus();
    if (typeof input.setSelectionRange === 'function') {
      input.setSelectionRange(start + emoji.length, start + emoji.length);
    }
  }

  function sendMessage(event) {
    if (event) event.preventDefault();
    if (!config.canSend || state.busy) return;
    var body = els.messageInput ? els.messageInput.value.trim() : '';
    if (!state.activeThreadId) {
      showPopup('Open a conversation first.', 'warning', 'No conversation selected');
      return;
    }
    if (!state.activeThread || !state.activeThread.can_send) {
      showPopup('This conversation must be accepted before messages can be sent.', 'warning', 'Waiting for acceptance');
      return;
    }
    if (!body && !state.pendingFiles.length) {
      if (els.messageInput) els.messageInput.focus();
      return;
    }
    state.busy = true;
    if (els.sendButton) els.sendButton.disabled = true;
    var fd = new FormData();
    fd.append('thread_id', String(state.activeThreadId));
    fd.append('body', body);
    if (state.replyTo && state.replyTo.id) {
      fd.append('reply_to_message_id', String(state.replyTo.id));
    }
    state.pendingFiles.forEach(function (file) { fd.append('attachments[]', file); });
    var replySnapshot = state.replyTo;
    request('/send', { method: 'POST', body: fd }).then(function (data) {
      if (els.messageInput) els.messageInput.value = '';
      clearPendingFiles();
      clearReplyTo();
      state.messages = data.messages || [];
      rememberMessageIds(state.messages);
      (state.messages || []).forEach(function (msg) {
        if (msg.is_mine && !msg.delivery_status) msg.delivery_status = 'saved';
      });
      if (data.thread) state.activeThread = data.thread;
      if (data.counts) setMessageCounts(data.counts);
      renderChat(state.activeThread, state.messages);
      markActiveThreadReadIfVisible();
      loadThreadsSilent();
      data._replySnapshot = replySnapshot;
      // Persistence first — publish live only after REST success.
      notifyRealtimeAfterSend(data);
    }).catch(function (err) {
      showPopup(err.message || 'Unable to send message.', 'error', 'Message not sent');
    }).finally(function () {
      state.busy = false;
      if (els.sendButton) els.sendButton.disabled = false;
    });
  }

  function notifyRealtimeAfterSend(data) {
    if (!window.HrmsMessagingRealtime || typeof window.HrmsMessagingRealtime.notifyMessage !== 'function') {
      return;
    }
    var notify = data && data.realtime_notify ? data.realtime_notify : data;
    if (!notify) return;
    var recipients = notify.recipient_factor_user_ids || data.recipient_factor_user_ids || [];
    var messageId = notify.message_id || data.message_id || 0;
    markMessageSeen(messageId);
    var replySnap = data._replySnapshot || null;
    try {
      window.HrmsMessagingRealtime.notifyMessage({
        threadId: Number(notify.thread_id || data.thread_id || state.activeThreadId || 0),
        messageId: messageId,
        senderFactorUserId: Number(notify.sender_factor_user_id || data.sender_factor_user_id || config.currentFactorUserId || 0),
        recipientFactorUserIds: recipients,
        messageType: String(notify.message_type || 'text'),
        body: String(notify.body != null ? notify.body : ''),
        message: String(notify.body != null ? notify.body : ''),
        replyToMessageId: replySnap && replySnap.id ? replySnap.id : (notify.reply_to_message_id || 0),
        replyPreview: replySnap && replySnap.body ? replySnap.body : (notify.reply_preview || ''),
        replySender: replySnap && replySnap.sender_name ? replySnap.sender_name : (notify.reply_sender_name || ''),
        attachments: Array.isArray(notify.attachments) ? notify.attachments : []
      });
    } catch (e) {
      // Never block send UX on realtime failure.
    }
  }

  /**
   * Live chat/message.new → direct UI render (no GET /thread).
   */
  function handleRealtimeMessageEvent(event) {
    applyRealtimeMessage(event);
  }

  function handleRealtimeAck(ack) {
    ack = ack || {};
    if (ack.kind === 'ack_ignored') return;
    var mid = messageIdKey(ack.messageId);
    if (!mid) return;
    var status = String(ack.status || 'published').toLowerCase();
    if (status === 'ack_ignored') return;
    state.realtimePublishStatus[mid] = status || 'published';
    state.messages = (state.messages || []).map(function (msg) {
      if (messageIdKey(msg.id) !== mid) return msg;
      msg.delivery_status = 'published';
      return msg;
    });
    if (Number(state.activeThreadId || 0) > 0) {
      renderMessages(state.messages, { keepBottom: true });
    }
  }

  function bindMessagesRealtimePage() {
    window.HRMS_MESSAGES_PAGE = {
      onMessage: handleRealtimeMessageEvent,
      onAck: handleRealtimeAck,
      onMutation: handleRealtimeMessageMutation,
      onReconnect: reconcileAfterReconnect
    };
  }

  function startRealtime() {
    if (!config.realtimeEnabled) {
      if (config.realtimeDisabledReason) {
        try { console.warn('[HRMS Messaging]', config.realtimeDisabledReason); } catch (e) {}
      }
      return;
    }
    if (!window.HrmsMessagingRealtime || typeof window.HrmsMessagingRealtime.connect !== 'function') {
      try { console.error('[HRMS Messaging] Realtime script did not load. Expected HRMS_Assets/js/hrms-messaging-realtime.js'); } catch (e) {}
      return;
    }
    var factorId = Number(config.currentFactorUserId || 0);
    if (factorId <= 0) return;
    bindMessagesRealtimePage();
    var status = typeof window.HrmsMessagingRealtime.getStatus === 'function' ? window.HrmsMessagingRealtime.getStatus() : {};
    if (window.HRMS_SHELL_REALTIME_STARTED && Number(status.factorUserId || 0) === factorId) {
      try { console.info('[HRMS Messaging Realtime] using the HRMS session connection', { factorUserId: factorId, connected: !!status.connected }); } catch (e0) {}
      return;
    }
    try {
      window.HrmsMessagingRealtime.connect({
        enabled: true,
        debug: true,
        websocketUrl: config.websocketUrl || 'wss://efactor.tech:33060',
        factorUserId: factorId,
        gridId: String(config.gridId || ''),
        gridDirectory: config.gridDirectory || {},
        onMessage: handleRealtimeMessageEvent,
        onAck: handleRealtimeAck,
        onMessageMutation: handleRealtimeMessageMutation,
        onReconnect: reconcileAfterReconnect,
        onStatus: function (statusName, extra) {
          try { console.info('[HRMS Messaging Realtime]', statusName, extra || {}); } catch (e) {}
        }
      });
    } catch (e) {
      try { console.error('[HRMS Messaging] Realtime connect failed', e); } catch (ignore) {}
    }
  }

  function stopRealtime() {
    if (window.HRMS_MESSAGES_PAGE && window.HRMS_MESSAGES_PAGE.onMessage === handleRealtimeMessageEvent) {
      window.HRMS_MESSAGES_PAGE = null;
    }
  }

  function acceptThreadInvite(threadId) {
    threadId = Number(threadId || state.activeThreadId || 0);
    if (!threadId || state.busy) return Promise.resolve();
    state.busy = true;
    return request('/thread/' + threadId + '/accept', { method: 'POST', body: new FormData() }).then(function (data) {
      state.threads = data.threads || state.threads;
      if (data.counts) setMessageCounts(data.counts);
      if (data.thread) renderChat(data.thread, data.messages || []);
      else return openThread(threadId);
      renderThreads();
      showPopup('Conversation accepted. You can now send messages.', 'success', 'Accepted');
    }).catch(function (err) {
      showPopup(err.message || 'Unable to accept invitation.', 'error', 'Invitation not accepted');
    }).finally(function () { state.busy = false; });
  }

  function declineThreadInvite(threadId) {
    threadId = Number(threadId || state.activeThreadId || 0);
    if (!threadId || state.busy) return Promise.resolve();
    state.busy = true;
    return request('/thread/' + threadId + '/decline', { method: 'POST', body: new FormData() }).then(function (data) {
      state.threads = data.threads || [];
      if (data.counts) setMessageCounts(data.counts);
      renderThreads();
      renderEmptyChat('Conversation declined', 'The invitation was removed from your inbox.');
      showPopup('Conversation invitation declined.', 'success', 'Declined');
    }).catch(function (err) {
      showPopup(err.message || 'Unable to decline invitation.', 'error', 'Invitation not declined');
    }).finally(function () { state.busy = false; });
  }

  function refreshActiveThreadSilent(source) {
    if (!root.isConnected || !state.activeThreadId || (window.EFactorWebViewLifecycle ? window.EFactorWebViewLifecycle.isHidden() : document.hidden) || state.pollBusy) return Promise.resolve();
    state.pollBusy = true;
    var threadId = Number(state.activeThreadId || 0);
    return request('/thread/' + threadId, {}, { limit: 50 }).then(function (data) {
      if (!root.isConnected || Number(state.activeThreadId || 0) !== threadId) return;
      if (data.counts) setMessageCounts(data.counts);
      state.activeThread = data.thread || state.activeThread;
      state.messages = data.messages || state.messages;
      state.hasMore = !!data.has_more;
      if (state.activeTab === 'messages') renderChat(state.activeThread, state.messages);
      markActiveThreadReadIfVisible();
    }).catch(function () {}).finally(function () { state.pollBusy = false; });
  }

  function closeNewChatMenu() {
    if (els.newChatMenu) els.newChatMenu.hidden = true;
    if (els.newChatToggle) els.newChatToggle.setAttribute('aria-expanded', 'false');
  }

  function clearMyMessages() {
    if (!state.activeThreadId) return;
    var mineId = Number(config.currentFactorUserId || config.currentUserId || 0);
    var mine = (state.messages || []).filter(function (message) {
      if (!message || message.is_deleted) return false;
      return !!message.is_mine || Number(message.sender_factor_user_id || message.sender_id || 0) === mineId;
    });
    if (!mine.length) {
      showPopup('There are no messages from you in the loaded history. Messages from other people stay in the conversation.', 'info', 'Clear chat');
      return;
    }
    if (!window.confirm('Remove the ' + mine.length + ' message' + (mine.length === 1 ? '' : 's') + ' you sent in the loaded history? Messages from other people stay.')) return;
    var chain = Promise.resolve();
    mine.forEach(function (message) {
      chain = chain.then(function () {
        return request('/' + Number(message.id || 0) + '/delete', { method: 'POST', body: new FormData() });
      });
    });
    chain.then(function () {
      return openThread(state.activeThreadId);
    }).then(function () {
      showPopup('Your messages in the loaded history were removed.', 'info', 'Clear chat');
    }).catch(function (err) {
      showPopup(err.message || 'Unable to clear your messages.', 'error', 'Clear chat');
      openThread(state.activeThreadId);
    });
  }

  function openNewMsgModal(mode) {
    state.selectedGroupMembers = [];
    if (els.groupTitle) els.groupTitle.value = '';
    setComposeMode(mode === 'group' ? 'group' : 'direct');
    if (els.modalBackdrop) els.modalBackdrop.hidden = false;
    if (els.newMsgModal) els.newMsgModal.hidden = false;
    if (els.userSearch) els.userSearch.value = '';
    searchUsers();
    setTimeout(function () { if (els.userSearch) els.userSearch.focus(); }, 30);
  }

  function closeNewMsgModal() {
    if (els.modalBackdrop) els.modalBackdrop.hidden = true;
    if (els.newMsgModal) els.newMsgModal.hidden = true;
  }

  function findAnnouncement(id) {
    id = Number(id || 0);
    for (var i = 0; i < state.announcements.length; i++) {
      if (Number(state.announcements[i].id || 0) === id) return state.announcements[i];
    }
    return null;
  }

  function filteredAnnouncements() {
    var q = els.threadSearch && state.activeTab === 'announcements' ? els.threadSearch.value.trim().toLowerCase() : '';
    if (!q) return state.announcements;
    return state.announcements.filter(function (ann) {
      return String(ann.title || '').toLowerCase().indexOf(q) !== -1 ||
        String(ann.body || '').toLowerCase().indexOf(q) !== -1 ||
        String(ann.creator_name || '').toLowerCase().indexOf(q) !== -1;
    });
  }

  function renderAnnouncementList() {
    if (!els.annList) return;
    var list = filteredAnnouncements();
    if (!list.length) {
      els.annList.innerHTML = '<div class="hm-list-note">No announcements found.</div>';
      return;
    }
    els.annList.innerHTML = list.map(function (ann) {
      var active = Number(ann.id || 0) === Number(state.activeAnnouncementId || 0) ? ' active' : '';
      var unread = ann.is_read ? '' : ' unread';
      var pinned = Number(ann.is_pinned || 0) ? '<span class="hm-ann-pin-badge"><i data-lucide="pin"></i> Pinned</span>' : '';
      var dot = ann.is_read ? '' : '<span class="hm-ann-unread-dot"></span>';
      return '<button type="button" class="hm-ann-item' + active + unread + '" data-open-ann="' + Number(ann.id || 0) + '">' +
        '<div class="hm-ann-item-icon"><i data-lucide="megaphone"></i></div>' +
        '<div class="hm-ann-item-body">' +
        '<div class="hm-ann-item-top"><strong class="hm-ann-item-title">' + esc(ann.title || 'Announcement') + '</strong><span class="hm-ann-item-time">' + esc(ann.created_label || '') + '</span></div>' +
        '<div class="hm-ann-item-meta"><span class="hm-ann-scope-label">' + esc(ann.scope_label || 'All employees') + '</span>' + pinned + dot + '</div>' +
        '<div class="hm-ann-item-preview">' + esc(ann.body || '') + '</div>' +
        '</div>' +
        '</button>';
    }).join('');
    refreshIcons();
  }

  function hideAnnouncementViewer() {
    state.activeAnnouncementId = 0;
    if (els.annViewer) els.annViewer.hidden = true;
  }

  function renderAnnouncementViewer(ann) {
    if (!ann) return;
    state.activeAnnouncementId = Number(ann.id || 0);
    if (els.emptyChat) els.emptyChat.hidden = true;
    if (els.chatShell) els.chatShell.hidden = true;
    if (els.annViewer) els.annViewer.hidden = false;
    if (els.annViewerTitle) els.annViewerTitle.textContent = ann.title || 'Announcement';
    if (els.annViewerBadges) {
      els.annViewerBadges.innerHTML =
        '<span class="hm-ann-viewer-badge scope"><i data-lucide="users"></i>' + esc(ann.scope_label || 'All employees') + '</span>' +
        (Number(ann.is_pinned || 0) ? '<span class="hm-ann-viewer-badge pinned"><i data-lucide="pin"></i>Pinned</span>' : '');
    }
    if (els.annViewerMeta) {
      els.annViewerMeta.textContent = 'Posted by ' + (ann.creator_name || 'Admin') + ' · ' + (ann.created_date || ann.created_label || '');
    }
    if (els.annViewerBody) {
      els.annViewerBody.innerHTML = '<p class="hm-ann-viewer-body-text">' + esc(ann.body || '') + '</p>';
    }
    if (els.annViewerStats) {
      els.annViewerStats.innerHTML =
        '<span class="hm-ann-stat"><i data-lucide="eye"></i><strong>' + Number(ann.read_count || 0) + '</strong> read</span>' +
        '<span class="hm-ann-stat"><i data-lucide="users"></i><strong>' + Number(ann.total_recipients || 0) + '</strong> recipients</span>' +
        '<span class="hm-ann-stat"><i data-lucide="bar-chart-3"></i><strong>' + esc(ann.read_percent || 0) + '%</strong> read rate</span>' +
        (ann.expires_at ? '<span class="hm-ann-stat"><i data-lucide="clock"></i>Expires ' + esc(ann.expires_at) + '</span>' : '');
    }
    if (!ann.is_read) {
      markAnnouncementRead(ann.id);
    }
    root.classList.add('chat-open');
    renderAnnouncementList();
    refreshIcons();
  }

  function loadAnnouncements() {
    return annRequest('/list').then(function (data) {
      state.announcements = data.announcements || [];
      setAnnouncementCounts(data.counts || {});
      renderAnnouncementList();
    }).catch(function (err) {
      if (els.annList) els.annList.innerHTML = '<div class="hm-list-error">' + esc(err.message || 'Unable to load announcements.') + '</div>';
    });
  }

  function loadAnnouncementsSilent() {
    if (!root.isConnected || (window.EFactorWebViewLifecycle ? window.EFactorWebViewLifecycle.isHidden() : document.hidden)) return Promise.resolve();
    if (resumeAnnouncementsPending) return resumeAnnouncementsPending;
    resumeAnnouncementsPending = annRequest('/list').then(function (data) {
      if (!root.isConnected) return;
      state.announcements = data.announcements || [];
      if (data.counts) setAnnouncementCounts(data.counts);
      renderAnnouncementList();
    }).catch(function () {}).finally(function () { resumeAnnouncementsPending = null; });
    return resumeAnnouncementsPending;
  }

  function markAnnouncementRead(id) {
    id = Number(id || 0);
    if (!id) return;
    var fd = new FormData();
    fd.append('announcement_id', String(id));
    annRequest('/mark-read', { method: 'POST', body: fd }).then(function (data) {
      var ann = findAnnouncement(id);
      if (ann) ann.is_read = true;
      if (data.counts) setAnnouncementCounts(data.counts);
      renderAnnouncementList();
      renderAnnouncementBanner();
    }).catch(function () {});
  }

  function openAnnouncementModal() {
    if (!config.canAnnounce) return;
    resetAnnouncementForm();
    if (els.annModalBackdrop) els.annModalBackdrop.hidden = false;
    if (els.annModal) els.annModal.hidden = false;
    setTimeout(function () { if (els.annTitle) els.annTitle.focus(); }, 40);
  }

  function closeAnnouncementModal() {
    if (els.annModalBackdrop) els.annModalBackdrop.hidden = true;
    if (els.annModal) els.annModal.hidden = true;
  }

  function resetAnnouncementForm() {
    state.scopeType = 'all';
    state.selectedScopeIds = [];
    if (els.annTitle) els.annTitle.value = '';
    if (els.annBody) els.annBody.value = '';
    if (els.annPin) els.annPin.checked = false;
    if (els.annExpires) els.annExpires.value = '';
    Array.prototype.forEach.call(root.querySelectorAll('[data-scope-btn]'), function (btn) {
      btn.classList.toggle('active', btn.getAttribute('data-scope-btn') === 'all');
    });
    renderScopeItems();
  }

  function setScopeType(type) {
    state.scopeType = ['all', 'department', 'designation', 'branch'].indexOf(type) !== -1 ? type : 'all';
    state.selectedScopeIds = [];
    Array.prototype.forEach.call(root.querySelectorAll('[data-scope-btn]'), function (btn) {
      btn.classList.toggle('active', btn.getAttribute('data-scope-btn') === state.scopeType);
    });
    renderScopeItems();
  }

  function scopeListForType(type) {
    if (type === 'department') return state.scopeData.departments || [];
    if (type === 'designation') return state.scopeData.designations || [];
    if (type === 'branch') return state.scopeData.branches || [];
    return [];
  }

  function renderScopeItems() {
    if (!els.scopeSelectWrap || !els.scopeItems) return;
    if (state.scopeType === 'all') {
      els.scopeSelectWrap.hidden = true;
      els.scopeItems.innerHTML = '';
      return;
    }
    els.scopeSelectWrap.hidden = false;
    var items = scopeListForType(state.scopeType);
    if (!items.length) {
      els.scopeItems.innerHTML = '<div class="hm-list-note hm-list-note--compact">No options found.</div>';
      return;
    }
    els.scopeItems.innerHTML = items.map(function (item) {
      var id = Number(item.id || 0);
      var selected = state.selectedScopeIds.indexOf(id) !== -1 ? ' selected' : '';
      return '<button type="button" class="hm-scope-chip' + selected + '" data-scope-id="' + id + '">' + esc(item.name || ('#' + id)) + '</button>';
    }).join('');
  }

  function toggleScopeId(id) {
    id = Number(id || 0);
    if (!id) return;
    var idx = state.selectedScopeIds.indexOf(id);
    if (idx === -1) state.selectedScopeIds.push(id);
    else state.selectedScopeIds.splice(idx, 1);
    renderScopeItems();
  }

  function submitAnnouncement() {
    if (!config.canAnnounce || state.busy) return;
    var title = els.annTitle ? els.annTitle.value.trim() : '';
    var body = els.annBody ? els.annBody.value.trim() : '';
    if (!title) {
      showPopup('Please enter announcement title.', 'warning', 'Announcement title required');
      if (els.annTitle) els.annTitle.focus();
      return;
    }
    if (!body) {
      showPopup('Please enter announcement message.', 'warning', 'Announcement message required');
      if (els.annBody) els.annBody.focus();
      return;
    }
    if (state.scopeType !== 'all' && !state.selectedScopeIds.length) {
      showPopup('Please select at least one ' + state.scopeType + '.', 'warning', 'Announcement audience required');
      return;
    }
    state.busy = true;
    if (els.annSubmit) els.annSubmit.disabled = true;
    var fd = new FormData();
    fd.append('title', title);
    fd.append('body', body);
    fd.append('scope_type', state.scopeType);
    fd.append('scope_ids', JSON.stringify(state.selectedScopeIds));
    fd.append('is_pinned', els.annPin && els.annPin.checked ? '1' : '0');
    fd.append('expires_at', els.annExpires ? els.annExpires.value : '');
    annRequest('/create', { method: 'POST', body: fd }).then(function (data) {
      state.announcements = data.announcements || state.announcements;
      if (data.counts) setAnnouncementCounts(data.counts);
      closeAnnouncementModal();
      showPane('announcements');
      renderAnnouncementList();
    }).catch(function (err) {
      showPopup(err.message || 'Unable to send announcement.', 'error', 'Announcement not sent');
    }).finally(function () {
      state.busy = false;
      if (els.annSubmit) els.annSubmit.disabled = false;
    });
  }

  function startPolling() {
    stopPolling();
    state.threadPollTimer = window.setInterval(loadThreadsSilent, 20000);
    state.pollTimer = window.setInterval(refreshActiveThreadSilent, 8000);
    state.annPollTimer = window.setInterval(loadAnnouncementsSilent, 45000);
  }

  function stopPolling() {
    if (state.pollTimer) window.clearInterval(state.pollTimer);
    if (state.threadPollTimer) window.clearInterval(state.threadPollTimer);
    if (state.annPollTimer) window.clearInterval(state.annPollTimer);
    state.pollTimer = null;
    state.threadPollTimer = null;
    state.annPollTimer = null;
  }

  root.addEventListener('click', function (event) {
    var removeFileBtn = event.target.closest('[data-remove-file]');
    if (removeFileBtn) {
      event.preventDefault();
      var index = Number(removeFileBtn.getAttribute('data-remove-file'));
      if (!isNaN(index)) state.pendingFiles.splice(index, 1);
      renderPendingFiles();
      return;
    }

    if (event.target.closest('[data-attach-trigger]')) {
      event.preventDefault();
      if (els.fileInput) els.fileInput.click();
      return;
    }

    if (event.target.closest('[data-emoji-trigger]')) {
      event.preventDefault();
      event.stopPropagation();
      if (els.emojiPanel && !els.emojiPanel.hidden && emojiMode === 'compose') {
        els.emojiPanel.hidden = true;
        return;
      }
      openEmojiPanel('compose', '', null);
      return;
    }

    var emojiCat = event.target.closest('[data-emoji-cat]');
    if (emojiCat) {
      event.preventDefault();
      emojiCategory = emojiCat.getAttribute('data-emoji-cat') || 'recent';
      var emojiSearchBox = els.emojiPanel && els.emojiPanel.querySelector('[data-emoji-search]');
      if (emojiSearchBox) emojiSearchBox.value = '';
      renderEmojiPanel();
      return;
    }

    var emojiBtn = event.target.closest('[data-emoji]');
    if (emojiBtn) {
      event.preventDefault();
      var chosenEmoji = emojiBtn.getAttribute('data-emoji') || '';
      rememberEmoji(chosenEmoji);
      if (emojiMode === 'reaction' && reactionMessageId) {
        toggleMessageReaction(reactionMessageId, chosenEmoji);
        if (els.emojiPanel) els.emojiPanel.hidden = true;
        return;
      }
      insertEmojiAtCursor(chosenEmoji);
      return;
    }

    var threadBtn = event.target.closest('[data-open-thread]');
    if (threadBtn) {
      event.preventDefault();
      openThread(threadBtn.getAttribute('data-open-thread'));
      return;
    }

    var acceptBtn = event.target.closest('[data-accept-thread]');
    if (acceptBtn) {
      event.preventDefault();
      acceptThreadInvite(acceptBtn.getAttribute('data-accept-thread'));
      return;
    }

    var declineBtn = event.target.closest('[data-decline-thread]');
    if (declineBtn) {
      event.preventDefault();
      declineThreadInvite(declineBtn.getAttribute('data-decline-thread'));
      return;
    }

    var composeModeBtn = event.target.closest('[data-compose-mode]');
    if (composeModeBtn) {
      event.preventDefault();
      setComposeMode(composeModeBtn.getAttribute('data-compose-mode') || 'direct');
      return;
    }

    var toggleGroupBtn = event.target.closest('[data-toggle-group-user]');
    if (toggleGroupBtn) {
      event.preventDefault();
      toggleGroupMember(toggleGroupBtn.getAttribute('data-toggle-group-user'));
      return;
    }

    var removeGroupBtn = event.target.closest('[data-remove-group-user]');
    if (removeGroupBtn) {
      event.preventDefault();
      toggleGroupMember(removeGroupBtn.getAttribute('data-remove-group-user'));
      return;
    }

    if (event.target.closest('[data-create-group]')) {
      event.preventDefault();
      startGroup();
      return;
    }

    var startBtn = event.target.closest('[data-start-chat]');
    if (startBtn) {
      event.preventDefault();
      startDirect(startBtn.getAttribute('data-start-chat'));
      return;
    }

    var annBtn = event.target.closest('[data-open-ann]');
    if (annBtn) {
      event.preventDefault();
      var openedAnnId = Number(annBtn.getAttribute('data-open-ann') || 0);
      state.activeAnnouncementId = openedAnnId;
      setThreadFilter('announcements');
      var ann = findAnnouncement(openedAnnId);
      if (ann) renderAnnouncementViewer(ann);
      return;
    }

    var tabBtn = event.target.closest('[data-tab]');
    if (tabBtn) {
      event.preventDefault();
      showPane(tabBtn.getAttribute('data-tab') || 'messages');
      return;
    }

    if (event.target.closest('[data-refresh-thread]')) {
      event.preventDefault();
      if (els.listMenu) els.listMenu.hidden = true;
      if (state.activeTab === 'messages') {
        loadThreads();
        if (state.activeThreadId) openThread(state.activeThreadId);
      }
      if (state.activeTab === 'announcements') loadAnnouncements();
      return;
    }

    if (event.target.closest('[data-mobile-back]') || event.target.closest('[data-mobile-back-ann]')) {
      event.preventDefault();
      root.classList.remove('chat-open');
      return;
    }

    if (event.target.closest('[data-list-menu-toggle]')) {
      event.preventDefault();
      if (!els.listMenu) return;
      var openListMenu = !!els.listMenu.hidden;
      els.listMenu.hidden = !openListMenu;
      if (els.listMenuToggle) els.listMenuToggle.setAttribute('aria-expanded', openListMenu ? 'true' : 'false');
      return;
    }

    if (event.target.closest('[data-toggle-thread-search]')) {
      event.preventDefault();
      var chatHeader = event.target.closest('.hm-chat-header');
      if (chatHeader) {
        chatHeader.classList.toggle('hm-search-open');
        if (chatHeader.classList.contains('hm-search-open') && els.inThreadSearch) els.inThreadSearch.focus();
      }
      return;
    }

    if (event.target.closest('[data-ann-banner-open]')) {
      event.preventDefault();
      var bannerId = Number((els.annBanner && els.annBanner.getAttribute('data-ann-id')) || 0);
      state.activeAnnouncementId = bannerId;
      setThreadFilter('announcements');
      var bannerAnn = findAnnouncement(bannerId);
      if (bannerAnn) renderAnnouncementViewer(bannerAnn);
      return;
    }

    if (event.target.closest('[data-dismiss-ann-banner]')) {
      event.preventDefault();
      try {
        window.sessionStorage.setItem('hm-ann-banner', String((els.annBanner && els.annBanner.getAttribute('data-ann-id')) || '0'));
      } catch (dismissError) { /* session storage can be unavailable */ }
      renderAnnouncementBanner();
      return;
    }

    if (event.target.closest('[data-new-chat-toggle]')) {
      event.preventDefault();
      if (!els.newChatMenu) return;
      var openMenu = !!els.newChatMenu.hidden;
      els.newChatMenu.hidden = !openMenu;
      if (els.newChatToggle) els.newChatToggle.setAttribute('aria-expanded', openMenu ? 'true' : 'false');
      return;
    }

    var newMessageBtn = event.target.closest('[data-open-new-message]');
    if (newMessageBtn) {
      event.preventDefault();
      closeNewChatMenu();
      openNewMsgModal(newMessageBtn.getAttribute('data-compose-preset') || 'direct');
      return;
    }

    if (event.target.closest('[data-open-ann-modal]')) {
      closeNewChatMenu();
    }

    if (event.target.closest('[data-unavailable]')) {
      event.preventDefault();
      var kind = event.target.closest('[data-unavailable]').getAttribute('data-unavailable');
      showPopup(kind === 'video' ? 'Video calls are not available yet.' : 'Voice calls are not available yet.', 'info', 'Calls');
      return;
    }

    if (event.target.closest('[data-focus-composer]')) {
      event.preventDefault();
      if (els.messageInput) els.messageInput.focus();
      return;
    }

    if (event.target.closest('[data-contact-more]')) {
      event.preventDefault();
      var active = state.activeThread || {};
      if (isGroupThread(active)) openGroupDrawer();
      else showPopup('Use the conversation actions to pin, mute, archive, or clear this chat.', 'info', 'More');
      return;
    }

    if (event.target.closest('[data-clear-chat]')) {
      event.preventDefault();
      clearMyMessages();
      return;
    }

    if (event.target.closest('[data-close-modal]')) {
      event.preventDefault();
      closeNewMsgModal();
      return;
    }

    if (event.target === els.modalBackdrop) {
      closeNewMsgModal();
      return;
    }

    if (event.target.closest('[data-open-ann-modal]')) {
      event.preventDefault();
      openAnnouncementModal();
      return;
    }

    if (event.target.closest('[data-close-ann-modal]')) {
      event.preventDefault();
      closeAnnouncementModal();
      return;
    }

    if (event.target === els.annModalBackdrop) {
      closeAnnouncementModal();
      return;
    }

    var scopeBtn = event.target.closest('[data-scope-btn]');
    if (scopeBtn) {
      event.preventDefault();
      setScopeType(scopeBtn.getAttribute('data-scope-btn') || 'all');
      return;
    }

    var scopeChip = event.target.closest('[data-scope-id]');
    if (scopeChip) {
      event.preventDefault();
      toggleScopeId(scopeChip.getAttribute('data-scope-id'));
      return;
    }

    if (event.target.closest('[data-ann-submit]')) {
      event.preventDefault();
      submitAnnouncement();
      return;
    }

    if (event.target.closest('[data-load-earlier]')) {
      event.preventDefault();
      loadEarlierMessages();
      return;
    }

    var replyBtn = event.target.closest('[data-reply-message]');
    if (replyBtn) {
      event.preventDefault();
      setReplyTo(replyBtn.getAttribute('data-reply-message'));
      return;
    }

    if (event.target.closest('[data-cancel-reply]')) {
      event.preventDefault();
      clearReplyTo();
      return;
    }

    var editBtn = event.target.closest('[data-edit-message]');
    if (editBtn) {
      event.preventDefault();
      editMessageById(editBtn.getAttribute('data-edit-message'));
      return;
    }

    var deleteBtn = event.target.closest('[data-delete-message]');
    if (deleteBtn) {
      event.preventDefault();
      deleteMessageById(deleteBtn.getAttribute('data-delete-message'));
      return;
    }

    var reactionBtn = event.target.closest('[data-msg-reaction]');
    if (reactionBtn) {
      event.preventDefault();
      toggleMessageReaction(
        reactionBtn.getAttribute('data-msg-reaction'),
        reactionBtn.getAttribute('data-reaction-emoji')
      );
      return;
    }

    var reactionPicker = event.target.closest('[data-msg-reaction-picker]');
    if (reactionPicker) {
      event.preventDefault();
      event.stopPropagation();
      openEmojiPanel('reaction', reactionPicker.getAttribute('data-msg-reaction-picker'), reactionPicker);
      return;
    }

    if (event.target.closest('[data-thread-flag-pin]')) {
      event.preventDefault();
      toggleThreadFlag('is_pinned');
      return;
    }

    if (event.target.closest('[data-thread-flag-mute]')) {
      event.preventDefault();
      toggleThreadFlag('is_muted');
      return;
    }

    if (event.target.closest('[data-thread-flag-archive]')) {
      event.preventDefault();
      toggleThreadFlag('is_archived');
      return;
    }

    if (event.target.closest('[data-open-group-details]')) {
      event.preventDefault();
      openGroupDrawer();
      return;
    }

    if (event.target.closest('[data-toggle-contact-panel]')) {
      event.preventDefault();
      toggleContactPanel();
      return;
    }

    var contactTab = event.target.closest('[data-contact-tab]');
    if (contactTab && !contactTab.hidden) {
      event.preventDefault();
      state.contactTab = contactTab.getAttribute('data-contact-tab') || 'about';
      state.contactPanelVisible = true;
      renderContactPanel();
      return;
    }

    var filterBtn = event.target.closest('[data-thread-filter]');
    if (filterBtn) {
      event.preventDefault();
      if (els.listMenu) els.listMenu.hidden = true;
      setThreadFilter(filterBtn.getAttribute('data-thread-filter') || 'all', true);
      return;
    }

    if (event.target.closest('[data-close-group-drawer]')) {
      event.preventDefault();
      closeGroupDrawer();
      return;
    }

    if (event.target.closest('[data-group-rename-save]')) {
      event.preventDefault();
      renameActiveGroup();
      return;
    }

    if (event.target.closest('[data-group-leave]')) {
      event.preventDefault();
      leaveActiveGroup();
      return;
    }

    var addMemberBtn = event.target.closest('[data-add-group-member]');
    if (addMemberBtn) {
      event.preventDefault();
      addGroupMember(addMemberBtn.getAttribute('data-add-group-member'));
      return;
    }

    var removeMemberBtn = event.target.closest('[data-remove-group-member]');
    if (removeMemberBtn) {
      event.preventDefault();
      removeGroupMember(removeMemberBtn.getAttribute('data-remove-group-member'));
      return;
    }

    if (event.target.closest('[data-show-archived]')) {
      event.preventDefault();
      state.showArchived = !state.showArchived;
      var archivedBtn = els.showArchivedBtn;
      if (archivedBtn) archivedBtn.setAttribute('aria-pressed', state.showArchived ? 'true' : 'false');
      loadThreads();
      return;
    }
  });

  if (els.threadSearch) {
    els.threadSearch.addEventListener('input', debounce(function () {
      if (els.workspaceSearch && els.workspaceSearch.value !== els.threadSearch.value) {
        els.workspaceSearch.value = els.threadSearch.value;
      }
      if (state.activeTab === 'announcements') renderAnnouncementList();
      else loadThreads();
    }, 220));
  }

  if (els.workspaceSearch) {
    els.workspaceSearch.addEventListener('input', debounce(function () {
      if (els.threadSearch && els.threadSearch.value !== els.workspaceSearch.value) {
        els.threadSearch.value = els.workspaceSearch.value;
      }
      if (state.activeTab === 'announcements') renderAnnouncementList();
      else loadThreads();
    }, 220));
  }

  if (els.userSearch) {
    els.userSearch.addEventListener('input', debounce(searchUsers, 220));
  }

  if (els.inThreadSearch) {
    els.inThreadSearch.addEventListener('keydown', function (event) {
      if (event.key === 'Enter') {
        event.preventDefault();
        searchInActiveThread();
      }
    });
    els.inThreadSearch.addEventListener('input', debounce(searchInActiveThread, 350));
  }

  if (els.groupAddSearch) {
    els.groupAddSearch.addEventListener('input', debounce(searchGroupAddUsers, 260));
  }

  if (els.fileInput) {
    els.fileInput.addEventListener('change', function () {
      addPendingFiles(els.fileInput.files || []);
      els.fileInput.value = '';
    });
  }

  if (els.messageForm) {
    els.messageForm.addEventListener('submit', sendMessage);
  }

  if (els.messageInput) {
    els.messageInput.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        if (els.messageForm) els.messageForm.dispatchEvent(new Event('submit', { cancelable: true }));
      }
    });
  }

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeNewMsgModal();
      closeAnnouncementModal();
      closeGroupDrawer();
      closeNewChatMenu();
      if (els.emojiPanel) els.emojiPanel.hidden = true;
    }
  });

  document.addEventListener('click', function (event) {
    if (els.emojiPanel && !els.emojiPanel.hidden && !event.target.closest('[data-emoji-panel]') && !event.target.closest('[data-emoji-trigger]') && !event.target.closest('[data-msg-reaction-picker]')) {
      els.emojiPanel.hidden = true;
    }
    if (els.newChatMenu && !els.newChatMenu.hidden && !event.target.closest('[data-new-chat-menu]') && !event.target.closest('[data-new-chat-toggle]')) {
      closeNewChatMenu();
    }
    if (els.listMenu && !els.listMenu.hidden && !event.target.closest('[data-list-menu]') && !event.target.closest('[data-list-menu-toggle]')) {
      els.listMenu.hidden = true;
      if (els.listMenuToggle) els.listMenuToggle.setAttribute('aria-expanded', 'false');
    }
  });

  function resumeMessages(detail) {
    if (!root.isConnected) return;
    if (state.messagingReady) {
      loadThreadsSilent();
      refreshActiveThreadSilent();
      if (window.HrmsMessagingRealtime && window.HrmsMessagingRealtime.resume) window.HrmsMessagingRealtime.resume(detail.hiddenMs);
    }
    loadAnnouncementsSilent();
    // Keep existing read receipts conditional on actual visible conversation.
    markActiveThreadReadIfVisible();
  }
  if (window.EFactorWebViewLifecycle) {
    window.EFactorWebViewLifecycle.register(root, {resume: resumeMessages, dispose: function () { stopPolling(); stopRealtime(); }});
  } else {
    document.addEventListener('visibilitychange', function () { if (!document.hidden) resumeMessages({hiddenMs:0}); });
  }

  window.addEventListener('beforeunload', function () {
    stopPolling();
    stopRealtime();
  });

  window.addEventListener('resize', debounce(function () {
    if (state.activeThread) renderContactPanel();
  }, 120));

  function init() {
    var emojiSearch = root.querySelector('[data-emoji-search]');
    if (emojiSearch) emojiSearch.addEventListener('input', renderEmojiPanel);
    if (els.threadList) els.threadList.innerHTML = hrmsLoadingHtml('panel', 'Loading conversations');
    if (els.annList) els.annList.innerHTML = hrmsLoadingHtml('panel', 'Loading announcements');

    var msgPromise = request('/init').then(function (data) {
      state.messagingReady = true;
      state.messagingInitError = '';
      state.threads = data.threads || [];
      rememberInboxThreads();
      state.activeThreadId = Number(data.active_thread_id || 0);
      setMessageCounts(data.counts || {});
      renderThreads();
      if (state.activeThreadId) {
        var active = null;
        state.threads.forEach(function (thread) {
          if (Number(thread.id || 0) === state.activeThreadId) active = thread;
        });
        renderChat(active || state.threads[0] || null, data.messages || []);
        markActiveThreadReadIfVisible();
      } else {
        renderEmptyChat();
      }
    }).catch(function (err) {
      state.messagingReady = false;
      state.messagingInitError = String((err && err.message) || 'Unable to load messages.');
      if (els.threadList) els.threadList.innerHTML = '<div class="hm-list-error">' + esc(state.messagingInitError) + '</div>';
      renderEmptyChat();
    });

    var annPromise = annRequest('/init').then(function (data) {
      state.announcements = data.announcements || [];
      state.scopeData = data.scope_data || state.scopeData;
      setAnnouncementCounts(data.counts || {});
      renderAnnouncementList();
      renderScopeItems();
    }).catch(function (err) {
      if (els.annList) els.annList.innerHTML = '<div class="hm-list-error">' + esc(err.message || 'Unable to load announcements.') + '</div>';
    });

    Promise.allSettled([msgPromise, annPromise]).then(function () {
      if (!root.isConnected) return;
      var urlParams = new URLSearchParams(window.location.search || '');
      var wantedTab = String(urlParams.get('messages_tab') || urlParams.get('notification_tab') || '').toLowerCase();
      var messageTo = Number(urlParams.get('message_to') || 0);
      var threadId = Number(urlParams.get('thread_id') || 0);
      var announcementId = Number(urlParams.get('announcement_id') || 0);
      if (wantedTab === 'announcements' || announcementId > 0) {
        setThreadFilter('announcements');
        var targetAnnouncement = announcementId > 0 ? findAnnouncement(announcementId) : null;
        if (!targetAnnouncement) {
          for (var i = 0; i < state.announcements.length; i++) {
            if (!state.announcements[i].is_read) { targetAnnouncement = state.announcements[i]; break; }
          }
        }
        if (targetAnnouncement) renderAnnouncementViewer(targetAnnouncement);
      } else if (state.messagingReady && threadId > 0) {
        openThread(threadId);
      } else if (state.messagingReady && messageTo > 0) {
        startDirect(messageTo);
      }
      if (state.messagingReady) {
        startPolling();
        startRealtime();
      } else if (state.announcements) {
        stopPolling();
        state.annPollTimer = window.setInterval(loadAnnouncementsSilent, 45000);
      }
      refreshIcons();
    });
  }

  init();
  refreshIcons();
})();
</script>
