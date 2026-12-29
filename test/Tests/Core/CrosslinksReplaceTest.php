<?php
/**
 * Crosslinks Replacement Tests
 *
 * @package crosslinks
 * @subpackage test
 */

class CrosslinksReplaceTest extends CrosslinksTestCase
{
    public function setUp(): void
    {
        parent::setUp();

        // The test case removes all placeholders, but the path of the static link chunk needs this one
        $this->modx->setPlaceholder('+crosslinks.core_path', $this->modx->getOption('crosslinks.core_path'));

        $this->crosslinks->options['sections'] = false;
        $this->crosslinks->options['fullwords'] = true;
        $this->crosslinks->options['limit'] = 0;
        $this->crosslinks->options['disabledTags'] = 'a,form,select';
    }

    /**
     * Replace each link text with the link text in bold
     */
    private function replace($text, array $words)
    {
        $links = [];
        foreach ($words as $word) {
            $links[$word] = '<b>' . $word . '</b>';
        }
        return $this->crosslinks->addCrosslinks($text, $links);
    }

    public function providerUnchanged()
    {
        return [
            'MODX snippet call' => ['[[Template? &tpl=`Template`]]', 'Template'],
            'MODX resource field' => ['[[*Template]]', 'Template'],
            'nested MODX tags' => ['[[!getResources? &tpl=`[[$Template? &name=`Template`]]` &x=`[1]`]]', 'Template'],
            'MODX tag in an attribute' => ['<div data-x="[[+y:is=`>`:then=`Template`]]">', 'Template'],
            'single quoted attribute' => ["<img alt='a Template'>", 'Template'],
            'double quoted attribute' => ['<img alt="a > Template">', 'Template'],
            'script' => ['<script>var x = Template;</script>', 'Template'],
            'style' => ['<style>.Template { color: red; }</style>', 'Template'],
            'textarea' => ['<textarea>Template</textarea>', 'Template'],
            'comment' => ['<!-- Template -->', 'Template'],
            'disabled tag' => ['<A href="x">Template</A>', 'Template'],
        ];
    }

    /**
     * @dataProvider providerUnchanged
     */
    public function testNoLinkIsCreated($text, $word)
    {
        $this->assertSame($text, $this->replace($text, [$word]));
    }

    public function testLargeBlocksAreSkipped()
    {
        $text = '<script>' . str_repeat('Template;<', 200000) . '</script><!--' . str_repeat('Template- ', 200000) . '-->';

        $this->assertSame($text . ' <b>Template</b>', $this->replace($text . ' Template', ['Template']));
    }

    public function testTagNamesAreNotReplaced()
    {
        $this->assertSame('<span><b>span</b></span>', $this->replace('<span>span</span>', ['span']));
    }

    public function testTagStartingLikeADisabledTag()
    {
        $this->assertSame(
            '<article><b>Template</b> here</article> <a href="x">y</a>',
            $this->replace('<article>Template here</article> <a href="x">y</a>', ['Template'])
        );
    }

    public function testLongestLinkTextWins()
    {
        $this->assertSame('<b>Template Variable</b>', $this->replace('Template Variable', ['Template', 'Template Variable']));
    }

    public function testNoNestedLinks()
    {
        $this->assertSame(
            '<b>Template Variable</b> and <b>Variable</b>',
            $this->replace('Template Variable and Variable', ['Template Variable', 'Variable'])
        );
    }

    public function testLinkTextWithPunctuationMark()
    {
        $this->assertSame('use <b>.NET</b> now, not ASP.NET', $this->replace('use .NET now, not ASP.NET', ['.NET']));
    }

    public function testOnlyFullWords()
    {
        $this->assertSame('Templates <b>Template</b> Ätemplate', $this->replace('Templates Template Ätemplate', ['Template', 'template']));
    }

    public function testLimit()
    {
        $this->crosslinks->options['limit'] = 1;

        $this->assertSame('<b>a</b> a <b>1</b> 1', $this->replace('a a 1 1', ['a', '1']));
    }

    public function testLinkValueIsUsedLiterally()
    {
        $this->crosslinks->options['limit'] = 1;

        $this->assertSame('<a href="?x=$1\\1">a</a>', $this->crosslinks->addCrosslinks('a', ['a' => '<a href="?x=$1\\1">a</a>']));
    }

