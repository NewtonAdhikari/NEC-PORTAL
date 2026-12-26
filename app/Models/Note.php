<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Note extends Model
{
    protected static string $table = 'notes';

    public static function withJoins(int $id): ?array
    {
        return \App\Core\Database::fetch(
            'SELECT n.*, c.title AS chapter_title, u.title AS unit_title, t.title AS topic_title,
                    au.username AS created_by_name
             FROM notes n
             LEFT JOIN chapters c ON c.id = n.chapter_id
             LEFT JOIN units u ON u.id = n.unit_id
             LEFT JOIN syllabus_topics t ON t.id = n.topic_id
             LEFT JOIN users au ON au.id = n.created_by
             WHERE n.id = ?', [$id]);
    }
}
