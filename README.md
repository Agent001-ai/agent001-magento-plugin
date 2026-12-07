# Agent001 Assistant for Magento 2

AI shopping assistant for Magento Open Source and Adobe Commerce. It answers customers' questions about products and orders, using your synchronized catalog.

![Chat on the storefront](docs/marketplace/screenshot-5-chat.jpg)

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 – 2.4.9, with or without Multi-Source Inventory
- PHP 8.1 or later with curl, intl and mbstring
- Magento cron, and preferably the `agent001:work` worker

## Installation

```sh
composer require agent001/magento-support-assistant
bin/magento module:enable Agent001_Assistant
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy
bin/magento cache:clean
```

Run the worker under Supervisor or systemd with automatic restart:

```sh
bin/magento agent001:work
```

Without the worker, the Magento cron processes the queue once a minute.

## Upgrading to 1.2.0

```sh
composer update agent001/magento-support-assistant
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:clean
```

Restart `agent001:work` afterwards. Version 1.2.0 also requires `magento/module-catalog-rule` and `magento/module-customer`. Settings, agents and categories are kept and nothing needs to be set up again. Quantity prices reach the chat with the next nightly synchronization, or earlier with `agent001:sync`.

## Setup

Open **Marketing → Agent001 Assistant** and follow the wizard.

1. **Connect store.** Sign in to Agent001 and approve the connection.

   ![Connect store](docs/marketplace/screenshot-1-connect.jpg)

2. **Choose agents.** One agent per store view.

   ![Choose agents](docs/marketplace/screenshot-2-agents.jpg)

3. **Catalog.** Choose the categories to send. A category includes its subcategories.
4. **Check chat.** Open the store and ask the assistant a question.

After setup, product changes, stock changes and orders are sent within about a minute, and the full catalog is synchronized every night.

Saving or deleting a category or a catalog price rule, and a partial reindex of catalog price rules, queue a full synchronization of all set-up store views about a minute later; the settings show it as Queued. Tier and special prices changed through the REST price APIs are sent like product changes. Within an hour after midnight in each store view's time zone, products whose special price starts or ends are synchronized again, and an active catalog price rule that starts or ends queues a full synchronization; days missed while cron was not running are caught up. When more than 500 products are affected, a full synchronization runs instead. Promotions changed by third-party modules without a Magento event are sent with the nightly synchronization or with `agent001:sync`.

Tier prices of simple, virtual and downloadable products and of configurable product variants are sent to the chat as a "Quantity prices" text with quantity ranges, for example `1–9: $10.00 · 10+: $8.00`. Only tiers that lower the price are listed.

The nightly synchronization and the midnight promotion check run in the Magento cron group `agent001`, so Magento cron is required even when `agent001:work` runs.

## Extending

| Event | Data |
| --- | --- |
| `agent001_product_data` | `payload` (`DataObject` with the product payload), `product`, `store` |
| `agent001_variation_data` | `payload` (`DataObject` with the variant payload), `product`, `store` |
| `agent001_request_full_sync` | none; queues a full synchronization of all set-up store views about a minute later |

Observers may change `payload`, for example add `discounts` (list of texts) or `custom_fields` (list of `{"name": "...", "values": ["..."]}`). A payload without `id` is ignored.

If the store URL changes, the chat is hidden until you click **Update store URL** in the settings. To connect another Agent001 account, click **Disconnect** and then **Connect**.

## Console commands

| Command | Purpose |
| --- | --- |
| `agent001:work` | Process the synchronization queue |
| `agent001:work --once` | Process pending jobs and exit |
| `agent001:work --retry-failed --once` | Retry failed jobs |
| `agent001:sync [--store=<code\|id>]` | Queue a full catalog synchronization |

## Checkout and security

The chat is not loaded on Magento checkout payment pages. For a third-party checkout, remove it in your theme, for example in `Magento_Theme/layout/onestepcheckout_index_index.xml`:

```xml
<page><body><referenceBlock name="agent001.widget" remove="true"/></body></page>
```

Order lookups require the order number and the customer's e-mail address and are rate limited per visitor IP. Behind Varnish, a CDN or a load balancer, make sure Magento receives the real client IP.

## Limits

Up to 50,000 products per store view. Products that cannot be read are skipped and shown as "Skipped" in the settings.

## Support

https://agent001.ai/contact/ · biuro@okinet.pl

## License

Proprietary. © Okinet s.c. (Agent001).
