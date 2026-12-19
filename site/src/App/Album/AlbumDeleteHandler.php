<?php

declare(strict_types=1);

namespace App\Album;

use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\Response\RedirectResponse;
use Mezzio\Csrf\CsrfGuardInterface;
use Mezzio\Csrf\CsrfMiddleware;
use Mezzio\Flash\FlashMessageMiddleware;
use Mezzio\Flash\FlashMessagesInterface;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** Delete an album after a confirmation ("Yes" deletes, "No" goes back), as in the tutorial. */
class AlbumDeleteHandler implements RequestHandlerInterface
{
    public function __construct(private AlbumTable $table, private TemplateRendererInterface $renderer)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $id = (int) $request->getAttribute('id', 0);
        if (! $this->table->exists($id)) {
            return new RedirectResponse('/album');
        }
        /** @var CsrfGuardInterface $guard */
        $guard = $request->getAttribute(CsrfMiddleware::GUARD_ATTRIBUTE);
        /** @var FlashMessagesInterface $flash */
        $flash = $request->getAttribute(FlashMessageMiddleware::FLASH_ATTRIBUTE);
        $album = $this->table->getAlbum($id);

        $error = '';
        $status = 200;
        if ($request->getMethod() === 'POST') {
            $data = (array) $request->getParsedBody();
            if (! $guard->validateToken((string) ($data['__csrf'] ?? ''))) {
                $error = 'The form submitted did not originate from the expected site';
                $status = 400;
            } else {
                if (($data['del'] ?? 'No') === 'Yes') {
                    $this->table->deleteAlbum($id);
                    $flash->flash('success', sprintf('Album deleted: %s', $album->title));
                }

                return new RedirectResponse('/album');
            }
        }

        return new HtmlResponse($this->renderer->render('app::album/delete', [
            'album' => $album,
            'token' => $guard->generateToken(),
            'error' => $error,
        ]), $status);
    }
}
