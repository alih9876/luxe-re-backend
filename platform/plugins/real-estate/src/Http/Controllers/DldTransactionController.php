<?php

namespace Botble\RealEstate\Http\Controllers;

use Botble\Base\Events\BeforeEditContentEvent;
use Botble\Base\Events\CreatedContentEvent;
use Botble\RealEstate\Imports\DldTransactionImport;
use Botble\Base\Events\DeletedContentEvent;
use Illuminate\Support\Facades\Validator;
use Botble\Base\Events\UpdatedContentEvent;
use Botble\Base\Forms\FormBuilder;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\RealEstate\Forms\ProjectForm;
use Botble\RealEstate\Http\Requests\ProjectRequest;
use Botble\RealEstate\Forms\DldTransactionForm;
use Botble\RealEstate\Http\Requests\DldTransactionRequest;
use Botble\RealEstate\Repositories\Interfaces\FeatureInterface;
use Botble\RealEstate\Repositories\Interfaces\ProjectInterface;
use Botble\RealEstate\Repositories\Interfaces\DldTransactionInterface;
// use Botble\RealEstate\Tables\ProjectTable;
use Botble\RealEstate\Tables\DldTransactionTable;
use Exception;
use Illuminate\Http\JsonResponse;
// use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\DldTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class DldTransactionController extends BaseController
{
    /**
     * @var DldTransactionInterface
     */
    protected $DldTransactionRepository;

    /**
     * @var FeatureInterface
     */
    protected $featureRepository;

    /**
     * ProjectController constructor.
     * @param DldTransactionInterface $projectRepository
     * @param FeatureInterface $featureRepository
     */
    public function __construct(DldTransactionInterface $DldTransactionRepository, FeatureInterface $featureRepository)
    {
        $this->DldTransactionRepository = $DldTransactionRepository;
        $this->featureRepository = $featureRepository;
    }

    /**
     * @param DldTransactionTable $dataTable
     * @return JsonResponse|View
     * @throws Throwable
     */
    public function index(DldTransactionTable $dataTable)
    {
        // page_title()->setTitle(trans('plugins/real-estate::project.name'));
        page_title()->setTitle(trans('Dld Transactions'));

        return $dataTable->renderTable();
    }



    public function import()
    {
        page_title()->setTitle('Import DLD Transactions');

        return view('plugins/real-estate::dld-transactions.import');
    }

   /**
     * Handle CSV import
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function importPost(Request $request)
    {
        // Validate the uploaded file
        $validator = Validator::make($request->all(), [
            'csv_file' => 'required|file|mimes:csv,txt|max:10240' // 10MB limit
        ], [
            'csv_file.required' => 'Please select a CSV file to upload',
            'csv_file.mimes' => 'The file must be a CSV format',
            'csv_file.max' => 'The file size must not exceed 10MB'
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }
        
        $file = $request->file('csv_file');
     
        try {
            // Create import instance
            $import = new DldTransactionImport();
              
            // Import the CSV file
            Excel::import($import, $file);
            
            $importedCount = $import->getImportedCount();
            $skippedCount = $import->getSkippedCount();
            $failedCount = $import->getFailedCount();
            $errors = $import->getErrors();

            $message = "Successfully imported {$importedCount} records.";
            if ($failedCount > 0) {
                $message .= " {$failedCount} records failed to import.";
            }
            if ($skippedCount > 0) {
                $message .= " {$skippedCount} records skipped. Already Added Before";
            }
        
            // Redirect to listing page with success message
            return redirect()
                ->route('dld_transaction.index')
                ->with('success_msg', $message)
                ->with('import_warnings', $errors);
            
            } catch (\Exception $e) {
                return redirect()
                    ->back()
                    ->with('error_msg', 'Error processing CSV file: ' . $e->getMessage());
            }
    }

    /**
     * @param $id
     * @param Request $request
     * @param FormBuilder $formBuilder
     * @return string
     */
    public function edit($id, Request $request, FormBuilder $formBuilder)
    {
        $DldTransaction = $this->DldTransactionRepository->findOrFail($id);

        page_title()->setTitle(trans('Edit Dubai Location') . ' "' . $DldTransaction->city . '"');

        event(new BeforeEditContentEvent($request, $DldTransaction));

        return $formBuilder->create(DldTransactionForm::class, ['model' => $DldTransaction])->renderForm();
    }

    /**
     * @param DldTransactionRequest $request
     * @param int $id
     * @param BaseHttpResponse $response
     * @return BaseHttpResponse
     */
    public function update(DldTransactionRequest $request, $id, BaseHttpResponse $response)
    {
        $DldTransaction = $this->DldTransactionRepository->findOrFail($id);

        $DldTransaction->fill($request->input());

        // $request->merge(['banner_image' => json_encode($request->input('banner_image', []))]);
        if($request->input('banner_image')){
            $request->merge(['banner_image' => json_encode($request->input('banner_image'))]);
        }
    


        $this->DldTransactionRepository->createOrUpdate($DldTransaction);


        event(new UpdatedContentEvent(DUBAI_LOCATION_MODULE_SCREEN_NAME, $request, $DldTransaction));

        return $response
            ->setPreviousUrl(route('dubai_location.index'))
            ->setMessage(trans('core/base::notices.update_success_message'));
    }

    /**
     * @param Request $request
     * @param int $id
     * @param BaseHttpResponse $response
     * @return BaseHttpResponse
     */
    public function destroy($id, Request $request, BaseHttpResponse $response)
    {
        try {
            $DldTransaction = $this->DldTransactionRepository->findOrFail($id);
            $this->DldTransactionRepository->delete($DldTransaction);

            event(new DeletedContentEvent(DUBAI_LOCATION_MODULE_SCREEN_NAME, $request, $DldTransaction));

            return $response->setMessage(trans('core/base::notices.delete_success_message'));
        } catch (Exception $exception) {
            return $response
                ->setError()
                ->setMessage(trans('core/base::notices.cannot_delete'));
        }
    }

    /**
     * @param Request $request
     * @param BaseHttpResponse $response
     * @return BaseHttpResponse
     * @throws Exception
     */
    public function deletes(Request $request, BaseHttpResponse $response)
    {
        $ids = $request->input('ids');
        if (empty($ids)) {
            return $response
                ->setError()
                ->setMessage(trans('core/base::notices.no_select'));
        }

        foreach ($ids as $id) {
            $DldTransaction = $this->DldTransactionRepository->findOrFail($id);
            $this->DldTransactionRepository->delete($DldTransaction);

            event(new DeletedContentEvent(DUBAI_LOCATION_MODULE_SCREEN_NAME, $request, $DldTransaction));
        }

        return $response->setMessage(trans('core/base::notices.delete_success_message'));
    }
}
