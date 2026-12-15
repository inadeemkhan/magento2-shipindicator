<?php
declare(strict_types=1);

namespace DevScripts\ShipIndicator\Block\Cart;

use DevScripts\ShipIndicator\Helper\Data;
use DevScripts\ShipIndicator\Model\IndicatorDataProvider;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * Free shipping progress indicator block.
 *
 * Delegates quote calculations to IndicatorDataProvider and exposes
 * sanitized styling configuration for the indicator template.
 */
class Indicator extends Template
{
    public function __construct(
        Context $context,
        protected Data $helper,
        private readonly IndicatorDataProvider $dataProvider,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function hasValidQuote(): bool
    {
        return $this->dataProvider->hasValidQuote();
    }

    public function canRender(): bool
    {
        return $this->dataProvider->canRender();
    }

    public function getFreeShippingMinValue(): float
    {
        return $this->dataProvider->getFreeShippingMinValue();
    }

    public function getCurrentTotal(): float
    {
        return $this->dataProvider->getCurrentTotal();
    }

    public function isOrderEligibleForFreeShipping(): bool
    {
        return $this->dataProvider->isOrderEligibleForFreeShipping();
    }

    public function getFormattedPrice(float $baseAmount, int $precision = 2): string
    {
        return $this->dataProvider->getFormattedPrice($baseAmount, $precision);
    }

    public function getFreeShippingAmountDifference(): float
    {
        return $this->dataProvider->getFreeShippingAmountDifference();
    }

    public function getFreeShippingCompletionRate(): float
    {
        return $this->dataProvider->getFreeShippingCompletionRate();
    }

    public function isTaxIncluded(): bool
    {
        return $this->dataProvider->isTaxIncluded();
    }

    public function getFontSize(): string
    {
        $size = (int)$this->helper->getFontSize();
        return (string)($size >= 8 && $size <= 40 ? $size : 14);
    }

    public function getTextMessage(): string
    {
        return $this->dataProvider->getTextMessage();
    }

    public function getEligibleTextMessage(): string
    {
        return $this->dataProvider->getEligibleTextMessage();
    }

    public function getMessageBackground(): string
    {
        return $this->sanitizeColor($this->helper->getMessageBackground(), '#ff5501');
    }

    public function getProgressBarColor(): string
    {
        return $this->sanitizeColor($this->helper->getProgressBarColor(), '#ff5501');
    }

    public function getMessageTextColor(): string
    {
        return $this->sanitizeColor($this->helper->getMessageTextColor(), '#ffffff');
    }

    /**
     * Admin CSS with anything able to break out of the style element removed.
     */
    public function getCustomCSS(): string
    {
        return str_replace(['<', '>'], '', $this->helper->getCustomCSS());
    }

    /**
     * Accept hex, rgb(a)/hsl(a) and named colours only; anything else falls back.
     */
    private function sanitizeColor(string $color, string $default): string
    {
        $color = trim($color);
        $valid = preg_match('/^#[0-9a-f]{3,8}$/i', $color)
            || preg_match('/^(rgb|hsl)a?\(\s*[\d.%\s,\/]+\)$/i', $color)
            || preg_match('/^[a-z]{3,20}$/i', $color);

        return $valid ? $color : $default;
    }
}
