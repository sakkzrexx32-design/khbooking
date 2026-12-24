<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Telegram;
use Illuminate\Http\Request;

class TelegramController extends Controller
{
    public function link()
    {
        if (! Telegram::hasToken()) {
            return back()->with('error', 'Add your Telegram bot token first.');
        }
        try {
            $chat = Telegram::findChat();
            if (! $chat) {
                return back()->with('error', 'No message found. Open your bot in Telegram, press Start (or send any message), then try again.');
            }
            Telegram::send('KHBOOKING alerts are now linked to this chat.', null, $chat['id']);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Telegram did not accept the bot token. Check the token and try again.');
        }
        Setting::put('telegram_chat_id', $chat['id']);
        Setting::put('telegram_chat_name', $chat['name']);

        return back()->with('success', 'Telegram linked to '.($chat['name'] ?: 'your chat').'.');
    }

    public function test()
    {
        try {
            Telegram::send('This is a test alert from KHBOOKING.');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'The test message could not be sent. Try linking Telegram again.');
        }

        return back()->with('success', 'Test message sent to Telegram.');
    }

    public function unlink()
    {
        Setting::put('telegram_chat_id', null);
        Setting::put('telegram_chat_name', null);

        return back()->with('success', 'Telegram alerts turned off.');
    }
}
