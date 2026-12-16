<?php

namespace App\Enums;

enum ScrapeRunStatus: string
{
    /** An admin asked for a run that has not started yet. */
    case Queued = 'queued';

    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    /** An admin stopped the run, or cancelled it before it started. */
    case Stopped = 'stopped';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Queued',
            self::Running => 'Running',
            self::Succeeded => 'Succeeded',
            self::Failed => 'Failed',
            self::Stopped => 'Stopped',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Queued => 'gray',
            self::Running => 'info',
            self::Succeeded => 'success',
            self::Failed => 'danger',
            self::Stopped => 'warning',
        };
    }
}
