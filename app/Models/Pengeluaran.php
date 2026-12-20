<?php

namespace App\Models;

use Database\Factories\PengeluaranFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Pengeluaran extends Model
{
    /** @use HasFactory<PengeluaranFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'kode_pengeluaran',
        'user_id',
        'kapal_id',
        'tanggal_pengeluaran',
        'nama_pengeluaran',
        'nominal',
        'keterangan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kapal_id' => 'integer',
            'tanggal_pengeluaran' => 'date',
            'nominal' => 'decimal:2',
        ];
    }

    /**
     * Relasi ke petugas/kasir yang menginput pengeluaran.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke wahana terkait (null jika pengeluaran umum).
     */
    public function kapal(): BelongsTo
    {
        return $this->belongsTo(Kapal::class);
    }

    /**
     * Pastikan kolom kapal_id tersedia di tabel pengeluarans (kompatibilitas shared hosting tanpa SSH).
     */
    public static function ensureSchemaUpdated(): void
    {
        try {
            if (Cache::get('schema_pengeluarans_kapal_id_ready')) {
                return;
            }

            if (Schema::hasTable('pengeluarans')) {
                if (! Schema::hasColumn('pengeluarans', 'kapal_id')) {
                    Schema::table('pengeluarans', function (Blueprint $table) {
                        $table->foreignId('kapal_id')
                            ->nullable()
                            ->after('user_id')
                            ->constrained('kapals')
                            ->nullOnDelete();
                    });
                }

                Cache::forever('schema_pengeluarans_kapal_id_ready', true);
            }
        } catch (\Throwable) {
            // Abaikan jika koneksi DB belum siap
        }
    }

    /**
     * Generate kode pengeluaran unik berformat OUT-YYYYMMDD-XXXX.
     */
    public static function generateKodePengeluaran(?string $tanggalInput = null): string
    {
        $tanggal = $tanggalInput
            ? Carbon::parse($tanggalInput)->format('Ymd')
            : now()->format('Ymd');

        $prefix = "OUT-{$tanggal}-";

        $last = static::where('kode_pengeluaran', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->first();

        $urutan = $last
            ? (int) substr($last->kode_pengeluaran, strlen($prefix)) + 1
            : 1;

        return $prefix.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }
}
