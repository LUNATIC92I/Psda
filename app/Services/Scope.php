<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;

/**
 * Server-side perimeter of the signed-in staff member.
 * Without the "content.all" permission (typically a trainer), a user only works on the modules
 * he is assigned to, as referent or co-trainer, and on the students and results of those modules.
 */
final class Scope
{
    private static ?array $modules = null;

    public static function all(): bool
    {
        return Auth::can('content.all');
    }

    public static function trainerId(): ?int
    {
        $id = Database::value('SELECT id FROM trainers WHERE user_id = ?', [Auth::id()]);
        return $id ? (int) $id : null;
    }

    /** Module ids the user may edit, or null when unrestricted. */
    public static function moduleIds(): ?array
    {
        if (self::all()) {
            return null;
        }
        if (self::$modules === null) {
            $tid = self::trainerId();
            self::$modules = $tid ? array_map('intval', array_column(Database::all(
                'SELECT id FROM modules WHERE trainer_id = ? UNION SELECT module_id FROM module_trainers WHERE trainer_id = ?',
                [$tid, $tid]
            ), 'id')) : [];
        }
        return self::$modules;
    }

    /** SQL condition restricting a module column to the user's perimeter. */
    public static function moduleSql(string $column): string
    {
        $ids = self::moduleIds();
        if ($ids === null) {
            return '1=1';
        }
        return $ids ? $column . ' IN (' . implode(',', $ids) . ')' : '1=0';
    }

    public static function canModule(int $moduleId): bool
    {
        $ids = self::moduleIds();
        return $ids === null || in_array($moduleId, $ids, true);
    }

    public static function assertModule(int $moduleId): void
    {
        if (!self::canModule($moduleId)) {
            throw new HttpException(403, 'Ce module ne vous est pas attribué.');
        }
    }

    /** Course ids reachable through the user's modules, or null when unrestricted. */
    public static function courseIds(): ?array
    {
        $ids = self::moduleIds();
        if ($ids === null) {
            return null;
        }
        return $ids ? array_map('intval', array_column(Database::all('SELECT DISTINCT course_id FROM course_modules WHERE module_id IN (' . implode(',', $ids) . ')'), 'course_id')) : [];
    }

    public static function courseSql(string $column): string
    {
        $ids = self::courseIds();
        if ($ids === null) {
            return '1=1';
        }
        return $ids ? $column . ' IN (' . implode(',', $ids) . ')' : '1=0';
    }

    public static function reset(): void
    {
        self::$modules = null;
    }
}
