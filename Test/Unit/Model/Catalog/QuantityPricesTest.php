<?php

declare(strict_types=1);

namespace Agent001\Assistant\Test\Unit\Model\Catalog;

use Agent001\Assistant\Model\Catalog\QuantityPrices;
use PHPUnit\Framework\TestCase;

class QuantityPricesTest extends TestCase
{
    /**
     * Check ranges between tiers and plain store currency formatting.
     */
    public function testRanges(): void
    {
        $text = (new QuantityPrices())->text(
            price: 46.0,
            tiers: [['qty' => 20.0, 'price' => 42.5]],
            format: $this->polish(...),
        );

        $this->assertSame('1–19: 46,00 zł · 20+: 42,50 zł', $text);
    }

    /**
     * Check unsorted tiers, a single-unit range and tiers for one unit.
     */
    public function testSortsTiersAndSkipsSingleUnit(): void
    {
        $text = (new QuantityPrices())->text(
            price: 10.0,
            tiers: [['qty' => 10.0, 'price' => 8.0], ['qty' => 1.0, 'price' => 9.5], ['qty' => 2.0, 'price' => 9.0]],
            format: $this->polish(...),
        );

        $this->assertSame('1: 10,00 zł · 2–9: 9,00 zł · 10+: 8,00 zł', $text);
    }

    /**
     * Check decimal quantities as thresholds and markup removal.
     */
    public function testDecimalQuantities(): void
    {
        $text = (new QuantityPrices())->text(
            price: 5.0,
            tiers: [['qty' => 2.5, 'price' => 4.0]],
            format: static fn (float $amount): string => '<span class="price">$'
                . number_format($amount, 2) . '</span>',
        );

        $this->assertSame('1+: $5.00 · 2.5+: $4.00', $text);
    }

    /**
     * Check that tiers which do not lower the price are skipped.
     */
    public function testSkipsTiersAboveRunningMinimum(): void
    {
        $text = (new QuantityPrices())->text(
            price: 10.0,
            tiers: [['qty' => 20.0, 'price' => 9.0], ['qty' => 10.0, 'price' => 8.0], ['qty' => 5.0, 'price' => 10.0]],
            format: $this->polish(...),
        );

        $this->assertSame('1–9: 10,00 zł · 10+: 8,00 zł', $text);
    }

    /**
     * Check that whole trailing tiers are dropped to fit the length limit.
     */
    public function testDropsTrailingTiersBeyondLimit(): void
    {
        $tiers = [['qty' => 10.0, 'price' => 9.0], ['qty' => 20.0, 'price' => 8.0], ['qty' => 50.0, 'price' => 7.0]];
        $prices = new QuantityPrices();

        $this->assertSame(
            '1–9: 10,00 zł · 10–19: 9,00 zł',
            $prices->text(price: 10.0, tiers: $tiers, format: $this->polish(...), limit: 40),
        );
        $this->assertSame('', $prices->text(price: 10.0, tiers: $tiers, format: $this->polish(...), limit: 10));
    }

    /**
     * Check that a product without tiers has no text.
     */
    public function testNoTiers(): void
    {
        $this->assertSame('', (new QuantityPrices())->text(price: 5.0, tiers: [], format: $this->polish(...)));
    }

    /**
     * Format an amount like the Polish store currency with non-breaking spaces.
     *
     * @param float $amount
     */
    private function polish(float $amount): string
    {
        return number_format($amount, 2, ',', "\u{202F}") . "\u{00A0}zł";
    }
}
