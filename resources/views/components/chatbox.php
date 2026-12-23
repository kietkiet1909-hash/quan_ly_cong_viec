<?php
/** Chatbox: widget nổi (mode=widget) hoặc trang đầy đủ (mode=page). Logic nằm trong assets/js/chatbox.js */
$mode = $mode ?? 'widget';
$me = auth();
$isStaff = in_array($me['role'], ['admin', 'support'], true);
$badges = badge_counts();
?>
<div class="chatbox<?= $mode === 'page' ? ' is-open' : '' ?>" id="chatbox" data-mode="<?= e($mode) ?>" data-open="<?= (int) ($openConversation ?? 0) ?>" data-staff="<?= $isStaff ? '1' : '0' ?>">
  <button type="button" class="chat-fab" id="chat-fab" aria-label="<?= e(__('chat.open')) ?>" aria-expanded="false" aria-controls="chat-window">
    <?= icon('message') ?><span class="count-badge" data-badge="chat"<?= $badges['chat'] > 0 ? '' : ' hidden' ?>><?= (int) $badges['chat'] ?></span>
  </button>

  <section class="chat-window" id="chat-window" role="<?= $mode === 'page' ? 'region' : 'dialog' ?>" aria-label="<?= e(__('nav.chat')) ?>">
    <div class="chat-panes" id="chat-panes" data-view="list">

      <div class="chat-list-pane">
        <header class="chat-head">
          <h2><?= e(__('nav.chat')) ?></h2>
          <button type="button" class="btn btn-ghost btn-icon" id="chat-new-btn" data-tooltip="<?= e(__('chat.new')) ?>" aria-label="<?= e(__('chat.new')) ?>"><?= icon('plus') ?></button>
          <button type="button" class="btn btn-ghost btn-icon" id="chat-sound-btn" data-tooltip="<?= e(__('chat.sound')) ?>" aria-label="<?= e(__('chat.sound')) ?>" aria-pressed="true"><span class="s-on"><?= icon('volume') ?></span><span class="s-off" hidden><?= icon('volume-off') ?></span></button>
          <button type="button" class="btn btn-ghost btn-icon" id="chat-desktop-btn" data-tooltip="<?= e(__('chat.desktop_notify')) ?>" aria-label="<?= e(__('chat.desktop_notify')) ?>" aria-pressed="false"><?= icon('bell') ?></button>
          <?php if ($mode === 'widget'): ?>
            <a class="btn btn-ghost btn-icon" href="<?= e(url('/chat')) ?>" data-tooltip="<?= e(__('chat.full_page')) ?>" aria-label="<?= e(__('chat.full_page')) ?>"><?= icon('maximize') ?></a>
            <button type="button" class="btn btn-ghost btn-icon" id="chat-close-btn" aria-label="<?= e(__('common.close')) ?>"><?= icon('minus') ?></button>
          <?php endif; ?>
        </header>

        <div class="chat-new" id="chat-new" hidden>
          <?php if (!$isStaff): ?>
            <div class="segmented" role="tablist">
              <button type="button" class="active" data-new-tab="direct" role="tab"><?= e(__('chat.new_direct')) ?></button>
              <button type="button" data-new-tab="support" role="tab"><?= e(__('chat.new_support')) ?></button>
            </div>
          <?php endif; ?>
          <div data-new-panel="direct" class="mt-3">
            <input class="input" type="search" id="chat-user-search" placeholder="<?= e(__('chat.search_users')) ?>" aria-label="<?= e(__('chat.search_users')) ?>" maxlength="60" autocomplete="off">
            <div class="results" id="chat-user-results"></div>
          </div>
          <?php if (!$isStaff): ?>
            <form data-new-panel="support" class="mt-3" id="chat-support-form" hidden>
              <label for="chat-support-subject"><?= e(__('chat.subject')) ?></label>
              <input class="input" id="chat-support-subject" maxlength="150" required placeholder="<?= e(__('chat.subject_ph')) ?>">
              <button class="btn btn-primary btn-sm mt-3" type="submit"><?= icon('headphones') ?> <?= e(__('chat.start_support')) ?></button>
            </form>
          <?php endif; ?>
        </div>

        <div class="chat-search">
          <?= icon('search') ?>
          <input class="input" type="search" id="chat-search" placeholder="<?= e(__('chat.search_ph')) ?>" aria-label="<?= e(__('chat.search_ph')) ?>" maxlength="60" autocomplete="off">
        </div>
        <div class="chat-tabs" role="tablist">
          <button type="button" class="active" data-list-tab="active" role="tab"><?= e(__('chat.tab_active')) ?></button>
          <button type="button" data-list-tab="archived" role="tab"><?= e(__('chat.tab_archived')) ?></button>
        </div>
        <div class="chat-list" id="chat-list" aria-live="polite"><div class="chat-loading"><span class="spinner"></span></div></div>
      </div>

      <div class="chat-thread-pane">
        <div class="chat-empty" id="chat-thread-empty">
          <?= icon('message') ?>
          <b><?= e(__('chat.pick_title')) ?></b>
          <span><?= e(__('chat.pick_text')) ?></span>
        </div>
        <div id="chat-thread" class="chat-thread-inner" hidden>
          <header class="chat-head">
            <button type="button" class="btn btn-ghost btn-icon chat-back" id="chat-back" aria-label="<?= e(__('common.back')) ?>"><?= icon('chevron-left') ?></button>
            <span id="chat-thread-avatar"></span>
            <div class="who"><b id="chat-thread-title"></b><small id="chat-thread-sub"></small></div>
            <button type="button" class="btn btn-ghost btn-icon" id="chat-archive-btn" data-tooltip="<?= e(__('chat.archive')) ?>" aria-label="<?= e(__('chat.archive')) ?>"><?= icon('archive') ?></button>
            <?php if ($mode === 'widget'): ?>
              <button type="button" class="btn btn-ghost btn-icon" id="chat-close-btn2" aria-label="<?= e(__('common.close')) ?>" data-chat-close><?= icon('minus') ?></button>
            <?php endif; ?>
          </header>
          <div class="chat-support-actions" id="chat-support-bar" hidden></div>
          <div class="chat-messages" id="chat-messages" role="log" aria-live="polite" aria-label="<?= e(__('chat.messages')) ?>"></div>
          <div class="chat-notice err" id="chat-notice" hidden></div>
          <form class="chat-composer" id="chat-form" autocomplete="off">
            <div class="chat-files" id="chat-files"></div>
            <div class="chat-composer-row">
              <input type="file" id="chat-file-input" multiple hidden>
              <button type="button" class="btn btn-ghost btn-icon" id="chat-attach-btn" aria-label="<?= e(__('chat.attach')) ?>" data-tooltip="<?= e(__('chat.attach')) ?>"><?= icon('paperclip') ?></button>
              <textarea class="input" id="chat-input" rows="1" placeholder="<?= e(__('chat.type_ph')) ?>" aria-label="<?= e(__('chat.type_ph')) ?>" maxlength="<?= (int) config('app.chat.max_body') ?>"></textarea>
              <button type="submit" class="btn btn-primary btn-icon" id="chat-send-btn" aria-label="<?= e(__('chat.send')) ?>"><?= icon('send') ?></button>
            </div>
          </form>
        </div>
      </div>

    </div>
  </section>
</div>
