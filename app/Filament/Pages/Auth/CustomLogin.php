<?php

namespace App\Filament\Pages\Auth;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CustomLogin extends BaseLogin
{
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                $this->getLoginFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
            ])
            ->statePath('data');
    }

    protected function getLoginFormComponent(): Component
    {
        $panelId = Filament::getCurrentPanel()?->getId();

        $label = match ($panelId) {
            'dosen' => 'NIDN',
            'mahasiswa' => 'NIM',
            default => 'Email / Username / NIDN',
        };

        return TextInput::make('login')
            ->label($label)
            ->required()
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();
        $identifier = trim((string) ($data['login'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $panel = Filament::getCurrentPanel();
        $panelId = $panel?->getId();

        if ($panelId === 'dosen') {
            /** @var Dosen|null $dosen */
            $dosen = $this->queryModelByColumns(Dosen::class, ['nidn', 'nim'], $identifier)->first();

            $storedHash = (string) $dosen?->getAuthPassword();
            $isPasswordValid = $dosen !== null && (
                $password === (string) $dosen->nidn ||
                ($storedHash !== '' && Hash::check($password, $storedHash))
            );

            if (! $isPasswordValid) {
                $this->throwFailureValidationException();
            }

            if ($panel && ! $dosen->canAccessPanel($panel)) {
                $this->throwFailureValidationException();
            }

            Filament::auth()->login($dosen, (bool) ($data['remember'] ?? false));
            session()->regenerate();

            return app(LoginResponse::class);
        }

        $user = $this->findUserForPanel($panelId, $identifier);

        if (! $user || ! Hash::check($password, (string) $user->getAuthPassword())) {
            $this->throwFailureValidationException();
        }

        if ($user instanceof FilamentUser && $panel && ! $user->canAccessPanel($panel)) {
            $this->throwFailureValidationException();
        }

        Filament::auth()->login($user, (bool) ($data['remember'] ?? false));
        session()->regenerate();

        return app(LoginResponse::class);
    }

    protected function findUserForPanel(?string $panelId, string $identifier): ?Authenticatable
    {
        return match ($panelId) {
            'mahasiswa' => $this->queryModelByColumns(Mahasiswa::class, ['nim', 'email'], $identifier)->first(),
            default => $this->queryModelByColumns(User::class, ['email', 'nidn', 'nim', 'name'], $identifier)->first(),
        };
    }

    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelClass
     * @param  array<int, string>  $columns
     * @return Builder<\Illuminate\Database\Eloquent\Model>
     */
    protected function queryModelByColumns(string $modelClass, array $columns, string $identifier): Builder
    {
        $table = (new $modelClass())->getTable();

        /** @var Builder<\Illuminate\Database\Eloquent\Model> $query */
        $query = $modelClass::query();

        return $query->where(function (Builder $q) use ($table, $columns, $identifier) {
            $hasCondition = false;

            foreach ($columns as $column) {
                if (Schema::hasColumn($table, $column)) {
                    $q->orWhere($column, $identifier);
                    $hasCondition = true;
                }
            }

            if (! $hasCondition) {
                $q->whereRaw('1 = 0');
            }
        });
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.login' => __('filament-panels::pages/auth/login.messages.failed'),
        ]);
    }
}