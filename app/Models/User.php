<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'avatar',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'cashier_id',
        'gender',
        'birthday',
        'address',
        'is_approved',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_approved' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Keep the full "name" column in sync with first/middle/last name.
        static::saving(function (User $u) {
            if ($u->isDirty(['first_name', 'middle_name', 'last_name', 'suffix'])) {
                $mid = trim((string) $u->middle_name);
                $initial = $mid !== '' ? mb_strtoupper(mb_substr($mid, 0, 1)).'.' : '';
                $u->name = trim(preg_replace('/\s+/', ' ', trim((string) $u->first_name).' '.$initial.' '.trim((string) $u->last_name).' '.trim((string) $u->suffix)));
            } elseif ($u->isDirty('name')) {
                $bits = preg_split('/\s+/', trim((string) $u->name));
                $u->last_name = count($bits) > 1 ? array_pop($bits) : null;
                $u->first_name = implode(' ', $bits);
            }
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function roleLabel(): string
    {
        return $this->isAdmin() ? 'Administrator' : 'Cashier';
    }

    /** "Juan Dela Cruz (Cashier)" — used in the "Processed by" lines. */
    public function nameWithRole(): string
    {
        $tag = $this->cashier_id ? $this->cashier_id.' · ' : '';

        return $this->name.' ('.$tag.$this->roleLabel().')';
    }

    /** Cashier ID if set, otherwise the account number (e.g. "FSC-001" or "#3"). */
    public function idLabel(): string
    {
        return $this->isAdmin() ? '' : ($this->cashier_id ?: '#'.$this->id);
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar ? asset('storage/'.$this->avatar) : null;
    }

    public function initial(): string
    {
        return strtoupper(mb_substr($this->name, 0, 1));
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }
}
