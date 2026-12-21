<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Short codes for the links customers get on WhatsApp (oreksglobal.com/q/K7P2QXMA).
 * 8 characters from a 31-letter alphabet with no look-alikes (0/O, 1/I/L) — about
 * 850 billion combinations, so codes can't be guessed, yet read easily over the phone.
 */
class CrmShortCode
{
    public const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    public const LENGTH = 8;
    public const PATTERN = '[A-Z2-9]{8}';

    public static function generate(): string
    {
        $code = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $code;
    }

    /** A code not yet used by any row of the model's table. */
    public static function uniqueFor(string $modelClass): string
    {
        do {
            $code = self::generate();
        } while ($modelClass::where('short_code', $code)->exists());

        return $code;
    }

    /** Gives a row a code if it has none (rows created before short codes existed). */
    public static function ensure(Model $model): string
    {
        if (!$model->short_code) {
            $model->short_code = self::uniqueFor($model::class);
            $model->saveQuietly();
        }

        return $model->short_code;
    }

    /**
     * Where customer links point: the address set in CRM → Settings (e.g. the
     * company website, which forwards /q/ and /b/ here), else this system.
     */
    public static function base(): string
    {
        $base = rtrim((string) \App\Models\SystemSetting::get('crm_public_link_base'), '/');

        return $base !== '' ? $base : rtrim(url('/'), '/');
    }
}
