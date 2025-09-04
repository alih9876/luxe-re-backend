<?php

namespace Botble\RealEstate\Http\Controllers;

use Botble\Base\Events\BeforeEditContentEvent;
use Botble\Base\Events\CreatedContentEvent;
use Botble\Base\Events\DeletedContentEvent;
use Botble\Base\Events\UpdatedContentEvent;
use Botble\Base\Forms\FormBuilder;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\RealEstate\Forms\ProjectForm;
use Botble\RealEstate\Http\Requests\ProjectRequest;
use Botble\RealEstate\Forms\AttractionForm;
use Botble\RealEstate\Http\Requests\AttractionRequest;
use Botble\RealEstate\Repositories\Interfaces\FeatureInterface;
use Botble\RealEstate\Repositories\Interfaces\ProjectInterface;
use Botble\RealEstate\Repositories\Interfaces\AttractionInterface;
// use Botble\RealEstate\Tables\ProjectTable;
use Botble\RealEstate\Tables\AttractionTable;
use Exception;
use Illuminate\Http\JsonResponse;
// use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Attractions;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class AttractionController extends BaseController
{
    protected $attractionRepository;

    protected $featureRepository;


    public function __construct(AttractionInterface $attractionRepository, FeatureInterface $featureRepository)
    {
        $this->attractionRepository = $attractionRepository;
        $this->featureRepository = $featureRepository;
    }

   
    public function index(AttractionTable $dataTable)
    {
        page_title()->setTitle(trans('Attractions'));

        return $dataTable->renderTable();
    }

    public function create(FormBuilder $formBuilder)
    {
         page_title()->setTitle(trans('New Attraction'));

        return $formBuilder->create(AttractionForm::class)->renderForm();
    }


    public function store(AttractionRequest $request, BaseHttpResponse $response)
    {
        // $request->merge(['banner_image' => json_encode($request->input('banner_image', null))]);

      
        $attraction = $this->attractionRepository->createOrUpdate($request->input());

        event(new CreatedContentEvent(ATTRACTION_MODULE_SCREEN_NAME, $request, $attraction));

        return $response
            ->setPreviousUrl(route('attraction.index'))
            ->setNextUrl(route('attraction.edit', $attraction->id))
            ->setMessage(trans('core/base::notices.create_success_message'));
    }

 
    public function edit($id, Request $request, FormBuilder $formBuilder)
    {
        $attraction = $this->attractionRepository->findOrFail($id);

        page_title()->setTitle(trans('Edit Attraction') . ' "' . $attraction->title . '"');

        event(new BeforeEditContentEvent($request, $attraction));

        return $formBuilder->create(AttractionForm::class, ['model' => $attraction])->renderForm();
    }

  
    public function update(AttractionRequest $request, $id, BaseHttpResponse $response)
    {
        $attraction = $this->attractionRepository->findOrFail($id);

        $attraction->fill($request->input());

        // if($request->input('banner_image')){
        //     $request->merge(['banner_image' => json_encode($request->input('banner_image'))]);
        // }
    
        $this->attractionRepository->createOrUpdate($attraction);

        event(new UpdatedContentEvent(ATTRACTION_MODULE_SCREEN_NAME, $request, $attraction));

        return $response
            ->setPreviousUrl(route('attraction.index'))
            ->setMessage(trans('core/base::notices.update_success_message'));
    }

 
    public function destroy($id, Request $request, BaseHttpResponse $response)
    {
        try {
            $attraction = $this->attractionRepository->findOrFail($id);
            $this->attractionRepository->delete($attraction);

            event(new DeletedContentEvent(ATTRACTION_MODULE_SCREEN_NAME, $request, $attraction));

            return $response->setMessage(trans('core/base::notices.delete_success_message'));
        } catch (Exception $exception) {
            return $response
                ->setError()
                ->setMessage(trans('core/base::notices.cannot_delete'));
        }
    }

   
    public function deletes(Request $request, BaseHttpResponse $response)
    {
        $ids = $request->input('ids');
        if (empty($ids)) {
            return $response
                ->setError()
                ->setMessage(trans('core/base::notices.no_select'));
        }

        foreach ($ids as $id) {
            $attraction = $this->attractionRepository->findOrFail($id);
            $this->attractionRepository->delete($attraction);

            event(new DeletedContentEvent(ATTRACTION_MODULE_SCREEN_NAME, $request, $attraction));
        }

        return $response->setMessage(trans('core/base::notices.delete_success_message'));
    }
}
