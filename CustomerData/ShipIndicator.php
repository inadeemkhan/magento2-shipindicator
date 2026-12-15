<?php
declare(strict_types=1);

namespace DevScripts\ShipIndicator\CustomerData;

use DevScripts\ShipIndicator\Model\IndicatorDataProvider;
use Magento\Customer\CustomerData\SectionSourceInterface;

/**
 * CustomerData section source for live, FPC-safe free shipping indicator updates.
 */
class ShipIndicator implements SectionSourceInterface
{
    public function __construct(
        private readonly IndicatorDataProvider $dataProvider
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getSectionData(): array
    {
        return $this->dataProvider->getSectionData();
    }
}
