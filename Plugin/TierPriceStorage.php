<?php

declare(strict_types=1);

namespace Agent001\Assistant\Plugin;

use Agent001\Assistant\Model\Sync\ProductQueue;
use Magento\Catalog\Api\Data\TierPriceInterface;
use Magento\Catalog\Api\TierPriceStorageInterface;

class TierPriceStorage
{
    /**
     * @param ProductQueue $products
     */
    public function __construct(private readonly ProductQueue $products)
    {
    }

    /**
     * Queue products after their tier prices are updated.
     *
     * @param TierPriceStorageInterface $subject
     * @param mixed $result
     * @param TierPriceInterface[] $prices
     * @return mixed
     */
    public function afterUpdate(TierPriceStorageInterface $subject, mixed $result, array $prices): mixed
    {
        $this->queue(prices: $prices);
        return $result;
    }

    /**
     * Queue products after their tier prices are replaced.
     *
     * @param TierPriceStorageInterface $subject
     * @param mixed $result
     * @param TierPriceInterface[] $prices
     * @return mixed
     */
    public function afterReplace(TierPriceStorageInterface $subject, mixed $result, array $prices): mixed
    {
        $this->queue(prices: $prices);
        return $result;
    }

    /**
     * Queue products after their tier prices are deleted.
     *
     * @param TierPriceStorageInterface $subject
     * @param mixed $result
     * @param TierPriceInterface[] $prices
     * @return mixed
     */
    public function afterDelete(TierPriceStorageInterface $subject, mixed $result, array $prices): mixed
    {
        $this->queue(prices: $prices);
        return $result;
    }

    /**
     * Queue products of the changed prices.
     *
     * @param TierPriceInterface[] $prices
     */
    private function queue(array $prices): void
    {
        $skus = [];
        foreach ($prices as $price) {
            if ($price instanceof TierPriceInterface) {
                $skus[] = (string) $price->getSku();
            }
        }
        $this->products->queueSkus(skus: $skus);
    }
}