    public function testLinkWithoutParameterRaisesNoDeprecation()
    {
        $link = $this->modx->newObject('CrosslinksLink');
        $link->fromArray(['text' => 'CrosslinksTestNoParameter', 'resource' => $this->modx->getOption('site_start'), 'parameter' => null]);
        $this->assertTrue($link->save());
        $this->modx->resource = $this->modx->newObject('modResource');

        $deprecations = [];
        set_error_handler(function ($errno, $errstr, $errfile) use (&$deprecations) {
            if (strpos($errfile, 'crosslinks') !== false) {
                $deprecations[] = $errstr;
            }
            return true;
        }, E_DEPRECATED);
        try {
            $this->crosslinks->options['sections'] = true;
            $links = $this->crosslinks->getLinks('Crosslinks.linkTpl');
            $this->crosslinks->addCrosslinks('CrosslinksTestNoParameter', $links);
        } finally {
            restore_error_handler();
            $link->remove();
            $this->modx->resource = null;
        }

        $this->assertSame([], $deprecations);
    }

    public function testNoLinkToAMissingResource()
    {
        $deleted = $this->modx->newObject('modResource');
        $deleted->fromArray(['pagetitle' => 'CrosslinksTest deleted', 'alias' => 'crosslinkstest-deleted', 'published' => true, 'deleted' => true]);
        $this->assertTrue($deleted->save());
        $unpublished = $this->modx->newObject('modResource');
        $unpublished->fromArray(['pagetitle' => 'CrosslinksTest unpublished', 'alias' => 'crosslinkstest-unpublished', 'published' => false]);
        $this->assertTrue($unpublished->save());
        $targets = [
            'CrosslinksTestExisting' => $this->modx->getOption('site_start'),
            'CrosslinksTestDeleted' => $deleted->get('id'),
            'CrosslinksTestUnpublished' => $unpublished->get('id'),
            'CrosslinksTestMissing' => 999999999,
        ];
        $links = [];
        foreach ($targets as $text => $id) {
            $link = $this->modx->newObject('CrosslinksLink');
            $link->fromArray(['text' => $text, 'resource' => $id]);
            $link->save();
            $links[] = $link;
        }
        $this->modx->resource = $this->modx->newObject('modResource');

        // With friendly URLs, a resource saved by the test would have no URL anyway
        $friendlyUrls = $this->modx->config['friendly_urls'];
        $this->modx->config['friendly_urls'] = false;

        try {
            $result = $this->crosslinks->getLinks('Crosslinks.linkTpl');
        } finally {
            $this->modx->config['friendly_urls'] = $friendlyUrls;
            foreach (array_merge($links, [$deleted, $unpublished]) as $object) {
                $object->remove();
            }
            $this->modx->resource = null;
        }

        $this->assertStringContainsString('class="crosslink"', $result['CrosslinksTestExisting']);
        $this->assertSame('CrosslinksTestDeleted', $result['CrosslinksTestDeleted']);
        $this->assertSame('CrosslinksTestMissing', $result['CrosslinksTestMissing']);
        $this->assertSame('CrosslinksTestUnpublished', $result['CrosslinksTestUnpublished']);
    }

    public function testDefaultChunk()
    {
        $tpl = $this->modx->config['crosslinks.tpl'] ?? null;
        unset($this->modx->config['crosslinks.tpl']);
        $crosslinks = new Crosslinks($this->modx);
        if ($tpl !== null) {
            $this->modx->config['crosslinks.tpl'] = $tpl;
        }

        $this->assertSame('Crosslinks.linkTpl', $crosslinks->getOption('tpl'));
    }

    public function testVersion()
    {
        $config = json_decode(file_get_contents(dirname(__DIR__, 3) . '/_build/config.json'), true);

        $this->assertSame($config['version'], $this->crosslinks->version);
    }

    public function providerEnabled()
    {
        return [
            'context with a space' => ['enabledContexts', 'mgr, web'],
            'template with a space' => ['enabledTemplates', '99, 5'],
        ];
    }

    /**
     * @dataProvider providerEnabled
     */
    public function testEnabledSettingsWithSpaces($key, $value)
    {
        $resource = $this->modx->newObject('modResource');
        $resource->set('template', 5);
        $resource->set('content', 'CrosslinksTestEnabled');
        $this->modx->resource = $resource;
        $link = $this->modx->newObject('CrosslinksLink');
        $link->fromArray(['text' => 'CrosslinksTestEnabled', 'resource' => $this->modx->getOption('site_start')]);
        $link->save();

        $this->crosslinks->options['enabledContexts'] = '';
        $this->crosslinks->options['enabledTemplates'] = '';
        $this->crosslinks->options[$key] = $value;
        $this->crosslinks->options['tpl'] = 'Crosslinks.linkTpl';
        $scriptProperties = [];
        $plugin = new \TreehillStudio\Crosslinks\Plugins\Events\OnLoadWebDocument($this->modx, $scriptProperties);
        $property = new ReflectionProperty($plugin, 'crosslinks');
        $property->setAccessible(true);
        $property->setValue($plugin, $this->crosslinks);
        try {
            $plugin->run();
        } finally {
            $link->remove();
            $this->modx->resource = null;
        }

        $this->assertStringContainsString('class="crosslink"', $resource->get('content'));
    }
}
