<?php
/**
 * Crosslinks
 *
 * Copyright 2018-2026 by Thomas Jakobi <office@treehillstudio.com>
 *
 * @package crosslinks
 * @subpackage classfile
 */

namespace TreehillStudio\Crosslinks;

use modX;

/**
 * Class Crosslinks
 */
class Crosslinks
{
    /**
     * A reference to the modX instance
     * @var modX $modx
     */
    public $modx;

    /**
     * The namespace
     * @var string $namespace
     */
    public $namespace = 'crosslinks';

    /**
     * The package name
     * @var string $packageName
     */
    public $packageName = 'Crosslinks';

    /**
     * The version
     * @var string $version
     */
    public $version = '1.3.1';

    /**
     * The class options
     * @var array $options
     */
    public $options = [];

    /**
     * Crosslinks constructor
     *
     * @param modX $modx A reference to the modX instance.
     * @param array $options An array of options. Optional.
     */
    public function __construct(modX &$modx, $options = [])
    {
        $this->modx =& $modx;

        $corePath = $this->getOption('core_path', $options, $this->modx->getOption('core_path', null, MODX_CORE_PATH) . 'components/' . $this->namespace . '/');
        $assetsPath = $this->getOption('assets_path', $options, $this->modx->getOption('assets_path', null, MODX_ASSETS_PATH) . 'components/' . $this->namespace . '/');
        $assetsUrl = $this->getOption('assets_url', $options, $this->modx->getOption('assets_url', null, MODX_ASSETS_URL) . 'components/' . $this->namespace . '/');
        $modxversion = $this->modx->getVersionData();

        // Load some default paths for easier management
        $this->options = array_merge([
            'namespace' => $this->namespace,
            'version' => $this->version,
            'corePath' => $corePath,
            'modelPath' => $corePath . 'model/',
            'vendorPath' => $corePath . 'vendor/',
            'chunksPath' => $corePath . 'elements/chunks/',
            'pagesPath' => $corePath . 'elements/pages/',
            'snippetsPath' => $corePath . 'elements/snippets/',
            'pluginsPath' => $corePath . 'elements/plugins/',
            'controllersPath' => $corePath . 'controllers/',
            'processorsPath' => $corePath . 'processors/',
            'templatesPath' => $corePath . 'templates/',
            'assetsPath' => $assetsPath,
            'assetsUrl' => $assetsUrl,
            'jsUrl' => $assetsUrl . 'js/',
            'cssUrl' => $assetsUrl . 'css/',
            'imagesUrl' => $assetsUrl . 'images/',
            'connectorUrl' => $assetsUrl . 'connector.php'
        ], $options);

        $lexicon = $this->modx->getService('lexicon', 'modLexicon');
        $lexicon->load($this->namespace . ':default');

        $this->packageName = $this->modx->lexicon('crosslinks');

        $this->modx->addPackage($this->namespace, $this->getOption('modelPath'));

        // Add default options
        $this->options = array_merge($this->options, [
            'debug' => (bool)$this->getOption('debug', $options, false),
            'modxversion' => $modxversion['version'],
            'disabledTags' => $this->getOption('disabledTags', $options, 'a,form,select'),
            'fullwords' => (bool)$this->getOption('fullwords', $options, true),
            'is_admin' => $this->modx->user && $this->modx->context && ($modx->hasPermission('settings') || $modx->hasPermission($this->namespace . '_settings')),
            'limit' => (int)$this->getOption('limit', $options, 0),
            'sections' => (bool)$this->getOption('sections', $options, false),
            'sectionsEnd' => $this->getOption('sectionsEnd', $options, '<!-- CrosslinksEnd -->'),
            'sectionsStart' => $this->getOption('sectionsStart', $options, '<!-- CrosslinksStart -->'),
            'tpl' => $this->getOption('tpl', $options, 'Crosslinks.linkTpl'),
            'enabledContexts' => $this->getOption('enabledContexts', $options, ''),
            'enabledTemplates' => $this->getOption('enabledTemplates', $options, ''),
        ]);
    }

    /**
     * Get a local configuration option or a namespaced system setting by key.
     *
     * @param string $key The option key to search for.
     * @param array $options An array of options that override local options.
     * @param mixed $default The default value returned if the option is not found locally or as a
     * namespaced system setting; by default this value is null.
     * @return mixed The option value or the default value specified.
     */
    public function getOption($key, $options = [], $default = null)
    {
        $option = $default;
        if (!empty($key) && is_string($key)) {
            if ($options != null && array_key_exists($key, $options)) {
                $option = $options[$key];
            } elseif (array_key_exists($key, $this->options)) {
                $option = $this->options[$key];
            } elseif (array_key_exists("$this->namespace.$key", $this->modx->config)) {
                $option = $this->modx->getOption("$this->namespace.$key");
            }
        }
        return $option;
    }

    /**
     * Get the Crosslinks links
     *
     * @return array
     */
    public function getLinks($chunkName)
    {
        /** @var CrosslinksLink[] $links */
        $links = $this->modx->getCollection('CrosslinksLink');
        $resources = $this->getLinkableResources($links);
        $result = [];
        foreach ($links as $link) {
            $url = '';
            if ($link->get('resource') !== $this->modx->resource->get('id') && isset($resources[$link->get('resource')])) {
                $url = $this->modx->makeUrl($link->get('resource'), '', json_decode((string)$link->get('parameter'), true));
            }
            // The link text stays plain text, if there is nothing to link to
            if ($url !== '') {
                $result[$link->get('text')] = $this->modx->getChunk($chunkName, [
                    'text' => $link->get('text'),
                    'link' => $url,
                    'resource' => $link->get('resource'),
                    'parameter' => $link->get('parameter')
                ]);
            } else {
                $result[$link->get('text')] = $link->get('text');
            }
        }
        return $result;
    }

