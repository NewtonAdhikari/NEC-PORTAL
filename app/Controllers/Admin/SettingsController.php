<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Setting;
use App\Services\AuditService;

final class SettingsController
{
    private const EDITABLE = [
        'site_name', 'site_fullname', 'site_tagline', 'contact_email', 'contact_phone',
        'max_upload_mb', 'session_timeout_minutes', 'max_login_attempts', 'login_lockout_minutes',
        'recent_question_days', 'answer_review_default',
    ];

    public function index(): void
    {
        view('admin/settings/index', ['title' => 'Platform Settings', 'settings' => Setting::all()], 'layouts/admin.php');
    }

    public function update(): void
    {
        foreach (self::EDITABLE as $key) {
            if (!array_key_exists($key, $_POST)) continue;
            $value = trim((string) $_POST[$key]);
            Setting::set($key, $value, Auth::id());
        }
        AuditService::log(Auth::id(), 'settings.update', 'platform_settings', null, 'Settings updated');
        set_flash('success', 'Platform settings saved.');
        redirect('/admin/settings');
    }
}
