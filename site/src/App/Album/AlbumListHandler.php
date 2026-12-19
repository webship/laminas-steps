<?php

declare(strict_types=1);

namespace App\Album;

use Laminas\Diactoros\Response\HtmlResponse;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** The list of albums, five to a page (?page=N), as in the pagination tutorial. */
class AlbumListHandler implements RequestHandlerInterface
{
    public function __construct(private AlbumTable $table, private TemplateRendererInterface $renderer)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $page = (int) ($request->getQueryParams()['page'] ?? 1);
        $paginator = $this->table->paginated();
        $paginator->setCurrentPageNumber($page < 1 ? 1 : $page);
        $paginator->setItemCountPerPage(5);

        return new HtmlResponse($this->renderer->render('app::album/index', ['paginator' => $paginator]));
    }
}
