<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Response;
use App\Core\Upload;
use App\Services\LearningService;
use App\Services\Scope;
use App\Services\Workflow;

/**
 * Documents, links and editor images attached to formations, modules, chapters, lessons, sessions and assessments.
 * Files live outside the web root; every download goes through an access check.
 */
final class ResourceController extends Controller
{
    private const OWNERS = ['course', 'module', 'chapter', 'lesson', 'session', 'assessment'];
    private const MAX = 20 * 1024 * 1024;

    public static function listFor(string $type, int $id): array
    {
        return Database::all('SELECT * FROM resources WHERE owner_type = ? AND owner_id = ? AND kind <> "image" ORDER BY position, id', [$type, $id]);
    }

    public function store(): void
    {
        [$type, $id, $owner] = $this->owner((string) input('owner_type'), (int) input('owner_id'));
        $this->assertEditable($type, $owner);
        $title = trim((string) input('title', ''));
        $url = trim((string) input('url', ''));
        $kind = in_array(input('kind'), ['document', 'resource', 'link'], true) ? (string) input('kind') : 'document';
        $back = $this->backPath();
        $file = $_FILES['file'] ?? null;
        $hasFile = $file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $errors = [];
        if ($title === '' || mb_strlen($title) > 190) {
            $errors['title'] = 'Indiquez un titre (190 caractères maximum).';
        }
        if (!$hasFile && $url === '') {
            $errors['file'] = 'Joignez un fichier ou indiquez un lien.';
        }
        if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !str_starts_with($url, 'https://'))) {
            $errors['url'] = 'Le lien doit être une adresse complète commençant par https://';
        }
        if ($errors) {
            $this->back($errors, reset($errors), $back);
        }
        $stored = null;
        if ($hasFile) {
            try {
                $stored = Upload::store($file, 'pedagogy/' . $type, Upload::PEDAGOGY_TYPES, self::MAX);
            } catch (\RuntimeException $e) {
                $this->back(['file' => $e->getMessage()], $e->getMessage(), $back);
            }
        }
        $rid = Database::insert('resources', [
            'owner_type' => $type, 'owner_id' => $id, 'kind' => $stored ? ($kind === 'link' ? 'document' : $kind) : 'link',
            'title' => $title, 'description' => mb_substr(trim((string) input('description', '')), 0, 500) ?: null,
            'file_path' => $stored['path'] ?? null, 'original_name' => $stored['original'] ?? null, 'mime' => $stored['mime'] ?? null, 'size' => $stored['size'] ?? null,
            'url' => $stored ? null : $url, 'is_downloadable' => input('is_downloadable') ? 1 : 0,
            'position' => (int) Database::value('SELECT COALESCE(MAX(position), 0) + 1 FROM resources WHERE owner_type = ? AND owner_id = ?', [$type, $id]),
            'is_demo' => (int) ($owner['is_demo'] ?? 0), 'created_by' => Auth::id(), 'created_at' => now(),
        ]);
        if (isset(Workflow::ENTITIES[$type])) {
            Workflow::log($type, $id, 'resource.added', $owner['status'] ?? null, $owner['status'] ?? null, $title);
        }
        Audit::log('resource.created', 'resource', $rid, ['owner' => $type . ':' . $id]);
        $this->redirect($back . '#ressources', 'Ressource ajoutée.');
    }

    public function delete(string $id): void
    {
        $r = Database::one('SELECT * FROM resources WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($r);
        [$type, $id, $owner] = $this->owner($r['owner_type'], (int) $r['owner_id']);
        $this->assertEditable($type, $owner);
        Database::query('DELETE FROM resources WHERE id = ?', [$r['id']]);
        if ($r['file_path'] && ($abs = Upload::absolute($r['file_path']))) {
            @unlink($abs);
        }
        if (isset(Workflow::ENTITIES[$type])) {
            Workflow::log($type, $id, 'resource.deleted', $owner['status'] ?? null, $owner['status'] ?? null, $r['title']);
        }
        Audit::log('resource.deleted', 'resource', (int) $r['id'], ['title' => $r['title']]);
        $this->redirect($this->backPath() . '#ressources', 'Ressource retirée.');
    }

    /** Staff download. */
    public function download(string $id): void
    {
        $r = Database::one('SELECT * FROM resources WHERE id = ? AND file_path IS NOT NULL', [$this->int($id)]);
        $this->notFoundUnless($r);
        [$type, , $owner] = $this->owner($r['owner_type'], (int) $r['owner_id']);
        if (!self::staffMaySee($type, $owner)) {
            throw new HttpException(403, 'Ce document ne relève pas de votre périmètre.');
        }
        Upload::stream($r['file_path'], $r['original_name'] ?: 'document', $r['mime'], !str_starts_with((string) $r['mime'], 'image/') && $r['mime'] !== 'application/pdf');
    }

    /** Student download: only for published content of a formation the student may access. */
    public function studentDownload(string $id): void
    {
        $r = Database::one('SELECT * FROM resources WHERE id = ? AND file_path IS NOT NULL AND kind <> "image"', [$this->int($id)]);
        $this->notFoundUnless($r);
        $this->assertStudentAccess($r);
        Upload::stream($r['file_path'], $r['original_name'] ?: 'document', $r['mime'], (bool) $r['is_downloadable'] && $r['mime'] !== 'application/pdf');
    }

    /** Image upload from the lesson editor; answers JSON with the image address. */
    public function uploadMedia(): void
    {
        [$type, $id, $owner] = $this->owner((string) input('owner_type'), (int) input('owner_id'));
        $this->assertEditable($type, $owner);
        try {
            $stored = Upload::store($_FILES['image'] ?? [], 'pedagogy/media', Upload::IMAGE_TYPES, 5 * 1024 * 1024);
        } catch (\RuntimeException $e) {
            Response::json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
        $rid = Database::insert('resources', [
            'owner_type' => $type, 'owner_id' => $id, 'kind' => 'image', 'title' => mb_substr($stored['original'], 0, 190),
            'file_path' => $stored['path'], 'original_name' => $stored['original'], 'mime' => $stored['mime'], 'size' => $stored['size'],
            'is_downloadable' => 0, 'position' => 0, 'is_demo' => (int) ($owner['is_demo'] ?? 0), 'created_by' => Auth::id(), 'created_at' => now(),
        ]);
        Audit::log('media.uploaded', 'resource', $rid);
        Response::json(['ok' => true, 'url' => url('/medias/' . $rid), 'alt' => pathinfo($stored['original'], PATHINFO_FILENAME)]);
    }

    /** Serves an editor image to staff in scope or to students with access to the lesson. */
    public function media(string $id): void
    {
        $r = Database::one('SELECT * FROM resources WHERE id = ? AND kind = "image"', [$this->int($id)]);
        $this->notFoundUnless($r);
        $role = Auth::user()['role_slug'] ?? '';
        if ($role === 'student') {
            $this->assertStudentAccess($r);
        } else {
            [$type, , $owner] = $this->owner($r['owner_type'], (int) $r['owner_id']);
            if (!self::staffMaySee($type, $owner)) {
                throw new HttpException(403);
            }
        }
        Upload::stream($r['file_path'], $r['original_name'] ?: 'image', $r['mime']);
    }

    /* Access rules */

    private function owner(string $type, int $id): array
    {
        if (!in_array($type, self::OWNERS, true) || $id < 1) {
            throw new HttpException(404);
        }
        $table = ['course' => 'courses', 'module' => 'modules', 'chapter' => 'chapters', 'lesson' => 'lessons', 'session' => 'course_sessions', 'assessment' => 'assessments'][$type];
        $row = Database::one('SELECT * FROM ' . $table . ' WHERE id = ?', [$id]);
        if (!$row) {
            throw new HttpException(404);
        }
        return [$type, $id, $row];
    }

    private function assertEditable(string $type, array $owner): void
    {
        $ok = match ($type) {
            'session' => Auth::can('sessions.manage') && ($owner['module_id'] === null ? Scope::all() : Scope::canModule((int) $owner['module_id'])),
            default => Workflow::canEdit($type, $owner) && !Workflow::isLocked($owner),
        };
        if (!$ok) {
            throw new HttpException(403, 'Vous ne pouvez pas modifier les documents de ce contenu dans son état actuel.');
        }
    }

    private static function staffMaySee(string $type, array $owner): bool
    {
        if (Auth::can('content.all') || Auth::can('academic.view')) {
            return true;
        }
        $mid = match ($type) {
            'course' => null,
            'module' => (int) $owner['id'],
            default => $owner['module_id'] !== null ? (int) $owner['module_id'] : null,
        };
        if ($type === 'course') {
            return in_array((int) $owner['id'], Scope::courseIds() ?? [], true);
        }
        if ($type === 'session' && Auth::can('sessions.manage')) {
            return true;
        }
        return $mid !== null && Auth::can('courses.manage') && Scope::canModule($mid);
    }

    private function assertStudentAccess(array $r): void
    {
        $uid = (int) Auth::id();
        $deny = new HttpException(403, 'Ce document est réservé aux participants de la formation concernée.');
        [$type, , $owner] = $this->owner($r['owner_type'], (int) $r['owner_id']);
        switch ($type) {
            case 'course':
                if ($owner['status'] !== 'published' || !Database::value('SELECT 1 FROM enrollments WHERE user_id = ? AND course_id = ? AND status IN ("active","completed")', [$uid, $owner['id']])) {
                    throw $deny;
                }
                return;
            case 'session':
                if ($owner['status'] === 'cancelled' || ((int) $owner['is_demo'] === 1 && (int) (Auth::user()['is_demo'] ?? 0) === 0) || !Database::value('SELECT 1 FROM enrollments WHERE user_id = ? AND course_id = ? AND status IN ("active","completed")', [$uid, $owner['course_id']])) {
                    throw $deny;
                }
                return;
        }
        $mid = $type === 'module' ? (int) $owner['id'] : (int) $owner['module_id'];
        $module = Database::one('SELECT status FROM modules WHERE id = ?', [$mid]);
        if ($owner['status'] !== 'published' || ($module['status'] ?? '') !== 'published' || !LearningService::enrollmentForModule($uid, $mid)) {
            throw $deny;
        }
        if ($type === 'lesson' && $owner['chapter_id'] && Database::value('SELECT status FROM chapters WHERE id = ?', [$owner['chapter_id']]) !== 'published') {
            throw $deny;
        }
    }

    private function backPath(): string
    {
        $b = (string) input('back', '/admin');
        $base = rtrim(url('/'), '/');
        if ($base !== '' && str_starts_with($b, $base)) {
            $b = substr($b, strlen($base));
        }
        $b = strtok($b, '#') ?: '/admin';
        return preg_match('#^/admin(/[A-Za-z0-9/_?=&.-]*)?$#', $b) ? $b : '/admin';
    }
}
