<?php

declare(strict_types=1);

namespace Agent001\Assistant\Cron;

use Agent001\Assistant\Model\Settings;
use Agent001\Assistant\Model\Sync\ProductQueue;
use Agent001\Assistant\Model\Sync\PromotionDays;
use Agent001\Assistant\Model\Sync\Scheduler;
use DateTimeImmutable;
use DateTimeZone;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\FlagManager;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

class Promotions
{
    private const FULL_SYNC_ABOVE = 500;

    private const FLAG = 'agent001_promotions';

    /**
     * @param TimezoneInterface $timezone
     * @param PromotionDays $days
     * @param ResourceConnection $resource
     * @param CollectionFactory $collections
     * @param ProductQueue $products
     * @param Scheduler $scheduler
     * @param Settings $settings
     * @param FlagManager $flags
     */
    public function __construct(
        private readonly TimezoneInterface $timezone,
        private readonly PromotionDays $days,
        private readonly ResourceConnection $resource,
        private readonly CollectionFactory $collections,
        private readonly ProductQueue $products,
        private readonly Scheduler $scheduler,
        private readonly Settings $settings,
        private readonly FlagManager $flags,
    ) {
    }

    /**
     * Synchronize prices of promotions that started or ended since the last processed day of each store view.
     */
    public function execute(): void
    {
        $processed = $this->flags->getFlagData(self::FLAG);
        $processed = is_array(value: $processed) ? $processed : [];
        $full = false;
        $ids = [];
        foreach ($this->settings->connected() as $storeId => $setting) {
            if (empty($setting['setup_completed'])) {
                continue;
            }
            $zone = new DateTimeZone(timezone: $this->timezone->getConfigTimezone('store', $storeId));
            $today = (new DateTimeImmutable(timezone: $zone))->format(format: 'Y-m-d');
            $window = $this->days->window(last: $processed[$storeId] ?? null, today: $today);
            $processed[$storeId] = $today;
            if (!$window || $full) {
                continue;
            }
            $full = $this->rulesChanged(window: $window);
            if (!$full) {
                $ids = array_merge($ids, $this->specialPrices(storeId: $storeId, window: $window));
            }
        }
        $ids = array_values(array: array_unique(array: $ids));
        if ($full || count(value: $ids) > self::FULL_SYNC_ABOVE) {
            $this->scheduler->request(delay: 0);
        } elseif (!empty($ids)) {
            $this->products->queue(productIds: $ids);
        }
        $this->flags->saveFlag(self::FLAG, $processed);
    }

    /**
     * Return products of a store view whose special price starts or ends within the window.
     *
     * @param int $storeId
     * @param array{starts:array{from:string,to:string},ends:array{from:string,to:string}} $window
     * @return list<int>
     */
    private function specialPrices(int $storeId, array $window): array
    {
        $collection = $this->collections->create();
        $collection->setStoreId($storeId);
        $collection->addAttributeToFilter([
            [
                'attribute' => 'special_from_date',
                'from' => $window['starts']['from'] . ' 00:00:00',
                'to' => $window['starts']['to'] . ' 23:59:59',
            ],
            [
                'attribute' => 'special_to_date',
                'from' => $window['ends']['from'] . ' 00:00:00',
                'to' => $window['ends']['to'] . ' 23:59:59',
            ],
        ], null, 'left');
        return array_map(callback: 'intval', array: $collection->getAllIds());
    }

    /**
     * Check whether an active catalog price rule starts or ends within the window.
     *
     * @param array{starts:array{from:string,to:string},ends:array{from:string,to:string}} $window
     */
    private function rulesChanged(array $window): bool
    {
        $db = $this->resource->getConnection();
        $table = $this->resource->getTableName('catalogrule');
        if (!$db->isTableExists($table) || !$db->tableColumnExists($table, 'from_date')) {
            return false;
        }
        $starts = $db->quoteInto('from_date >= ?', $window['starts']['from'])
            . $db->quoteInto(' AND from_date <= ?', $window['starts']['to']);
        $ends = $db->quoteInto('to_date >= ?', $window['ends']['from'])
            . $db->quoteInto(' AND to_date <= ?', $window['ends']['to']);
        return (bool) $db->fetchOne($db->select()
            ->from($table, ['rule_id'])
            ->where('is_active = ?', 1)
            ->where('(' . $starts . ') OR (' . $ends . ')')
            ->limit(1));
    }
}
