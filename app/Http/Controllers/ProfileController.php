<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    // форма профиля
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'apiTokens' => $request->user()->tokens()->orderByDesc('created_at')->get(),
            'friends' => $request->user()->friends()->orderBy('name')->get(),
        ]);
    }
    // создание персонального OAuth2-токена; полный токен показывается один раз
    public function createApiToken(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token_name' => ['required', 'string', 'min:2', 'max:100'],
        ], [
            'token_name.required' => 'Укажите название токена.',
            'token_name.min' => 'Название токена должно содержать минимум 2 символа.',
            'token_name.max' => 'Название токена не должно быть длиннее 100 символов.',
        ]);

        $token = $request->user()->createToken($validated['token_name'], [
            'albums:read',
            'albums:write',
            'tracks:read',
            'tracks:write',
            'comments:read',
            'comments:write',
        ]);

        return redirect()
            ->route('profile.edit')
            ->with('apiToken', $token->accessToken)
            ->with('success', 'OAuth2-токен создан. Скопируйте его сейчас: повторно показать секрет нельзя.');
    }

    // отзыв только собственного токена
    public function revokeApiToken(Request $request, string $tokenId): RedirectResponse
    {
        $token = $request->user()->tokens()->findOrFail($tokenId);
        $token->revoke();

        return redirect()
            ->route('profile.edit')
            ->with('success', 'OAuth2-токен отозван.');
    }

    // обновление имени, username и email
    public function update(Request $request): RedirectResponse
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

        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\p{Latin}\p{Cyrillic}]+(?:-[\p{Latin}\p{Cyrillic}]+)*(?: [\p{Latin}\p{Cyrillic}]+(?:-[\p{Latin}\p{Cyrillic}]+)*)*$/u'],
            'username' => [
                'required',
                'string',
                'min:2',
                'max:100',
                'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'min:2',
                'max:100',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [
            'name.required' => 'Укажите имя.',
            'name.min' => 'Имя должно содержать минимум 2 символа.',
            'name.max' => 'Имя не должно быть длиннее 100 символов.',
            'name.regex' => 'Имя может содержать только латинские или кириллические буквы, а дефис — только между буквами.',
            'username.required' => 'Укажите username.',
            'username.min' => 'Username должен содержать минимум 2 символа.',
            'username.max' => 'Username не должен быть длиннее 100 символов.',
            'username.regex' => 'Username может содержать только латинские буквы, цифры, дефис и подчёркивание.',
            'username.unique' => 'Такой username уже занят.',
            'email.required' => 'Укажите email.',
            'email.email' => 'Укажите корректный email.',
            'email.lowercase' => 'Email должен быть в нижнем регистре.',
            'email.min' => 'Email должен содержать минимум 2 символа.',
            'email.max' => 'Email не должен быть длиннее 100 символов.',
            'email.unique' => 'Такой email уже зарегистрирован.',
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Профиль обновлён.');
    }

    // смена пароля (пароль сохраняется в виде хеша)
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.required' => 'Укажите текущий пароль.',
            'current_password.current_password' => 'Текущий пароль указан неверно.',
            'password.required' => 'Укажите новый пароль.',
            'password.confirmed' => 'Новые пароли не совпадают.',
            'password.min' => 'Пароль должен содержать минимум 8 символов.',
        ]);

        $user = $request->user();
        $user->password = $validated['password'];
        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Пароль изменён.');
    }
}
