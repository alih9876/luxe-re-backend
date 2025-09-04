<?php

namespace Botble\RealEstate\Repositories\Interfaces;

use Botble\Support\Repositories\Interfaces\RepositoryInterface;
use Illuminate\Support\Collection;

interface AttractionInterface extends RepositoryInterface
{
    /**
     * @param array $filters
     * @param array $params
     * @return array
     */
    public function getAttractions($filters = [], $params = []);

    /**
     * @param int $projectId
     * @param int $limit
     * @return Collection
     */
    public function getRelatedAttractions(int $attractionId, $limit = 4);
}
