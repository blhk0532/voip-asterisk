<?php

namespace App\Console\Commands;

use App\Events\AsteriskEvent;
use App\Services\AsteriskARIWebSocketService;
use Illuminate\Console\Command;

class MonitorAsteriskARI extends Command
{
    protected $signature = 'asterisk:monitor-ari {--once : Run only once instead of continuously}';

    protected $description = 'Monitor Asterisk ARI for real-time events';

    private ?AsteriskARIWebSocketService $ari = null;

    private array $lastChannels = [];

    public function handle(): int
    {
        $this->ari = new AsteriskARIWebSocketService;

        if (! $this->ari->connect()) {
            $this->error('Failed to connect to Asterisk ARI');

            return Command::FAILURE;
        }

        $this->info('Connected to Asterisk ARI - Starting monitoring...');

        if ($this->option('once')) {
            $this->checkForChanges();
        } else {
            $this->monitor();
        }

        return Command::SUCCESS;
    }

    private function monitor(): void
    {
        while (true) {
            $this->checkForChanges();
            sleep(2);
        }
    }

    private function checkForChanges(): void
    {
        $channels = $this->ari->getChannels();

        if (! $channels || ! is_array($channels)) {
            return;
        }

        $currentChannelIds = array_column($channels, 'id');

        $previousChannelIds = array_column($this->lastChannels, 'id') ?? [];

        $newChannels = array_diff($currentChannelIds, $previousChannelIds);
        $removedChannels = array_diff($previousChannelIds, $currentChannelIds);

        foreach ($newChannels as $channelId) {
            $channel = collect($channels)->firstWhere('id', $channelId);
            if ($channel) {
                event(new AsteriskEvent([
                    'type' => 'ChannelCreated',
                    'channel' => $channel,
                ]));
                $this->info("New channel: {$channelId}");
            }
        }

        foreach ($removedChannels as $channelId) {
            $channel = collect($this->lastChannels)->firstWhere('id', $channelId);
            if ($channel) {
                event(new AsteriskEvent([
                    'type' => 'ChannelDestroyed',
                    'channel' => $channel,
                ]));
                $this->info("Channel ended: {$channelId}");
            }
        }

        foreach ($channels as $channel) {
            $prevChannel = collect($this->lastChannels)->firstWhere('id', $channel['id']);
            if ($prevChannel && $prevChannel['state'] !== $channel['state']) {
                event(new AsteriskEvent([
                    'type' => 'ChannelStateChange',
                    'channel' => $channel,
                    'old_state' => $prevChannel['state'],
                    'new_state' => $channel['state'],
                ]));
            }
        }

        $this->lastChannels = $channels;
    }
}
