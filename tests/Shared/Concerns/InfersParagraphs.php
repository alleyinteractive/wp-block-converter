<?php

/**
 * Trait InfersParagraphs
 */

namespace Alley\WP\BlockConverter\Tests\Shared\Concerns;

use Alley\WP\BlockConverter\Block;
use Alley\WP\BlockConverter\BlockConverter;
use Dom\Node;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Paragraph inference from top-level runs of text and inline elements —
 * pure PHP, so shared between the WordPress and standalone suites.
 *
 * Macros registered here are flushed by SupportsMacros::tearDown(), which is
 * mixed into every class that uses this trait.
 */
trait InfersParagraphs
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function handWrittenParagraphProvider(): array
    {
        return [
            'double br splits' => ['<p>a<br><br>b</p>', self::paragraph('a')."\n\n".self::paragraph('b')],
            'double br with space between' => ['<p>a<br> <br>b</p>', self::paragraph('a')."\n\n".self::paragraph('b')],
            'single br is kept' => ['<p>a<br>b</p>', self::paragraph('a<br>b')],
            'blank line is not a boundary' => ["<p>a\n\nb</p>", self::paragraph('a b')],
            'single newline collapses' => ["<p>a\nb</p>", self::paragraph('a b')],
            'class is kept on every piece' => [
                '<p class="intro">a<br><br>b</p>',
                "<!-- wp:paragraph -->\n<p class=\"intro\">a</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p class=\"intro\">b</p>\n<!-- /wp:paragraph -->",
            ],
            'newline then double br' => ["<p>a\nb<br><br>c</p>", self::paragraph('a b')."\n\n".self::paragraph('c')],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function inferredParagraphProvider(): array
    {
        return [
            'blank line splits' => ["one\n\ntwo", self::paragraph('one')."\n\n".self::paragraph('two')],
            'three newlines act as two' => ["one\n\n\n\ntwo", self::paragraph('one')."\n\n".self::paragraph('two')],
            'crlf is newline' => ["one\r\n\r\ntwo", self::paragraph('one')."\n\n".self::paragraph('two')],
            'blank line with spaces' => ["one\n  \ntwo", self::paragraph('one')."\n\n".self::paragraph('two')],
            'single newline becomes br' => ["one\ntwo", self::paragraph('one<br>two')],
            'newline after br is absorbed' => ["a<br>\nb", self::paragraph('a<br>b')],
            'newline before br is absorbed' => ["a\n<br>b", self::paragraph('a<br>b')],
            'newline between inline elements' => ["<b>a</b>\n<i>b</i>", self::paragraph('<strong>a</strong><br><em>b</em>')],
            'leading and trailing newline dropped' => ["\nabc\n", self::paragraph('abc')],
            'newline with spaces is one br' => ["a \t\n  b", self::paragraph('a<br>b')],
            'newline inside hand-written p collapses' => ["<p>a\nb</p>", self::paragraph('a b')],
            'bare text is kept' => ['some text', self::paragraph('some text')],
            'inline element and text merge' => [
                '<strong>Note:</strong> some text',
                self::paragraph('<strong>Note:</strong> some text'),
            ],
            'adjacent inline elements merge' => [
                '<a href="/x">x</a><a href="/y">y</a>',
                self::paragraph('<a href="/x">x</a><a href="/y">y</a>'),
            ],
            'newlines split by a comment are a boundary' => ["a\n<!-- x -->\nb", self::paragraph('a')."\n\n".self::paragraph('b')],
            'comment does not end run' => ['foo<!-- x -->bar', self::paragraph('foobar')],
            'double br splits' => ['a<br><br>b', self::paragraph('a')."\n\n".self::paragraph('b')],
            'br with space is one boundary' => ['a<br> <br>b', self::paragraph('a')."\n\n".self::paragraph('b')],
            'br with newline is one boundary' => ["a<br>\n<br>b", self::paragraph('a')."\n\n".self::paragraph('b')],
            'three brs are one boundary' => ['a<br><br><br>b', self::paragraph('a')."\n\n".self::paragraph('b')],
            'leading and trailing brs trimmed' => ['<br><br>a<br>', self::paragraph('a')],
            'only breaks produce nothing' => ["<br><br>\n<br>", ''],
            'nested double br left alone' => ['<em>a<br><br>b</em>', self::paragraph('<em>a<br><br>b</em>')],
            'whitespace only produces nothing' => ["\n\n  \n", ''],
            'text around heading' => [
                "before\n<h2>Title</h2>\nafter",
                self::paragraph('before')."\n\n<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">Title</h2>\n<!-- /wp:heading -->\n\n".self::paragraph('after'),
            ],
            'container contents unchanged' => [
                "<blockquote>a\n\nb</blockquote>",
                "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\">a b</blockquote>\n<!-- /wp:quote -->",
            ],
        ];
    }

    #[DataProvider('handWrittenParagraphProvider')]
    public function testHandWrittenParagraphSplitsOnDoubleBr(string $html, string $expected): void
    {
        $this->assertSame($expected, (new BlockConverter($html))->convert());
    }

    public function testHandWrittenParagraphStaysWhole(): void
    {
        $html = '<p>a<br><br>b</p>';
        $converted = (new BlockConverter($html, inferParagraphs: false))->convert();

        $this->assertSame(1, substr_count($converted, '<!-- wp:paragraph -->'));
        $this->assertStringContainsString('a<br><br>b', $converted);
    }

    public function testInferParagraphsDisabledRestoresPreviousBehavior(): void
    {
        $this->assertSame('', (new BlockConverter("one\n\ntwo", inferParagraphs: false))->convert());

        $converted = (new BlockConverter('<strong>Note:</strong> text', inferParagraphs: false))->convert();

        $this->assertStringContainsString('<strong>Note:</strong>', $converted);
        $this->assertStringNotContainsString('text', $converted);
    }

    public function testInferParagraphsIsLastConstructorArgumentAndDefaultsOn(): void
    {
        $parameters = (new \ReflectionClass(BlockConverter::class))->getConstructor()?->getParameters() ?? [];
        $last = end($parameters);

        $this->assertNotFalse($last);
        $this->assertSame('inferParagraphs', $last->getName());
        $this->assertTrue($last->getDefaultValue());
    }

    #[DataProvider('inferredParagraphProvider')]
    public function testInferredParagraphs(string $html, string $expected): void
    {
        $this->assertSame($expected, (new BlockConverter($html))->convert());
    }

    public function testInferredParagraphWithOnlyEmbedUrlBecomesEmbed(): void
    {
        $converted = (new BlockConverter("intro\n\nhttps://www.youtube.com/watch?v=abc123\n\noutro"))->convert();

        $this->assertStringContainsString('<!-- wp:embed', $converted);
        $this->assertSame(2, substr_count($converted, '<!-- wp:paragraph -->'));
    }

    public function testListAndImageEndRun(): void
    {
        $converted = (new BlockConverter("a\n<ul><li>x</li></ul>\nb\n<img src=\"https://example.com/a.png\" alt=\"\">\nc"))->convert();

        $this->assertSame(3, substr_count($converted, '<!-- wp:paragraph -->'));
        $this->assertStringContainsString('<!-- wp:list -->', $converted);
        $this->assertStringContainsString('<!-- wp:image', $converted);
    }

    public function testMacroOnInlineTagEndsRunAndOwnsElement(): void
    {
        BlockConverter::macro('a', fn (Node $node): Block => new Block(blockName: 'custom/link', content: 'LINK'));

        $converted = (new BlockConverter('before <a href="/x">x</a> after'))->convert();

        $this->assertStringContainsString('<!-- wp:custom/link -->', $converted);
        $this->assertSame(2, substr_count($converted, '<!-- wp:paragraph -->'));
    }

    public function testParagraphMacroAndOnBlockSeeInferredParagraphs(): void
    {
        $seen = [];

        $converter = new BlockConverter(
            "one\n\ntwo",
            onBlock: function (?Block $block, Node $node) use (&$seen): ?Block {
                $seen[] = strtolower($node->nodeName);

                return $block;
            },
        );

        $converter->convert();

        $this->assertSame(['p', 'p'], $seen);

        BlockConverter::macro('p', fn (Node $node): Block => new Block(blockName: 'custom/p', content: 'X'));

        $this->assertSame(
            2,
            substr_count((new BlockConverter("one\n\ntwo"))->convert(), '<!-- wp:custom/p -->'),
        );
    }

    public function testSplitParagraphKeepsIdOnFirstPieceOnly(): void
    {
        $converted = (new BlockConverter('<p id="x">a<br><br>b</p>'))->convert();

        $this->assertSame(1, substr_count($converted, 'id="x"'));
        $this->assertSame(2, substr_count($converted, '<!-- wp:paragraph'));
    }

    /**
     * The serialized paragraph block expected for $text.
     */
    protected static function paragraph(string $text): string
    {
        return "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->";
    }
}
