<?php

namespace Botble\RealEstate\Http\Controllers;

use Botble\Base\Events\BeforeEditContentEvent;
use Botble\RealEstate\Http\Requests\ConsultRequest;
use Botble\RealEstate\Repositories\Interfaces\ConsultInterface;
use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Request;
use Exception;
use Botble\RealEstate\Tables\ConsultTable;
use Botble\Base\Events\DeletedContentEvent;
use Botble\Base\Events\UpdatedContentEvent;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\RealEstate\Forms\ConsultForm;
use Botble\RealEstate\Models\ProjectFloorPlan;
use Botble\Base\Forms\FormBuilder;
use Illuminate\View\View;
use Botble\RealEstate\Models\PropertyCategories;
use Botble\RealEstate\Models\ProjectAttractions;
use Botble\RealEstate\Models\PropertyAttractions;
use Botble\RealEstate\Models\ProjectCategories;
use Botble\RealEstate\Models\Project;
use Throwable;

use Botble\RealEstate\Models\Consult;
use Botble\RealEstate\Models\ConsultEmail;


class ConsultController extends BaseController
{
    /**
     * @var ConsultInterface
     */
    protected $consultRepository;

    /**
     * ConsultController constructor.
     * @param ConsultInterface $consultRepository
     */
    public function __construct(ConsultInterface $consultRepository)
    {
        $this->consultRepository = $consultRepository;
    }

    /**
     * Display all consults
     * @param ConsultTable $dataTable
     * @return Factory|View
     * @throws Throwable
     */
    public function index(ConsultTable $table)
    {

        page_title()->setTitle(trans('plugins/real-estate::consult.name'));

        return $table->renderTable();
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
        $consult = $this->consultRepository->findOrFail($id, ['project', 'property']);

        event(new BeforeEditContentEvent($request, $consult));

        page_title()->setTitle(trans('plugins/real-estate::consult.edit') . ' "' . $consult->name . '"');

        return $formBuilder->create(ConsultForm::class, ['model' => $consult])->renderForm();
    }

    /**
     * @param $id
     * @param ConsultRequest $request
     * @return BaseHttpResponse
     */
    public function update($id, ConsultRequest $request, BaseHttpResponse $response)
    {
        $consult = $this->consultRepository->findOrFail($id);

        $consult->fill($request->input());

        $this->consultRepository->createOrUpdate($consult);

        event(new UpdatedContentEvent(CONSULT_MODULE_SCREEN_NAME, $request, $consult));

        return $response
            ->setPreviousUrl(route('consult.index'))
            ->setMessage(trans('core/base::notices.update_success_message'));
    }

    /**
     * @param $id
     * @param Request $request
     * @return BaseHttpResponse
     */
    public function destroy(Request $request, $id, BaseHttpResponse $response)
    {
        try {
            $consult = $this->consultRepository->findOrFail($id);

            $this->consultRepository->delete($consult);

            event(new DeletedContentEvent(CONSULT_MODULE_SCREEN_NAME, $request, $consult));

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
            $consult = $this->consultRepository->findOrFail($id);
            $this->consultRepository->delete($consult);
            event(new DeletedContentEvent(CONSULT_MODULE_SCREEN_NAME, $request, $consult));
        }

        return $response->setMessage(trans('core/base::notices.delete_success_message'));
    }



