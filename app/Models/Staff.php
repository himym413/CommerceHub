<?php

namespace App\Models;

use App\Enums\AccessLevel;
use Database\Factories\StaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $role_id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $must_change_password
 * @property bool $is_active
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['first_name', 'last_name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class Staff extends Authenticatable
{
    /** @use HasFactory<StaffFactory> */
    use HasFactory, Notifiable;

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function hasPermissionLevel(string $name, AccessLevel $requiredLevel): bool
    {
        if (! $this->is_active || $requiredLevel === AccessLevel::NONE) {
            return false;
        }

        return $this->role()
            ->whereHas('permissions', function ($query) use ($name, $requiredLevel) {
                $query->where('permissions.name', $name)
                    ->where('permissions.access_level', '>=', $requiredLevel->value);
            })
            ->exists();
    }

    /** @param array<string, int> $permissionLevels */
    public function canGrantPermissionLevels(array $permissionLevels): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $this->loadMissing('role.permissions');

        if ($this->role->slug === 'admin') {
            return true;
        }

        $actorLevels = $this->role->permissions->mapWithKeys(
            fn (Permission $permission) => [
                $permission->name => $permission->access_level->value,
            ],
        );

        foreach ($permissionLevels as $name => $level) {
            if ($level > $actorLevels->get($name, AccessLevel::NONE->value)) {
                return false;
            }
        }

        return true;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
