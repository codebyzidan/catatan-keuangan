<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    /**
     * Tulis notifikasi in-app dengan dedupe key agar tidak muncul berulang.
     */
    public function write(
        User $user,
        string $type,
        string $title,
        ?string $body,
        ?string $relatedType,
        ?int $relatedId,
        string $dedupeKey,
    ): Notification {
        return $user->notifications()->firstOrCreate(
            ['dedupe_key' => $dedupeKey],
            [
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'related_type' => $relatedType,
                'related_id' => $relatedId,
            ]
        );
    }
}
