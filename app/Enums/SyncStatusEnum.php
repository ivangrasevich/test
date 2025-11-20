<?php
declare(strict_types=1);

namespace App\Enums;

enum SyncStatusEnum: string
{
    case LOCAL_ONLY = 'local_only';    // есть только у нас, в IFX не создано
    case SYNCED = 'synced';        // всё ок, IFX id сохранён
    case SYNC_FAILED = 'sync_failed';   // попытка синка не удалась
}
