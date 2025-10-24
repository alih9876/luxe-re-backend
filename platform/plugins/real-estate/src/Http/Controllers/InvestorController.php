<?php

namespace Botble\RealEstate\Http\Controllers;

use Botble\Base\Events\BeforeEditContentEvent;
use Botble\RealEstate\Http\Requests\InvestorRequest;
use Botble\RealEstate\Repositories\Interfaces\InvestorInterface;
use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Support\Facades\File;
use Illuminate\Contracts\View\Factory;
use Botble\Slug\Models\Slug;
use Botble\RealEstate\Models\Investor;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Exception;
use Botble\RealEstate\Tables\InvestorTable;
use Botble\Base\Events\CreatedContentEvent;
use Botble\Base\Events\DeletedContentEvent;
use Botble\Base\Events\UpdatedContentEvent;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\RealEstate\Forms\InvestorForm;
use Botble\Base\Forms\FormBuilder;
use Illuminate\View\View;
use Throwable;

class InvestorController extends BaseController
{
    /**
     * @var InvestorInterface
     */
    protected $investorRepository;

    /**
     * InvestorController constructor.
     * @param InvestorInterface $investorRepository
     */
    public function __construct(InvestorInterface $investorRepository)
    {
        $this->investorRepository = $investorRepository;
    }

    /**
     * Display all investors
     * @param InvestorTable $dataTable
     * @return Factory|View
     * @throws Throwable
     */
    public function index(InvestorTable $table)
    {
      
        page_title()->setTitle(trans('plugins/real-estate::investor.name'));
     
        return $table->renderTable();
    }

    /**
     * @param FormBuilder $formBuilder
     * @return string
     */
    public function create(FormBuilder $formBuilder)
    {
        page_title()->setTitle(trans('plugins/real-estate::investor.create'));

        return $formBuilder->create(InvestorForm::class)->renderForm();
    }

    /**
     * Insert new Investor into database
     *
     * @param InvestorRequest $request
     * @return BaseHttpResponse
     */
    public function store(InvestorRequest $request, BaseHttpResponse $response)
    {
    
            if($request->input('banner_image')){
                if(is_string($request->input('banner_image'))){
                    $clean1 = trim($request->input('banner_image'), '"');
                }
                else{
                    $clean1 = json_encode($request->input('banner_image'),true);
                }
            }
            else{
                $clean1 = null;
            }

        
            if($request->input('developer_logo')){
                if(is_string($request->input('developer_logo'))){
                    $clean2 = trim($request->input('developer_logo'), '"');
                }
                else{
                    $clean2 = json_encode($request->input('developer_logo'),true);
                }
            }
            else{
                $clean2 = null;
            }
    
            $request->merge(['developer_logo' => $clean2]);
            $request->merge(['banner_image' => $clean1]);
            
      
          
        $investor = $this->investorRepository->createOrUpdate($request->except(['json_content']));

      
           
        $titles = $request->input('json_content.title', []);
        $descriptions = $request->input('json_content.description', []);
        $existingImages = $request->input('json_content.existing_image', []);
         $data = [];
          // Get uploaded files from $_FILES (this is where real uploads live)
        $uploadedFiles = $request->file('json_content.image'); // ✅ Should work
         
        foreach ($titles as $i => $title) {
            $title = trim($title);
            $description = $descriptions[$i] ?? '';

            // Determine if there's a newly uploaded file at index $i
            $hasNewUpload = isset($uploadedFiles[$i]) && $uploadedFiles[$i] instanceof UploadedFile && $uploadedFiles[$i]->isValid();

            // Existing image from previous save
            $hasExistingImage = !empty($existingImages[$i]);

            // Skip row if: no title OR no image at all (neither new nor existing)
            if ((!$hasNewUpload && !$hasExistingImage) || !$title) {
                continue;
            }

            if ($hasNewUpload) {
                $uploadedFile = $uploadedFiles[$i];

                // Generate safe filename
                $extension = $uploadedFile->getClientOriginalExtension();
                $fileName = 'investor_' . time() . '_' . $i . '.' . $extension;

                // Move directly to public/investor-form-images/
                $uploadedFile->move(public_path('storage/investor-form-images'), $fileName);

                $storedPath = 'investor-form-images/' . $fileName;
            } else {
                // Use previously saved image
                $storedPath = $existingImages[$i];
            }

            $data[] = [
                'image'       => $storedPath,
                    'title'       => $title,
                    'description' => $description,
            ];
        }


        $jsonContent = json_encode($data);
        $checkInvestor = Investor::where('id',$investor->id)->first();
        if($checkInvestor){
            $checkInvestor->json_content = $jsonContent;
            $checkInvestor->save();
        }
        $checkSlug = Slug::where('reference_id',$investor->id)->where('reference_type','Botble\RealEstate\Models\Investor')->first();
        if($checkSlug){
        }{
            $newSlug = new Slug;
            $newSlug->key = Str::slug($investor->name);
            $newSlug->reference_id = $investor->id;
            $newSlug->reference_type = 'Botble\RealEstate\Models\Investor';
            $newSlug->prefix = 'investors';
            $newSlug->created_at = Carbon::now();
            $newSlug->save();
        }
      
        event(new CreatedContentEvent(INVESTOR_MODULE_SCREEN_NAME, $request, $investor));

        return $response
            ->setPreviousUrl(route('investor.index'))
            ->setNextUrl(route('investor.edit', $investor->id))
            ->setMessage(trans('core/base::notices.create_success_message'));
    }

