<?php

declare(strict_types=1);

namespace Agent001\Assistant\Model\Catalog;

class QuantityPrices
{
    /**
     * Describe price-lowering quantity tiers as quantity ranges and drop trailing tiers beyond the length limit.
     *
     * @param float $price
     * @param list<array{qty:float,price:float}> $tiers
     * @param callable(float):string $format
     * @param int|null $limit
     */
    public function text(float $price, array $tiers, callable $format, ?int $limit = null): string
    {
        usort(
            array: $tiers,
            callback: static fn (array $a, array $b): int => [$a['qty'], $a['price']] <=> [$b['qty'], $b['price']],
        );
        $lowering = [];
        $minimum = $price;
        foreach ($tiers as $tier) {
            if ($tier['qty'] > 1 && $tier['price'] < $minimum) {
                $lowering[] = $tier;
                $minimum = $tier['price'];
            }
        }
        if (empty($lowering)) {
            return '';
        }
        $integral = true;
        foreach ($lowering as $tier) {
            $integral = $integral && floor(num: $tier['qty']) === $tier['qty'];
        }
        $rows = [];
        $from = 1.0;
        $amount = $price;
        foreach ($lowering as $tier) {
            $rows[] = $this->range(from: $from, next: $integral ? $tier['qty'] : null)
                . ': ' . $this->plain(text: $format($amount));
            $from = $tier['qty'];
            $amount = $tier['price'];
        }
        $rows[] = $this->range(from: $from, next: null) . ': ' . $this->plain(text: $format($amount));
        $text = implode(separator: ' · ', array: $rows);
        while ($limit !== null && count(value: $rows) > 2 && mb_strlen(string: $text) > $limit) {
            array_pop(array: $rows);
            $text = implode(separator: ' · ', array: $rows);
        }
        return $limit !== null && mb_strlen(string: $text) > $limit ? '' : $text;
    }

    /**
     * Return the label of a quantity range.
     *
     * @param float $from
     * @param float|null $next
     */
    private function range(float $from, ?float $next): string
    {
        $start = $this->quantity(value: $from);
        if ($next === null) {
            return $start . '+';
        }
        $end = $next - 1;
        return $end <= $from ? $start : $start . '–' . $this->quantity(value: $end);
    }

    /**
     * Return a quantity without trailing zeros.
     *
     * @param float $value
     */
    private function quantity(float $value): string
    {
        $text = number_format(num: $value, decimals: 4, thousands_separator: '');
        return rtrim(string: rtrim(string: $text, characters: '0'), characters: '.');
    }

    /**
     * Return a formatted price as plain text with regular spaces.
     *
     * @param string $text
     */
    private function plain(string $text): string
    {
        $text = html_entity_decode(string: strip_tags(string: $text), flags: ENT_QUOTES | ENT_HTML5, encoding: 'UTF-8');
        return trim(string: str_replace(search: ["\u{00A0}", "\u{202F}"], replace: ' ', subject: $text));
    }
}
