<?php

declare(strict_types=1);

namespace App\Shared\Queue;

/**
 * The named queues, one per kind of background work, so a slow report or media
 * batch can never delay a password-reset email. A job picks its queue with
 * `$this->onQueue(Queues::MAIL)` (or the `$queue` property); workers list them in
 * priority order:
 *
 *   php artisan queue:work --queue=mail,notifications,default,media,reports
 *
 * Production runs separate supervised workers per queue (see
 * docs/deployment/DEPLOYMENT-ARCHITECTURE.md). Queue names are the same on the
 * database and Redis drivers (ADR-0012), so moving to Redis needs only config.
 */
final class Queues
{
    /** Transactional email: verification, password reset, receipts. Time-sensitive. */
    public const MAIL = 'mail';

    /** In-app and push notifications triggered by domain events. */
    public const NOTIFICATIONS = 'notifications';

    /** Image resizing, thumbnails, selfie processing. CPU- and memory-heavy. */
    public const MEDIA = 'media';

    /** CSV/PDF report generation and exports. Long-running, lowest priority. */
    public const REPORTS = 'reports';

    /** Worker priority order for `--queue=`. */
    public static function workerList(): string
    {
        return implode(',', [self::MAIL, self::NOTIFICATIONS, 'default', self::MEDIA, self::REPORTS]);
    }
}
