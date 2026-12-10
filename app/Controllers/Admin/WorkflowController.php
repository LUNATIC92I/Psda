<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Services\Scope;
use App\Services\Workflow;

final class WorkflowController extends Controller
{
    public function apply(string $entity, string $id, string $action): void
    {
        if (!isset(Workflow::ENTITIES[$entity])) {
            throw new \App\Core\HttpException(404);
        }
        $row = Workflow::row($entity, $this->int($id));
        $back = Workflow::link($entity, $row);
        try {
            $r = Workflow::apply($entity, (int) $row['id'], $action, (string) input('comment', ''));
        } catch (\InvalidArgumentException $e) {
            $this->redirect($back, $e->getMessage(), 'error');
        }
        $this->redirect($back, 'Statut : ' . workflow_label($r['to']) . '.');
    }

    /** Content waiting for a decision, and content the current user has been asked to correct. */
    public function queue(): void
    {
        $pending = [];
        $sources = [
            'course' => 'SELECT c.id, c.title, c.status, c.is_demo, c.updated_at, NULL AS module_title, NULL AS module_id FROM courses c WHERE c.status IN (%s)',
            'module' => 'SELECT m.id, m.title, m.status, m.is_demo, m.updated_at, NULL AS module_title, m.id AS module_id FROM modules m WHERE m.status IN (%s) AND ' . Scope::moduleSql('m.id'),
            'chapter' => 'SELECT ch.id, ch.title, ch.status, ch.is_demo, ch.updated_at, m.title AS module_title, ch.module_id FROM chapters ch JOIN modules m ON m.id = ch.module_id WHERE ch.status IN (%s) AND ' . Scope::moduleSql('ch.module_id'),
            'lesson' => 'SELECT l.id, l.title, l.status, l.is_demo, l.updated_at, m.title AS module_title, l.module_id FROM lessons l JOIN modules m ON m.id = l.module_id WHERE l.status IN (%s) AND ' . Scope::moduleSql('l.module_id'),
            'assessment' => 'SELECT a.id, a.title, a.status, a.is_demo, a.updated_at, m.title AS module_title, a.module_id FROM assessments a JOIN modules m ON m.id = a.module_id WHERE a.status IN (%s) AND ' . Scope::moduleSql('a.module_id'),
        ];
        $states = Auth::can('content.review') ? '"pending","validated"' : '"pending","preparing"';
        foreach ($sources as $entity => $sql) {
            foreach (Database::all(sprintf($sql, $states) . ' ORDER BY 5 DESC LIMIT 200') as $r) {
                $r['entity'] = $entity;
                $r['link'] = Workflow::link($entity, $r + ['module_id' => $r['module_id']]);
                $r['comment'] = Database::value('SELECT comment FROM content_history WHERE entity_type = ? AND entity_id = ? AND comment IS NOT NULL ORDER BY id DESC LIMIT 1', [$entity, $r['id']]);
                $pending[] = $r;
            }
        }
        usort($pending, fn ($a, $b) => strcmp((string) $b['updated_at'], (string) $a['updated_at']));
        $this->view('admin/review-queue', ['rows' => $pending, 'pageTitle' => 'Contenus à valider'], 'dashboard');
    }
}
