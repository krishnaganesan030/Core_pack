<?php

namespace App\Filament\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\WithFileUploads;
use UnitEnum;

class MyProfile extends Page
{
    use WithFileUploads;
    protected string $view = 'filament.pages.my-profile';

    protected static ?string $title = 'My Profile';

    protected static ?string $slug = 'profile';

    protected static ?string $navigationLabel = 'My Profile';

    public static function getLabel(): string
    {
        return static::$title ?? 'My Profile';
    }

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 1;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    public string $name = '';

    public string $email = '';

    public $avatar = null;

    public string $current_password = '';

    public string $new_password = '';

    public string $new_password_confirmation = '';

    public bool $showCurrentPassword = false;

    public bool $showNewPassword = false;

    public bool $showConfirmPassword = false;

    public function updatedAvatar(): void
    {
        $user = Auth::user();
        if (! $user || ! $this->avatar) {
            return;
        }

        $this->validate([
            'avatar' => ['image', 'max:2048'],
        ]);

        if (filled($user->avatar_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar_path)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar_path);
        }

        $user->avatar_path = $this->avatar->storePublicly('avatars', 'public');
        $user->save();
        $this->avatar = null;

        Notification::make()
            ->title('Profile image updated.')
            ->success()
            ->send();
    }

    public function removeAvatar(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        if (filled($user->avatar_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar_path)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar_path);
        }

        $user->avatar_path = null;
        $user->save();
        $this->avatar = null;

        Notification::make()
            ->title('Profile image removed.')
            ->success()
            ->send();
    }

    public function mount(): void
    {
        $user = Auth::user();
        if ($user) {
            $this->name = (string) $user->name;
            $this->email = (string) $user->email;
        }
    }

    public function getUserInitials(): string
    {
        $user = Auth::user();
        if (! $user || blank($user->name)) {
            return 'SA';
        }

        $parts = preg_split('/\s+/', trim($user->name));
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1).substr(end($parts), 0, 1));
        }

        return strtoupper(substr($user->name, 0, 2));
    }

    public function updateProfile(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ];

        if (filled($this->current_password) || filled($this->new_password) || filled($this->new_password_confirmation)) {
            $rules['current_password'] = ['required', 'string'];
            $rules['new_password'] = ['required', 'string', 'min:8', 'same:new_password_confirmation'];
            $rules['new_password_confirmation'] = ['required', 'string'];
        }

        $this->validate($rules);

        if (filled($this->new_password)) {
            if (! Hash::check($this->current_password, $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => 'The provided current password does not match our records.',
                ]);
            }

            $user->password = Hash::make($this->new_password);
        }

        if ($this->avatar) {
            if (filled($user->avatar_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar_path);
            }
            $user->avatar_path = $this->avatar->storePublicly('avatars', 'public');
            $this->avatar = null;
        }

        $user->name = $this->name;
        $user->email = $this->email;
        $user->save();

        $this->current_password = '';
        $this->new_password = '';
        $this->new_password_confirmation = '';

        Notification::make()
            ->title('Profile updated successfully.')
            ->success()
            ->send();
    }
}
