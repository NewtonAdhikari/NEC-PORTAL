<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Setting
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Database::fetchAll('SELECT setting_key, setting_value FROM platform_settings') as $row) {
                self::$cache[$row['setting_key']] = $row['setting_value'] ?? '';
            }
        }
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        return self::all()[$key] ?? $default;
    }

    public static function set(string $key, string $value, ?int $updatedBy = null): void
    {
        Database::query(
            'INSERT INTO platform_settings (setting_key, setting_value, updated_by)
             VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)',
            [$key, $value, $updatedBy]
        );
        self::$cache = null;
    }
}
