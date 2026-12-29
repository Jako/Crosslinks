<?php
/**
 * Remove a Link
 *
 * @package crosslinks
 * @subpackage processors
 */

use TreehillStudio\Crosslinks\Processors\ObjectRemoveProcessor;

class CrosslinksLinkRemoveProcessor extends ObjectRemoveProcessor
{
    public $classKey = 'CrosslinksLink';
    public $objectType = 'crosslinks.link';

    /**
     * {@inheritDoc}
     * @return bool
     */
    public function afterRemove()
    {
        // Cached resources contain the links, so they have to be created again
        $this->modx->cacheManager->refresh(['resource' => []]);

        return parent::afterRemove();
    }
}

return 'CrosslinksLinkRemoveProcessor';
