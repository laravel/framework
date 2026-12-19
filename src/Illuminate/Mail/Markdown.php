<?php

namespace Illuminate\Mail;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\EncodedHtmlString;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use TijsVerkoyen\CssToInlineStyles\CssToInlineStyles;

use function is_array;
use function is_null;
use function is_scalar;

class Markdown
{
    /**
     * The view factory implementation.
     *
     * @var \Illuminate\Contracts\View\Factory
     */
    protected $view;

    /**
     * The current theme being used when generating emails.
     *
     * @var string
     */
    protected $theme = 'default';

    /**
     * The registered component paths.
     *
     * @var array
     */
    protected $componentPaths = [];

    /**
     * Indicates if secure encoding should be enabled.
     *
     * @var bool
     */
    protected static $withSecuredEncoding = false;

    /**
     * The registered CommonMark extensions.
     *
     * @var array<int, class-string<\League\CommonMark\Extension\ExtensionInterface>>
     */
    protected static $extensions = [];

    /**
     * The cached markdown converters.
     *
     * @var array<string, \League\CommonMark\MarkdownConverter>
     */
    protected static $converters = [];

    /**
     * Create a new Markdown renderer instance.
     */
    public function __construct(ViewFactory $view, array $options = [])
    {
        $this->view = $view;
        $this->theme = $options['theme'] ?? 'default';
        $this->loadComponentsFrom($options['paths'] ?? []);

        static::$extensions = $options['extensions'] ?? [];
    }

    /**
     * Render the Markdown template into HTML.
     *
     * @param  string  $view
     * @param  \TijsVerkoyen\CssToInlineStyles\CssToInlineStyles|null  $inliner
     * @return \Illuminate\Support\HtmlString
     */
    public function render($view, array $data = [], $inliner = null)
    {
        $this->view->flushFinderCache();

        $bladeCompiler = $this->view
            ->getEngineResolver()
            ->resolve('blade')
            ->getCompiler();

        $contents = $bladeCompiler->usingEchoFormat(
            'new \Illuminate\Support\EncodedHtmlString(%s)',
            function () use ($view, $data) {
                if (static::$withSecuredEncoding === true) {
                    EncodedHtmlString::encodeUsing(function ($value, $doubleEncode) {
                        $replacements = [
                            '\\' => '\\\\',
                            '[' => '\[',
                            ']' => '\]',
                        ];

                        return strtr(EncodedHtmlString::convert($value, doubleEncode: $doubleEncode), $replacements);
                    });
                }

                try {
                    $contents = $this->view->replaceNamespace(
                        'mail', $this->htmlComponentPaths()
                    )->make($view, $data)->render();
                } finally {
                    EncodedHtmlString::flushState();
                }

                return $contents;
            }
        );

        if ($this->view->exists($customTheme = Str::start($this->theme, 'mail.'))) {
            $theme = $customTheme;
        } else {
            $theme = str_contains($this->theme, '::')
                ? $this->theme
                : 'mail::themes.'.$this->theme;
        }

        $contents = static::$withSecuredEncoding === true
            ? strtr($contents, ['\\\\' => '\\', '\[' => '[', '\]' => ']'])
            : str_replace('\[', '[', $contents);

        return new HtmlString(($inliner ?: new CssToInlineStyles)->convert(
            $contents, $this->view->make($theme, $data)->render()
        ));
    }

    /**
     * Render the Markdown template into text.
     *
     * @param  string  $view
     * @return \Illuminate\Support\HtmlString
     */
    public function renderText($view, array $data = [])
    {
        $this->view->flushFinderCache();

        $contents = $this->view->replaceNamespace(
            'mail', $this->textComponentPaths()
        )->make($view, $data)->render();

        return new HtmlString(
            html_entity_decode(preg_replace("/[\r\n]{2,}/", "\n\n", $contents), ENT_QUOTES, 'UTF-8')
        );
    }

