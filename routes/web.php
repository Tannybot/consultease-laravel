<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\AcademicController;
use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\ConcernController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Faculty\FacultyController;
use App\Http\Controllers\Student\StudentController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');
Route::get('/about', AboutController::class)->name('about');

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate'])->middleware('throttle:5,1');
Route::get('/signup', [AuthController::class, 'showSignup'])->name('signup');
Route::post('/signup/role', [AuthController::class, 'processSignupRole']);
// Role specific signup routes
Route::get('/signup/student', [AuthController::class, 'showStudentSignup'])->name('signup.student');
Route::post('/signup/student', [AuthController::class, 'registerStudent'])->middleware('throttle:5,1,signup-student');
Route::get('/signup/faculty', [AuthController::class, 'showFacultySignup'])->name('signup.faculty');
Route::post('/signup/faculty', [AuthController::class, 'registerFaculty'])->middleware('throttle:5,1,signup-faculty');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Google OAuth 2FA Routes
Route::get('/auth/google/verify', [AuthController::class, 'showGoogleVerify'])->name('google.verify');
Route::get('/auth/google/redirect', [AuthController::class, 'redirectToGoogle'])->name('google.redirect');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('google.callback');
Route::post('/settings/google-2fa/enable', [AuthController::class, 'enableGoogle2FA'])->middleware('session.auth')->name('google.2fa.enable');
Route::post('/settings/google-2fa/disable', [AuthController::class, 'disableGoogle2FA'])->middleware('session.auth')->name('google.2fa.disable');

// Dynamic Web Notification API Routes
Route::middleware(['session.auth', 'throttle:notifications'])->group(function () {
    Route::get('/api/notifications', [NotificationController::class, 'fetch'])->name('notifications.fetch');
    Route::post('/api/notifications/log', [NotificationController::class, 'log'])->name('notifications.log');
    Route::post('/api/notifications/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
});

// Student Routes
Route::middleware(['session.auth', 'role:s'])->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', [StudentController::class, 'dashboard'])->name('dashboard');
    Route::get('/faculty', [StudentController::class, 'faculty'])->name('faculty');
    Route::post('/faculty', [StudentController::class, 'faculty'])->name('faculty.search');
    Route::get('/schedule', [StudentController::class, 'schedule'])->name('schedule');
    Route::post('/schedule', [StudentController::class, 'schedule'])->name('schedule.filter');
    Route::post('/schedule/add', [StudentController::class, 'addSession'])->name('schedule.add');
    Route::post('/schedule/delete', [StudentController::class, 'deleteSession'])->name('schedule.delete');
    Route::get('/appointment', [StudentController::class, 'appointment'])->name('appointment');
    Route::post('/appointment', [StudentController::class, 'appointment'])->name('appointment.filter');
    Route::post('/appointment/delete', [StudentController::class, 'deleteAppointment'])->name('appointment.delete');
    Route::get('/settings', [StudentController::class, 'settings'])->name('settings');
    Route::post('/settings', [StudentController::class, 'settings'])->name('settings.update-view');
    Route::post('/settings/edit', [StudentController::class, 'editStudent'])->name('settings.edit');
    Route::post('/settings/delete', [StudentController::class, 'deleteAccount'])->name('settings.delete');
});

// Faculty Routes
Route::middleware(['session.auth', 'role:f'])->prefix('faculty')->name('faculty.')->group(function () {
    Route::get('/availability', [AppointmentController::class, 'availability'])->name('availability');
    Route::post('/availability', [AppointmentController::class, 'publish'])->name('publish');
    Route::get('/dashboard', [FacultyController::class, 'dashboard'])->name('dashboard');
    Route::get('/appointment', [FacultyController::class, 'appointment'])->name('appointment');
    Route::match(['get', 'post'], '/appointment/done', [FacultyController::class, 'markDone'])->name('appointment.done');
    Route::post('/appointment/delete', [FacultyController::class, 'deleteAppointment'])->name('appointment.delete');
    Route::get('/schedule', [FacultyController::class, 'schedule'])->name('schedule');
    Route::post('/schedule', [FacultyController::class, 'schedule'])->name('schedule.filter');
    Route::post('/schedule/delete', [FacultyController::class, 'deleteSession'])->name('schedule.delete');
    Route::get('/student', [FacultyController::class, 'student'])->name('student');
    Route::get('/settings', [FacultyController::class, 'settings'])->name('settings');
    Route::post('/settings', [FacultyController::class, 'settings'])->name('settings.filter');
    Route::post('/settings/edit', [FacultyController::class, 'editFaculty'])->name('settings.edit');
    Route::post('/settings/delete', [FacultyController::class, 'deleteAccount'])->name('settings.delete');
});

