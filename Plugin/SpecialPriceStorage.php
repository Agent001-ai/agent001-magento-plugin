<?php

declare(strict_types=1);

namespace Agent001\Assistant\Plugin;

use Agent001\Assistant\Model\Sync\ProductQueue;
use Magento\Catalog\Api\Data\SpecialPriceInterface;
use Magento\Catalog\Api\SpecialPriceStorageInterface;

class SpecialPriceStorage
{
    /**
     * @param ProductQueue $products
     */
    public function __construct(private readonly ProductQueue $products)
    {
    }

    /**
     * Queue products after their special prices are updated.
     *
     * @param SpecialPriceStorageInterface $subject
     * @param mixed $result
     * @param SpecialPriceInterface[] $prices
     * @return mixed
     */
    public function afterUpdate(SpecialPriceStorageInterface $subject, mixed $result, array $prices): mixed
    {
        $this->queue(prices: $prices);
        return $result;
    }

    /**
     * Queue products after their special prices are deleted.
     *
     * @param SpecialPriceStorageInterface $subject
     * @param mixed $result
     * @param SpecialPriceInterface[] $prices
     * @return mixed
     */
    public function afterDelete(SpecialPriceStorageInterface $subject, mixed $result, array $prices): mixed
    {
        $this->queue(prices: $prices);
        return $result;
    }

    /**
     * Queue products of the changed prices.
     *
     * @param SpecialPriceInterface[] $prices
     */
    private function queue(array $prices): void
    {
        $skus = [];
        foreach ($prices as $price) {
            if ($price instanceof SpecialPriceInterface) {
                $skus[] = (string) $price->getSku();
            }
        }
        $this->products->queueSkus(skus: $skus);
    }
}
