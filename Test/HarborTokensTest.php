<?php

require_once 'tests/units/Base.php';

use Kanboard\Core\Http\Request;
use Kanboard\Plugin\Bigboard\Plugin;
use KanboardTests\units\Base;

class HarborTokensTest extends Base
{
    private const KIT_TOKENS = ['border', 'foreground', 'card', 'secondary', 'highlight', 'muted-foreground'];

    public function testOwnCssHexOnlyAsTokenFallbacks(): void
    {
        $tokenFile = PLUGINS_DIR.'/Harbor/Assets/css/tokens.css';
        if (is_readable($tokenFile)) {
            $tokens = self::stripComments(file_get_contents($tokenFile));
            foreach (self::KIT_TOKENS as $token) {
                $this->assertMatchesRegularExpression('~--'.preg_quote($token, '~').'\s*:~', $tokens);
            }
        }

        $css = self::stripComments(file_get_contents(__DIR__.'/../Asset/css/bigboard.css'));
        $kitTokens = implode('|', self::KIT_TOKENS);
        $outsideVar = preg_replace('~var\(\s*--(?:'.$kitTokens.')\s*,[^()]*(?:\([^()]*\)[^()]*)*\)~', 'var()', $css);

        $this->assertDoesNotMatchRegularExpression('~#[0-9a-f]{3,8}\b|\b(?:rgba?|hsla?|oklch)\(~i', $outsideVar);
    }

    public function testTemplatesHaveNoStaticStyle(): void
    {
        $root = __DIR__.'/../Template';
        $templates = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
        $violations = [];
        foreach ($templates as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            foreach (file($file->getPathname()) as $line => $source) {
                preg_match_all('~\bstyle="(?!\s*--[\w-]+:\s*<\?=)~i', $source, $matches);
                foreach ($matches[0] as $_) {
                    $violations[] = substr($file->getPathname(), strlen($root) + 1).':'.($line + 1);
                }
            }
        }

        $this->assertSame([], $violations, count($violations).' static styles');
    }

    public function testKitModulesRequestBoardOnBigboard(): void
    {
        (new Plugin($this->container))->initialize();

        $this->assertSame(['board'], $this->modules('Bigboard', 'Bigboard'));
        $this->assertSame([], $this->modules('BoardAjaxController', 'Bigboard'));
        $this->assertSame([], $this->modules('DashboardController', null));
        $this->assertSame([], $this->modules('Bigboard', 'OtherPlugin'));
    }

    public function testTaskModeSwitcherPutsTheAvailableActionFirst(): void
    {
        foreach ([false => 'collapseAll', true => 'expandAll'] as $collapsed => $action) {
            $html = $this->container['template']->render('bigboard:board/switcher', [
                'bigboarddisplaymode' => (bool) $collapsed,
            ]);
            $document = \Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR);
            $modes = $document->querySelectorAll('.filter-display-mode');

            // Core's keyboard shortcut uses the first link before either span has an inline display value.
            $this->assertCount(2, $modes);
            $this->assertFalse($modes[0]->hasAttribute('hidden'));
            $this->assertTrue($modes[1]->hasAttribute('hidden'));
            $this->assertStringContainsString('action='.$action, $modes[0]->querySelector('a')->getAttribute('href'));
        }
    }

    private static function stripComments(string $css): string
    {
        return preg_replace('~/\*.*?\*/~s', '', $css);
    }

    private function modules(string $controller, ?string $plugin): array
    {
        unset($this->container['request']);
        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'GET'],
            ['controller' => $controller, 'plugin' => $plugin],
            [],
            [],
            []
        );
        $router = $this->container['router'];
        $router->dispatch();

        $requested = [];
        $this->container['hook']->merge('kit:modules', $requested, [$router->getController(), $router->getPlugin() ?: null]);

        return $requested;
    }
}
