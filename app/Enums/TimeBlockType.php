<?php

declare(strict_types=1);

namespace App\Enums;

enum TimeBlockType: string
{
    case Vacation = 'vacation';
    case Block = 'block';
    case NonWorking = 'non_working';
}
