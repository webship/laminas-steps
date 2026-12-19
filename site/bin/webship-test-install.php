<?php

/**
 * Wire the test app of webship/laminas-steps into a new app made from the
 * official skeleton, with the laminas-view templates the skeleton's installer
 * offers: the session, flash messages and security tokens in the pipeline,
 * the routes of the test app, its config providers, and the layout's links
 * and messages. Each change looks for the text it changes and fails loudly
 * when that text is not there (a skeleton that changed).
 */

declare(strict_types=1);

chdir(dirname(__DIR__));

function patch(string $file, string $needle, string $replacement): void
{
    $text = (string) file_get_contents($file);
    if (str_contains($text, $replacement)) {
        return;
    }
    if (! str_contains($text, $needle)) {
        fwrite(STDERR, "webship-test-install: {$file} does not hold the text to change:\n{$needle}\n");
        exit(1);
    }
    $at = strpos($text, $needle);
    file_put_contents($file, substr_replace($text, $replacement, $at, strlen($needle)));
}

// The pipeline: the session, then its flash messages and security tokens, then the layout's defaults.
patch(
    'config/pipeline.php',
    '$app->pipe(ServerUrlMiddleware::class);',
    '$app->pipe(ServerUrlMiddleware::class);' . "\n"
    . '    $app->pipe(\Mezzio\Session\SessionMiddleware::class);' . "\n"
    . '    $app->pipe(\Mezzio\Flash\FlashMessageMiddleware::class);' . "\n"
    . '    $app->pipe(\Mezzio\Csrf\CsrfMiddleware::class);' . "\n"
    . '    $app->pipe(\App\Middleware\TemplateDefaultsMiddleware::class);'
);

// The routes of the test app.
patch(
    'config/routes.php',
    "\$app->get('/api/ping', PingHandler::class, 'api.ping');",
    "\$app->get('/api/ping', PingHandler::class, 'api.ping');\n    (require __DIR__ . '/webship-test-routes.php')(\$app);"
);

// The config providers of the packages the test app uses (the component installer adds them in an
// interactive install; a scripted one is told here).
$providers = [
    '\Laminas\Db\ConfigProvider::class',
    '\Laminas\Form\ConfigProvider::class',
    '\Laminas\InputFilter\ConfigProvider::class',
    '\Laminas\Filter\ConfigProvider::class',
    '\Laminas\Validator\ConfigProvider::class',
    '\Laminas\Hydrator\ConfigProvider::class',
    '\Laminas\Paginator\ConfigProvider::class',
    '\Mezzio\LaminasView\ConfigProvider::class',
    '\Mezzio\Session\ConfigProvider::class',
    '\Mezzio\Session\Ext\ConfigProvider::class',
    '\Mezzio\Flash\ConfigProvider::class',
    '\Mezzio\Csrf\ConfigProvider::class',
    '\Mezzio\Authentication\ConfigProvider::class',
    '\Mezzio\Authentication\Session\ConfigProvider::class',
    '\Mezzio\Authorization\ConfigProvider::class',
    '\Mezzio\Authorization\Rbac\ConfigProvider::class',
];
$config = (string) file_get_contents('config/config.php');
$missing = array_filter($providers, static fn (string $p): bool => ! str_contains($config, ltrim(str_replace('::class', '', $p), '\\')));
if ($missing) {
    patch('config/config.php', '$aggregator = new ConfigAggregator([', "\$aggregator = new ConfigAggregator([\n    " . implode(",\n    ", $missing) . ',');
}

// The layout: the links of the session and the flash messages above the content.
patch(
    'templates/layout/default.phtml',
    "                                Ping Test\n                            </a>\n                        </li>\n                    </ul>",
    "                                Ping Test\n                            </a>\n                        </li>\n                    </ul>\n"
    . "                    <ul class=\"navbar-nav\">\n"
    . "                        <?php if (\$this->identity) : ?>\n"
    . "                            <li class=\"nav-item\"><a href=\"<?=\$this->url('album')?>\" class=\"nav-link\">Albums</a></li>\n"
    . "                            <li class=\"nav-item\"><a href=\"<?=\$this->url('account')?>\" class=\"nav-link\"><?=\$this->escapeHtml(\$this->identity)?></a></li>\n"
    . "                            <li class=\"nav-item\"><a href=\"<?=\$this->url('logout')?>\" class=\"nav-link\">Log out</a></li>\n"
    . "                        <?php else : ?>\n"
    . "                            <li class=\"nav-item\"><a href=\"<?=\$this->url('login')?>\" class=\"nav-link\">Log in</a></li>\n"
    . "                        <?php endif; ?>\n"
    . "                    </ul>"
);
patch(
    'templates/layout/default.phtml',
    '<?=$this->content?>',
    "<?php foreach ((array) (\$this->flashMessages ?? []) as \$kind => \$message) : ?>\n"
    . "            <div class=\"alert alert-<?=\$kind === 'error' ? 'danger' : \$this->escapeHtmlAttr((string) \$kind)?>\" role=\"<?=\$kind === 'error' ? 'alert' : 'status'?>\"><?=\$this->escapeHtml((string) \$message)?></div>\n"
    . "            <?php endforeach; ?>\n"
    . "            <?=\$this->content?>"
);

echo "The test app is wired in.\n";
