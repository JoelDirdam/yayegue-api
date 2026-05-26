<?php

declare(strict_types=1);

namespace App\Enums;

enum NotificationStatus: string
{
    case Sent = 'sent';
    case Failed = 'failed';
    case Pending = 'pending';
}
