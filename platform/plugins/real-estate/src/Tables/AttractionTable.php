<?php

namespace Botble\RealEstate\Tables;

use Botble\RealEstate\Enums\ProjectStatusEnum;
// use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Attractions;
use Botble\RealEstate\Repositories\Interfaces\AttractionInterface;
use Botble\Table\Abstracts\TableAbstract;
use Html;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use Throwable;
use Yajra\DataTables\DataTables;

class AttractionTable extends TableAbstract
{

    /**
     * @var bool
     */
    protected $hasActions = true;

    /**
     * @var bool
     */
    protected $hasFilter = true;

   
    public function __construct(DataTables $table, UrlGenerator $urlGenerator, AttractionInterface $attractionRepository)
    {
        $this->repository = $attractionRepository;
        $this->setOption('id', 'table-plugins-real-estate-attractions');
        parent::__construct($table, $urlGenerator);
    }

  
    public function ajax()
    {
        $data = $this->table
            ->eloquent($this->query())
         
            ->editColumn('image', function ($item) {
                return Html::image(get_object_image($item->image),$item->title, ['width' => 50]);
            })
            ->editColumn('checkbox', function ($item) {
                return table_checkbox($item->id);
            })
            ->editColumn('title', function ($item) {
                return anchor_link(route('attraction.edit', $item->id), $item->title);
            })
            ->editColumn('type', function ($item) {
                return $item->type;
            })
            ->editColumn('latitude', function ($item) {
                return $item->latitude;
            })
            ->editColumn('longitude', function ($item) {
                return $item->longitude;
            });

        return apply_filters(BASE_FILTER_GET_LIST_DATA, $data, $this->repository->getModel())
            ->addColumn('operations', function ($item) {
                return table_actions('attraction.edit', 'attraction.destroy', $item);
            })
            ->escapeColumns([])
            ->make(true);
    }

   
    public function query()
    {
        $model = $this->repository->getModel();
        $query = $model->select([
            're_attractions.id',
            're_attractions.image',
            're_attractions.title',
            're_attractions.type',
            're_attractions.icon',
            're_attractions.latitude',
            're_attractions.longitude',
        ]);

        return $this->applyScopes(apply_filters(BASE_FILTER_TABLE_QUERY, $query, $model));
    }

    /**
     * @return array
     * @since 2.1
     */
    public function columns()
    {
        return [
            'id'     => [
                'name'  => 're_attractions.id',
                'title' => trans('core/base::tables.id'),
                'width' => '20px',
            ],
            'image'  => [
                'name'  => 're_attractions.image',
                'title' => trans('core/base::tables.image'),
                'width' => '60px',
            ],
            'title'   => [
                'name'  => 're_attractions.title',
                'title' => trans('Title'),
                'class' => 'text-left',
            ],
            'type'   => [
                'name'  => 're_attractions.type',
                'title' => trans('Type'),
                'class' => 'text-left',
            ],
         
            'latitude'   => [
                'name'  => 're_attractions.latitude',
                'title' => trans('Latitude'),
                'class' => 'text-left',
            ],
            'longitude'   => [
                'name'  => 're_attractions.longitude',
                'title' => trans('Longitude'),
                'class' => 'text-left',
            ],
        ];
    }


    public function buttons()
    {
        $buttons = $this->addCreateButton(route('attraction.create'), 'attraction.create');

        return apply_filters(BASE_FILTER_TABLE_BUTTONS, $buttons, Attractions::class);
    }

  
    public function bulkActions(): array
    {
        return $this->addDeleteAction(route('attraction.deletes'), 'attraction.destroy', parent::bulkActions());
    }

  
    public function getBulkChanges(): array
    {
        return [
            're_attractions.type'   => [
                'title'    => trans('Type'),
                'type'     => 'text',
                'validate' => 'required|max:120',
            ],
            're_attractions.title'   => [
                'title'    => trans('Title'),
                'type'     => 'text',
                'validate' => 'required|max:120',
            ],
             're_attractions.latitude'   => [
                'title'    => trans('Latitude'),
                'type'     => 'text',
                'validate' => 'required|max:120',
            ],
             're_attractions.longitude'   => [
                'title'    => trans('Longitude'),
                'type'     => 'text',
                'validate' => 'required|max:120',
            ],
        ];
    }
}
