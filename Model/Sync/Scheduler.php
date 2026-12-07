<?php

declare(strict_types=1);

namespace Agent001\Assistant\Model\Sync;

use Agent001\Assistant\Model\Settings;
use DateTimeImmutable;
use DateTimeZone;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Psr\Log\LoggerInterface;
use Throwable;

class Scheduler
{
    /**
     * @param Settings $settings
     * @param Queue $queue
     * @param NightlyPolicy $policy
     * @param TimezoneInterface $timezone
     * @param LockManagerInterface $locks
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Settings $settings,
        private readonly Queue $queue,
        private readonly NightlyPolicy $policy,
        private readonly TimezoneInterface $timezone,
        private readonly LockManagerInterface $locks,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Queue full synchronization of connected store views.
     *
     * @param int|null $storeFilter
     * @param bool $dueOnly
     */
    public function queue(?int $storeFilter = null, bool $dueOnly = false): int
    {
        $count = 0;
        foreach ($this->settings->connected() as $storeId => $setting) {
            if (($storeFilter !== null && $storeFilter !== $storeId) || empty($setting['setup_completed'])) {
                continue;
            }
            $lock = $this->queue->lockName(storeId: $storeId);
            if (!$this->locks->lock($lock, 0)) {
                continue;
            }
            try {
                $count += $this->enqueue(storeId: $storeId, dueOnly: $dueOnly, delay: 0) ? 1 : 0;
            } catch (AbortedException) {
                continue;
            } finally {
                $this->locks->unlock($lock);
            }
        }
        return $count;
    }

    /**
     * Queue a delayed full synchronization of set-up store views without interrupting the caller.
     *
     * @param int $delay
     */
    public function request(int $delay = 60): void
    {
        try {
            foreach ($this->settings->connected() as $storeId => $setting) {
                if (empty($setting['setup_completed'])) {
                    continue;
                }
                $lock = $this->queue->lockName(storeId: $storeId);
                if (!$this->locks->lock($lock, 0)) {
                    $this->queue->enqueue(storeId: $storeId, generation: $setting['generation'], delay: $delay);
                    continue;
                }
                try {
                    $this->enqueue(storeId: $storeId, dueOnly: false, delay: $delay);
                } catch (AbortedException) {
                    continue;
                } finally {
                    $this->locks->unlock($lock);
                }
            }
        } catch (Throwable $error) {
            $this->logger->error('Agent001 could not queue a full synchronization.', ['exception' => $error]);
        }
    }

    /**
     * Queue full synchronization of a locked store view and mark it as queued.
     *
     * @param int $storeId
     * @param bool $dueOnly
     * @param int $delay
     */
    private function enqueue(int $storeId, bool $dueOnly, int $delay): bool
    {
        $setting = $this->settings->get(storeId: $storeId);
        $zone = $this->timezone->getConfigTimezone('store', $storeId);
        $now = new DateTimeImmutable(timezone: new DateTimeZone(timezone: $zone));
        $lastDate = $setting['nightly_date'] ?? null;
        if ($dueOnly && !$this->policy->isDue(site: $setting['site'], now: $now, lastDate: $lastDate)) {
            return false;
        }
        $this->queue->enqueue(storeId: $storeId, generation: $setting['generation'], delay: $delay);
        if ($dueOnly) {
            $setting['nightly_date'] = $now->format(format: 'Y-m-d');
        }
        if (($setting['status'] ?? '') !== 'indexing') {
            $setting['status'] = 'queued';
        }
        $this->settings->saveCurrent(storeId: $storeId, data: $setting);
        return true;
    }
}
