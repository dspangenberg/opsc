<?php

/*
 * ospitality.core is licensed under the terms of the EUPL-1.2 license
 * Copyright (c) 2024-2025 by Danny Spangenberg (twiceware solutions e. K.)
 */

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Eloquent;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Lab404\Impersonate\Models\Impersonate;
use Plank\Mediable\Exceptions\MediaUrlException;
use Plank\Mediable\Media;
use Plank\Mediable\Mediable;
use Plank\Mediable\MediableCollection;
use ProtoneMedia\LaravelVerifyNewEmail\MustVerifyNewEmail;
use Spatie\OneTimePasswords\Models\Concerns\HasOneTimePasswords;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property int|null $current_team_id
 * @property string|null $profile_photo_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $full_name
 * @property-read string $initials
 * @property-read string $reverse_full_name
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 *
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static Builder<static>|User newModelQuery()
 * @method static Builder<static>|User newQuery()
 * @method static Builder<static>|User query()
 * @method static Builder<static>|User whereCreatedAt($value)
 * @method static Builder<static>|User whereCurrentTeamId($value)
 * @method static Builder<static>|User whereEmail($value)
 * @method static Builder<static>|User whereEmailVerifiedAt($value)
 * @method static Builder<static>|User whereId($value)
 * @method static Builder<static>|User whereName($value)
 * @method static Builder<static>|User wherePassword($value)
 * @method static Builder<static>|User whereProfilePhotoPath($value)
 * @method static Builder<static>|User whereRememberToken($value)
 * @method static Builder<static>|User whereUpdatedAt($value)
 *
 * @property-read string|null $avatar_url
 * @property-read string|null $impersonator
 * @property-read bool $is_impersonating
 * @property-read string|null $pending_email
 * @property-read Collection<int, Media> $media
 * @property-read int|null $media_count
 *
 * @method static MediableCollection<int, static> all($columns = ['*'])
 * @method static MediableCollection<int, static> get($columns = ['*'])
 * @method static Builder<static>|User whereHasMedia($tags = [], bool $matchAll = false)
 * @method static Builder<static>|User whereHasMediaMatchAll($tags)
 * @method static Builder<static>|User withMedia($tags = [], bool $matchAll = false, bool $withVariants = false)
 * @method static Builder<static>|User withMediaAndVariants($tags = [], bool $matchAll = false)
 * @method static Builder<static>|User withMediaAndVariantsMatchAll($tags = [])
 * @method static Builder<static>|User withMediaMatchAll(bool $tags = [], bool $withVariants = false)
 *
 * @mixin Eloquent
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Impersonate, Mediable, MustVerifyNewEmail, HasOneTimePasswords;

    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'first_name',
        'last_name',
        'is_admin',
        'password',
        'email_verified_at',
        'is_locked',
        'email_account_id',
        'contact_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    protected $appends = [
        'full_name',
        'reverse_full_name',
        'is_impersonating',
        'initials',
        'avatar_url',
        'pending_email',
        'impersonator',
    ];

    protected $attributes = [
        'is_admin' => false,
        'is_locked' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
            'is_locked' => 'boolean',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getIsImpersonatingAttribute(): bool
    {
        return app('impersonate')->isImpersonating();
    }

    public function getImpersonatorAttribute(): ?string
    {
        return app('impersonate')->getImpersonator()?->email;
    }

    public function canImpersonate(): bool
    {
        return $this->is_admin;
    }

    public function canBeImpersonated(): bool
    {
        return ! $this->is_admin;
    }

    public static function impersonator(): ?self
    {
        $impersonator = app('impersonate')->getImpersonator();

        return $impersonator instanceof self ? $impersonator : null;
    }

    public static function impersonatorId(): ?int
    {
        return app('impersonate')->getImpersonatorId();
    }

    public function getFullNameAttribute(): string
    {
        if ($this->first_name) {
            return trim("$this->first_name $this->last_name");
        }

        return $this->last_name ?? '';
    }

    public function getInitialsAttribute(): string
    {
        if ($this->first_name) {
            return substr($this->first_name, 0, 1).substr($this->last_name, 0, 1);
        }

        return substr($this->last_name, 0, 1);
    }

    public function getReverseFullNameAttribute(): string
    {
        if ($this->first_name) {
            return "$this->last_name, $this->first_name";
        }

        return $this->last_name ?? '';
    }

    public function getAvatarUrlAttribute(): ?string
    {
        try {
            $media = $this->firstMedia('avatar');

            return $media?->getUrl();
        } catch (MediaUrlException $e) {
            return null;
        }
    }

    public function getPendingEmailAttribute(): ?string
    {
        return $this->getPendingEmail();
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
