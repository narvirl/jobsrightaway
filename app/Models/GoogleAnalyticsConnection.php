<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The Google account whose sign-in the admin Analytics page uses to read GA4 reports. There is at most one.
 *
 * @property string|null $google_email
 * @property string $refresh_token
 */
class GoogleAnalyticsConnection extends Model
{
    protected $fillable = ['google_email', 'refresh_token', 'connected_by'];

    protected $hidden = ['refresh_token'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'refresh_token' => 'encrypted',
        ];
    }

    /**
     * The saved connection, or null when nobody has connected a Google account.
     */
    public static function current(): ?self
    {
        return self::query()->latest('id')->first();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function connectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_by');
    }
}
