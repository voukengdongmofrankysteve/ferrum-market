<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

/** One "connect the editor to my account" request. */
class DeviceLink extends Model
{
    protected $guarded = [];

    protected $casts = ['expires_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Letters and digits that are not easy to mix up, in two groups: "K7QM-4TRD". */
    public static function makeUserCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = substr($code, 0, 4).'-'.substr($code, 4);
        } while (static::where('user_code', $code)->exists());

        return $code;
    }

    /** Starts a request. Returns the link and the device code (shown once, only its hash is stored). */
    public static function start(string $client): array
    {
        $device = bin2hex(random_bytes(24));
        $link = static::create([
            'device_hash' => hash('sha256', $device),
            'user_code' => static::makeUserCode(),
            'client' => mb_substr($client !== '' ? $client : 'Ferrum editor', 0, 60),
            'expires_at' => now()->addMinutes(10),
        ]);

        return [$link, $device];
    }

    public static function byDevice(string $device): ?self
    {
        return static::where('device_hash', hash('sha256', $device))->first();
    }

    public static function byCode(string $code): ?self
    {
        return static::where('user_code', strtoupper(trim($code)))->first();
    }

    public function expired(): bool
    {
        return $this->expires_at->isPast();
    }

    /** The person approved: a token is made now and kept (encrypted) for the editor to collect. */
    public function approve(User $user): void
    {
        $this->forceFill(['user_id' => $user->id, 'status' => 'approved', 'token_enc' => Crypt::encryptString(ApiToken::issue($user, $this->client))])->save();
    }

    public function deny(): void
    {
        $this->forceFill(['status' => 'denied'])->save();
    }

    /** The token, once. After this the stored copy is gone. */
    public function collect(): ?string
    {
        if (! $this->token_enc) {
            return null;
        }
        $plain = Crypt::decryptString($this->token_enc);
        $this->forceFill(['token_enc' => null, 'status' => 'done'])->save();

        return $plain;
    }
}
