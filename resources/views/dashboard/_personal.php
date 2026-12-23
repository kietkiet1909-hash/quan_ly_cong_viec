<?php /** @var array $personal */ ?>
<div class="stat-grid">
  <?php
  partial('dashboard/_stat', ['icon' => 'check-square', 'label' => __('dash.open_tasks'), 'value' => $personal['open_tasks'], 'desc' => __('dash.open_tasks_desc'), 'href' => url('/tasks?scope=assigned')]);
  partial('dashboard/_stat', ['icon' => 'clock', 'tone' => 'warning', 'label' => __('dash.due_today'), 'value' => $personal['due_today'], 'desc' => __('dash.due_today_desc'), 'href' => url('/tasks?scope=assigned&due=today')]);
  partial('dashboard/_stat', ['icon' => 'alert', 'tone' => 'danger', 'label' => __('dash.overdue'), 'value' => $personal['overdue'], 'desc' => __('dash.overdue_desc'), 'href' => url('/tasks?scope=assigned&due=overdue')]);
  partial('dashboard/_stat', ['icon' => 'check', 'tone' => 'success', 'label' => __('dash.done_week'), 'value' => $personal['done_week'], 'desc' => __('dash.done_total', ['n' => $personal['done_total']]), 'href' => url('/tasks?scope=assigned&status=done')]);
  partial('dashboard/_stat', ['icon' => 'folder', 'tone' => 'info', 'label' => __('dash.projects'), 'value' => $personal['projects'], 'desc' => __('dash.projects_desc'), 'href' => url('/projects')]);
  partial('dashboard/_stat', ['icon' => 'message', 'label' => __('dash.unread_chat'), 'value' => $personal['unread_chat'], 'desc' => __('dash.unread_chat_desc'), 'href' => url('/chat'), 'badge' => 'chat']);
  ?>
</div>
