<?php
/**
 * Update a Link
 *
 * @package crosslinks
 * @subpackage processors
 */

use TreehillStudio\Crosslinks\Processors\ObjectUpdateProcessor;

class CrosslinksLinkUpdateProcessor extends ObjectUpdateProcessor
{
    public $classKey = 'CrosslinksLink';
    public $objectType = 'crosslinks.link';

    /**
     * {@inheritDoc}
     * @return bool
     */
    public function beforeSave()
    {
        $text = $this->getProperty('text');
        if (empty($text)) {
            $this->addFieldError('text', $this->modx->lexicon('crosslinks.link_err_ns_text'));
        } elseif ($this->modx->getCount($this->classKey, ['text' => $text, 'id:!=' => $this->object->get('id')])) {
            $this->addFieldError('text', $this->modx->lexicon('crosslinks.link_err_ae_text'));
        } elseif (preg_match('/[^\d\w\-_.:,; ]+/u', $text)) {
            $this->addFieldError('text', $this->modx->lexicon('crosslinks.link_err_nv_text'));
        }

        $resource = $this->getProperty('resource');
        if (empty($resource)) {
            $this->addFieldError('resource', $this->modx->lexicon('crosslinks.link_err_ns_resource'));
        }

        $parameter = json_decode((string)$this->getProperty('parameter'), true);
        $parameterValues = [];
        if ($parameter) {
            foreach ($parameter as $value) {
                $parameterValues[$value['key']] = $value['value'];
            }
        }

        $this->object->set('parameter', $parameterValues ? json_encode($parameterValues) : '');
        $this->object->set('editedon', time());
        $this->object->set('editedby', $this->modx->user->get('id'));

        return parent::beforeSave();
    }

    /**
     * {@inheritDoc}
     * @return bool
     */
    public function afterSave()
    {
        // Cached resources contain the links, so they have to be created again
        $this->modx->cacheManager->refresh(['resource' => []]);

        return parent::afterSave();
    }
}

return 'CrosslinksLinkUpdateProcessor';
