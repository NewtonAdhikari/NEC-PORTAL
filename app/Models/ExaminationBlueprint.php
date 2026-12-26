<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class ExaminationBlueprint extends Model
{
    protected static string $table = 'examination_blueprints';

    public static function distributions(int $blueprintId): array
    {
        return [
            'chapters'    => Database::fetchAll(
                'SELECT d.*, c.title AS chapter_title FROM blueprint_chapter_distribution d
                 JOIN chapters c ON c.id = d.chapter_id WHERE d.blueprint_id = ? ORDER BY c.display_order', [$blueprintId]),
            'units'       => Database::fetchAll(
                'SELECT d.*, u.title AS unit_title, u.chapter_id, c.title AS chapter_title FROM blueprint_unit_distribution d
                 JOIN units u ON u.id = d.unit_id JOIN chapters c ON c.id = u.chapter_id
                 WHERE d.blueprint_id = ? ORDER BY c.display_order, u.display_order', [$blueprintId]),
            'topics'      => Database::fetchAll(
                'SELECT d.*, t.title AS topic_title FROM blueprint_topic_distribution d
                 JOIN syllabus_topics t ON t.id = d.topic_id WHERE d.blueprint_id = ? ORDER BY t.display_order', [$blueprintId]),
            'difficulties' => Database::fetchAll(
                'SELECT * FROM blueprint_difficulty_distribution WHERE blueprint_id = ?', [$blueprintId]),
        ];
    }

    public static function configArray(array $bp, array $dist): array
    {
        return [
            'blueprint' => $bp,
            'chapters'  => $dist['chapters'],
            'units'     => $dist['units'],
            'topics'    => $dist['topics'],
            'difficulties' => $dist['difficulties'],
        ];
    }
}
