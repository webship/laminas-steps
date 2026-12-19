<?php

declare(strict_types=1);

namespace App\Album;

use Laminas\Filter\StringTrim;
use Laminas\Filter\StripTags;
use Laminas\Filter\ToInt;
use Laminas\InputFilter\InputFilter;
use Laminas\InputFilter\InputFilterAwareInterface;
use Laminas\InputFilter\InputFilterInterface;
use Laminas\Validator\StringLength;

/** An album, as in the official getting-started tutorial: an id, an artist and a title. */
class Album implements InputFilterAwareInterface
{
    public ?int $id = null;
    public ?string $artist = null;
    public ?string $title = null;

    private ?InputFilterInterface $inputFilter = null;

    public function exchangeArray(array $data): void
    {
        $this->id     = ! empty($data['id']) ? (int) $data['id'] : null;
        $this->artist = ! empty($data['artist']) ? (string) $data['artist'] : null;
        $this->title  = ! empty($data['title']) ? (string) $data['title'] : null;
    }

    public function getArrayCopy(): array
    {
        return ['id' => $this->id, 'artist' => $this->artist, 'title' => $this->title];
    }

    public function setInputFilter(InputFilterInterface $inputFilter): never
    {
        throw new \DomainException(sprintf('%s does not allow injection of an alternate input filter', self::class));
    }

    public function getInputFilter(): InputFilterInterface
    {
        if ($this->inputFilter) {
            return $this->inputFilter;
        }

        $inputFilter = new InputFilter();
        $inputFilter->add([
            'name'     => 'id',
            'required' => false,
            'filters'  => [['name' => ToInt::class]],
        ]);
        foreach (['artist', 'title'] as $name) {
            $inputFilter->add([
                'name'       => $name,
                'required'   => true,
                'filters'    => [['name' => StripTags::class], ['name' => StringTrim::class]],
                'validators' => [[
                    'name'    => StringLength::class,
                    'options' => ['encoding' => 'UTF-8', 'min' => 1, 'max' => 100],
                ]],
            ]);
        }

        return $this->inputFilter = $inputFilter;
    }
}
