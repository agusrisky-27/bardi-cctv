<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Telegram bot: answers /status /tugas /rekap /meja /diam, sends late-food / offline alerts and the daily report.
// Started by scripts/uji.sh. Only chats in TELEGRAM_CHAT_ID get answers.
Artisan::command('rcis:bot', function (App\Services\TelegramBot $bot) {
    $token = config('services.telegram.token');
    $chats = config('services.telegram.chat_ids');
    if (! $token || ! $chats) {
        $this->error('TELEGRAM_TOKEN / TELEGRAM_CHAT_ID kosong, bot tidak jalan.');

        return 1;
    }
    $api = "https://api.telegram.org/bot$token";
    $send = fn (string $chat, string $text) => Illuminate\Support\Facades\Http::timeout(10)
        ->post("$api/sendMessage", ['chat_id' => $chat, 'text' => $text])->throw();
    $pending = [];  // [chat, text] not delivered yet: retried next round, so an alert is not lost while the network is down
    $updates = fn (int $offset, int $wait) => Illuminate\Support\Facades\Http::timeout($wait + 10)
        ->get("$api/getUpdates", ['offset' => $offset, 'timeout' => $wait])->throw()->json('result', []);

    try {
        $old = $updates(-1, 0); // skip messages sent while the bot was off
    } catch (Throwable $e) {
        $this->error('Tidak bisa menghubungi Telegram ('.class_basename($e).'). Cek internet / token.'); // no URL: it has the token

        return 1;
    }
    $offset = $old ? end($old)['update_id'] + 1 : 0;
    $this->info('Bot Telegram jalan. Kirim /bantuan ke bot.');
    while (true) {
        try {
            foreach ($updates($offset, 20) as $u) {
                $offset = $u['update_id'] + 1;
                $chat = (string) data_get($u, 'message.chat.id');
                $text = data_get($u, 'message.text');
                if (! $text) {
                    continue;
                }
                if (in_array($chat, $chats, true)) {
                    $send($chat, $bot->reply($text, Carbon\CarbonImmutable::now()));
                } else {
                    $this->warn("Pesan dari chat $chat diabaikan (tidak ada di TELEGRAM_CHAT_ID).");
                }
            }
            foreach ($bot->due(Carbon\CarbonImmutable::now()) as $msg) {
                foreach ($chats as $chat) {
                    $pending[] = [$chat, $msg];
                }
            }
            while ($pending) {
                try {
                    $send(...$pending[0]);
                } catch (Illuminate\Http\Client\RequestException $e) {
                    $status = $e->response->status();
                    if (! $e->response->clientError() || $status === 429) {
                        throw $e;  // Telegram busy or down: keep it for the next round
                    }
                    $this->warn("Telegram menolak pesan (HTTP $status), dibuang.");  // e.g. bot blocked in that chat
                }
                array_shift($pending);
            }
        } catch (Throwable $e) {
            $this->warn('Telegram/DB error: '.class_basename($e).', coba lagi 5 detik.'); // message may contain the token URL
            sleep(5);
        }
    }
})->purpose('Bot Telegram RCIS');
