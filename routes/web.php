<?php
/**
 * Khai báo route. Middleware: auth | guest | role:admin,support
 * Mọi request POST đều bị kiểm tra CSRF trong Router.
 */

use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\LogController;
use App\Controllers\Admin\UserController;
use App\Controllers\AuthController;
use App\Controllers\ChatController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\LanguageController;
use App\Controllers\NotificationController;
use App\Controllers\ProfileController;
use App\Controllers\ProjectController;
use App\Controllers\SupportController;
use App\Controllers\TaskController;

/** @var App\Core\Router $router */

// ---- Công khai ----
$router->get('/', [HomeController::class, 'index']);
$router->get('/sitemap.xml', [HomeController::class, 'sitemap']);
$router->get('/lang/{code}', [LanguageController::class, 'switch']);

// ---- Khách (chưa đăng nhập) ----
$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->get('/register', [AuthController::class, 'showRegister'], ['guest']);
$router->post('/register', [AuthController::class, 'register'], ['guest']);
$router->get('/forgot-password', [AuthController::class, 'showForgot'], ['guest']);
$router->post('/forgot-password', [AuthController::class, 'forgot'], ['guest']);
$router->get('/reset-password/{token}', [AuthController::class, 'showReset'], ['guest']);
$router->post('/reset-password/{token}', [AuthController::class, 'reset'], ['guest']);

// ---- Đã đăng nhập ----
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);
$router->get('/dashboard', [DashboardController::class, 'index'], ['auth']);
$router->get('/api/dashboard/charts', [DashboardController::class, 'charts'], ['auth']);

$router->get('/tasks', [TaskController::class, 'index'], ['auth']);
$router->get('/tasks/create', [TaskController::class, 'create'], ['auth']);
$router->post('/tasks', [TaskController::class, 'store'], ['auth']);
$router->get('/tasks/{id}', [TaskController::class, 'show'], ['auth']);
$router->get('/tasks/{id}/edit', [TaskController::class, 'edit'], ['auth']);
$router->post('/tasks/{id}/update', [TaskController::class, 'update'], ['auth']);
$router->post('/tasks/{id}/delete', [TaskController::class, 'destroy'], ['auth']);
$router->post('/tasks/{id}/status', [TaskController::class, 'status'], ['auth']);
$router->post('/tasks/{id}/comments', [TaskController::class, 'addComment'], ['auth']);
$router->post('/tasks/{id}/comments/{cid}/delete', [TaskController::class, 'deleteComment'], ['auth']);
$router->post('/tasks/{id}/checklist', [TaskController::class, 'checklistAdd'], ['auth']);
$router->post('/tasks/{id}/checklist/{iid}/toggle', [TaskController::class, 'checklistToggle'], ['auth']);
$router->post('/tasks/{id}/checklist/{iid}/delete', [TaskController::class, 'checklistDelete'], ['auth']);

$router->get('/projects', [ProjectController::class, 'index'], ['auth']);
$router->get('/projects/create', [ProjectController::class, 'create'], ['auth']);
$router->post('/projects', [ProjectController::class, 'store'], ['auth']);
$router->get('/projects/{id}', [ProjectController::class, 'show'], ['auth']);
$router->get('/projects/{id}/edit', [ProjectController::class, 'edit'], ['auth']);
$router->post('/projects/{id}/update', [ProjectController::class, 'update'], ['auth']);
$router->post('/projects/{id}/delete', [ProjectController::class, 'destroy'], ['auth']);
$router->post('/projects/{id}/members', [ProjectController::class, 'addMember'], ['auth']);
$router->post('/projects/{id}/members/{uid}/remove', [ProjectController::class, 'removeMember'], ['auth']);
$router->get('/api/projects/{id}/members', [ProjectController::class, 'membersApi'], ['auth']);

$router->get('/profile', [ProfileController::class, 'show'], ['auth']);
$router->post('/profile', [ProfileController::class, 'update'], ['auth']);
$router->post('/profile/password', [ProfileController::class, 'password'], ['auth']);
$router->post('/api/preferences', [ProfileController::class, 'preferences'], ['auth']);

$router->get('/notifications', [NotificationController::class, 'index'], ['auth']);
$router->post('/notifications/read-all', [NotificationController::class, 'readAll'], ['auth']);
$router->post('/notifications/{id}/read', [NotificationController::class, 'read'], ['auth']);
$router->get('/api/notifications', [NotificationController::class, 'recent'], ['auth']);

// ---- Chat ----
$router->get('/chat', [ChatController::class, 'page'], ['auth']);
$router->get('/chat/attachments/{id}', [ChatController::class, 'attachment'], ['auth']);
$router->get('/api/chat/conversations', [ChatController::class, 'conversations'], ['auth']);
$router->post('/api/chat/conversations', [ChatController::class, 'open'], ['auth']);
$router->get('/api/chat/conversations/{id}/messages', [ChatController::class, 'messages'], ['auth']);
$router->post('/api/chat/conversations/{id}/messages', [ChatController::class, 'send'], ['auth']);
$router->post('/api/chat/conversations/{id}/read', [ChatController::class, 'read'], ['auth']);
$router->post('/api/chat/conversations/{id}/archive', [ChatController::class, 'archive'], ['auth']);
$router->post('/api/chat/conversations/{id}/support', [ChatController::class, 'supportAction'], ['auth']);
$router->post('/api/chat/messages/{id}/delete', [ChatController::class, 'recall'], ['auth']);
$router->get('/api/chat/search', [ChatController::class, 'search'], ['auth']);
$router->get('/api/chat/users', [ChatController::class, 'users'], ['auth']);
$router->get('/api/chat/poll', [ChatController::class, 'poll'], ['auth']);

// ---- Hỗ trợ (Support & Admin) ----
$router->get('/support', [SupportController::class, 'index'], ['auth', 'role:admin,support']);

// ---- Quản trị (Admin) ----
$router->get('/admin/users', [UserController::class, 'index'], ['auth', 'role:admin']);
$router->get('/admin/users/create', [UserController::class, 'create'], ['auth', 'role:admin']);
$router->post('/admin/users', [UserController::class, 'store'], ['auth', 'role:admin']);
$router->get('/admin/users/{id}/edit', [UserController::class, 'edit'], ['auth', 'role:admin']);
$router->post('/admin/users/{id}/update', [UserController::class, 'update'], ['auth', 'role:admin']);
$router->post('/admin/users/{id}/toggle-lock', [UserController::class, 'toggleLock'], ['auth', 'role:admin']);

$router->get('/admin/categories', [CategoryController::class, 'index'], ['auth', 'role:admin']);
$router->get('/admin/categories/create', [CategoryController::class, 'create'], ['auth', 'role:admin']);
$router->post('/admin/categories', [CategoryController::class, 'store'], ['auth', 'role:admin']);
$router->get('/admin/categories/{id}/edit', [CategoryController::class, 'edit'], ['auth', 'role:admin']);
$router->post('/admin/categories/{id}/update', [CategoryController::class, 'update'], ['auth', 'role:admin']);
$router->post('/admin/categories/{id}/delete', [CategoryController::class, 'destroy'], ['auth', 'role:admin']);

$router->get('/admin/logs', [LogController::class, 'index'], ['auth', 'role:admin']);
