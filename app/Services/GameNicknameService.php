<?php

namespace App\Services;

use App\Models\Game;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class GameNicknameService
{
    /**
     * Mapping slug game di katalog REXAR STORE ke endpoint API
     * https://github.com/ihsangan/valid (https://api.isan.eu.org/nickname).
     *
     * @var array<string, array{endpoint: string, server: bool}>
     */
    private const ENDPOINTS = [
        'mlbb' => ['endpoint' => 'ml', 'server' => true],
        'ff' => ['endpoint' => 'ff', 'server' => false],
        'codm' => ['endpoint' => 'codm', 'server' => false],
        'genshin' => ['endpoint' => 'gi', 'server' => false],
        'valorant' => ['endpoint' => 'valo', 'server' => false],
    ];

    public function isSupported(string $gameSlug): bool
    {
        return isset(self::ENDPOINTS[$gameSlug]);
    }

    /**
     * Cek nickname in-game melalui API ihsangan/valid.
     *
     * @return array{
     *     ok: bool,
     *     supported: bool,
     *     status?: int,
     *     message?: string,
     *     nickname?: string,
     *     game?: string,
     *     id?: string,
     *     server?: string|int|null,
     *     country?: string|null
     * }
     */
    public function check(Game $game, string $userId, string $zoneId = ''): array
    {
        $config = self::ENDPOINTS[$game->slug] ?? null;

        if (! $config) {
            return [
                'ok' => false,
                'supported' => false,
                'status' => 422,
                'message' => "Cek nickname otomatis belum tersedia untuk {$game->name}. Pastikan {$game->uid_label} sudah benar.",
            ];
        }

        $userId = trim($userId);
        $zoneId = trim($zoneId);

        if ($game->slug === 'valorant') {
            if (! str_contains($userId, '#')) {
                return $this->failure('Format Riot ID harus menggunakan tagar, contoh: REXAR#ID01.', 422);
            }
        } elseif (! ctype_digit($userId)) {
            return $this->failure("{$game->uid_label} harus berupa angka.", 422);
        }

        if ($config['server']) {
            if ($zoneId === '') {
                return $this->failure("{$game->zone_label} wajib diisi untuk {$game->name}.", 422);
            }

            if (! ctype_digit($zoneId)) {
                return $this->failure("{$game->zone_label} harus berupa angka.", 422);
            }
        }

        $query = [
            'id' => $userId,
            'decode' => 'false',
        ];

        if ($config['server']) {
            $query['server'] = $zoneId;
        }

        $baseUrl = rtrim((string) config('services.nickname.base_url', 'https://api.isan.eu.org/nickname'), '/');
        $timeout = max(1, (int) config('services.nickname.timeout', 10));

        try {
            $response = Http::acceptJson()
                ->connectTimeout(min(5, $timeout))
                ->timeout($timeout)
                ->get("{$baseUrl}/{$config['endpoint']}", $query);
        } catch (ConnectionException) {
            return $this->failure('Layanan cek nickname sedang tidak dapat dihubungi. Silakan coba lagi beberapa saat lagi.', 502);
        } catch (Throwable) {
            return $this->failure('Layanan cek nickname sedang mengalami gangguan. Silakan coba lagi beberapa saat lagi.', 502);
        }

        if ($response->status() === 404) {
            return $this->failure('ID akun tidak ditemukan. Periksa kembali ID (dan Zone/Server) Anda.', 422);
        }

        if ($response->status() === 400) {
            return $this->failure('Format ID akun tidak valid untuk pengecekan nickname.', 422);
        }

        if (! $response->successful()) {
            return $this->failure('Layanan cek nickname sedang tidak tersedia. Silakan coba lagi beberapa saat lagi.', 502);
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            return $this->failure('Respons layanan cek nickname tidak dapat dibaca.', 502);
        }

        if (($payload['success'] ?? false) !== true) {
            $apiMessage = trim((string) ($payload['message'] ?? ''));
            $message = $apiMessage === '' || in_array(strtolower($apiMessage), ['not found', 'bad request'], true)
                ? 'ID akun tidak ditemukan. Periksa kembali ID (dan Zone/Server) Anda.'
                : $apiMessage;

            return $this->failure($message, 422);
        }

        $nickname = trim(rawurldecode((string) ($payload['name'] ?? '')));

        if ($nickname === '') {
            return $this->failure('ID akun tidak ditemukan atau nickname tidak tersedia. Periksa kembali ID Anda.', 422);
        }

        return [
            'ok' => true,
            'supported' => true,
            'nickname' => $nickname,
            'game' => (string) ($payload['game'] ?? $game->name),
            'id' => (string) ($payload['id'] ?? $userId),
            'server' => $payload['server'] ?? ($zoneId !== '' ? $zoneId : null),
            'country' => isset($payload['country']) ? (string) $payload['country'] : null,
        ];
    }

    private function failure(string $message, int $status): array
    {
        return [
            'ok' => false,
            'supported' => true,
            'status' => $status,
            'message' => $message,
        ];
    }
}
