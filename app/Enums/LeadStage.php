<?php

namespace App\Enums;

enum LeadStage: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case TestDrive = 'test_drive';
    case Negotiation = 'negotiation';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::TestDrive => 'Test Drive',
            default => ucfirst($this->value),
        };
    }

    public function isClosed(): bool
    {
        return $this === self::Won || $this === self::Lost;
    }

    /**
     * The pipeline state machine. "Won" is only reachable by recording a sale.
     *
     * @return list<self>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::New => [self::Contacted, self::Lost],
            self::Contacted => [self::TestDrive, self::Negotiation, self::Won, self::Lost],
            self::TestDrive => [self::Negotiation, self::Won, self::Lost],
            self::Negotiation => [self::TestDrive, self::Won, self::Lost],
            self::Lost => [self::Contacted],
            self::Won => [],
        };
    }

    public function canMoveTo(self $to): bool
    {
        return in_array($to, $this->allowedNext(), true);
    }

    /** @return list<self> */
    public static function open(): array
    {
        return [self::New, self::Contacted, self::TestDrive, self::Negotiation];
    }

    /** @return list<self> */
    public static function funnel(): array
    {
        return [...self::open(), self::Won];
    }
}
