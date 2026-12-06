<?php

declare(strict_types=1);

namespace App\Enums;

enum DownloadScope: string
{
    case CourseFile = 'course_file';
    case LessonFile = 'lesson_file';
}
