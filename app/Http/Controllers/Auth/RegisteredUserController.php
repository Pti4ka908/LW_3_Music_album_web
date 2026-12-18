<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    // страница регистрации
    public function create(): View
    {
        return view('auth.register');
    }

    // регистрация нового пользователя
    public function store(Request $request): RedirectResponse
    {
        $name = preg_replace('/\s+/u', ' ', trim((string) $request->input('name'))) ?? '';
        $name = mb_strtolower($name);
        $name = preg_replace_callback('/(^| )([\p{Latin}\p{Cyrillic}])/u', function (array $match): string {
            return $match[1] . mb_strtoupper($match[2]);
        }, $name) ?? $name;

        $request->merge([
            'name' => $name,
            'username' => mb_strtolower(trim((string) $request->input('username'))),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\p{Latin}\p{Cyrillic}]+(?:-[\p{Latin}\p{Cyrillic}]+)*(?: [\p{Latin}\p{Cyrillic}]+(?:-[\p{Latin}\p{Cyrillic}]+)*)*$/u'],
            'username' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/', 'unique:' . User::class],
            'email' => ['required', 'string', 'lowercase', 'email', 'min:2', 'max:100', 'unique:' . User::class],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', Password::min(8)->max(72)],
        ], [
            'name.required' => 'Укажите имя.',
            'name.min' => 'Имя должно содержать минимум 2 символа.',
            'name.max' => 'Имя не должно быть длиннее 100 символов.',
            'name.regex' => 'Имя может содержать только латинские или кириллические буквы, а дефис — только между буквами.',
            'username.required' => 'Укажите username.',
            'username.min' => 'Username должен содержать минимум 2 символа.',
            'username.max' => 'Username не должен быть длиннее 100 символов.',
            'username.regex' => 'Username должен начинаться с латинской буквы или цифры и может содержать латинские буквы, цифры, дефис и подчёркивание.',
            'username.unique' => 'Такой username уже занят.',
            'email.required' => 'Укажите email.',
            'email.email' => 'Укажите корректный email.',
            'email.min' => 'Email должен содержать минимум 2 символа.',
            'email.max' => 'Email не должен быть длиннее 100 символов.',
            'email.unique' => 'Такой email уже зарегистрирован.',
            'password.required' => 'Укажите пароль.',
            'password.max' => 'Пароль не должен быть длиннее 72 символов.',
            'password.confirmed' => 'Пароли не совпадают.',
            'password.min' => 'Пароль должен содержать минимум 8 символов.',
        ]);

        // пароль хешируется cast-ом 'hashed' в модели User
        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('albums.index')
            ->with('success', 'Регистрация прошла успешно.');
    }
}
