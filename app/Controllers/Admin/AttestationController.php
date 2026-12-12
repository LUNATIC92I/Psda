<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Services\FounderAttestation;

final class AttestationController extends Controller
{
    public function index(): void
    {
        $this->view('admin/attestations', [
            'items' => Database::all('SELECT * FROM founder_attestations ORDER BY id DESC'),
            'qualities' => FounderAttestation::QUALITIES, 'pageTitle' => 'Attestations de fondateur',
        ], 'dashboard');
    }

    public function store(): void
    {
        [$errors, $data] = FounderAttestation::validate($_POST);
        if ($errors) {
            $this->back($errors, reset($errors));
        }
        $id = FounderAttestation::issue($data);
        $this->redirect('/admin/attestations/' . $id, 'Attestation délivrée. Elle est vérifiable sur la page publique de vérification.');
    }

    public function show(string $id): void
    {
        $a = Database::one('SELECT * FROM founder_attestations WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($a);
        $this->view('documents/founder-attestation', ['a' => $a, 'url' => absolute_url('/verification/' . $a['verification_code']), 'pageTitle' => 'Attestation ' . $a['number']], 'document');
    }

    public function revoke(string $id): void
    {
        $reason = trim((string) input('reason', ''));
        if (mb_strlen($reason) < 5) {
            $this->redirect('/admin/attestations', 'Indiquez le motif de la révocation.', 'error');
        }
        FounderAttestation::revoke($this->int($id), mb_substr($reason, 0, 255));
        $this->redirect('/admin/attestations', 'Attestation révoquée. La page de vérification publique l\'indique désormais.');
    }
}
