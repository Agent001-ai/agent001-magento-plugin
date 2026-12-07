<?php

declare(strict_types=1);

namespace Agent001\Assistant\Observer;

use Agent001\Assistant\Model\Sync\Scheduler;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class CatalogChanged implements ObserverInterface
{
    /**
     * @param Scheduler $scheduler
     */
    public function __construct(private readonly Scheduler $scheduler)
    {
    }

    /**
     * Queue a full synchronization after bulk catalog changes.
     *
     * @param Observer $observer
     */
    public function execute(Observer $observer): void
    {
        $this->scheduler->request();
    }
}
