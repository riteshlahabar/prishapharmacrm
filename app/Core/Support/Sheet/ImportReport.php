<?php

namespace App\Core\Support\Sheet;

/**
 * What an import did: how many rows were added, how many updated, how many
 * skipped, and why each failed row failed.
 *
 * A value object rather than a flash string, because the screen shows the
 * failures as a table and the admin needs the **line number** to fix the
 * file. It survives a redirect as a plain array (`toArray` / `fromArray`):
 * a session must not carry an object whose class could change under it.
 *
 * Rows are counted but only the first MAX_LISTED failures are kept — a
 * mis-mapped file fails every row, and 5,000 identical messages help nobody.
 * A module whose outcomes need other words supplies its own (`withStats`).
 */
final class ImportReport
{
    public const CREATED = 'created';

    public const UPDATED = 'updated';

    public const SKIPPED = 'skipped';

    private const MAX_LISTED = 200;

    /** @var array<string, int> */
    private array $counts = [self::CREATED => 0, self::UPDATED => 0, self::SKIPPED => 0];

    /** @var array<int, array{line: int, message: string}> */
    private array $failures = [];

    private int $failed = 0;

    private ?string $fatal = null;

    /** @var list<array{label: string, value: int, colour: string}>|null */
    private ?array $stats = null;

    /** One row handled: pass CREATED, UPDATED or SKIPPED. */
    public function counted(string $outcome): void
    {
        if (array_key_exists($outcome, $this->counts)) {
            $this->counts[$outcome]++;
        }
    }

    /** @param  array<int, string>  $messages */
    public function failedRow(int $line, array $messages): void
    {
        $this->failed++;

        if (count($this->failures) < self::MAX_LISTED) {
            $this->failures[] = ['line' => $line, 'message' => implode(' ', $messages)];
        }
    }

    /** The file itself was unusable; nothing after this point was read. */
    public function fatal(string $message): self
    {
        $this->fatal = $message;

        return $this;
    }

    /** @param  list<array{label: string, value: int, colour: string}>  $stats */
    public function withStats(array $stats): self
    {
        $this->stats = $stats;

        return $this;
    }

    /**
     * The figures the import screen shows, one chip each.
     *
     * @return list<array{label: string, value: int, colour: string}>
     */
    public function stats(): array
    {
        return $this->stats ?? [
            ['label' => 'Added', 'value' => $this->created(), 'colour' => 'success'],
            ['label' => 'Updated', 'value' => $this->updated(), 'colour' => 'primary'],
            ['label' => 'Unchanged', 'value' => $this->skipped(), 'colour' => 'secondary'],
            ['label' => 'Failed', 'value' => $this->failed, 'colour' => 'danger'],
        ];
    }

    public function created(): int
    {
        return $this->counts[self::CREATED];
    }

    public function updated(): int
    {
        return $this->counts[self::UPDATED];
    }

    public function skipped(): int
    {
        return $this->counts[self::SKIPPED];
    }

    public function failedCount(): int
    {
        return $this->failed;
    }

    public function handled(): int
    {
        return array_sum($this->counts);
    }

    public function isFatal(): bool
    {
        return $this->fatal !== null;
    }

    public function fatalMessage(): ?string
    {
        return $this->fatal;
    }

    /** @return array<int, array{line: int, message: string}> */
    public function failures(): array
    {
        return $this->failures;
    }

    /** How many failures are not listed, so the screen can say so. */
    public function unlisted(): int
    {
        return max(0, $this->failed - count($this->failures));
    }

    /** One line for the flash message. */
    public function summary(): string
    {
        if ($this->fatal !== null) {
            return $this->fatal;
        }

        return 'Import finished: '.implode(', ', array_map(
            fn (array $stat) => $stat['value'].' '.mb_strtolower($stat['label']),
            $this->stats(),
        )).'.';
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'counts' => $this->counts,
            'failures' => $this->failures,
            'failed' => $this->failed,
            'fatal' => $this->fatal,
            'stats' => $this->stats,
        ];
    }

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $report = new self;
        $report->counts = array_merge($report->counts, (array) ($data['counts'] ?? []));
        $report->failures = (array) ($data['failures'] ?? []);
        $report->failed = (int) ($data['failed'] ?? 0);
        $report->fatal = $data['fatal'] ?? null;
        $report->stats = $data['stats'] ?? null;

        return $report;
    }
}
