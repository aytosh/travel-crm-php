<?php

class AuthController
{
    public function showLogin(): void
    {
        if (Auth::user()) {
            redirect('/');
        }
        view_auth('auth/login', ['error' => null]);
    }

    public function login(): void
    {
        verify_csrf();
        if (Auth::user()) {
            redirect('/');
        }
        $login = post('login');
        $password = post('password');
        $err = Auth::attempt($login, $password);
        if ($err) {
            view_auth('auth/login', ['error' => $err]);
            return;
        }
        redirect('/');
    }

    public function logout(): void
    {
        verify_csrf();
        Auth::logout();
        redirect('/login');
    }
}
