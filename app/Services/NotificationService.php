<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Mailer;

final class NotificationService
{
    public static function notify(int $userId, string $type, string $title, string $body, ?string $link = null, bool $email = true): int
    {
        $id = Database::insert('notifications', [
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'link' => $link,
            'created_at' => now(),
        ]);
        if ($email) {
            $user = Database::one('SELECT email, first_name FROM users WHERE id = ?', [$userId]);
            if ($user) {
                $html = '<p>Madame, Monsieur ' . e($user['first_name']) . ',</p><p>' . nl2br(e($body)) . '</p>'
                    . ($link ? '<p><a href="' . e(absolute_url($link)) . '">Accéder à votre espace</a></p>' : '');
                if (Mailer::send($user['email'], $title, $html)) {
                    Database::update('notifications', ['emailed_at' => now()], 'id = :id', ['id' => $id]);
                }
            }
        }
        return $id;
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }
}