    /**
     * Show edit form
     *
     * @param $id
     * @param Request $request
     * @param FormBuilder $formBuilder
     * @return string
     */
    public function edit($id, FormBuilder $formBuilder, Request $request)
    {
        $investor = $this->investorRepository->findOrFail($id);

        event(new BeforeEditContentEvent($request, $investor));

        page_title()->setTitle(trans('plugins/real-estate::investor.edit') . ' "' . $investor->name . '"');

      
        return $formBuilder->create(InvestorForm::class, ['model' => $investor])->renderForm();
    }

    /**
     * @param $id
     * @param InvestorRequest $request
     * @return BaseHttpResponse
     */
    public function update($id, InvestorRequest $request, BaseHttpResponse $response)
    {
        $investor = $this->investorRepository->findOrFail($id);
     
        // $investor->fill($request->input());
          $investor->fill($request->except(['json_content','developer_logo','banner_image']));
    
     
        $titles         = $request->input('json_content.title', []);
        $descriptions   = $request->input('json_content.description', []) ?: [];
        $existingImages = $request->input('json_content.existing_image', []) ?: [];

        $data = [];

        // Try Laravel way first
        $uploadedFiles = $request->file('json_content.image') ?? [];

        // Fallback: manual extraction from $_FILES
        if (empty($uploadedFiles) && isset($_FILES['json_content']['name']['image'])) {
        $uploadedFiles = $this->extractNestedFiles($_FILES, 'json_content', 'image');
        }

        // Directory path for images
        $uploadDir = public_path('storage/investor-form-images');

        foreach ($titles as $i => $title) {
            $title = trim($title);
            $description = $descriptions[$i] ?? '';

            $hasNewUpload = isset($uploadedFiles[$i]) && $uploadedFiles[$i] instanceof UploadedFile && $uploadedFiles[$i]->isValid();
            $oldImagePath = $existingImages[$i] ?? null; // e.g. "investor-form-images/photo.jpg"

            // Skip row if no title OR no image at all
            if ((!$hasNewUpload && !$oldImagePath) || !$title) {
                continue;
            }

            if ($hasNewUpload) {
                $file = $uploadedFiles[$i];
                $extension = $file->getClientOriginalExtension();
                $fileName = 'investor_' . time() . '_' . $i . '.' . $extension;
                $newFilePath = $uploadDir . '/' . $fileName;

                // Full path of old image (if exists)
                $fullOldPath = $oldImagePath ? public_path($oldImagePath) : null;

                // Only delete if old image exists AND different from new upload
                if ($fullOldPath && File::exists($fullOldPath)) {
                    try {
                        File::delete($fullOldPath);
                        // Optional: Log deletion
                        // \Log::info("Deleted old investor image: " . $fullOldPath);
                    } catch (\Exception $e) {
                        // Ignore deletion errors (e.g., permissions), but you can log them
                        \Log::warning("Failed to delete investor image: " . $fullOldPath, ['error' => $e->getMessage()]);
                    }
                }

                // Move new file
                $file->move($uploadDir, $fileName);

                $storedPath = 'investor-form-images/' . $fileName;
            } else {
                // No new upload → reuse existing image
                $storedPath = $oldImagePath; // Keep old one
            }

            $data[] = [
                'image'       => $storedPath,
                'title'       => $title,
                'description' => $description,
            ];
        }


        $jsonContent = json_encode($data);
      
        $this->investorRepository->createOrUpdate($investor);
        $checkInvestor = Investor::where('id',$investor->id)->first();
        if($checkInvestor){
            $bannerImage = $request->banner_image;
            $developerLogo = $request->developer_logo;

            if($bannerImage){
                if(is_string($bannerImage)){
                    $clean1 = trim($bannerImage, '"');
                }
                else{
                    $clean1 = json_encode($bannerImage,true);
                }
            }
            else{
                $bannerImage = $checkInvestor->banner_image;
                if(is_string($bannerImage)){
                    $clean1 = trim($bannerImage, '"');
                }
                else{
                    $clean1 = json_encode($bannerImage,true);
                }
            }


            if($developerLogo){
                if(is_string($developerLogo)){
                    $clean2 = trim($developerLogo, '"');
                }
                else{
                    $clean2 = json_encode($developerLogo,true);
                }
            }
            else{
                $developerLogo = $checkInvestor->developer_logo;
                if(is_string($developerLogo)){
                    $clean2 = trim($developerLogo, '"');
                }
                else{
                    $clean2 = json_encode($developerLogo,true);
                }
            }

           
            $checkInvestor->banner_image = $clean1;
            $checkInvestor->developer_logo = $clean2;
            $checkInvestor->json_content = $jsonContent;
            $checkInvestor->save();
        }
        $checkSlug = Slug::where('reference_id',$investor->id)->where('reference_type','Botble\RealEstate\Models\Investor')->first();
        if($checkSlug){
        }{
            $newSlug = new Slug;
            $newSlug->key = Str::slug($investor->name);
            $newSlug->reference_id = $investor->id;
            $newSlug->reference_type = 'Botble\RealEstate\Models\Investor';
            $newSlug->prefix = 'investors';
            $newSlug->created_at = Carbon::now();
            $newSlug->save();
        }

        event(new UpdatedContentEvent(INVESTOR_MODULE_SCREEN_NAME, $request, $investor));

        return $response
            ->setPreviousUrl(route('investor.index'))
            ->setMessage(trans('core/base::notices.update_success_message'));
    }


