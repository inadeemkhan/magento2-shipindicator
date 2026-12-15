<?php
declare(strict_types=1);

namespace DevScripts\ShipIndicator\Block;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

/**
 * Colorpicker field renderer for system configuration.
 */
class Colorpicker extends Field
{
    /**
     * Render the HTML for the color picker element using data-mage-init (CSP-safe).
     */
    protected function _getElementHtml(AbstractElement $element): string
    {
        $value = (string)$element->getData('value');
        $mageInit = json_encode([
            'DevScripts_ShipIndicator/js/colorpicker' => ['color' => $value],
        ], JSON_THROW_ON_ERROR);

        $element->setData('data-mage-init', $mageInit);

        return $element->getElementHtml();
    }
}
