<?php

declare(strict_types=1);

namespace App\Middleware;

use Mezzio\Authentication\UserInterface;
use Mezzio\Flash\FlashMessageMiddleware;
use Mezzio\Flash\FlashMessagesInterface;
use Mezzio\Session\SessionInterface;
use Mezzio\Session\SessionMiddleware;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Give every template the flash messages of the request and the name of the
 * signed-in account, for the layout.
 */
class TemplateDefaultsMiddleware implements MiddlewareInterface
{
    public function __construct(private TemplateRendererInterface $renderer)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        /** @var FlashMessagesInterface|null $flash */
        $flash = $request->getAttribute(FlashMessageMiddleware::FLASH_ATTRIBUTE);
        /** @var SessionInterface|null $session */
        $session = $request->getAttribute(SessionMiddleware::SESSION_ATTRIBUTE);
        $user = $session && $session->has(UserInterface::class) ? $session->get(UserInterface::class) : null;
        $this->renderer->addDefaultParam(TemplateRendererInterface::TEMPLATE_ALL, 'flashMessages', $flash ? $flash->getFlashes() : []);
        $this->renderer->addDefaultParam(TemplateRendererInterface::TEMPLATE_ALL, 'identity', is_array($user) ? ($user['username'] ?? null) : null);

        return $handler->handle($request);
    }
}
