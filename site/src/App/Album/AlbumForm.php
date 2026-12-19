<?php

declare(strict_types=1);

namespace App\Album;

use Laminas\Form\Element\Hidden;
use Laminas\Form\Element\Submit;
use Laminas\Form\Element\Text;
use Laminas\Form\Form;

/** The album form of the tutorial, with the security token of the session. */
class AlbumForm extends Form
{
    public function __construct()
    {
        parent::__construct('album');

        $this->add(['name' => 'id', 'type' => Hidden::class]);
        $this->add([
            'name'       => 'title',
            'type'       => Text::class,
            'options'    => ['label' => 'Title'],
            'attributes' => ['id' => 'title'],
        ]);
        $this->add([
            'name'       => 'artist',
            'type'       => Text::class,
            'options'    => ['label' => 'Artist'],
            'attributes' => ['id' => 'artist'],
        ]);
        $this->add(['name' => '__csrf', 'type' => Hidden::class]);
        $this->add([
            'name'       => 'submit',
            'type'       => Submit::class,
            'attributes' => ['value' => 'Go', 'id' => 'submitbutton'],
        ]);
    }
}