    // Helper to extract nested files from $_FILES
    private function extractNestedFiles($files, $mainKey, $subKey)
    {
        if (!isset($files[$mainKey]['name'][$subKey]) || !is_array($files[$mainKey]['name'][$subKey])) {
            return [];
        }

        $count = count($files[$mainKey]['name'][$subKey]);
        $result = [];

        for ($i = 0; $i < $count; $i++) {
            if ($files[$mainKey]['error'][$subKey][$i] === UPLOAD_ERR_OK) {
                $result[$i] = new UploadedFile(
                    $files[$mainKey]['tmp_name'][$subKey][$i],
                    $files[$mainKey]['name'][$subKey][$i],
                    $files[$mainKey]['type'][$subKey][$i],
                    $files[$mainKey]['error'][$subKey][$i],
                    true
                );
            }
        }

        return $result;
    }

    /**
     * @param $id
     * @param Request $request
     * @return BaseHttpResponse
     */
    public function destroy(Request $request, $id, BaseHttpResponse $response)
    {
        try {
            $investor = $this->investorRepository->findOrFail($id);

            $this->investorRepository->delete($investor);

            event(new DeletedContentEvent(INVESTOR_MODULE_SCREEN_NAME, $request, $investor));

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
            $investor = $this->investorRepository->findOrFail($id);
            $this->investorRepository->delete($investor);
            event(new DeletedContentEvent(INVESTOR_MODULE_SCREEN_NAME, $request, $investor));
        }

        return $response->setMessage(trans('core/base::notices.delete_success_message'));
    }
}
