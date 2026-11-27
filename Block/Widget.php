<?php

declare(strict_types=1);

namespace Agent001\Assistant\Block;

use Agent001\Assistant\Model\Config;
use Agent001\Assistant\Model\Settings;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Framework\View\Helper\SecureHtmlRenderer;

class Widget extends Template implements IdentityInterface
{
    /**
     * @param Context $context
     * @param Settings $settings
     * @param Config $config
     * @param SecureHtmlRenderer $secureRenderer
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly Settings $settings,
        private readonly Config $config,
        private readonly SecureHtmlRenderer $secureRenderer,
        array $data = [],
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Render the widget loader script.
     */
    public function scriptHtml(): string
    {
        $attributes = $this->widget();
        if (empty($attributes)) {
            return '';
        }
        $config = json_encode(
            [
                'token' => $attributes['data-token'],
                'backend' => $this->config->baseUrl(),
                'pluginKey' => $attributes['data-plugin-key'],
                'pluginRest' => $attributes['data-plugin-rest'],
            ],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP,
        );
        return $this->secureRenderer->renderTag(
            'script',
            ['data-no-optimize' => '1', 'data-cfasync' => 'false'],
            'window.agent001Config = ' . $config . ';',
            false,
        ) . $this->secureRenderer->renderTag(
            'script',
            $attributes,
            '',
            false,
        );
    }

    /**
     * Return cache tags of the widget block.
     */
    public function getIdentities(): array
    {
        return ['AGENT001_' . (int) $this->_storeManager->getStore()->getId()];
    }

    /**
     * Return loader script attributes of the current store view.
     */
    private function widget(): array
    {
        $storeId = (int) $this->_storeManager->getStore()->getId();
        $setting = $this->settings->get(storeId: $storeId);
        if (empty($setting['api_key']) || empty($setting['setup_completed']) || empty($setting['active'])
            || empty($setting['embed_token']) || empty($setting['widget_key'])) {
            return [];
        }
        $site = $this->config->site(storeId: $storeId);
        if ($site !== ($setting['site'] ?? '')) {
            return [];
        }
        return [
            'src' => $this->config->baseUrl() . '/embed/loader.js?token=' . rawurlencode((string) $setting['embed_token']),
            'data-token' => $setting['embed_token'],
            'data-plugin-key' => $setting['widget_key'],
            'data-plugin-rest' => $site . '/agent001/v1',
            'data-no-optimize' => '1',
            'data-cfasync' => 'false',
            'defer' => 'defer',
        ];
    }
}
