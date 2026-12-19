<?php

namespace App\Models\Auth;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class WebNotification extends Model
{
    protected $fillable = ['user_id', 'user_type', 'title', 'message', 'is_read'];
    protected $casts = ['is_read' => 'boolean'];

    // Legacy storage is VARCHAR(50). The API still presents the current email.
    public static function ownerKey(string $email): string
    {
        return mb_strlen($email) <= 50 ? $email : 'long:'.substr(hash('sha256', $email), 0, 45);
    }

    public static function inbox(Model $profile): Builder
    {
        return static::where('user_type', $profile->getTable())
            ->whereIn('user_id', self::keys($profile->account_email));
    }

    private static function keys(string $email): array
    {
        // SQLite and some existing deployments can already hold the full address.
        return array_unique([self::ownerKey($email), $email]);
    }

    /** Preserve unclaimed history without exposing it to a subsequent holder of the address. */
    public static function retire(string $type, string $email): void
    {
        DB::table('web_notifications')->where('user_type', $type)
            ->whereIn('user_id', self::keys($email))
            ->update(['user_id' => 'retired:'.bin2hex(random_bytes(20))]);
    }
}
