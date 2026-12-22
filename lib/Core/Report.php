<?php

namespace IcemanFx\Seocheckup\Core;

/**
 * Result of one analysis. Findings carry no text: the interface looks the message up by id.
 *
 * status: ok | warn | error | info (info never counts for the score)
 */
final class Report
{
    public const VERSION = 2;

    /** @var list<array{id: string, g: string, s: string, w: int, p: array<string, mixed>}> */
    public array $findings = [];
    /** @var array<string, mixed> */
    public array $meta = [];
    /** @var list<array{word: string, count: int, kd: string, wdf: string}> */
    public array $wdf = [];
    /** Notes about the fetch itself: error, notfound, redirect, offline, noindex ... */
    public array $state = [];
    public int $time = 0;
    /** Score of the check before this one (for the better/worse display). */
    public ?int $prev = null;

    /** @param array<string, mixed> $params */
    public function add(string $group, string $id, string $status, int $weight = 1, array $params = []): void
    {
        $this->findings[] = ['id' => $id, 'g' => $group, 's' => $status, 'w' => 'info' === $status ? 0 : $weight, 'p' => $params];
    }

    /** 0-100: ok counts fully, warn half, error not at all; weights set the importance. */
    public function score(): int
    {
        $sum = $got = 0;
        foreach ($this->findings as $f) {
            if ($f['w'] <= 0) {
                continue;
            }
            $sum += $f['w'];
            $got += $f['w'] * ('ok' === $f['s'] ? 1 : ('warn' === $f['s'] ? 0.5 : 0));
        }

        return $sum > 0 ? (int) round($got * 100 / $sum) : 0;
    }

    /** @return array{ok: int, warn: int, error: int, info: int} */
    public function counts(): array
    {
        $c = ['ok' => 0, 'warn' => 0, 'error' => 0, 'info' => 0];
        foreach ($this->findings as $f) {
            ++$c[$f['s']];
        }

        return $c;
    }

    public function toArray(): array
    {
        return ['v' => self::VERSION, 'ts' => $this->time ?: time(), 'score' => $this->score(), 'prev' => $this->prev, 'counts' => $this->counts(), 'state' => $this->state, 'meta' => $this->meta, 'wdf' => $this->wdf, 'findings' => $this->findings];
    }

    public function toJson(): string
    {
        return (string) json_encode($this->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
}
