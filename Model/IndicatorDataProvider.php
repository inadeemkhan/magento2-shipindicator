<?php
declare(strict_types=1);

namespace DevScripts\ShipIndicator\Model;

use DevScripts\ShipIndicator\Helper\Data;
use Magento\Checkout\Model\Session;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Model\Quote;

/**
 * Shared calculation provider for the free shipping indicator.
 *
 * All comparisons are performed in BASE currency (matching Magento's threshold
 * configuration) and converted to the current display currency only for output.
 * Shipping cost and shipping tax are never counted in the compared amount.
 */
class IndicatorDataProvider
{
    public function __construct(
        private readonly Session $session,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly Data $helper
    ) {
    }

    private function getQuote(): Quote
    {
        return $this->session->getQuote();
    }

    /**
     * Quote must have items and require shipping (virtual-only carts have none).
     */
    public function hasValidQuote(): bool
    {
        $quote = $this->getQuote();
        return (int)$quote->getItemsCount() > 0 && !$quote->isVirtual();
    }

    public function canRender(): bool
    {
        if (!$this->helper->isEnable() || !$this->hasValidQuote()) {
            return false;
        }

        if ($this->helper->useCoreConfig() && !$this->helper->isCoreFreeShippingActive()) {
            return false;
        }

        // Hide when no positive threshold is configured and no cart rule grants free shipping.
        if ($this->getFreeShippingMinValue() <= 0 && !$this->hasCartRuleFreeShipping()) {
            return false;
        }

        return true;
    }

    public function hasCartRuleFreeShipping(): bool
    {
        return (bool)$this->getQuote()->getShippingAddress()->getFreeShipping();
    }

    /**
     * Threshold in base currency.
     */
    public function getFreeShippingMinValue(): float
    {
        return $this->helper->useCoreConfig()
            ? $this->helper->getCoreFreeShippingSubtotal()
            : $this->helper->getOrderMinTotal();
    }

    /**
     * Cart amount in base currency, excluding shipping cost and shipping tax.
     */
    public function getCurrentTotal(): float
    {
        $quote = $this->getQuote();
        $address = $quote->getShippingAddress();

        if ($this->helper->useCoreConfig()) {
            // Core always subtracts discounts; tax only if "Include Tax to Amount".
            $withDiscount = true;
            $withTax = $this->helper->coreIncludesTax();
        } else {
            $withDiscount = $this->helper->includeDiscount();
            $withTax = $this->helper->includeTax();
        }

        if ($withDiscount) {
            $amount = (float)$address->getBaseSubtotalWithDiscount();
            if (!$amount) {
                $amount = (float)$quote->getBaseSubtotalWithDiscount();
            }
            if ($withTax) {
                // Exclude shipping tax so shipping estimates cannot shift the compared amount.
                $itemTax = max(
                    0.0,
                    (float)$address->getBaseTaxAmount() - (float)$address->getBaseShippingTaxAmount()
                );
                $amount += $itemTax;
            }
        } else {
            $amount = $withTax && $address->getBaseSubtotalTotalInclTax()
                ? (float)$address->getBaseSubtotalTotalInclTax()
                : (float)$quote->getBaseSubtotal();
        }

        return max(0.0, $amount);
    }

    /**
     * Eligible when a cart price rule grants free shipping or the amount reaches the threshold.
     */
    public function isOrderEligibleForFreeShipping(): bool
    {
        if (!$this->canRender()) {
            return false;
        }

        if ($this->hasCartRuleFreeShipping()) {
            return true;
        }

        return $this->getCurrentTotal() >= $this->getFreeShippingMinValue();
    }

    /**
     * Format a base-currency amount in the current display currency.
     */
    public function getFormattedPrice(float $baseAmount, int $precision = 2): string
    {
        return $this->priceCurrency->convertAndFormat($baseAmount, false, $precision);
    }

    /**
     * Remaining base-currency amount to reach free shipping.
     */
    public function getFreeShippingAmountDifference(): float
    {
        return max(0.0, $this->getFreeShippingMinValue() - $this->getCurrentTotal());
    }

    public function getFreeShippingCompletionRate(): float
    {
        $minValue = $this->getFreeShippingMinValue();

        if ($minValue <= 0 || !$this->hasValidQuote()) {
            return 0.0;
        }

        return round(min(100.0, ($this->getCurrentTotal() / $minValue) * 100), 2);
    }

    /**
     * Whether prices in the message are tax inclusive (for an optional label).
     */
    public function isTaxIncluded(): bool
    {
        return $this->helper->useCoreConfig()
            ? $this->helper->coreIncludesTax()
            : $this->helper->includeTax();
    }

    public function getTextMessage(): string
    {
        return $this->helper->getTextMessage() ?: 'To get FREE SHIPPING, add';
    }

    public function getEligibleTextMessage(): string
    {
        return $this->helper->getEligibleTextMessage() ?: 'Your order is eligible for FREE SHIPPING.';
    }

    /**
     * Build payload for Magento CustomerData (FPC/Varnish-safe live updates).
     *
     * @return array<string, mixed>
     */
    public function getSectionData(): array
    {
        $canRender = $this->canRender();
        if (!$canRender) {
            return ['can_render' => false];
        }

        $isEligible = $this->isOrderEligibleForFreeShipping();
        $minValue = $this->getFreeShippingMinValue();

        return [
            'can_render' => true,
            'is_eligible' => $isEligible,
            'progress' => $this->getFreeShippingCompletionRate(),
            'min_price' => $this->getFormattedPrice(0, 0),
            'max_price' => $this->getFormattedPrice($minValue, 0),
            'diff_price' => $this->getFormattedPrice($this->getFreeShippingAmountDifference()),
            'text_message' => (string)__($this->getTextMessage()),
            'eligible_text_message' => (string)__($this->getEligibleTextMessage()),
            'is_tax_included' => $this->isTaxIncluded(),
            'tax_label' => (string)__('incl. tax'),
        ];
    }
}
