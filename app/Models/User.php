<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\LogsActivityTrait;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, LogsActivityTrait, Notifiable;

    /**
     * Determine if the user can access a Filament panel.
     * Required for production environment (APP_ENV=production).
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active || ! $this->is_verified) {
            return false;
        }

        if ($this->hasRole('superadmin')) {
            return true;
        }

        // Allow authentication from any panel login page, then redirect to the
        // first panel the user is authorized for.
        return $this->hasAnyPermission([
            'access_admin_panel',
            'access_employee_panel',
            'access_user_panel',
        ]);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'is_verified',
        'is_active',
        'notification_settings',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified' => 'boolean',
            'is_active' => 'boolean',
            'notification_settings' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            $reason = \App\Support\UserDeletionGuard::deletionBlockedReason($user);

            if ($reason !== null) {
                throw new \RuntimeException($reason);
            }
        });
    }

    public function wantsNotification(string $category): bool
    {
        $settings = $this->notification_settings ?? [];

        return $settings[$category] ?? true;
    }

    /**
     * Get the employee profile associated with the user.
     */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class, 'users_id');
    }
}
