<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengaturan sekolah (key-value store).
 *
 * Kunci yang digunakan:
 *   - bank_name       : nama bank
 *   - bank_account    : nomor rekening
 *   - bank_holder     : atas nama
 *   - qris_image_path : path gambar QRIS (private storage)
 */
class SchoolSetting extends Model
{
    // Kunci-kunci standar sebagai konstanta.
    public const BANK_NAME        = 'bank_name';
    public const BANK_ACCOUNT     = 'bank_account';
    public const BANK_HOLDER      = 'bank_holder';
    public const QRIS_IMAGE_PATH  = 'qris_image_path';

    protected $table    = 'school_settings';
    protected $fillable = ['key', 'value', 'updated_by'];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // ---- Helper statis ----

    public static function getValue(string $key, ?string $default = null): ?string
    {
        return self::where('key', $key)->value('value') ?? $default;
    }

    public static function setValue(string $key, ?string $value, ?int $userId = null): void
    {
        self::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'updated_by' => $userId],
        );
    }
}
