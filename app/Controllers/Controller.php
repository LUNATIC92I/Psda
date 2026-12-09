<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

abstract class Controller
{
    protected function view(string $view, array $data = [], ?string $layout = 'public'): void
    {
        View::show($view, $data, $layout);
    }

    protected function back(array $errors = [], ?string $message = null, string $fallback = '/'): never
    {
        if ($errors) {
            Session::setErrors($errors);
            Session::setOld($_POST);
        }
        if ($message) {
            Session::flash($errors ? 'error' : 'success', $message);
        }
        Response::back($fallback);
    }

    protected function redirect(string $path, ?string $message = null, string $type = 'success'): never
    {
        if ($message) {
            Session::flash($type, $message);
        }
        Response::redirect($path);
    }

    protected function user(): array
    {
        $u = Auth::user();
        if (!$u) {
            throw new HttpException(401);
        }
        return $u;
    }

    protected function notFoundUnless(mixed $value): void
    {
        if (!$value) {
            throw new HttpException(404);
        }
    }

    protected function int(string $value): int
    {
        if (!ctype_digit($value)) {
            throw new HttpException(404);
        }
        return (int) $value;
    }
}
