<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;

class Telegram
{
    public static function hasToken(): bool
    {
        return (bool) preg_match('/^\d+:[\w-]{30,}$/', (string) getenv('TELEGRAM_BOT_TOKEN'));
    }

    public static function ready(): bool
    {
        return self::hasToken() && Setting::get('telegram_chat_id');
    }

    private static function url(string $method): string
    {
        return 'https://api.telegram.org/bot'.getenv('TELEGRAM_BOT_TOKEN').'/'.$method;
    }

    public static function send(string $text, ?string $photoFile = null, ?string $chatId = null): void
    {
        $chatId ??= Setting::get('telegram_chat_id');
        $http = Http::timeout(15)->retry(2, 300, throw: false);
        $res = $photoFile
            ? $http->attach('photo', fopen($photoFile, 'rb'), 'proof.jpg')->post(self::url('sendPhoto'), ['chat_id' => $chatId, 'caption' => mb_substr($text, 0, 1000)])
            : $http->asJson()->post(self::url('sendMessage'), ['chat_id' => $chatId, 'text' => $text]);
        if (! $res->successful()) {
            throw new \RuntimeException('Telegram send failed: HTTP '.$res->status().' '.($res->json('description') ?? ''));
        }
    }

    public static function findChat(): ?array
    {
        $res = Http::timeout(15)->get(self::url('getUpdates'));
        if (! $res->successful()) {
            throw new \RuntimeException('Telegram getUpdates failed: HTTP '.$res->status());
        }
        $chat = collect($res->json('result', []))->map(fn ($u) => data_get($u, 'message.chat'))
            ->filter(fn ($c) => $c && ($c['type'] ?? '') === 'private')->last();

        return $chat ? ['id' => (string) $chat['id'], 'name' => trim(($chat['first_name'] ?? '').' '.($chat['last_name'] ?? '')) ?: ($chat['username'] ?? '')] : null;
    }

    private static function summary(Booking $b): string
    {
        return "Ref: {$b->reference}\nVilla: {$b->villa->name}\nDates: ".$b->check_in->format('d M Y').' to '.$b->check_out->format('d M Y')
            ." ({$b->nights()} nights)\nGuests: {$b->guests}\nTotal: ".Booking::money($b->total_price)
            ."\nName: {$b->guest_name}\nPhone: {$b->phone}";
    }

    public static function bookingAlert(Booking $b): void
    {
        if (self::ready()) {
            self::send("New booking request\n\n".self::summary($b)."\n\n".route('admin.dashboard'));
        }
    }

    public static function proofAlert(Booking $b): void
    {
        if (! self::ready()) {
            return;
        }
        $text = "Deposit screenshot uploaded\nDeposit: ".Booking::money($b->deposit_amount)."\n\n".self::summary($b)."\n\nCheck it and mark the deposit paid: ".route('admin.dashboard');
        self::send($text, ObjectStorage::cachedFile($b->deposit_proof_path));
    }
}
