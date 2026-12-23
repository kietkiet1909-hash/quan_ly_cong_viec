<div class="page-header">
  <div><h1><?= e(__('nav.chat')) ?></h1><p><?= e(__('chat.subtitle')) ?></p></div>
</div>
<?php partial('components/chatbox', ['mode' => 'page', 'openConversation' => $openConversation ?? 0]); ?>
