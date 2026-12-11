<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Services\Readiness;

/**
 * Go-live checklist. Nothing here changes data: each item links to the page that does.
 */
final class ReadinessController extends Controller
{
    public function index(): void
    {
        $groups = Readiness::groups();
        $this->view('admin/readiness', ['groups' => $groups, 'counts' => Readiness::counts($groups), 'pageTitle' => 'Mise en service'], 'dashboard');
    }
}
