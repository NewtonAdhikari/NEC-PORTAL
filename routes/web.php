
<?php

/**
 * NEC PREP route table.
 * Middleware: AdminMiddleware guards /admin*,
 * StudentMiddleware guards student areas.
 */

$router = $router ?? null;

if (!$router instanceof \App\Core\Router) {
    http_response_code(500);
    exit('Router not initialized.');
}

// ---------------- Public ----------------

$router->get('/', 'HomeController@index');
$router->get('/setup', 'AuthController@showSetup');
$router->post('/setup', 'AuthController@createSetup', 'CsrfMiddleware');
$router->get('/login/student', 'AuthController@showStudentLogin');
$router->get('/login/admin', 'AuthController@showAdminLogin');
$router->post('/login', 'AuthController@login', 'CsrfMiddleware');
$router->post('/logout', 'AuthController@logout', 'CsrfMiddleware');

// ---------------- Files (any authenticated role) ----------------

$router->get('/files/notes/{id}', 'FileController@noteAttachment', 'StudentMiddleware');
$router->get('/files/questions/{path}', 'FileController@questionImage', 'StudentMiddleware');

// ---------------- Admin ----------------

$router->get('/admin', 'Admin\DashboardController@index', 'AdminMiddleware');

// Students

$router->get('/admin/students', 'Admin\StudentController@index', 'AdminMiddleware');
$router->get('/admin/students/create', 'Admin\StudentController@showCreate', 'AdminMiddleware');
$router->post('/admin/students/create', 'Admin\StudentController@create', 'AdminMiddleware');
$router->get('/admin/students/{id}', 'Admin\StudentController@show', 'AdminMiddleware');
$router->get('/admin/students/{id}/edit', 'Admin\StudentController@showEdit', 'AdminMiddleware');
$router->post('/admin/students/{id}/edit', 'Admin\StudentController@update', 'AdminMiddleware');
$router->post('/admin/students/{id}/toggle', 'Admin\StudentController@toggleStatus', 'AdminMiddleware');
$router->post('/admin/students/{id}/reset-password', 'Admin\StudentController@resetPassword', 'AdminMiddleware');

// Permanently delete student and associated records.
$router->post('/admin/students/{id}/delete', 'Admin\StudentController@destroy', 'AdminMiddleware');

// Syllabus (chapters / units / topics / subtopics)

$router->get('/admin/syllabus', 'Admin\SyllabusController@index', 'AdminMiddleware');
$router->post('/admin/syllabus/{type}/create', 'Admin\SyllabusController@store', 'AdminMiddleware');
$router->post('/admin/syllabus/{type}/{id}/update', 'Admin\SyllabusController@update', 'AdminMiddleware');
$router->post('/admin/syllabus/{type}/{id}/delete', 'Admin\SyllabusController@destroy', 'AdminMiddleware');
$router->post('/admin/syllabus/{type}/{id}/reorder', 'Admin\SyllabusController@reorder', 'AdminMiddleware');
$router->post('/admin/syllabus/{type}/{id}/toggle', 'Admin\SyllabusController@toggleStatus', 'AdminMiddleware');

// Notes

$router->get('/admin/notes', 'Admin\NotesController@index', 'AdminMiddleware');
$router->get('/admin/notes/create', 'Admin\NotesController@showCreate', 'AdminMiddleware');
$router->post('/admin/notes/create', 'Admin\NotesController@create', 'AdminMiddleware');
$router->get('/admin/notes/{id}/edit', 'Admin\NotesController@showEdit', 'AdminMiddleware');
$router->post('/admin/notes/{id}/edit', 'Admin\NotesController@update', 'AdminMiddleware');
$router->post('/admin/notes/{id}/toggle', 'Admin\NotesController@togglePublish', 'AdminMiddleware');
$router->post('/admin/notes/{id}/delete', 'Admin\NotesController@destroy', 'AdminMiddleware');
$router->post('/admin/notes/{id}/upload', 'Admin\NotesController@uploadAttachment', 'AdminMiddleware');
$router->post('/admin/notes/{note_id}/attachments/{id}/delete', 'Admin\NotesController@deleteAttachment', 'AdminMiddleware');
$router->post('/admin/notes/{note_id}/links/create', 'Admin\NotesController@addLink', 'AdminMiddleware');
$router->post('/admin/notes/{note_id}/links/{id}/delete', 'Admin\NotesController@deleteLink', 'AdminMiddleware');

// Questions

$router->get('/admin/questions', 'Admin\QuestionController@index', 'AdminMiddleware');
$router->get('/admin/questions/create', 'Admin\QuestionController@showCreate', 'AdminMiddleware');
$router->post('/admin/questions/create', 'Admin\QuestionController@create', 'AdminMiddleware');
$router->get('/admin/questions/{id}/edit', 'Admin\QuestionController@showEdit', 'AdminMiddleware');
$router->post('/admin/questions/{id}/edit', 'Admin\QuestionController@update', 'AdminMiddleware');
$router->post('/admin/questions/{id}/toggle', 'Admin\QuestionController@toggleStatus', 'AdminMiddleware');
$router->post('/admin/questions/{id}/archive', 'Admin\QuestionController@archive', 'AdminMiddleware');
$router->post('/admin/questions/{id}/delete', 'Admin\QuestionController@destroy', 'AdminMiddleware');
$router->post('/admin/questions/{id}/upload-image', 'Admin\QuestionController@uploadImage', 'AdminMiddleware');

// Question import

