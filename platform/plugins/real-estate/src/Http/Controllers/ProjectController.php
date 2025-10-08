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
use Botble\RealEstate\Repositories\Interfaces\FeatureInterface;
use Botble\RealEstate\Repositories\Interfaces\ProjectInterface;
use Botble\RealEstate\Tables\ProjectTable;
use Exception;

use Botble\RealEstate\Models\Project;
use Illuminate\Http\JsonResponse;
use Botble\RealEstate\Models\UsersActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ProjectController extends BaseController
{
    /**
     * @var ProjectInterface
     */
    protected $projectRepository;

    /**
     * @var FeatureInterface
     */
    protected $featureRepository;

    /**
     * ProjectController constructor.
     * @param ProjectInterface $projectRepository
     * @param FeatureInterface $featureRepository
     */
    public function __construct(ProjectInterface $projectRepository, FeatureInterface $featureRepository)
    {
        $this->projectRepository = $projectRepository;
        $this->featureRepository = $featureRepository;
    }

    /**
     * @param ProjectTable $dataTable
     * @return JsonResponse|View
     * @throws Throwable
     */
    public function index(ProjectTable $dataTable)
    {
        page_title()->setTitle(trans('plugins/real-estate::project.name'));

        return $dataTable->renderTable();
    }

    /**
     * @param FormBuilder $formBuilder
     * @return string
     */
    public function create(FormBuilder $formBuilder)
    {
        page_title()->setTitle(trans('plugins/real-estate::project.create'));

        return $formBuilder->create(ProjectForm::class)->renderForm();
    }

    /**
     * @param ProjectRequest $request
     * @param BaseHttpResponse $response
     * @return BaseHttpResponse
     */
    public function store(ProjectRequest $request, BaseHttpResponse $response)
    {
    
        // $request->merge(['images' => json_encode($request->input('images', []))]);
      
        


                if($request->input('banner_image')){
                    $bannerImageInput = $request->input('banner_image');
                    $clean = str_replace('"', '', $bannerImageInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $bannerImageInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $bannerImageInput = trim($clean, '/ ');
                    if (is_array($bannerImageInput)) {
                        // If input is array, encode to JSON string
                        $bannerImage = json_encode($bannerImageInput);
                    } elseif ($bannerImageInput === null || $bannerImageInput === '') {
                        // Keep existing if not provided
                        $bannerImage = [];
                    } else {
                        // Assume it's already a JSON string; validate & reuse
                        // Optional: try decoding to verify integrity
                        json_decode($bannerImageInput, true);
                        $bannerImage = (json_last_error() === JSON_ERROR_NONE)
                            ? $bannerImageInput // valid JSON
                            : json_encode([$bannerImageInput]); // treat as raw value
                    }
                }
                else{
                    $bannerImage = [];
                }

    


            
              
                if($request->input('gallery_interior')){
                    $galleryInteriorInput = $request->input('gallery_interior');
                    $clean = str_replace('"', '', $galleryInteriorInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $galleryInteriorInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $galleryInteriorInput = trim($clean, '/ ');
                    if (is_array($galleryInteriorInput)) {
                        // If input is array, encode to JSON string
                        $galleryInterior = json_encode($galleryInteriorInput);
                    } elseif ($galleryInteriorInput === null || $galleryInteriorInput === '') {
                        // Keep existing if not provided
                        $galleryInterior = [];
                    } else {
                        // Assume it's already a JSON string; validate & reuse
                        // Optional: try decoding to verify integrity
                        json_decode($galleryInteriorInput, true);
                        $galleryInterior = (json_last_error() === JSON_ERROR_NONE)
                            ? $galleryInteriorInput // valid JSON
                            : json_encode([$galleryInteriorInput]); // treat as raw value
                    }
                }
                else{
                    $galleryInterior = [];
                }



                if($request->input('logo')){
                    $logoImageInput = $request->input('logo');
                    // Step 1: Remove all quotes (") and trim slashes and spaces
                    $clean = str_replace('"', '', $logoImageInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $logoImageInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $logoImageInput = trim($clean, '/ ');
                 
                    if (is_array($logoImageInput)) {
                        $logoImage = isset($logoImageInput[0]) ? $logoImageInput[0] : null;
                    } elseif ($logoImageInput === null || $logoImageInput === '') {
                        // Keep existing if not provided
                        $logoImage = $project->logo;
                    } else {
                        $logoImage = $logoImageInput; // treat as raw value
                    }
                }
                else{
                    $logoImage = null;
                }



                if($request->input('brochure_image')){
                    $brochureImageInput = $request->input('brochure_image');
                    // Step 1: Remove all quotes (") and trim slashes and spaces
                    $clean = str_replace('"', '', $brochureImageInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $brochureImageInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $brochureImageInput = trim($clean, '/ ');
                 
                
                    
               
                    if (is_array($brochureImageInput)) {
                        // If input is array, encode to JSON string
                        // $brochureImage = json_encode($brochureImageInput);
                        $brochureImage = isset($brochureImageInput[0]) ? $brochureImageInput[0] : null;
                    } elseif ($brochureImageInput === null || $brochureImageInput === '') {
                        // Keep existing if not provided
                        $brochureImage = $project->brochure_image;
                    } else {
                        // Assume it's already a JSON string; validate & reuse
                        // Optional: try decoding to verify integrity
                        $brochureImage = $brochureImageInput;
                    }
                }
                else{
                    $brochureImage = null;
                }

                     
            
                if($request->input('attraction_secondary_image')){
                    $secondaryImageInput = $request->input('attraction_secondary_image');
                    // Step 1: Remove all quotes (") and trim slashes and spaces
                    $clean = str_replace('"', '', $secondaryImageInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $secondaryImageInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $secondaryImageInput = trim($clean, '/ ');

                    if (is_array($secondaryImageInput)) {
                        $secondaryImage = isset($secondaryImageInput[0]) ? $secondaryImageInput[0] : null;
                    } elseif ($secondaryImageInput === null || $secondaryImageInput === '') {
                        // Keep existing if not provided
                        $secondaryImage = $project->attraction_secondary_image;
                    } else {
                        $secondaryImage = $secondaryImageInput; // treat as raw value
                    }
                }
                else{
                    $secondaryImage = null;
                }

                

                if($request->input('qr_code')){
                    $qrCodeInput = $request->input('qr_code');
                    // Step 1: Remove all quotes (") and trim slashes and spaces
                    $clean = str_replace('"', '', $qrCodeInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $qrCodeInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $qrCodeInput = trim($clean, '/ ');
                    if (is_array($qrCodeInput)) {
                        $qrCode = isset($qrCodeInput[0]) ? $qrCodeInput[0] : null;
                    } elseif ($qrCodeInput === null || $qrCodeInput === '') {
                        // Keep existing if not provided
                        $qrCode = $project->qr_code;
                    } else {
                        $qrCode = $qrCodeInput; // treat as raw value
                    }
                }
                else{
                    $qrCode = null;
                }



                 
            if($request->input('images')){
                    $imagesInput = $request->input('images');
                    $clean = str_replace('"', '', $imagesInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $imagesInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $imagesInput = trim($clean, '/ ');
                    if (is_array($imagesInput)) {
                        // If input is array, encode to JSON string
                        $images = json_encode($imagesInput);
                    } elseif ($imagesInput === null || $imagesInput === '') {
                        // Keep existing if not provided
                        $images = [];
                    } else {
                        // Assume it's already a JSON string; validate & reuse
                        // Optional: try decoding to verify integrity
                        json_decode($imagesInput, true);
                        $images = (json_last_error() === JSON_ERROR_NONE)
                            ? $imagesInput // valid JSON
                            : json_encode([$imagesInput]); // treat as raw value
                    }
            }
            else{
                $images = [];
            }


            if($request->input('brochure')){
                    $brochureInput = $request->input('brochure');
                    $clean = str_replace('"', '', $brochureInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $brochureInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $brochureInput = trim($clean, '/ ');
                    if (is_array($brochureInput)) {
                        // If input is array, encode to JSON string
                        $brochure = json_encode($brochureInput);
                    } elseif ($brochureInput === null || $brochureInput === '') {
                        // Keep existing if not provided
                        $brochure = [];
                    } else {
                        // Assume it's already a JSON string; validate & reuse
                        // Optional: try decoding to verify integrity
                        json_decode($brochureInput, true);
                        $brochure = (json_last_error() === JSON_ERROR_NONE)
                            ? $brochureInput // valid JSON
                            : json_encode([$brochureInput]); // treat as raw value
                    }
            }
            else{
                $brochure = [];
            }

            if($request->input('floor_plan')){
                    $floor_planInput = $request->input('floor_plan');
                    $clean = str_replace('"', '', $floor_planInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $floor_planInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $floor_planInput = trim($clean, '/ ');
                    if (is_array($floor_planInput)) {
                        // If input is array, encode to JSON string
                        $floor_plan = json_encode($floor_planInput);
                    } elseif ($floor_planInput === null || $floor_planInput === '') {
                        // Keep existing if not provided
                        $floor_plan = [];
                    } else {
                        // Assume it's already a JSON string; validate & reuse
                        // Optional: try decoding to verify integrity
                        json_decode($floor_planInput, true);
                        $floor_plan = (json_last_error() === JSON_ERROR_NONE)
                            ? $floor_planInput // valid JSON
                            : json_encode([$floor_planInput]); // treat as raw value
                    }
            }
            else{
                $floor_plan = [];
            }


            
            if($request->input('payment_plan')){
                    $payment_planInput = $request->input('payment_plan');
                    $check = array_map(fn($v) => $v[0] ?? null, $payment_planInput);
                    $allNull = !array_filter($check, fn($v) => $v !== null);
                    $payment_planInput = $allNull ? [] : $payment_planInput;

                  
                    
                    if (is_array($payment_planInput)) {
                      
                        if(!empty($payment_planInput)){
                              // If input is array, encode to JSON string
                            $payment_plan = json_encode($payment_planInput);
                        }
                        else{
                            $payment_plan = [];
                        }
                    } 
                    elseif ($payment_planInput === null || $payment_planInput === '') {
                        // Keep existing if not provided
                        $payment_plan = [];
                    } 
                    else {
                        // Assume it's already a JSON string; validate & reuse
                        // Optional: try decoding to verify integrity
                        json_decode($payment_planInput, true);
                        $payment_plan = (json_last_error() === JSON_ERROR_NONE)
                            ? $payment_planInput // valid JSON
                            : json_encode([$payment_planInput]); // treat as raw value
                    }

            }
            else{
                $payment_plan = [];
            }


             
        $request->merge(['images' => $images]);
        $request->merge(['brochure' => $brochure]);
        $request->merge(['floor_plan' => $floor_plan]);
        $request->merge(['payment_plan' => $payment_plan]);
          
        $request->merge(['banner_image' => $bannerImage]);
        $request->merge(['main_image' => $bannerImage]);
        $request->merge(['logo' => $logoImage]);
        $request->merge(['gallery_interior' => $galleryInterior]);
        $request->merge(['brochure_image' => $brochureImage]);
        $request->merge(['attraction_secondary_image' => $secondaryImage]);
        $request->merge(['qr_code' => $qrCode]);

        
      
        // $request->merge(['brochure' => json_encode($request->input('brochure', []))]);
        // $request->merge(['floor_plan' => json_encode($request->input('floor_plan', []))]);
        // $request->merge(['payment_plan' => json_encode($request->input('payment_plan', []))]);
     
        // $request->merge(['banner_image' => json_encode($request->input('banner_image', null))]);
        // $request->merge(['main_image' => json_encode($request->input('banner_image', null))]);

        // $request->merge(['gallery_interior' => json_encode($request->input('gallery_interior', []))]);
        // $request->merge(['logo' => json_encode($request->input('logo', null))]);
        // $request->merge(['brochure_image' => json_encode($request->input('brochure_image', null))]);
        // $request->merge(['attraction_secondary_image' => json_encode($request->input('attraction_secondary_image', null))]);
        // $request->merge(['qr_code' => json_encode($request->input('qr_code', null))]);


         // STEP 1: Get floor plan images (from the image upload section)
         if(is_array($request->input('floor_plan', []))){
            $floorPlanImages = $request->input('floor_plan', []);
         }
         else{
             $floorPlanImages = json_decode($request->input('floor_plan', []), true) ?: [];
         }
       
      
         // STEP 2: Get structured floor plan data
        $floorPlansData = $request->input('floor_plans', []);

        

             // Normalize structured data to ensure consistent format
        $normalizedData = [
            'type' => $floorPlansData['type'] ?? [],
            'area' => $floorPlansData['area'] ?? [],
            'price' => $floorPlansData['price'] ?? [],
            'price_per_square' => $floorPlansData['price_per_square'] ?? [],
            'no_of_bedrooms' => $floorPlansData['no_of_bedrooms'] ?? []
        ];

          // STEP 3: Calculate valid data count (ignore empty rows)
        $dataCount = 0;
        if (is_array($normalizedData['type'])) {
            foreach ($normalizedData['type'] as $index => $type) {
                if (!empty($type)) {
                    $dataCount++;
                }
            }
        }

        // STEP 4: Calculate image count
        $imageCount = count($floorPlanImages);

        // STEP 5: Determine the minimum count (as per requirements)
        $minCount = min($imageCount, $dataCount);
        
        // STEP 6: Prepare floor plan records with the required logic
        $floorPlanRecords = [];

        // Counter for valid data rows (to skip empty rows)
        $validDataRowIndex = 0;

        for ($i = 0; $i < $dataCount && $validDataRowIndex < $minCount; $i++) {
             // 🔴 Skip if EITHER 'type' OR 'area' is empty
            if (
                empty($normalizedData['type'][$i]) || 
                empty($normalizedData['area'][$i])
            ) 
            {
                continue; // Skip invalid rows
            }

            // Add valid record
            $floorPlanRecords[] = [
                'type' => $normalizedData['type'][$i],
                'area' => $normalizedData['area'][$i] ?? '',
                'price' => $normalizedData['price'][$i] ?? '',
                'price_per_square' => $normalizedData['price_per_square'][$i] ?? [],
                'no_of_bedrooms' => $normalizedData['no_of_bedrooms'][$i] ?? '',
                'floor_plan_url' => $floorPlanImages[$validDataRowIndex] ?? ''
            ];

            $validDataRowIndex++;
        }
       
        // STEP 7: Remove the structured floor plan data from request
        // We've processed it and don't need to store it as JSON
        $request->request->remove('floor_plans');
      
        
        
     
        
        
          
      
        $project = $this->projectRepository->create($request->input());
        
              
       
        if ($project) {
            $pref = Project::WhereRaw("project_ref_number LIKE 'AS-S-%'")->max('project_ref_number');
            if(!empty($pref)){
                $pref = ++$pref;
            }
            else
                $pref = 'AS-S-0001';
        if($project->status == 'selling' || $project->status == 'Selling'){
        $project->project_ref_number = $pref;
        $project->save();
        }
    

        
            $project->features()->sync($request->input('features', []));

            
        
              if($request->input('project_attractions'))
            {
                 // Flatten the array and check if all values are null/empty
                $allEmpty = collect($request->input('project_attractions'))->flatten()->every(fn($value) => empty($value));
                if ($allEmpty) {
                }
                else{
                    $project->projectAttractionsData()->sync(collect($request->input('project_attractions.attraction_id'))
                    ->mapWithKeys(function ($id, $index) use ($request) {
                        return [$id => ['title' => $request->input('project_attractions.title')[$index] ?? null]];
                    })->toArray());
                }
                 
            }   

            // STEP 9: Save the processed floor plan records
            foreach ($floorPlanRecords as $record) {
                \Botble\RealEstate\Models\ProjectFloorPlan::create(array_merge($record, ['project_id' => $project->id]));
            }

        }

        event(new CreatedContentEvent(PROJECT_MODULE_SCREEN_NAME, $request, $project));
        // UsersActivityLog::create([
        //     'action'         => 'create_project',
        //     'reference_name' => $project->name,
        //     'reference_url'  => route('project.create'),
        // ]);

        return $response
            ->setPreviousUrl(route('project.index'))
            ->setNextUrl(route('project.edit', $project->id))
            ->setMessage(trans('core/base::notices.create_success_message'));
    }

    /**
     * @param $id
     * @param Request $request
     * @param FormBuilder $formBuilder
     * @return string
     */
    public function edit($id, Request $request, FormBuilder $formBuilder)
    {
        $project = $this->projectRepository->findOrFail($id);
        // dd($project);
        page_title()->setTitle(trans('plugins/real-estate::project.edit') . ' "' . $project->name . '"');

        event(new BeforeEditContentEvent($request, $project));

     
        return $formBuilder->create(ProjectForm::class, ['model' => $project])->renderForm();
    }

    /**
     * @param ProjectRequest $request
     * @param int $id
     * @param BaseHttpResponse $response
     * @return BaseHttpResponse
     */
    public function update(ProjectRequest $request, $id, BaseHttpResponse $response)
    {
        $project = $this->projectRepository->findOrFail($id);

        // $request->merge(['images' => json_encode($request->input('images', []))]);

            
                if($request->input('banner_image')){
                    $bannerImageInput = $request->input('banner_image');
                  
                    $clean = str_replace('"', '', $bannerImageInput);           // Remove all double quotes
                    
                    // Step 2: Replace multiple slashes with single slash
                    $bannerImageInput = preg_replace('~/+~', '/', $clean);
                    if (is_array($bannerImageInput)) {
                        // If input is array, encode to JSON string
                        $bannerImage = json_encode($bannerImageInput);
                    } elseif ($bannerImageInput === null || $bannerImageInput === '') {
                        // Keep existing if not provided
                        $bannerImage = $project->banner_image;
                    } else {
                        $bannerImageInput = trim($bannerImageInput, '/ ');
                        // Assume it's already a JSON string; validate & reuse
                        // Optional: try decoding to verify integrity
                        json_decode($bannerImageInput, true);
                        $bannerImage = (json_last_error() === JSON_ERROR_NONE)
                            ? $bannerImageInput // valid JSON
                            : json_encode([$bannerImageInput]); // treat as raw value
                    }
                }
                else{
                    $bannerImage = $project->banner_image;
                }

    


              

              
                if($request->input('gallery_interior')){
                    $galleryInteriorInput = $request->input('gallery_interior');
                    $clean = str_replace('"', '', $galleryInteriorInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $galleryInteriorInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $galleryInteriorInput = trim($clean, '/ ');
                    if (is_array($galleryInteriorInput)) {
                        // If input is array, encode to JSON string
                        $galleryInterior = json_encode($galleryInteriorInput);
                    } elseif ($galleryInteriorInput === null || $galleryInteriorInput === '') {
                        // Keep existing if not provided
                        $galleryInterior = $project->gallery_interior;
                    } else {
                        // Assume it's already a JSON string; validate & reuse
                        // Optional: try decoding to verify integrity
                        json_decode($galleryInteriorInput, true);
                        $galleryInterior = (json_last_error() === JSON_ERROR_NONE)
                            ? $galleryInteriorInput // valid JSON
                            : json_encode([$galleryInteriorInput]); // treat as raw value
                    }
                }
                else{
                    $galleryInterior = $project->gallery_interior;
                }


                 
                if($request->input('logo')){
                    $logoImageInput = $request->input('logo');
                    // Step 1: Remove all quotes (") and trim slashes and spaces
                    $clean = str_replace('"', '', $logoImageInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $clean = preg_replace('~/+~', '/', $clean);

                    // Step 3: Trim any leading/trailing slashes and whitespace
                    $logoImageInput = trim($clean, '/ ');
                 
                    if (is_array($logoImageInput)) {
                        $logoImage = isset($logoImageInput[0]) ? $logoImageInput[0] : null;
                    } elseif ($logoImageInput === null || $logoImageInput === '') {
                        // Keep existing if not provided
                        $logoImage = $project->logo;
                    } else {
                        $logoImage = $logoImageInput; // treat as raw value
                    }
                }
                else{
                    $logoImage = $project->logo;
                }



                if($request->input('brochure_image')){
                    $brochureImageInput = $request->input('brochure_image');
                    // Step 1: Remove all quotes (") and trim slashes and spaces
                    $clean = str_replace('"', '', $brochureImageInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $brochureImageInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $brochureImageInput = trim($clean, '/ ');
                 
                
                    if (is_array($brochureImageInput)) {
                        // If input is array, encode to JSON string
                        // $brochureImage = json_encode($brochureImageInput);
                        $brochureImage = isset($brochureImageInput[0]) ? $brochureImageInput[0] : null;
                    } elseif ($brochureImageInput === null || $brochureImageInput === '') {
                        // Keep existing if not provided
                        $brochureImage = $project->brochure_image;
                    } else {
                        // Assume it's already a JSON string; validate & reuse
                        // Optional: try decoding to verify integrity
                        $brochureImage = $brochureImageInput;
                    }
                }
                else{
                    $brochureImage = $project->brochure_image;
                }

                     
            
                if($request->input('attraction_secondary_image')){
                    $secondaryImageInput = $request->input('attraction_secondary_image');
                    // Step 1: Remove all quotes (") and trim slashes and spaces
                    $clean = str_replace('"', '', $secondaryImageInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $secondaryImageInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $secondaryImageInput = trim($clean, '/ ');

                    if (is_array($secondaryImageInput)) {
                        $secondaryImage = isset($secondaryImageInput[0]) ? $secondaryImageInput[0] : null;
                    } elseif ($secondaryImageInput === null || $secondaryImageInput === '') {
                        // Keep existing if not provided
                        $secondaryImage = $project->attraction_secondary_image;
                    } else {
                        $secondaryImage = $secondaryImageInput; // treat as raw value
                    }
                }
                else{
                    $secondaryImage = $project->attraction_secondary_image;
                }

                

                if($request->input('qr_code')){
                    $qrCodeInput = $request->input('qr_code');
                    // Step 1: Remove all quotes (") and trim slashes and spaces
                    $clean = str_replace('"', '', $qrCodeInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $qrCodeInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $qrCodeInput = trim($clean, '/ ');
                    if (is_array($qrCodeInput)) {
                        $qrCode = isset($qrCodeInput[0]) ? $qrCodeInput[0] : null;
                    } elseif ($qrCodeInput === null || $qrCodeInput === '') {
                        // Keep existing if not provided
                        $qrCode = $project->qr_code;
                    } else {
                        $qrCode = $qrCodeInput; // treat as raw value
                    }
                }
                else{
                    $qrCode = $project->qr_code;
                }



            if($request->input('images')){
                    $imagesInput = $request->input('images');
                    $clean = str_replace('"', '', $imagesInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $imagesInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $imagesInput = trim($clean, '/ ');
                    if (is_array($imagesInput)) {
                        // If input is array, encode to JSON string
                        $images = json_encode($imagesInput);
                    } elseif ($imagesInput === null || $imagesInput === '') {
                        // Keep existing if not provided
                        $images = $project->images;
                    } else {
                        // Assume it's already a JSON string; validate & reuse
                        // Optional: try decoding to verify integrity
                        json_decode($imagesInput, true);
                        $images = (json_last_error() === JSON_ERROR_NONE)
                            ? $imagesInput // valid JSON
                            : json_encode([$imagesInput]); // treat as raw value
                    }

            }
            else{
                $images = $project->images;
            }


            if($request->input('brochure')){
                    $brochureInput = $request->input('brochure');
                    $clean = str_replace('"', '', $brochureInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $brochureInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $brochureInput = trim($clean, '/ ');
                    if (is_array($brochureInput)) {
                        // If input is array, encode to JSON string
                        $brochure = json_encode($brochureInput);
                    } elseif ($brochureInput === null || $brochureInput === '') {
                        // Keep existing if not provided
                        $brochure = $project->brochure;
                    } else {
                        // Assume it's already a JSON string; validate & reuse
                        // Optional: try decoding to verify integrity
                        json_decode($brochureInput, true);
                        $brochure = (json_last_error() === JSON_ERROR_NONE)
                            ? $brochureInput // valid JSON
                            : json_encode([$brochureInput]); // treat as raw value
                    }
            }
            else{
                $brochure = $project->brochure;
            }

            if($request->input('floor_plan')){
                    $floor_planInput = $request->input('floor_plan');
                    $clean = str_replace('"', '', $floor_planInput);           // Remove all double quotes

                    // Step 2: Replace multiple slashes with single slash
                    $floor_planInput = preg_replace('~/+~', '/', $clean);

                    // // Step 3: Trim any leading/trailing slashes and whitespace
                    // $floor_planInput = trim($clean, '/ ');
                    if (is_array($floor_planInput)) {
                        // If input is array, encode to JSON string
                        $floor_plan = json_encode($floor_planInput);
                    } elseif ($floor_planInput === null || $floor_planInput === '') {
                        // Keep existing if not provided
                        $floor_plan = $project->floor_plan;
                    } else {
                        // Assume it's already a JSON string; validate & reuse
                        // Optional: try decoding to verify integrity
                        json_decode($floor_planInput, true);
                        $floor_plan = (json_last_error() === JSON_ERROR_NONE)
                            ? $floor_planInput // valid JSON
                            : json_encode([$floor_planInput]); // treat as raw value
                    }
            }
            else{
                $floor_plan = $project->floor_plan;
            }


            if($request->input('payment_plan')){
                    $payment_planInput = $request->input('payment_plan');
                    $check = array_map(fn($v) => $v[0] ?? null, $payment_planInput);
                    $allNull = !array_filter($check, fn($v) => $v !== null);
                    $payment_planInput = $allNull ? [] : $payment_planInput;

                  
                    
                    if (is_array($payment_planInput)) {
                        if(!empty($payment_planInput)){
                              // If input is array, encode to JSON string
                            $payment_plan = json_encode($payment_planInput);
                        }
                        else{
                            $payment_plan = $project->payment_plan;
                        }
                    }  
                    elseif ($payment_planInput === null || $payment_planInput === '') {
                        // Keep existing if not provided
                        $payment_plan = $project->payment_plan;
                    } 
                    else {
                        // Assume it's already a JSON string; validate & reuse
                        // Optional: try decoding to verify integrity
                        json_decode($payment_planInput, true);
                        $payment_plan = (json_last_error() === JSON_ERROR_NONE)
                            ? $payment_planInput // valid JSON
                            : json_encode([$payment_planInput]); // treat as raw value
                    }
            }
            else{
                $payment_plan = $project->payment_plan;
            }

        $request->merge(['images' => $images]);
        $request->merge(['brochure' => $brochure]);
        $request->merge(['floor_plan' => $floor_plan]);
        $request->merge(['payment_plan' => $payment_plan]);
        $request->merge(['banner_image' => $bannerImage]);
        $request->merge(['main_image' => $bannerImage]);
        $request->merge(['logo' => $logoImage]);
        $request->merge(['gallery_interior' => $galleryInterior]);
        $request->merge(['brochure_image' => $brochureImage]);
        $request->merge(['attraction_secondary_image' => $secondaryImage]);
        $request->merge(['qr_code' => $qrCode]);


      


         
        // STEP 1: Get floor plan images (from the image upload section)
        if(is_array($request->input('floor_plan', []))){
             $floorPlanImages = $request->input('floor_plan', []);
        }
        else{
             $floorPlanImages = json_decode($request->input('floor_plan', []), true) ?: [];
        }
       

         // STEP 2: Get structured floor plan data
        $floorPlansData = $request->input('floor_plans', []);

             // Normalize structured data to ensure consistent format
        $normalizedData = [
            'type' => $floorPlansData['type'] ?? [],
            'area' => $floorPlansData['area'] ?? [],
            'price' => $floorPlansData['price'] ?? [],
            'price_per_square' => $floorPlansData['price_per_square'] ?? [],
            'no_of_bedrooms' => $floorPlansData['no_of_bedrooms'] ?? []
        ];
     
          // STEP 3: Calculate valid data count (ignore empty rows)
        $dataCount = 0;
        if (is_array($normalizedData['type'])) {
            foreach ($normalizedData['type'] as $index => $type) {
                if (!empty($type)) {
                    $dataCount++;
                }
            }
        }

        // STEP 4: Calculate image count
        $imageCount = count($floorPlanImages);

        // STEP 5: Determine the minimum count (as per requirements)
        $minCount = min($imageCount, $dataCount);
        
        // STEP 6: Prepare floor plan records with the required logic
        $floorPlanRecords = [];

        // Counter for valid data rows (to skip empty rows)
        $validDataRowIndex = 0;
       
        for ($i = 0; $i < $dataCount && $validDataRowIndex < $minCount; $i++) {
             // 🔴 Skip if EITHER 'type' OR 'area' is empty
            if (
                empty($normalizedData['type'][$i]) || 
                empty($normalizedData['area'][$i])
            ) 
            {
                continue; // Skip invalid rows
            }

            // Add valid record
            $floorPlanRecords[] = [
                'type' => $normalizedData['type'][$i],
                'area' => $normalizedData['area'][$i] ?? '',
                'price' => $normalizedData['price'][$i] ?? null,
                'price_per_square' => $normalizedData['price_per_square'][$i] ?? null,
                'no_of_bedrooms' => $normalizedData['no_of_bedrooms'][$i] ?? 0,
                'floor_plan_url' => $floorPlanImages[$validDataRowIndex] ?? null
            ];

            $validDataRowIndex++;
        }
          
        // STEP 7: Remove the structured floor plan data from request
        // We've processed it and don't need to store it as JSON
        $request->request->remove('floor_plans');
        
     

        $project->fill($request->input());
        $this->projectRepository->createOrUpdate($project);

        $project->features()->sync($request->input('features', []));

        if($request->input('project_attractions'))
        {
             // Flatten the array and check if all values are null/empty
            $allEmpty = collect($request->input('project_attractions'))->flatten()->every(fn($value) => empty($value));
            if ($allEmpty) {
            }
            else{
                $project->projectAttractionsData()->sync(collect($request->input('project_attractions.attraction_id'))
                ->mapWithKeys(function ($id, $index) use ($request) {
                    return [$id => ['title' => $request->input('project_attractions.title')[$index] ?? null]];
                })->toArray());
            }
             
        }        


            // STEP 9: Clear existing floor plans and save new ones
        \Botble\RealEstate\Models\ProjectFloorPlan::where('project_id', $project->id)->delete();

        foreach ($floorPlanRecords as $record) {
            \Botble\RealEstate\Models\ProjectFloorPlan::create(array_merge($record, ['project_id' => $project->id]));
        }

      
     

        event(new UpdatedContentEvent(PROJECT_MODULE_SCREEN_NAME, $request, $project));

      
        //  UsersActivityLog::create([
        //     'action'         => 'update_project',
        //     'reference_name' => $project->name,
        //     'reference_url'  => route('project.edit', $project->id),
        // ]);
      
        return $response
            ->setPreviousUrl(route('project.index'))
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
            $project = $this->projectRepository->findOrFail($id);
            $this->projectRepository->delete($project);

            event(new DeletedContentEvent(PROJECT_MODULE_SCREEN_NAME, $request, $project));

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
            $project = $this->projectRepository->findOrFail($id);
            $this->projectRepository->delete($project);

            event(new DeletedContentEvent(PROJECT_MODULE_SCREEN_NAME, $request, $project));
        }

        return $response->setMessage(trans('core/base::notices.delete_success_message'));
    }
}
