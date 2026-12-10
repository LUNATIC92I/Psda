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

    /** Every active staff member holding a permission (super administrators included). */
    public static function staffWith(string $permission): array
    {
        return array_map('intval', array_column(Database::all(
            'SELECT DISTINCT u.id FROM users u JOIN roles r ON r.id = u.role_id
             LEFT JOIN role_permissions rp ON rp.role_id = r.id LEFT JOIN permissions p ON p.id = rp.permission_id
             WHERE u.status = "active" AND u.deleted_at IS NULL AND (r.slug = "super_admin" OR p.slug = ?)',
            [$permission]
        ), 'id'));
    }

    /** Participants with an active enrollment in a course. */
    public static function studentsOfCourse(int $courseId): array
    {
        return array_map('intval', array_column(Database::all(
            'SELECT DISTINCT e.user_id AS id FROM enrollments e JOIN users u ON u.id = e.user_id
             WHERE e.course_id = ? AND e.status IN ("active","completed") AND u.status = "active"',
            [$courseId]
        ), 'id'));
    }

    /** Participants with an active enrollment in a course that contains the module. */
    public static function studentsOfModule(int $moduleId): array
    {
        return array_map('intval', array_column(Database::all(
            'SELECT DISTINCT e.user_id AS id FROM enrollments e JOIN course_modules cm ON cm.course_id = e.course_id JOIN users u ON u.id = e.user_id
             WHERE cm.module_id = ? AND e.status IN ("active","completed") AND u.status = "active"',
            [$moduleId]
        ), 'id'));
    }

    /** Sends one notification to several users, skipping the author of the action. */
    public static function many(array $userIds, string $type, string $title, string $body, ?string $link = null, bool $email = true): int
    {
        $me = (int) ($_SESSION['uid'] ?? 0);
        $sent = 0;
        foreach (array_unique(array_map('intval', $userIds)) as $uid) {
            if ($uid > 0 && $uid !== $me) {
                self::notify($uid, $type, $title, $body, $link, $email);
                $sent++;
            }
        }
        return $sent;
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }
}