$router->get('/admin/questions/import', 'Admin\QuestionImportController@index', 'AdminMiddleware');
$router->post('/admin/questions/import/upload', 'Admin\QuestionImportController@upload', 'AdminMiddleware');
$router->post('/admin/questions/import/{id}/confirm', 'Admin\QuestionImportController@confirm', 'AdminMiddleware');
$router->get('/admin/questions/import/template.csv', 'Admin\QuestionImportController@template', 'AdminMiddleware');

// Blueprints

$router->get('/admin/blueprints', 'Admin\BlueprintController@index', 'AdminMiddleware');
$router->get('/admin/blueprints/create', 'Admin\BlueprintController@showCreate', 'AdminMiddleware');
$router->post('/admin/blueprints/create', 'Admin\BlueprintController@create', 'AdminMiddleware');
$router->get('/admin/blueprints/{id}/edit', 'Admin\BlueprintController@showEdit', 'AdminMiddleware');
$router->post('/admin/blueprints/{id}/edit', 'Admin\BlueprintController@update', 'AdminMiddleware');
$router->get('/admin/blueprints/{id}/availability', 'Admin\BlueprintController@availability', 'AdminMiddleware');
$router->get('/admin/blueprints/{id}/preview', 'Admin\BlueprintController@preview', 'AdminMiddleware');
$router->post('/admin/blueprints/{id}/publish', 'Admin\BlueprintController@publish', 'AdminMiddleware');
$router->post('/admin/blueprints/{id}/archive', 'Admin\BlueprintController@archive', 'AdminMiddleware');
$router->post('/admin/blueprints/{id}/duplicate', 'Admin\BlueprintController@duplicate', 'AdminMiddleware');

// Permanently delete blueprint and its configuration.
$router->post('/admin/blueprints/{id}/delete', 'Admin\BlueprintController@destroy', 'AdminMiddleware');

// Examinations

$router->get('/admin/examinations', 'Admin\ExaminationController@index', 'AdminMiddleware');
$router->get('/admin/examinations/{id}', 'Admin\ExaminationController@show', 'AdminMiddleware');
$router->post('/admin/examinations/{id}/update', 'Admin\ExaminationController@update', 'AdminMiddleware');
$router->post('/admin/examinations/{id}/close', 'Admin\ExaminationController@close', 'AdminMiddleware');

// Permanently delete examination and associated history.
$router->post('/admin/examinations/{id}/delete', 'Admin\ExaminationController@destroy', 'AdminMiddleware');

// Monitoring / results / analytics / settings / audit

$router->get('/admin/monitoring', 'Admin\MonitoringController@index', 'AdminMiddleware');
$router->post('/admin/monitoring/{id}/finalize', 'Admin\MonitoringController@finalize', 'AdminMiddleware');
$router->get('/admin/results', 'Admin\ResultsController@index', 'AdminMiddleware');
$router->get('/admin/results/{id}', 'Admin\ResultsController@show', 'AdminMiddleware');
$router->get('/admin/analytics', 'Admin\AnalyticsController@index', 'AdminMiddleware');
$router->get('/admin/analytics/export.csv', 'Admin\AnalyticsController@export', 'AdminMiddleware');
$router->get('/admin/settings', 'Admin\SettingsController@index', 'AdminMiddleware');
$router->post('/admin/settings', 'Admin\SettingsController@update', 'AdminMiddleware');
$router->get('/admin/audit', 'Admin\AuditLogController@index', 'AdminMiddleware');

// ---------------- Student ----------------

$router->get('/student', 'Student\DashboardController@index', 'StudentMiddleware');
$router->get('/student/syllabus', 'Student\SyllabusController@index', 'StudentMiddleware');
$router->get('/student/syllabus/{id}', 'Student\SyllabusController@show', 'StudentMiddleware');
$router->get('/student/notes', 'Student\NotesController@index', 'StudentMiddleware');
$router->get('/student/notes/{id}', 'Student\NotesController@show', 'StudentMiddleware');
$router->get('/student/practice', 'Student\PracticeController@index', 'StudentMiddleware');
$router->get('/student/practice/run', 'Student\PracticeController@run', 'StudentMiddleware');

// Student examinations

$router->get('/student/exams', 'Student\ExamController@index', 'StudentMiddleware');
$router->post('/student/exams/{id}/start', 'Student\ExamController@start', 'StudentMiddleware');
$router->get('/student/attempt/{id}', 'Student\ExamController@take', 'StudentMiddleware');
$router->post('/student/attempt/{id}/answer', 'Student\ExamController@saveAnswer', 'StudentMiddleware');
$router->post('/student/attempt/{id}/submit', 'Student\ExamController@submit', 'StudentMiddleware');
$router->post('/student/attempt/{id}/violation', 'Student\ExamController@violation', 'StudentMiddleware');
$router->get('/student/attempt/{id}/review', 'Student\ExamController@review', 'StudentMiddleware');

// Results / performance / profile

$router->get('/student/results', 'Student\ResultsController@index', 'StudentMiddleware');
$router->get('/student/results/{id}', 'Student\ResultsController@show', 'StudentMiddleware');
$router->get('/student/results/{id}/performance', 'Student\ResultsController@performance', 'StudentMiddleware');
$router->get('/student/performance', 'Student\ResultsController@performance', 'StudentMiddleware');
$router->get('/student/profile', 'Student\ProfileController@show', 'StudentMiddleware');
$router->post('/student/profile', 'Student\ProfileController@update', 'StudentMiddleware');
$router->post('/student/password', 'Student\ProfileController@changePassword', 'StudentMiddleware');
