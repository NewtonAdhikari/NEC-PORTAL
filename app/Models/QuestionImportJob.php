<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class QuestionImportJob extends Model
{
    protected static string $table = 'question_import_jobs';
}
