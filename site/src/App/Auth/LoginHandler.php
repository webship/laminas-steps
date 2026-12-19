<?php

declare(strict_types=1);

namespace App\Auth;

use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\Response\RedirectResponse;
use Mezzio\Authentication\Session\PhpSession;
use Mezzio\Authentication\UserInterface;
use Mezzio\Csrf\CsrfGuardInterface;
use Mezzio\Csrf\CsrfMiddleware;
use Mezzio\Session\SessionInterface;
use Mezzio\Session\SessionMiddleware;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * The login page, after the login handler of the session authentication's
 * documentation: the form, the attempt, and the page a visitor was sent here
 * from. A signed-in account is sent on to its account page.
 */
class LoginHandler implements RequestHandlerInterface
{
    private const REDIRECT_ATTRIBUTE = 'authentication:redirect';

    public function __construct(private TemplateRendererInterface $renderer, private PhpSession $adapter)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        /** @var SessionInterface $session */
        $session = $request->getAttribute(SessionMiddleware::SESSION_ATTRIBUTE);
        /** @var CsrfGuardInterface $guard */
        $guard = $request->getAttribute(CsrfMiddleware::GUARD_ATTRIBUTE);

        if ($request->getMethod() !== 'POST' && $session->has(UserInterface::class)) {
            return new RedirectResponse('/account');
        }
        $redirect = $this->getRedirect($request, $session);
        $error = '';
        $status = 200;
        $username = '';

        if ($request->getMethod() === 'POST') {
            $data = (array) $request->getParsedBody();
            $username = (string) ($data['username'] ?? '');
            if (! $guard->validateToken((string) ($data['__csrf'] ?? ''))) {
                $error = 'The form submitted did not originate from the expected site';
                $status = 400;
            } else {
                $session->unset(UserInterface::class);
                if ($this->adapter->authenticate($request)) {
                    $session->unset(self::REDIRECT_ATTRIBUTE);
                    $session->regenerate();

                    return new RedirectResponse($redirect);
                }
                $error = 'Invalid credentials; please try again';
                $status = 401;
            }
        }
        $session->set(self::REDIRECT_ATTRIBUTE, $redirect);

        return new HtmlResponse($this->renderer->render('app::login', [
            'error'    => $error,
            'username' => $username,
            'token'    => $guard->generateToken(),
        ]), $status);
    }

    private function getRedirect(ServerRequestInterface $request, SessionInterface $session): string
    {
        $redirect = $session->get(self::REDIRECT_ATTRIBUTE);
        if (! $redirect) {
            $redirect = $request->getHeaderLine('Referer');
            $path = (string) parse_url($redirect, PHP_URL_PATH);
            $host = (string) parse_url($redirect, PHP_URL_HOST);
            if (! $redirect || $host !== $request->getUri()->getHost() || in_array($path, ['', '/login', '/logout'], true)) {
                $redirect = '/account';
            } else {
                $redirect = $path;
            }
        }

        return (string) $redirect;
    }
}
