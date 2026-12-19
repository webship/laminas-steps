<?php

declare(strict_types=1);

namespace App\Album;

use Laminas\Db\Adapter\AdapterInterface;
use Laminas\Db\ResultSet\ResultSet;
use Laminas\Db\Sql\Select;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Paginator\Adapter\LaminasDb\DbSelect;
use Laminas\Paginator\Paginator;
use RuntimeException;

/** The album table, through a table gateway, as in the tutorial. */
class AlbumTable
{
    private TableGateway $tableGateway;

    public function __construct(AdapterInterface $adapter)
    {
        $prototype = new ResultSet();
        $prototype->setArrayObjectPrototype(new Album());
        $this->tableGateway = new TableGateway('album', $adapter, null, $prototype);
    }

    /** All albums by artist and title, in pages. */
    public function paginated(): Paginator
    {
        $select = (new Select('album'))->order(['artist ASC', 'title ASC', 'id ASC']);
        $prototype = new ResultSet();
        $prototype->setArrayObjectPrototype(new Album());

        return new Paginator(new DbSelect($select, $this->tableGateway->getAdapter(), $prototype));
    }

    public function getAlbum(int $id): Album
    {
        $row = $this->tableGateway->select(['id' => $id])->current();
        if (! $row instanceof Album) {
            throw new RuntimeException(sprintf('Could not find the album with identifier %d', $id));
        }

        return $row;
    }

    public function exists(int $id): bool
    {
        return $this->tableGateway->select(['id' => $id])->current() instanceof Album;
    }

    public function saveAlbum(Album $album): int
    {
        $data = ['artist' => $album->artist, 'title' => $album->title];
        if (! $album->id) {
            $this->tableGateway->insert($data);

            return (int) $this->tableGateway->getLastInsertValue();
        }
        $this->getAlbum($album->id);
        $this->tableGateway->update($data, ['id' => $album->id]);

        return $album->id;
    }

    public function deleteAlbum(int $id): void
    {
        $this->tableGateway->delete(['id' => $id]);
    }
}
