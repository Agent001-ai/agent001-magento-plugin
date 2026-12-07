<?php

declare(strict_types=1);

namespace Agent001\Assistant\Model\Sync;

use DateTimeImmutable;

class PromotionDays
{
    /**
     * Return start and end dates of promotions that change prices on the days after the last processed day.
     *
     * @param string|null $last
     * @param string $today
     * @return array{starts:array{from:string,to:string},ends:array{from:string,to:string}}|null
     */
    public function window(?string $last, string $today): ?array
    {
        $end = new DateTimeImmutable(datetime: $today);
        $start = $last === null ? $end : (new DateTimeImmutable(datetime: $last))->modify(modifier: '+1 day');
        if ($start > $end) {
            return null;
        }
        return [
            'starts' => ['from' => $start->format(format: 'Y-m-d'), 'to' => $end->format(format: 'Y-m-d')],
            'ends' => [
                'from' => $start->modify(modifier: '-1 day')->format(format: 'Y-m-d'),
                'to' => $end->modify(modifier: '-1 day')->format(format: 'Y-m-d'),
            ],
        ];
    }
}