    /**
     * Get the IDs of the linked resources, that exist, are published and are not deleted
     *
     * @param CrosslinksLink[] $links
     * @return array The resource IDs as array keys
     */
    private function getLinkableResources(array $links)
    {
        $ids = [];
        foreach ($links as $link) {
            $ids[] = (int)$link->get('resource');
        }
        if (!$ids) {
            return [];
        }

        $c = $this->modx->newQuery('modResource');
        $c->select($this->modx->getSelectColumns('modResource', 'modResource', '', ['id']));
        $c->where([
            'id:IN' => array_unique($ids),
            'published' => true,
            'deleted' => false
        ]);
        $c->prepare();
        $c->stmt->execute();

        return array_flip($c->stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Create links in the text
     *
     * @param string $text
     * @param array $links
     * @return string
     */
    public function addCrosslinks($text, $links)
    {
        $sectionsStart = (string)$this->getOption('sectionsStart');
        $sectionsEnd = (string)$this->getOption('sectionsEnd');

        // Enable section markers
        $enableSections = $this->getOption('sections', null, false);
        if ($enableSections) {
            $splitEx = '~(' . preg_quote($sectionsStart, '~') . '.*?' . preg_quote($sectionsEnd, '~') . ')~isu';
            $sections = preg_split($splitEx, $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
        } else {
            $sections = [$text];
        }

        // Only search for the link texts contained in the text, to keep the pattern small
        $words = [];
        foreach (array_keys($links) as $word) {
            $word = (string)$word;
            if ($word !== '' && strpos($text, $word) !== false) {
                $words[] = $word;
            }
        }

        if ($words) {
            $pattern = $this->getLinkPattern($words);
            $limit = (int)$this->getOption('limit');
            $counts = [];
            // All link texts are replaced in one pass, so an inserted link is never searched again
            $replace = function ($matches) use ($links, $limit, &$counts) {
                $word = $matches[0];
                $counts[$word] = isset($counts[$word]) ? $counts[$word] + 1 : 1;
                return ($limit && $counts[$word] > $limit) ? $word : $links[$word];
            };
            foreach ($sections as &$section) {
                if ($enableSections && ($sectionsStart === '' || strpos($section, $sectionsStart) !== 0)) {
                    continue;
                }
                $result = preg_replace_callback($pattern, $replace, $section);
                if ($result === null) {
                    $this->modx->log(modX::LOG_LEVEL_ERROR, 'The links could not be created. PCRE error ' . preg_last_error(), '', 'Crosslinks');
                } else {
                    $section = $result;
                }
            }
            unset($section);
        }
        $text = implode('', $sections);

        // Remove remaining section markers
        return str_replace([$sectionsStart, $sectionsEnd], '', $text);
    }

    /**
     * Get the regular expression, that matches the link texts outside of MODX tags, HTML tags,
     * HTML comments and the content of disabled HTML tags
     *
     * @param array $words
     * @return string
     */
    private function getLinkPattern(array $words)
    {
        // The longest link text wins, if more than one link text starts at the same position
        usort($words, function ($a, $b) {
            return strlen($b) - strlen($a);
        });
        $fullwords = $this->getOption('fullwords', null, true);
        $words = array_map(function ($word) use ($fullwords) {
            $quoted = preg_quote($word, '~');
            // \b would not match before or after a link text starting or ending with a non word character
            return $fullwords ? '(?<!\w)' . $quoted . '(?!\w)' : $quoted;
        }, $words);

        // The content of these tags is never replaced
        $disabledTags = array_filter(array_map('trim', explode(',', (string)$this->getOption('disabledTags'))), 'strlen');
        $disabledTags = array_unique(array_merge($disabledTags, ['script', 'style', 'textarea']));
        $disabledTags = implode('|', array_map(function ($tag) {
            return preg_quote($tag, '~');
        }, $disabledTags));

        // MODX tags can be nested and can be used inside HTML tags
        $define = '(?(DEFINE)' .
            '(?<modx>\[\[(?:[^\[\]]++|(?&modx)|\[(?!\[)|\](?!\]))*+\]\])' .
            '(?<attributes>(?:[^"\'<>\[]++|"(?:[^"\[]++|(?&modx)|\[)*+"|\'(?:[^\'\[]++|(?&modx)|\[)*+\'|(?&modx)|\[)*+)' .
            ')';
        $protected = '(?&modx)' .
            '|<!--(?:[^-]++|-(?!->))*+-->' .
            '|(?i:<(?<tag>' . $disabledTags . ')(?![\w-])(?&attributes)>(?:[^<]++|<(?!/\k<tag>\s*>))*+</\k<tag>\s*>)' .
            '|</?[a-zA-Z!](?&attributes)>';

        return '~' . $define . '(?:' . $protected . ')(*SKIP)(*F)|(?:' . implode('|', $words) . ')~su';
    }

    /**
     * Get the options used by the manager scripts, so that no server paths are output in the manager
     *
     * @param array|null $options Options to filter instead of the class options
     * @return array
     */
    public function getManagerOptions(?array $options = null): array
    {
        return array_intersect_key($options ?? $this->options, array_flip([
            'assetsUrl',
            'connectorUrl',
            'debug',
            'is_admin',
            'modxversion',
            'version',
        ]));
    }
}
