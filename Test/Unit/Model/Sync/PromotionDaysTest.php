<?php

declare(strict_types=1);

namespace Agent001\Assistant\Test\Unit\Model\Sync;

use Agent001\Assistant\Model\Sync\PromotionDays;
use PHPUnit\Framework\TestCase;

class PromotionDaysTest extends TestCase
{
    /**
     * Check that a daily run matches promotions starting today and ending yesterday.
     */
    public function testNextDay(): void
    {
        $this->assertSame(
            [
                'starts' => ['from' => '2027-01-01', 'to' => '2027-01-01'],
                'ends' => ['from' => '2026-12-31', 'to' => '2026-12-31'],
            ],
            (new PromotionDays())->window(last: '2026-12-31', today: '2027-01-01'),
        );
    }

    /**
     * Check that the first run matches only today.
     */
    public function testFirstRun(): void
    {
        $this->assertSame(
            [
                'starts' => ['from' => '2028-02-29', 'to' => '2028-02-29'],
                'ends' => ['from' => '2028-02-28', 'to' => '2028-02-28'],
            ],
            (new PromotionDays())->window(last: null, today: '2028-02-29'),
        );
    }

    /**
     * Check that missed days are caught up.
     */
    public function testMissedDays(): void
    {
        $this->assertSame(
            [
                'starts' => ['from' => '2027-03-27', 'to' => '2027-03-29'],
                'ends' => ['from' => '2027-03-26', 'to' => '2027-03-28'],
            ],
            (new PromotionDays())->window(last: '2027-03-26', today: '2027-03-29'),
        );
    }

    /**
     * Check that an already processed day is not processed again.
     */
    public function testProcessedDay(): void
    {
        $days = new PromotionDays();

        $this->assertNull($days->window(last: '2026-12-08', today: '2026-12-08'));
        $this->assertNull($days->window(last: '2026-12-09', today: '2026-12-08'));
    }
}