      public function send($consult_id,Request $request,BaseHttpResponse $response)
    {
        $getConsult = Consult::where('id',$consult_id)->first();
        if(!$getConsult){
            return $response
            ->setPreviousUrl(route('consult.index'))
            ->setMessage('Given Consult Not Found. Does not exists. May be Deleted');
        }
        $project_id = null;
        $property_id = null;

        $project_id = $getConsult->project_id;
        $property_id = $getConsult->property_id;
      
        if($getConsult->is_brochure){
            if($project_id != null){
                $checkProj = Project::where('id',$project_id)->first();
                if($checkProj == null){
                    return $response
                    ->setPreviousUrl(route('consult.index'))
                    ->setMessage('Given Consult Project Not Found. Does not exists. May be Deleted');
                }
                $getConsultEmails = ConsultEmail::where('consult_id',$getConsult->id)
                                ->where('is_brochure',1)->get();
                if(!$getConsultEmails->isEmpty()){
                    foreach ($getConsultEmails as $key => $record) {
                         //////////////////////////////////////////////////////////////////////USED CODE/////////////////////////////////////////
                        $userEmail = $record->email;
                        $brochureLink = null;
                        $brochureAbsolutePath = null;
                        $propBrouchers = $checkProj->brochure;
                        if(!empty($propBrouchers)){
                            $storagePath = public_path('storage');
                                // Filter existing files only, then map to URLs
                            foreach ($propBrouchers as $relativePath) {
                                $relativePath = trim($relativePath);
                                if (empty($relativePath)) continue;
                                        
                                $fullPath = $storagePath . '/' . ltrim($relativePath, '/');
                                if (file_exists($fullPath)) {
                                    $brochureAbsolutePath = $fullPath;
                                    break; // Use first existing file
                                }
                            }
                        }
                            if ($brochureAbsolutePath) {
                                if($userEmail){
                                    try {
                                        \Mail::html("
                                            <h1>Hello,</h1>
                                            <p>Thank you for your interest in <strong>{$checkProj->name}</strong>.</p>
                                            <p>Please find the brochure attached to this email.</p>
                                            <p>Best regards,<br/>" . htmlspecialchars(setting('email_from_name', config('app.name'))) . "</p>
                                        ", function ($message) use ($userEmail, $brochureAbsolutePath, $checkProj) {
                                            $message->to($userEmail)
                                                    ->subject("Brochure for {$checkProj->name}")
                                                    ->from(
                                                        setting('email_from_address', config('mail.from.address')),
                                                        setting('email_from_name', config('app.name'))
                                                    )
                                                    ->attach($brochureAbsolutePath, [
                                                        'as' => 'Brochure-' . basename($brochureAbsolutePath),
                                                        'mime' => mime_content_type($brochureAbsolutePath),
                                                    ]);
                                        });
                                    
                                    } catch (\Exception $e) {
                                    
                                        // dd($e->getMessage());
                                    
                                        info('Failed to send brochure email: ' . $e->getMessage());
                                        return $response
                                                ->setPreviousUrl(route('consult.index'))
                                                ->setMessage('Failed to send brochure email: ' . $e->getMessage());
                                        // Log but don't stop execution
                                    }
                                }
                            }
                            //////////////////////////////////////////////////////////////////////USED CODE/////////////////////////////////////////




                        }
                }
                else{
                    $checkConsultEmail = ConsultEmail::where('consult_id',$getConsult->id)->where('email',$getConsult->email)
                                ->where('is_brochure',1)->first();
                    if(!$checkConsultEmail){
                        $newConsultEmail = new ConsultEmail;
                        $newConsultEmail->consult_id = $getConsult->id;
                        $newConsultEmail->email = $getConsult->email;
                        $newConsultEmail->is_brochure = 1;
                        $newConsultEmail->save();


                        //////////////////////////////////////////////////////////////////////USED CODE/////////////////////////////////////////
                        $userEmail = $getConsult->email;
                        $brochureLink = null;
                        $brochureAbsolutePath = null;
                        $propBrouchers = $checkProj->brochure;
                        if(!empty($propBrouchers)){
                            $storagePath = public_path('storage');
                                // Filter existing files only, then map to URLs
                            foreach ($propBrouchers as $relativePath) {
                                $relativePath = trim($relativePath);
                                if (empty($relativePath)) continue;
                                        
                                $fullPath = $storagePath . '/' . ltrim($relativePath, '/');
                                if (file_exists($fullPath)) {
                                    $brochureAbsolutePath = $fullPath;
                                    break; // Use first existing file
                                }
                            }
                        }
                            if ($brochureAbsolutePath) {
                                if($userEmail){
                                    try {
                                        \Mail::html("
                                            <h1>Hello,</h1>
                                            <p>Thank you for your interest in <strong>{$checkProj->name}</strong>.</p>
                                            <p>Please find the brochure attached to this email.</p>
                                            <p>Best regards,<br/>" . htmlspecialchars(setting('email_from_name', config('app.name'))) . "</p>
                                        ", function ($message) use ($userEmail, $brochureAbsolutePath, $checkProj) {
                                            $message->to($userEmail)
                                                    ->subject("Brochure for {$checkProj->name}")
                                                    ->from(
                                                        setting('email_from_address', config('mail.from.address')),
                                                        setting('email_from_name', config('app.name'))
                                                    )
                                                    ->attach($brochureAbsolutePath, [
                                                        'as' => 'Brochure-' . basename($brochureAbsolutePath),
                                                        'mime' => mime_content_type($brochureAbsolutePath),
                                                    ]);
                                        });
                                    
                                    } catch (\Exception $e) {
                                    
                                        // dd($e->getMessage());
                                    
                                        info('Failed to send brochure email: ' . $e->getMessage());
                                        return $response
                                                ->setPreviousUrl(route('consult.index'))
                                                ->setMessage('Failed to send brochure email: ' . $e->getMessage());
                                        // Log but don't stop execution
                                    }
                                }
                            }
                        //////////////////////////////////////////////////////////////////////USED CODE/////////////////////////////////////////


                    }
                }
            }
            else{
                return $response
                ->setPreviousUrl(route('consult.index'))
                ->setMessage('Given Lead Has Not Project Attached');
            }

