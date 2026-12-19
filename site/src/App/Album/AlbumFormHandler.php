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

/** Add an album (/album/add) or edit one (/album/edit/{id}). */
class AlbumFormHandler implements RequestHandlerInterface
{
    public function __construct(private AlbumTable $table, private TemplateRendererInterface $renderer)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $id = (int) $request->getAttribute('id', 0);
        if ($id && ! $this->table->exists($id)) {
            return new RedirectResponse('/album');
        }
        /** @var CsrfGuardInterface $guard */
        $guard = $request->getAttribute(CsrfMiddleware::GUARD_ATTRIBUTE);
        /** @var FlashMessagesInterface $flash */
        $flash = $request->getAttribute(FlashMessageMiddleware::FLASH_ATTRIBUTE);

        $form = new AlbumForm();
        $album = $id ? $this->table->getAlbum($id) : new Album();
        $form->bind($album);
        $form->get('submit')->setValue($id ? 'Edit' : 'Add');

        $error = '';
        $status = 200;
        if ($request->getMethod() === 'POST') {
            $data = (array) $request->getParsedBody();
            if (! $guard->validateToken((string) ($data['__csrf'] ?? ''))) {
                $error = 'The form submitted did not originate from the expected site';
                $status = 400;
            } else {
                $form->setInputFilter($album->getInputFilter());
                $form->setData($data);
                if ($form->isValid()) {
                    $this->table->saveAlbum($album);
                    $flash->flash('success', $id ? sprintf('Album saved: %s', $album->title) : sprintf('Album added: %s', $album->title));

                    return new RedirectResponse('/album');
                }
                $status = 422;
            }
        }
        $form->get('__csrf')->setValue($guard->generateToken());

        return new HtmlResponse($this->renderer->render('app::album/form', [
            'form'  => $form,
            'id'    => $id,
            'error' => $error,
        ]), $status);
    }
}
