<?php

namespace App\Models;

use App\Enums\AccessLevel;
use Database\Factories\PermissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property string $name
 * @property string $label
 * @property string|null $description
 * @property AccessLevel $access_level
 */
#[Fillable(['name', 'label', 'description', 'access_level'])]
class Permission extends Model
{
    /** @use HasFactory<PermissionFactory> */
    use HasFactory;

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'access_level' => AccessLevel::class,
        ];
    }
}
