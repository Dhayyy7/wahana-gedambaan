<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'kapal_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPERADMIN = 1;

    public const ROLE_KASIR = 2;

    public const ROLE_OPERATOR = 3;

    public const ROLE_ADMIN_WAHANA = 4;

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
            'role' => 'integer',
            'kapal_id' => 'integer',
        ];
    }

    /**
     * Relasi wahana yang dikelola/dipantau khusus oleh Admin Wahana.
     */
    public function kapal(): BelongsTo
    {
        return $this->belongsTo(Kapal::class);
    }

    /**
     * Pastikan kolom kapal_id tersedia di tabel users (kompatibilitas shared hosting tanpa SSH).
     */
    public static function ensureSchemaUpdated(): void
    {
        try {
            if (Cache::get('schema_users_kapal_id_ready')) {
                return;
            }

            if (Schema::hasTable('users')) {
                if (! Schema::hasColumn('users', 'kapal_id')) {
                    Schema::table('users', function (Blueprint $table) {
                        $table->foreignId('kapal_id')
                            ->nullable()
                            ->after('role')
                            ->constrained('kapals')
                            ->nullOnDelete();
                    });
                }

                Cache::forever('schema_users_kapal_id_ready', true);
            }
        } catch (\Throwable) {
            // Abaikan jika koneksi DB belum siap
        }
    }

    /**
     * Cek apakah role user adalah Superadmin (flag 1).
     */
    public function isSuperadmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN;
    }

    /**
     * Cek apakah role user adalah Kasir (flag 2).
     */
    public function isKasir(): bool
    {
        return $this->role === self::ROLE_KASIR;
    }

    /**
     * Cek apakah role user adalah Operator (flag 3).
     */
    public function isOperator(): bool
    {
        return $this->role === self::ROLE_OPERATOR;
    }

    /**
     * Cek apakah role user adalah Admin Wahana read-only (flag 4).
     */
    public function isAdminWahana(): bool
    {
        return $this->role === self::ROLE_ADMIN_WAHANA;
    }

    /**
     * Ambil ID wahana pembatas untuk Admin Wahana, atau null jika akses global.
     */
    public function scopedKapalId(): ?int
    {
        if (! $this->isAdminWahana()) {
            return null;
        }

        return $this->kapal_id ? (int) $this->kapal_id : 0;
    }

    /**
     * Label peran (role) user untuk tampilan UI.
     */
    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_SUPERADMIN => 'Superadmin',
            self::ROLE_KASIR => 'Kasir',
            self::ROLE_OPERATOR => 'Operator',
            self::ROLE_ADMIN_WAHANA => $this->kapal ? 'Admin '.$this->kapal->nama_kapal : 'Admin Wahana',
            default => 'Staff',
        };
    }

    /**
     * Class warna badge role (Tailwind).
     */
    public function getRoleBadgeClassAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_SUPERADMIN => 'bg-purple-50 text-purple-700 border-purple-200',
            self::ROLE_KASIR => 'bg-blue-50 text-blue-700 border-blue-200',
            self::ROLE_OPERATOR => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::ROLE_ADMIN_WAHANA => 'bg-cyan-50 text-cyan-700 border-cyan-200',
            default => 'bg-slate-50 text-slate-700 border-slate-200',
        };
    }
}
