<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Database;

/**
 * Legal identity of the academy, entered by its management. Used by the legal notice, the footer
 * and the invoices. Nothing is invented: an empty field stays empty and is shown as such to staff.
 */
final class InstitutionController extends Controller
{
    public function index(): void
    {
        $values = [];
        foreach (legal_fields() as $k => $f) {
            $values[$k] = (string) setting($k, '');
        }
        $this->view('admin/institution', ['fields' => legal_fields(), 'values' => $values, 'missing' => legal_missing(), 'pageTitle' => 'Identité de l\'établissement'], 'dashboard');
    }

    public function update(): void
    {
        $errors = [];
        $data = [];
        foreach (legal_fields() as $k => [$label, $max]) {
            $v = trim(preg_replace('/\s+/u', ' ', (string) input($k, '')));
            if (mb_strlen($v) > $max) {
                $errors[$k] = $label . ' : ' . $max . ' caractères maximum.';
            }
            $data[$k] = $v;
        }
        if ($data['legal_email'] !== '' && !filter_var($data['legal_email'], FILTER_VALIDATE_EMAIL)) {
            $errors['legal_email'] = 'Adresse électronique invalide.';
        }
        if ($data['legal_phone'] !== '' && !preg_match('/^\+?[0-9 ().-]{6,40}$/', $data['legal_phone'])) {
            $errors['legal_phone'] = 'Numéro de téléphone invalide.';
        }
        if ($errors) {
            $this->back($errors, reset($errors));
        }
        $changed = [];
        Database::transaction(function () use ($data, &$changed) {
            foreach ($data as $k => $v) {
                if ((string) setting($k, '') !== $v) {
                    $changed[] = $k;
                }
                Database::query('INSERT INTO settings (`key`, `value`, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = VALUES(updated_at)', [$k, $v, now()]);
            }
        });
        Audit::log('institution.updated', 'settings', null, ['fields' => $changed]);
        $this->redirect('/admin/etablissement', 'Identité de l\'établissement enregistrée. Les mentions légales, le pied de page et les factures sont à jour.');
    }
}
