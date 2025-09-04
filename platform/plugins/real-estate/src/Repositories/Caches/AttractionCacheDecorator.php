<?php

namespace Botble\RealEstate\Repositories\Caches;

use Botble\RealEstate\Repositories\Interfaces\ProjectInterface;
use Botble\RealEstate\Repositories\Interfaces\AttractionInterface;
use Botble\Support\Repositories\Caches\CacheAbstractDecorator;

class AttractionCacheDecorator extends CacheAbstractDecorator implements AttractionInterface
{
    /**
     * {@inheritdoc}
     */
    public function getAttractions($filters = [], $params = [])
    {
        return $this->getDataIfExistCache(__FUNCTION__, func_get_args());
    }

    /**
     * {@inheritdoc}
     */
    public function getRelatedAttractions(int $attractionId, $limit = 4)
    {
        return $this->getDataIfExistCache(__FUNCTION__, func_get_args());
    }
}