    /**
     * Parse the given Markdown text into HTML.
     *
     * @param  string  $text
     * @return \Illuminate\Support\HtmlString
     */
    public static function parse($text, bool $encoded = false)
    {
        if ($encoded === false) {
            return new HtmlString(static::converter()->convert($text)->getContent());
        }

        if (static::$withSecuredEncoding === true || $encoded) {
            EncodedHtmlString::encodeUsing(function ($value) {
                $replacements = [
                    '\\' => '\\\\',
                    '[' => '\[',
                    '<' => '\<',
                ];

                $html = strtr($value, $replacements);

                return static::converter([
                    'html_input' => 'escape',
                ])->convert($html)->getContent();
            });
        }

        $html = '';

        try {
            $html = static::converter()->convert($text)->getContent();
        } finally {
            EncodedHtmlString::flushState();
        }

        return new HtmlString($html);
    }

    /**
     * Get a Markdown converter instance.
     *
     * @internal
     *
     * @param  array<string, mixed>  $config
     * @return \League\CommonMark\MarkdownConverter
     */
    public static function converter(array $config = [])
    {
        $cacheKey = static::converterCacheKey($config);

        if ($cacheKey !== null && isset(static::$converters[$cacheKey])) {
            return static::$converters[$cacheKey];
        }

        $environment = new Environment(array_merge([
            'allow_unsafe_links' => false,
        ], $config));

        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new TableExtension);

        foreach (static::$extensions as $extensionClass) {
            $environment->addExtension(new $extensionClass);
        }

        $converter = new MarkdownConverter($environment);

        if ($cacheKey !== null) {
            static::$converters[$cacheKey] = $converter;
        }

        return $converter;
    }

    /**
     * Get a cache key for the given converter configuration.
     *
     * Configs containing non-scalar values are intentionally left uncached.
     */
    protected static function converterCacheKey(array $config): ?string
    {
        if (! static::configIsCacheable($config)) {
            return null;
        }

        return serialize([$config, static::$extensions]);
    }

    /**
     * Determine if the given converter config contains only scalar values.
     */
    protected static function configIsCacheable(array $config): bool
    {
        foreach ($config as $value) {
            if (is_array($value)) {
                if (! static::configIsCacheable($value)) {
                    return false;
                }
            } elseif (! is_scalar($value) && ! is_null($value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get the HTML component paths.
     *
     * @return array
     */
    public function htmlComponentPaths()
    {
        return array_map(function ($path): string {
            return $path.'/html';
        }, $this->componentPaths());
    }

    /**
     * Get the text component paths.
     *
     * @return array
     */
    public function textComponentPaths()
    {
        return array_map(function ($path): string {
            return $path.'/text';
        }, $this->componentPaths());
    }

    /**
     * Get the component paths.
     *
     * @return array
     */
    protected function componentPaths()
    {
        return array_unique(array_merge($this->componentPaths, [
            __DIR__.'/resources/views',
        ]));
    }

    /**
     * Register new mail component paths.
     *
     * @return void
     */
    public function loadComponentsFrom(array $paths = [])
    {
        $this->componentPaths = $paths;
    }

    /**
     * Set the default theme to be used.
     *
     * @param  string  $theme
     * @return $this
     */
    public function theme($theme)
    {
        $this->theme = $theme;

        return $this;
    }

    /**
     * Get the theme currently being used by the renderer.
     *
     * @return string
     */
    public function getTheme()
    {
        return $this->theme;
    }

    /**
     * Enable secured encoding when parsing Markdown.
     *
     * @return void
     */
    public static function withSecuredEncoding()
    {
        static::$withSecuredEncoding = true;
    }

    /**
     * Disable secured encoding when parsing Markdown.
     *
     * @return void
     */
    public static function withoutSecuredEncoding()
    {
        static::$withSecuredEncoding = false;
    }

    /**
     * Flush the class's global state.
     *
     * @return void
     */
    public static function flushState()
    {
        static::$withSecuredEncoding = false;
        static::$extensions = [];
        static::$converters = [];
    }
}
