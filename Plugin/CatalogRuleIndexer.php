<?php

declare(strict_types=1);

namespace Agent001\Assistant\Plugin;

use Agent001\Assistant\Model\Sync\Scheduler;
use Magento\CatalogRule\Model\Indexer\Rule\RuleProductIndexer;

class CatalogRuleIndexer
{
    /**
     * @param Scheduler $scheduler
     */
    public function __construct(private readonly Scheduler $scheduler)
    {
    }

    /**
     * Queue a full synchronization after changed catalog price rules are applied.
     *
     * @param RuleProductIndexer $subject
     * @param mixed $result
     * @param array $ids
     * @return mixed
     */
    public function afterExecuteList(RuleProductIndexer $subject, mixed $result, array $ids): mixed
    {
        $this->scheduler->request();
        return $result;
    }

    /**
     * Queue a full synchronization after a changed catalog price rule is applied.
     *
     * @param RuleProductIndexer $subject
     * @param mixed $result
     * @param mixed $id
     * @return mixed
     */
    public function afterExecuteRow(RuleProductIndexer $subject, mixed $result, mixed $id): mixed
    {
        $this->scheduler->request();
        return $result;
    }
}
