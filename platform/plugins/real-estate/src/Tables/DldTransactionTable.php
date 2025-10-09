<?php

namespace Botble\RealEstate\Tables;

use Botble\RealEstate\Models\DldTransaction;
use Botble\RealEstate\Repositories\Interfaces\DldTransactionInterface;
use Botble\Table\Abstracts\TableAbstract;
use Html;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Throwable;
use Yajra\DataTables\DataTables;

class DldTransactionTable extends TableAbstract
{
    /**
     * @var bool
     */
    protected $hasActions = true;
    // protected $hasCheckbox = false;

    /**
     * @var bool
     */
    protected $hasFilter = true;

    /**
     * DldTransactionTable constructor.
     * @param DataTables $table
     * @param UrlGenerator $urlGenerator
     * @param DldTransactionInterface $dldTransactionRepository
     */
    public function __construct(DataTables $table, UrlGenerator $urlGenerator, DldTransactionInterface $dldTransactionRepository)
    {
        $this->repository = $dldTransactionRepository;
        $this->setOption('id', 'table-plugins-real-estate-dld-transactions');
        parent::__construct($table, $urlGenerator);
    }

    /**
     * Display ajax response.
     *
     * @return JsonResponse
     */
    public function ajax()
    {
        $data = $this->table
            ->eloquent($this->query())
            ->editColumn('transaction_number', function ($item) {
                return $item->transaction_number;
            })
            ->addColumn('checkbox', function ($item) {
                return table_checkbox($item->id);
            })
            ->editColumn('instance_date', function ($item) {
                return $item->instance_date ? $item->instance_date->format('Y-m-d H:i') : '';
            })
            ->editColumn('group_en', function ($item) {
                return $item->group_en;
            })
            ->editColumn('procedure_en', function ($item) {
                return $item->procedure_en;
            })
            ->editColumn('is_offplan_en', function ($item) {
                return $item->is_offplan_en;
            })
            ->editColumn('is_free_hold_en', function ($item) {
                return $item->is_free_hold_en;
            })
            ->editColumn('usage_en', function ($item) {
                return $item->usage_en;
            });
          

        return apply_filters(BASE_FILTER_GET_LIST_DATA, $data, $this->repository->getModel())
            ->addColumn('operations', function ($item) {
                return ''; // No edit/delete operations for imported data
            })
            ->escapeColumns([])
            ->make(true);
    }

    /**
     * Get the query object to be processed by table.
     *
     * @return \Illuminate\Database\Query\Builder|Builder
     */
    public function query()
    {
        $model = $this->repository->getModel();
        $query = $model->select([
            'dld_transactions.id',
            'dld_transactions.transaction_number',
            'dld_transactions.instance_date',
            'dld_transactions.group_en',
            'dld_transactions.procedure_en',
            'dld_transactions.is_offplan_en',
            'dld_transactions.is_free_hold_en',
            'dld_transactions.usage_en',
          
        ]);

        return $this->applyScopes(apply_filters(BASE_FILTER_TABLE_QUERY, $query, $model));
    }

    /**
     * @return array
     */
    public function columns()
    {
        return [
            'id' => [
                'name' => 'dld_transactions.id',
                'title' => trans('core/base::tables.id'),
                'width' => '20px',
            ],
            'transaction_number' => [
                'name' => 'dld_transactions.transaction_number',
                'title' => trans('Transaction Number'),
                'class' => 'text-left',
            ],
            'instance_date' => [
                'name' => 'dld_transactions.instance_date',
                'title' => trans('Instance Date & Time'),
                'class' => 'text-left',
            ],
            'group_en' => [
                'name' => 'dld_transactions.group_en',
                'title' => trans('Group'),
                'class' => 'text-left',
            ],
            'procedure_en' => [
                'name' => 'dld_transactions.procedure_en',
                'title' => trans('Procedure'),
                'class' => 'text-left',
            ],
            'is_offplan_en' => [
                'name' => 'dld_transactions.is_offplan_en',
                'title' => trans('Off-Plan'),
                'class' => 'text-left',
            ],
            'is_free_hold_en' => [
                'name' => 'dld_transactions.is_free_hold_en',
                'title' => trans('Free Hold'),
                'class' => 'text-left',
            ],
            'usage_en' => [
                'name' => 'dld_transactions.usage_en',
                'title' => trans('Usage'),
                'class' => 'text-left',
            ],
          
        ];
    }

    /**
     * @return array
     */
    //  public function buttons()
    // {
    //     $buttons = $this->addCreateButton(route('dld_transaction.create'), 'dld_transaction.create');

    //     return apply_filters(BASE_FILTER_TABLE_BUTTONS, $buttons, DubaiLocations::class);
    // }
   public function buttons()
    {
        $buttons = [
            'import' => [
                'link' => route('dld_transaction.import'),
                'text' => '<i class="fa fa-upload"></i> ' . trans('Import CSV'),
                'attr' => [
                'class' => 'btn btn-info',
                ],
            ],
        ];

        return apply_filters(BASE_FILTER_TABLE_BUTTONS, $buttons, DldTransaction::class);
    }


    /**
     * @return array
     */
    public function bulkActions(): array
    {
        // return [];
        return $this->addDeleteAction(route('dld_transaction.deletes'), 'dld_transaction.destroy', parent::bulkActions());
    }

    /**
     * @return array
     */
    public function getBulkChanges(): array
    {
        return [
            // 'dld_transactions.transaction_number' => [
            //     'title' => trans('Transaction Number'),
            //     'type' => 'text',
            //     'validate' => 'required|max:50',
            // ],
            // 'dld_transactions.instance_date' => [
            //     'title' => trans('Instance Date & Time'),
            //     'type' => 'datePicker',
            //     'validate' => 'required|date',
            // ],
            // 'dld_transactions.group_en' => [
            //     'title' => trans('Group'),
            //     'type' => 'text',
            //     'validate' => 'max:50',
            // ],
            // 'dld_transactions.procedure_en' => [
            //     'title' => trans('Procedure'),
            //     'type' => 'text',
            //     'validate' => 'max:100',
            // ],
            // 'dld_transactions.is_offplan_en' => [
            //     'title' => trans('Off-Plan'),
            //     'type' => 'text',
            //     'validate' => 'max:20',
            // ],
            // 'dld_transactions.is_free_hold_en' => [
            //     'title' => trans('Free Hold'),
            //     'type' => 'text',
            //     'validate' => 'max:20',
            // ],
            // 'dld_transactions.usage_en' => [
            //     'title' => trans('Usage'),
            //     'type' => 'text',
            //     'validate' => 'max:50',
            // ],

           
        ];
    }

  public function renderExtraData(): string
{
    return view('plugins/real-estate::partials.import-dld-transaction-modal')->render();
}

}