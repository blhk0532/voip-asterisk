<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AsteriskARIWebSocketService
{
    private string $host;

    private int $port;

    private string $username;

    private string $password;

    private string $appName;

    private bool $connected = false;

    private array $eventHandlers = [];

    public function __construct(
        ?string $host = null,
        ?int $port = null,
        ?string $username = null,
        ?string $password = null,
        ?string $appName = null
    ) {
        $this->host = $host ?? config('asterisk.ari.host', '127.0.0.1');
        $this->port = $port ?? config('asterisk.ari.port', 8088);
        $this->username = $username ?? config('asterisk.ari.username', 'admin');
        $this->password = $password ?? config('asterisk.ari.password', 'secret');
        $this->appName = $appName ?? config('asterisk.ari.app', 'voip-dashboard');
    }

    private function getBaseUrl(): string
    {
        return "http://{$this->username}:{$this->password}@{$this->host}:{$this->port}/ari";
    }

    public function connect(): bool
    {
        try {
            $response = Http::timeout(5)->get($this->getBaseUrl().'/api-docs');
            $this->connected = $response->successful();
            Log::info("ARI connection test to {$this->host}:{$this->port} - ".($this->connected ? 'Success' : 'Failed'));

            return $this->connected;
        } catch (\Exception $e) {
            Log::error('ARI connection failed: '.$e->getMessage());
            $this->connected = false;

            return false;
        }
    }

    public function isConnected(): bool
    {
        return $this->connected;
    }

    public function on(string $eventType, callable $handler): self
    {
        if (! isset($this->eventHandlers[$eventType])) {
            $this->eventHandlers[$eventType] = [];
        }
        $this->eventHandlers[$eventType][] = $handler;

        return $this;
    }

    private function broadcastEvent(array $data): void
    {
        try {
            event(new \App\Events\AsteriskEvent($data));
        } catch (\Exception $e) {
            Log::error('Failed to broadcast ARI event: '.$e->getMessage());
        }
    }

    public function originate(string $endpoint, string $extension, ?string $context = null, ?string $callerId = null): ?array
    {
        $params = [
            'endpoint' => $endpoint,
            'extension' => $extension,
            'app' => $this->appName,
        ];

        if ($context) {
            $params['context'] = $context;
        }
        if ($callerId) {
            $params['callerId'] = $callerId;
        }

        return $this->request('POST', '/channels', $params);
    }

    public function request(string $method, string $endpoint, array $params = []): ?array
    {
        try {
            $url = $this->getBaseUrl().$endpoint;

            $response = match ($method) {
                'POST' => Http::timeout(10)->post($url, $params),
                'GET' => Http::timeout(10)->get($url, $params),
                'DELETE' => Http::timeout(10)->delete($url),
                default => null,
            };

            if ($response && $response->successful()) {
                return $response->json();
            }

            Log::error("ARI request failed: {$method} {$endpoint} - ".($response?->status() ?? 'no response'));

            return null;
        } catch (\Exception $e) {
            Log::error('ARI request exception: '.$e->getMessage());

            return null;
        }
    }

    public function getChannels(): ?array
    {
        return $this->request('GET', '/channels');
    }

    public function getChannel(string $channelId): ?array
    {
        return $this->request('GET', "/channels/{$channelId}");
    }

    public function hangupChannel(string $channelId): bool
    {
        $result = $this->request('DELETE', "/channels/{$channelId}");

        return $result !== null;
    }

    public function answerChannel(string $channelId): bool
    {
        $result = $this->request('POST', "/channels/{$channelId}/answer");

        return $result !== null;
    }

    public function playSound(string $channelId, string $sound, ?int $offset = null): ?array
    {
        $params = ['sound' => $sound];
        if ($offset !== null) {
            $params['offset'] = $offset;
        }

        return $this->request('POST', "/channels/{$channelId}/play", $params);
    }

    public function getRecordings(): ?array
    {
        return $this->request('GET', '/recordings');
    }

    public function getBridges(): ?array
    {
        return $this->request('GET', '/bridges');
    }

    public function getEndpoints(): ?array
    {
        return $this->request('GET', '/endpoints');
    }

    public function getPlaybacks(string $channelId): ?array
    {
        return $this->request('GET', "/channels/{$channelId}/playbacks");
    }

    public function stopPlayback(string $channelId, string $playbackId): bool
    {
        $result = $this->request('DELETE', "/channels/{$channelId}/playbacks/{$playbackId}");

        return $result !== null;
    }

    public function createBridge(?string $type = null, ?string $name = null): ?array
    {
        $params = [];
        if ($type) {
            $params['type'] = $type;
        }
        if ($name) {
            $params['name'] = $name;
        }

        return $this->request('POST', '/bridges', $params);
    }

    public function addChannelToBridge(string $bridgeId, string $channelId): bool
    {
        $result = $this->request('POST', "/bridges/{$bridgeId}/addChannel", [
            'channel' => $channelId,
        ]);

        return $result !== null;
    }

    public function removeChannelFromBridge(string $bridgeId, string $channelId): bool
    {
        $result = $this->request('POST', "/bridges/{$bridgeId}/removeChannel", [
            'channel' => $channelId,
        ]);

        return $result !== null;
    }

    public function destroyBridge(string $bridgeId): bool
    {
        $result = $this->request('DELETE', "/bridges/{$bridgeId}");

        return $result !== null;
    }

    public function getQueues(): ?array
    {
        return $this->request('GET', '/asterisk/queues');
    }

    public function getQueue(string $queueName): ?array
    {
        return $this->request('GET', "/asterisk/queues/{$queueName}");
    }

    public function getAsteriskInfo(): ?array
    {
        return $this->request('GET', '/asterisk/info');
    }
}
