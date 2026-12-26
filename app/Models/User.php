<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class User extends Model
{
    protected static string $table = 'users';

    public static function adminExists(): bool
    {
        return self::count("role = 'admin'") > 0;
    }

    public static function findByUsernameOrEmail(string $identifier): ?array
    {
        return \App\Core\Database::fetch(
            'SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1',
            [$identifier, $identifier]
        );
    }
}
