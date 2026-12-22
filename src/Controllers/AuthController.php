<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;

final class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            header('Location: ' . View::url('/'));
            exit;
        }
        View::render('auth/login', ['title' => 'Sign In']);
    }

    public function login(): void
    {
        Auth::requireCsrf();
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            Session::flash('error', 'Email and password are required.');
            header('Location: ' . View::url('/login'));
            exit;
        }

        if (!Auth::attempt($email, $password)) {
            Session::flash('error', 'Invalid email or password, or inactive account.');
            header('Location: ' . View::url('/login'));
            exit;
        }

        Session::flash('success', 'Welcome back, ' . (Auth::user()['name'] ?? 'User') . '.');
        header('Location: ' . View::url('/'));
        exit;
    }

    public function logout(): void
    {
        Auth::requireCsrf();
        Auth::logout();
        Session::flash('success', 'You have been signed out.');
        header('Location: ' . View::url('/login'));
        exit;
    }
}
