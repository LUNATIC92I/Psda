<?php
declare(strict_types=1);

namespace App\Core;

final class Audit
{
    public static function log(string $action, ?string $entity = null, int|string|null $entityId = null, array $meta = []): void
    {
        try {
            Database::insert('audit_logs', [
                'user_id' => $_SESSION['uid'] ?? null,
                'action' => $action,
                'entity_type' => $entity,
                'entity_id' => $entityId !== null ? (string) $entityId : null,
                'meta' => $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => client_ip(),
                'user_agent' => mb_substr($_SERVER['HTTP_USER_AGENT'] ?? 'cli', 0, 255),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Logger::error('audit failure: ' . $e->getMessage());
        }
    }
}
