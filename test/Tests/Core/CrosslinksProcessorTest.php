<?php
/**
 * Crosslinks Processor Tests
 *
 * @package crosslinks
 * @subpackage test
 */

class CrosslinksProcessorTest extends CrosslinksTestCase
{
    const PREFIX = 'CrosslinksTest ';

    public function tearDown(): void
    {
        foreach ($this->modx->getCollection('CrosslinksLink', ['text:LIKE' => self::PREFIX . '%']) as $link) {
            $link->remove();
        }

        parent::tearDown();
    }

    private function runProcessor($action, array $properties)
    {
        // Field errors of a previous processor call would be kept
        $this->modx->error->reset();

        return $this->modx->runProcessor('mgr/link/' . $action, $properties, [
            'processors_path' => $this->crosslinks->getOption('processorsPath')
        ]);
    }

    private function createLink($text)
    {
        $response = $this->runProcessor('create', ['text' => self::PREFIX . $text, 'resource' => 1]);
        $this->assertFalse($response->isError(), json_encode($response->getResponse()));

        return (int)$response->getObject()['id'];
    }

    private function cacheResource()
    {
        $options = [xPDO::OPT_CACHE_KEY => $this->modx->getOption('cache_resource_key', null, 'resource')];
        $data = ['cached'];
        $this->modx->cacheManager->set('web/resources/crosslinkstest', $data, 0, $options);
        $this->assertNotEmpty($this->modx->cacheManager->get('web/resources/crosslinkstest', $options));

        return function () use ($options) {
            return $this->modx->cacheManager->get('web/resources/crosslinkstest', $options);
        };
    }

    public function testNoDuplicateLinkTextOnUpdate()
    {
        $this->createLink('First');
        $id = $this->createLink('Second');

        $response = $this->runProcessor('update', ['id' => $id, 'text' => self::PREFIX . 'First', 'resource' => 1]);
        $this->assertTrue($response->isError());

        $response = $this->runProcessor('updatefromgrid', [
            'data' => json_encode(['id' => $id, 'text' => self::PREFIX . 'First', 'resource' => 1])
        ]);
        $this->assertTrue($response->isError());

        $response = $this->runProcessor('update', ['id' => $id, 'text' => self::PREFIX . 'Second', 'resource' => 1]);
        $this->assertFalse($response->isError(), json_encode($response->getResponse()));
    }

    public function testMissingResourceInTheGrid()
    {
        foreach (['Missing' => 999999999, 'Existing' => $this->modx->getOption('site_start')] as $name => $resource) {
            $link = $this->modx->newObject('CrosslinksLink');
            $link->fromArray(['text' => self::PREFIX . $name, 'resource' => $resource]);
            $link->save();
        }

        $response = $this->runProcessor('getlist', ['query' => self::PREFIX, 'sort' => 'text']);
        $rows = json_decode($response->getResponse(), true)['results'];
        $pagetitles = array_column($rows, 'pagetitle', 'text');
        $resource = $this->modx->getObject('modResource', $this->modx->getOption('site_start'));

        $this->assertSame($this->modx->lexicon('crosslinks.link_resource_missing', ['id' => 999999999]), $pagetitles[self::PREFIX . 'Missing']);
        $this->assertNotSame('crosslinks.link_resource_missing', $pagetitles[self::PREFIX . 'Missing']);
        $this->assertSame($resource->get('pagetitle') . ' (' . $resource->get('id') . ')', $pagetitles[self::PREFIX . 'Existing']);
    }

    public function testResourceCacheIsCleared()
    {
        $cached = $this->cacheResource();
        $id = $this->createLink('Cache');
        $this->assertEmpty($cached(), 'create');

        $cached = $this->cacheResource();
        $this->runProcessor('update', ['id' => $id, 'text' => self::PREFIX . 'Cache 2', 'resource' => 1]);
        $this->assertEmpty($cached(), 'update');

        $cached = $this->cacheResource();
        $this->runProcessor('remove', ['id' => $id]);
        $this->assertEmpty($cached(), 'remove');
    }
}