            return $response
                ->setPreviousUrl(route('consult.index'))
                ->setMessage('Brochure Email Send To User Successfully');
        }
        else if($getConsult->is_floor_plan){
            if($project_id != null){
                $checkProj = Project::where('id',$project_id)->first();
                if($checkProj == null){
                    return $response
                    ->setPreviousUrl(route('consult.index'))
                    ->setMessage('Given Consult Project Not Found. Does not exists. May be Deleted');
                }
                // dd($checkProj);
                $getConsultEmails = ConsultEmail::where('consult_id',$getConsult->id)
                                ->where('is_floor_plan',1)->get();
                if(!$getConsultEmails->isEmpty()){
                    foreach ($getConsultEmails as $key => $record) {
                        $userEmail = $record->email;

                        //////////////////////////////////////////////////////////////////////USED CODE/////////////////////////////////////////
                        $getProjectFloorPlans = ProjectFloorPlan::where('project_id', $checkProj->id)->get();
                        // Filter only those with valid floor_plan_url
                        $validFloorPlans = $getProjectFloorPlans->filter(function ($item) {
                            return !empty(trim($item->floor_plan_url));
                        });
                    
                        if ($validFloorPlans->isEmpty()) {
                            // info("No valid floor plans found for project ID: {$checkProj->id}");
                            return $response
                                ->setPreviousUrl(route('consult.index'))
                                ->setMessage("No valid floor plans found for project ID: {$checkProj->id}");
                        } 
                        else {
                            if ($userEmail) {
                                try {
                                    // We'll pick the first valid floor plan (you can extend to multiple later)
                                    $plan = $validFloorPlans->first();
                                    $url = trim($plan->floor_plan_url);
                                     
                                    $attachmentPath = null;
                                    $attachmentName = null;
                                    $attachmentMime = null;
                                
                                    if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
                                        // 🔽 EXTERNAL: Download from URL
                                        $fileName = basename(parse_url($url, PHP_URL_PATH));
                                        if (empty($fileName)) {
                                            $fileName = "floor-plan-{$plan->id}.jpg";
                                        }
                                        $fileName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $fileName);
                                    
                                        $tempFilePath = sys_get_temp_dir() . '/' . $fileName;
                                        $imageContent = @file_get_contents($url);
                                    
                                        if ($imageContent === false) {
                                            info("Failed to download floor plan from URL: {$url}");
                                            return $response
                                                ->setPreviousUrl(route('consult.index'))
                                                ->setMessage('Could not download floor plan from the provided link.');
                                        }
                                       
                                        if (file_put_contents($tempFilePath, $imageContent) === false) {
                                            info("Failed to save downloaded floor plan: {$tempFilePath}");
                                            return $response
                                                ->setPreviousUrl(route('consult.index'))
                                                ->setMessage('Could not save downloaded floor plan.');
                                        }
                                 
                                        $attachmentPath = $tempFilePath;
                                        $attachmentName = $fileName;
                                        $attachmentMime = $this->guessMimeType($tempFilePath) ?? 'application/octet-stream';
                                    
                                        // Flag to clean up temp file after email send
                                        $cleanupTempFile = true;                  
                                    } 
                                    else {
                                        // 📁 INTERNAL: Local asset path (e.g. service/image.png)
                                        $storagePath = public_path('storage');
                                        $cleanPath = ltrim($url, '/'); // Remove leading slash
                                        $fullLocalPath = $storagePath . '/' . $cleanPath;
                                    
                                        if (!file_exists($fullLocalPath)) {
                                            info("Local floor plan file not found: {$fullLocalPath}");
                                            return $response
                                                ->setPreviousUrl(route('consult.index'))
                                                ->setMessage('Requested floor plan is not available locally.');
                                        }
                                    
                                        $attachmentPath = $fullLocalPath;
                                        $attachmentName = basename($cleanPath);
                                        $attachmentMime = mime_content_type($fullLocalPath) ?: 'application/octet-stream';
                                    
                                        $cleanupTempFile = false; // No cleanup needed for local files
                                    }
                                   
                                    // ✉️ Send Email with Attachment
                                    \Mail::html("
                                        <h1>Hello,</h1>
                                        <p>Thank you for your interest in <strong>{$checkProj->name}</strong>.</p>
                                        <p>Please find the requested floor plan attached.</p>
                                        <p>Best regards,<br/>" . htmlspecialchars(setting('email_from_name', config('app.name'))) . "</p>
                                    ", function ($message) use ($userEmail, $attachmentPath, $attachmentName, $attachmentMime, $checkProj) {
                                        $message->to($userEmail)
                                                ->subject("Floor Plan: {$checkProj->name}")
                                                ->from(
                                                    setting('email_from_address', config('mail.from.address')),
                                                    setting('email_from_name', config('app.name'))
                                                )
                                                ->attach($attachmentPath, [
                                                    'as' => $attachmentName,
                                                    'mime' => $attachmentMime,
                                                ]);
                                    });
                                

                                    // 🔧 Cleanup: Only delete temp file if it was downloaded
                                    if (isset($cleanupTempFile) && $cleanupTempFile) {
                                        @unlink($attachmentPath);
                                    }
                                
                                } catch (\Exception $e) {
                                    info('Failed to send floor plan email: ' . $e->getMessage());
                                    return $response
                                                ->setPreviousUrl(route('consult.index'))
                                                ->setMessage('Failed to process or send floor plan. '.$e->getMessage());
                                }
                            }
                        }
                        //////////////////////////////////////////////////////////////////////USED CODE/////////////////////////////////////////

                    }
                }
                else{
                    $checkConsultEmail = ConsultEmail::where('consult_id',$getConsult->id)->where('email',$getConsult->email)
                                ->where('is_floor_plan',1)->first();
                    if(!$checkConsultEmail){
                        $newConsultEmail = new ConsultEmail;
                        $newConsultEmail->consult_id = $getConsult->id;
                        $newConsultEmail->email = $getConsult->email;
                        $newConsultEmail->is_floor_plan = 1;
                        $newConsultEmail->save();
                        $userEmail = $getConsult->email;

                        //////////////////////////////////////////////////////////////////////USED CODE/////////////////////////////////////////

                        $getProjectFloorPlans = ProjectFloorPlan::where('project_id', $checkProj->id)->get();
                        // Filter only those with valid floor_plan_url
                        $validFloorPlans = $getProjectFloorPlans->filter(function ($item) {
                            return !empty(trim($item->floor_plan_url));
                        });
                    
                        if ($validFloorPlans->isEmpty()) {
                            // info("No valid floor plans found for project ID: {$checkProj->id}");
                            return $response
                                ->setPreviousUrl(route('consult.index'))
                                ->setMessage("No valid floor plans found for project ID: {$checkProj->id}");
                        } 
                        else {
                            if ($userEmail) {
                                try {
                                    // We'll pick the first valid floor plan (you can extend to multiple later)
                                    $plan = $validFloorPlans->first();
                                    $url = trim($plan->floor_plan_url);
                                     
                                    $attachmentPath = null;
                                    $attachmentName = null;
                                    $attachmentMime = null;
                                
                                    if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
                                        // 🔽 EXTERNAL: Download from URL
                                        $fileName = basename(parse_url($url, PHP_URL_PATH));
                                        if (empty($fileName)) {
                                            $fileName = "floor-plan-{$plan->id}.jpg";
                                        }
                                        $fileName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $fileName);
                                    
                                        $tempFilePath = sys_get_temp_dir() . '/' . $fileName;
                                        $imageContent = @file_get_contents($url);
                                    
                                        if ($imageContent === false) {
                                            info("Failed to download floor plan from URL: {$url}");
                                            return $response
                                                ->setPreviousUrl(route('consult.index'))
                                                ->setMessage('Could not download floor plan from the provided link.');
                                        }
                                       
                                        if (file_put_contents($tempFilePath, $imageContent) === false) {
                                            info("Failed to save downloaded floor plan: {$tempFilePath}");
                                            return $response
                                                ->setPreviousUrl(route('consult.index'))
                                                ->setMessage('Could not save downloaded floor plan.');
                                        }
                                 
                                        $attachmentPath = $tempFilePath;
                                        $attachmentName = $fileName;
                                        $attachmentMime = $this->guessMimeType($tempFilePath) ?? 'application/octet-stream';
                                    
                                        // Flag to clean up temp file after email send
                                        $cleanupTempFile = true;                  
                                    } 
                                    else {
                                        // 📁 INTERNAL: Local asset path (e.g. service/image.png)
                                        $storagePath = public_path('storage');
                                        $cleanPath = ltrim($url, '/'); // Remove leading slash
                                        $fullLocalPath = $storagePath . '/' . $cleanPath;
                                    
                                        if (!file_exists($fullLocalPath)) {
                                            info("Local floor plan file not found: {$fullLocalPath}");
                                            return $response
                                                ->setPreviousUrl(route('consult.index'))
                                                ->setMessage('Requested floor plan is not available locally.');
                                        }
                                    
                                        $attachmentPath = $fullLocalPath;
                                        $attachmentName = basename($cleanPath);
                                        $attachmentMime = mime_content_type($fullLocalPath) ?: 'application/octet-stream';
                                    
                                        $cleanupTempFile = false; // No cleanup needed for local files
                                    }
                                   
                                    // ✉️ Send Email with Attachment
                                    \Mail::html("
                                        <h1>Hello,</h1>
                                        <p>Thank you for your interest in <strong>{$checkProj->name}</strong>.</p>
                                        <p>Please find the requested floor plan attached.</p>
                                        <p>Best regards,<br/>" . htmlspecialchars(setting('email_from_name', config('app.name'))) . "</p>
                                    ", function ($message) use ($userEmail, $attachmentPath, $attachmentName, $attachmentMime, $checkProj) {
                                        $message->to($userEmail)
                                                ->subject("Floor Plan: {$checkProj->name}")
                                                ->from(
                                                    setting('email_from_address', config('mail.from.address')),
                                                    setting('email_from_name', config('app.name'))
                                                )
                                                ->attach($attachmentPath, [
                                                    'as' => $attachmentName,
                                                    'mime' => $attachmentMime,
                                                ]);
                                    });
                                

                                    // 🔧 Cleanup: Only delete temp file if it was downloaded
                                    if (isset($cleanupTempFile) && $cleanupTempFile) {
                                        @unlink($attachmentPath);
                                    }
                                
                                } catch (\Exception $e) {
                                    info('Failed to send floor plan email: ' . $e->getMessage());
                                    return $response
                                                ->setPreviousUrl(route('consult.index'))
                                                ->setMessage('Failed to process or send floor plan. '.$e->getMessage());
                                }
                            }
                        }
                        //////////////////////////////////////////////////////////////////////USED CODE/////////////////////////////////////////
                    }
                }
            }
            else{
                return $response
                ->setPreviousUrl(route('consult.index'))
                ->setMessage('Given Lead Has Not Project Attached');
            }
            
            return $response
                ->setPreviousUrl(route('consult.index'))
                ->setMessage('Floor Plan Email Send To User Successfully');

        }
        else{
            return $response
            ->setPreviousUrl(route('consult.index'))
            ->setMessage('Given Lead is Not For Either Brochure and FloorPlan');
        }
      
    }




        private function guessMimeType(string $filePath): string
    {
    
        return mime_content_type($filePath) ?: 'application/octet-stream';
        // // First try to detect via file content
        // $mimeType = @mime_content_type($filePath);
        // if ($mimeType && $mimeType !== 'application/octet-stream') {
        //     return $mimeType;
        // }

        // // Fallback: guess by file extension
        // $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        // switch ($ext) {
        //     case 'jpg':
        //     case 'jpeg':
        //         return 'image/jpeg';
        //     case 'png':
        //         return 'image/png';
        //     case 'gif':
        //         return 'image/gif';
        //     case 'pdf':
        //         return 'application/pdf';
        //     case 'webp':
        //         return 'image/webp';
        //     case 'bmp':
        //         return 'image/bmp';
        //     default:
        //         return 'application/octet-stream'; // Generic binary type
        // }
    }


}