// Admin Routes
Route::middleware(['session.auth', 'role:a'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/accounts', [AdministrationController::class, 'accounts'])->name('accounts');
    Route::post('/accounts/student', [AdministrationController::class, 'student'])->name('accounts.student');
    Route::post('/accounts/access', [AdministrationController::class, 'access'])->name('accounts.access');
    Route::post('/settings', [AdministrationController::class, 'settings'])->name('permissions');
    Route::get('/audit', [AdministrationController::class, 'audit'])->name('audit');
    Route::post('/catalog', [AcademicController::class, 'catalog'])->name('catalog');
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/faculty', [AdminController::class, 'faculty'])->name('faculty');
    Route::post('/faculty', [AdminController::class, 'faculty'])->name('faculty.search');
    Route::post('/faculty/add', [AdminController::class, 'addFaculty'])->name('faculty.add');
    Route::post('/faculty/edit', [AdminController::class, 'editFaculty'])->name('faculty.edit');
    Route::post('/faculty/delete', [AdminController::class, 'deleteFaculty'])->name('faculty.delete');

    Route::get('/schedule', [AdminController::class, 'schedule'])->name('schedule');
    Route::post('/schedule', [AdminController::class, 'schedule'])->name('schedule.filter');
    Route::post('/schedule/delete', [AdminController::class, 'deleteSession'])->name('schedule.delete');

    Route::get('/appointment', [AdminController::class, 'appointment'])->name('appointment');
    Route::post('/appointment', [AdminController::class, 'appointment'])->name('appointment.filter');
    Route::post('/appointment/delete', [AdminController::class, 'deleteAppointment'])->name('appointment.delete');

    Route::get('/student', [AdminController::class, 'student'])->name('student');
    Route::post('/student', [AdminController::class, 'student'])->name('student.search');

    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
});

foreach (['student' => 's', 'faculty' => 'f'] as $prefix => $code) {
    Route::middleware(['session.auth', 'role:'.$code])->prefix($prefix)->name($prefix.'.')->group(function () {
        Route::get('/messages', [MessageController::class, 'index'])->name('messages');
        Route::post('/messages', [MessageController::class, 'send'])->middleware('throttle:messages')->name('messages.send');
        Route::post('/submit-review', [FeedbackController::class, 'store'])->name('submit-review');
        Route::get('/consultations', [AppointmentController::class, 'index'])->name('consultations');
        Route::post('/consultations', [AppointmentController::class, 'update'])->name('consultations.update');
    });
}

foreach (['student' => 's', 'faculty' => 'f', 'admin' => 'a'] as $prefix => $code) {
    Route::middleware(['session.auth', 'role:'.$code])->prefix($prefix)->name($prefix.'.')->group(function () use ($code) {
        Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements');
        if ($code === 'a') {
            Route::post('/announcements', [AnnouncementController::class, 'edit'])->name('announcements.edit');
        }
        if ($code !== 's') {
            Route::get('/reports', [ReportController::class, 'index'])->name('reports');
            Route::get('/academics', [AcademicController::class, 'index'])->name('academics');
            Route::post('/academics', [AcademicController::class, 'assign'])->name('assign');
        }
        Route::get('/concerns', [ConcernController::class, 'index'])->name('concerns');
        Route::get('/concerns/file', [ConcernController::class, 'download'])->name('concerns.file');
        Route::post('/concerns/update', [ConcernController::class, 'update'])->middleware('throttle:support')->name('concerns.update');
        if ($code === 's') {
            Route::post('/concerns', [ConcernController::class, 'create'])->middleware('throttle:intake')->name('concerns.create');
        }
    });
}
