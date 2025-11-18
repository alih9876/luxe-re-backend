<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Offer;
use Botble\Base\Enums\BaseStatusEnum;
use Assets;
use Illuminate\Support\Str;
use RvMedia;
use DOMDocument;

use App\PushLead;
use Illuminate\Support\Arr;


use DOMXPath;
use App\Services\LeadPushService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Botble\Base\Events\BeforeEditContentEvent;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Botble\Blog\Http\Resources\ListPostResource;
use Botble\Base\Events\CreatedContentEvent;
use Botble\Base\Events\DeletedContentEvent;
use Botble\Base\Events\UpdatedContentEvent;
use Botble\Blog\Models\Post;
use Botble\Blog\Repositories\Interfaces\PostInterface;
use Botble\Blog\Supports\FilterPost;
use Botble\Slug\Repositories\Interfaces\SlugInterface;
use Illuminate\Support\Facades\File;
use Botble\Dashboard\Http\Controllers\DashboardController;

use EmailHandler;
// use Maatwebsite\Excel\Excel;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Botble\Contact\Http\Requests\ContactRequestApi;
use Botble\Contact\Repositories\Interfaces\ContactInterface;
use Botble\RealEstate\Http\Requests\ConsultRequestApi;
use Botble\RealEstate\Http\Requests\NewsLetterRequest;
use Botble\Career\Http\Requests\CareerApplicantRequest;
use Botble\RealEstate\Repositories\Interfaces\ConsultInterface;

use Botble\ACL\Repositories\Interfaces\UserInterface;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;

use Botble\Dashboard\Repositories\Interfaces\DashboardWidgetInterface;
use Botble\Dashboard\Repositories\Interfaces\DashboardWidgetSettingInterface;
use Exception;
use SlugHelper;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\Eloquent\Relations\HasMany;

use Intervention\Image\Facades\Image as Image;
use Illuminate\View\View;
use Auth;
use App\NewsLetter;
use DB;
use Botble\RealEstate\Models\Property;
use Botble\Career\Models\Career;
use Botble\RealEstate\Models\PropertyCategories;
use Botble\RealEstate\Models\ProjectAttractions;
use Botble\RealEstate\Models\PropertyAttractions;
use Botble\RealEstate\Models\ProjectCategories;
use Botble\RealEstate\Models\Project;

use Botble\RealEstate\Models\DldTransaction;

use Botble\RealEstate\Models\Testimonial;
use Botble\RealEstate\Models\Investor;
use Botble\RealEstate\Models\Template;
use Botble\Page\Models\Page;
use Botble\Slug\Models\Slug;
use Botble\Base\Models\MetaBox;
use Botble\RealEstate\Models\PropertyTempImages;
use Botble\RealEstate\Models\DubaiLocations;

use Botble\RealEstate\Models\Category;
use Botble\RealEstate\Models\Agent;
use Botble\RealEstate\Models\Feature;
use Botble\RealEstate\Models\ProjectSite;
use Botble\RealEstate\Models\ProjectFloorPlan;
use Session;
use Theme;
use Botble\RealEstate\Repositories\Interfaces\CategoryInterface;
use Botble\RealEstate\Repositories\Interfaces\ProjectInterface;
use Botble\RealEstate\Repositories\Interfaces\InvestorInterface;
use Botble\RealEstate\Repositories\Interfaces\PropertyInterface;
use Botble\Page\Repositories\Interfaces\PageInterface;
use Illuminate\Contracts\Auth\Guard;
use Botble\RealEstate\Http\Requests\PropertyRequest;
use Botble\RealEstate\Imports\PropertiesImport;
use Botble\RealEstate\Imports\ProjectImport;
use Botble\RealEstate\Imports\InvestorImport;
use Maatwebsite\Excel\Facades\Excel;

use Botble\RealEstate\Models\Consult;
use Botble\RealEstate\Models\ConsultEmail;

use Botble\Career\Http\Requests\CareerRequest;
use Botble\Career\Repositories\Interfaces\CareerInterface;
use Botble\Career\Repositories\Interfaces\CareerApplicantInterface;


class HomeController extends Controller
{
    private $excel;
    protected $careerRepository;
    protected $careerApplicantRepository;

    function __construct(Excel $excel,CareerInterface $careerRepository, CareerApplicantInterface $careerApplicantRepository )
    {
        $this->excel=$excel;
        $this->careerRepository = $careerRepository;
        $this->careerApplicantRepository = $careerApplicantRepository;
    }

    public function search(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
        $response_data = array();
        $purpose = null;
        $sort = 'price-lh';
        $sortOrder = 'ASC';
        $completion_status = null;
        $projectRepository = app(ProjectInterface::class);
        $currentPage = $request->input('page', 1); // default to 1 if not passed
        $category_id = $request->category_id;
        $investor_id = $request->investor_id;
        $location_id = $request->location_id;
        $bedrooms = $request->bedrooms;
        $bathrooms = $request->bathrooms;
        $area = $request->area;
        $price = $request->price;
        $sort_by_price = $request->sort_by_price;
        $new_launch = $request->new_launch;
        $search_text = $request->search_text;
  


        if($sort_by_price){
            if($sort_by_price == 1){  // ASCENDING
                $sort = 'price-lh';
                $sortOrder = 'ASC';
            }
            else if($sort_by_price == 2){ // DESCENDING
                $sort = 'price-hl';
                $sortOrder = 'DESC';
            }
            else{
                $sort = 'price-lh';
                $sortOrder = 'ASC';
            }
        }
        else{
            // $sort = 'price-lh';
            // $sortOrder = 'ASC';
            $sort = 'newest';
            $sortOrder = 'DESC';
        
        }
  
     
        if($new_launch == 1){  // ASCENDING
            $sort = 'new_launch';
            $sortOrder = 'DESC';
        }
        else if($new_launch == 0){ // DESCENDING
        
            $sort = 'newest';
            $sortOrder = 'DESC';
        }
        else{
            $sort = 'newest';
            $sortOrder = 'DESC'; 
        }
   
        $filters = [
            // 'completion_status' => $completion_status,
            // 'purpose' => $purpose,
            'isArea' => 1,
            'category_id' => $category_id,
            'investor_id' => $investor_id,
            'dubai_location_id' => $location_id,
            'bedroom' => $bedrooms,
            'bathroom' => $bathrooms,
            'max_area' => $area,
            'max_price' => $price,
            'sort_by' => $sort,
            'keyword' => $search_text,
        ];
   
        $params = [
            'paginate' => [
                'per_page'      => 8,
                // 'current_paged' => 1,
                'current_paged' => $currentPage,
            ],
            'order_by' => ['re_projects.price_from' => $sortOrder],
        ];
        $projects = $projectRepository->getProjects($filters, $params);
        // $properties = $propertyRepository->getPropertiesWithContent($filters, $params);
        if(!$projects->isEmpty()){
            foreach ( $projects as $key => $value) {
                if($value->agent){
                    $valueAgent = $value->agent;
                    // $agentPhone = $valueAgent->phone;
                    // $agentEmail = $valueAgent->email;
                    $rawPhone = $valueAgent->phone;
                    $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                    $agentPhone = trim($agentPhone); // Just in case


                    $rawEmail = trim($valueAgent->email);
                    $agentEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
                    $agentWhatsApp = $agentPhone;

                  

                     // Validate email
                 
                }
                else{
                    $agentPhone = null;
                    $agentEmail = null;
                    $agentWhatsApp = null;
                }

                if($value->images){
                    $projectDefaultImageNew = get_image_url($value->banner_image_updated);
                    if($projectDefaultImageNew != null){
                        $projectDefaultImage3 = $projectDefaultImageNew;
                    }
                    else{
                        $projectDefaultImage3 = get_image_url($value->image);
                    }
                }
                else{
                     $projectDefaultImage3 = null;
                     $projectDefaultImageNew = null;
                }


                $logoDev = null;
                $slugData = Slug::where('reference_id',$value->id)->where('prefix','projects')->first();
                if($slugData){
                    $propSlug = $slugData->key;
                }
                else{
                    $propSlug = null; 
                }
                $getPropInvestor = Investor::where('id',$value->investor_id)->first();
                if($getPropInvestor){
                    $developerLogo = $getPropInvestor->developer_logo;
                    $DefaultImage = asset('storage/' .$developerLogo);
                    $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                    $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
         
                    // Ensure there's a slash between folder and filename if missing
                    $logoDev = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $logo);
                }
                else{
                    $logoDev = null;
                }
            
                if($value->location){
                    $dubaiLocation= $value->location; 
                }
                else if($value->dubai_location){
                    $getDubaiLocation = $value->dubai_location;
                    $dubaiLocation=$getDubaiLocation->community;
                }
                else{
                    $dubaiLocation = null;
                }

                $result_array[] = [
                    'id' => $value->id,
                    // 'purpose' => $value->purpose,
                    'developer_logo' => $logoDev,
                    'completion_status' => $value->completion_status,
                    'name' => $value->name,
                    'slug' => $propSlug,
                    // 'image' => get_image_url($value->default_image),
                    'image' => $projectDefaultImage3,
                    'price_unit' => $value->price_unit ? $value->price_unit : 'AED',
                    'price' => $value->price_from ? $value->price_from : 0,
                    'type' => $value->category ? $value->category->name : '',
                    'location' => $dubaiLocation,
                    'number_bedroom' => $value->number_bedroom,
                    'number_bathroom' => $value->number_bathroom,
                    'square' => $value->area_from ? $value->area_from .' sq.ft' : 0  .' sq.ft',
                    'agent_phone' => $agentPhone,
                    'agent_email' => $agentEmail,
                    'agent_whatsapp' => $agentWhatsApp,
                ];   
            }
        }

        $responseData = [
            'data' => $result_array,
            'pagination' => [
                    'total' => $projects->total(),           // Total number of items
                    'per_page' => $projects->perPage(),      // Items per page
                    'current_page' => $projects->currentPage(), // Current page number
                    'last_page' => $projects->lastPage(),    // Last page number
                    'from' => $projects->firstItem(),        // Index of the first item on this page
                    'to' => $projects->lastItem(),           // Index of the last item on this page
                    'links' => [
                        'first' => $projects->url(1),         // URL for the first page
                        'last' => $projects->url($projects->lastPage()), // URL for the last page
                        'prev' => $projects->previousPageUrl(), // URL for the previous page (null if none)
                        'next' => $projects->nextPageUrl(),     // URL for the next page (null if none)
                    ],
            ],
        ];
        return $response
        ->setData($responseData)
           // ->setError()
            // ->setMessage($ex->getMessage())
          // ->setMessage('Results Retrieved')
        ->toApiResponse();

     
       
    }


    //       public function home(Request $request, BaseHttpResponse $response)
    // {
      
    //     $totalPublishedProjects = 0;
    //     $sale_projects = array();
    //     $saleProjects = array();
    //     $rentProjects = array();
    //     $offPlanProjects = array();
    //     $projectRepository = app(ProjectInterface::class);
     
      
    //     $filters = [
    //         // 'completion_status' => 'off_plan',
    //         'status' => 'selling',
    //         'isArea' => 1,
    //     ];

    //     $params = [
    //         'paginate' => [
    //             'per_page'      => 12,
    //             'current_paged' => 1,
    //         ],
    //         'order_by' => ['re_projects.updated_at' => 'DESC'],
    //     ];


    //     $forOffPlanProjects = $projectRepository->getProjects($filters, $params);
    //     // $forOffPlanProjects=$forOffPlanProjects['props'];
    //     if(!$forOffPlanProjects->isEmpty()){
    //         foreach ( $forOffPlanProjects as $key => $value) {
           
    //             if($value->agent){
    //                 $valueAgent = $value->agent;
    //                 $agentPhone = $valueAgent->phone;
    //                 $agentEmail = $valueAgent->email;
    //                 $agentWhatsApp = $agentPhone;
    //             }
    //             else{
    //                 $agentPhone = null;
    //                 $agentEmail = null;
    //                 $agentWhatsApp = null;
    //             }
    //             if($value->images){
    //                 // $projectDefaultImage3 = asset('storage/' . $value->image);
    //                 $projectDefaultImageNew = get_image_url($value->banner_image_updated);
    //                 if($projectDefaultImageNew != null){
    //                     $projectDefaultImage3 = $projectDefaultImageNew;
    //                 }
    //                 else{
    //                     $projectDefaultImage3 = get_image_url($value->image);
    //                 }
    //             }
    //             else{
    //                  $projectDefaultImage3 = null;
    //                  $projectDefaultImageNew = null;
    //             }

    //             // $slugData = Slug::where('reference_id',$value->id)->where('prefix',SlugHelper::getPrefix(Property::class))->first();
    //             $slugData = Slug::where('reference_id',$value->id)->where('prefix','projects')->first();
    //             if($slugData){
    //                 $projSlug3 = $slugData->key;
    //             }
    //             else{
    //                 $projSlug3 = null; 
    //             }

    //             if($value->dubai_location){
    //                 $getDubaiLocation = $value->dubai_location;
    //                 $dubaiLocation3=$getDubaiLocation->city;
    //             }
    //             else{
    //                 $dubaiLocation3= $value->location;
    //             }
                

    //             $getProjInvestor3 = Investor::where('id',$value->investor_id)->first();
    //             if($getProjInvestor3){
    //                 $developerLogo3 = $getProjInvestor3->developer_logo;
    //                 $DefaultImage3 = asset('storage/' .$developerLogo3);
    //                 $logo3 = str_replace(['\\"', '"'], '', $DefaultImage3);
    //                 $logo3 = str_replace(['\\"', '\\\\', '\\'], '', $logo3);
         
    //                 // Ensure there's a slash between folder and filename if missing
    //                 $logoDev3 = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $logo3);
    //             }
    //             else{
    //                 $logoDev3 = null;
    //             }


    //             $offPlanProjects[] = [
    //                 'id' => $value->id,
    //                 // 'purpose' => $value->purpose,
    //                 'completion_status' => $value->completion_status,
    //                 'name' => $value->name,
    //                 'developer_logo' => $logoDev3,
    //                 'slug' => $projSlug3,
    //                 'image' => $projectDefaultImage3,
    //                 // 'image_new' => $projectDefaultImageNew,
    //                 'price_unit' => $value->price_unit ? $value->price_unit : 'AED',
    //                 'price' => $value->price_from ? $value->price_from : 0,
    //                 'type' => $value->category ? $value->category->name : '',
    //                 'location' => $dubaiLocation3,
    //                 'number_bedroom' => $value->number_bedroom,
    //                 'number_bathroom' => $value->number_bathroom,
    //                 // 'square' => $value->square ? $value->square .' sq.ft' : 0  .' sq.ft',
    //                 'square' => $value->area_from ? $value->area_from .' sq.ft' : 0  .' sq.ft',
    //                 'agent_phone' => $agentPhone,
    //                 'agent_email' => $agentEmail,
    //                 'agent_whatsapp' => $agentWhatsApp,
    //             ];   
    //         }
         
    //     }


    //     $result_array = array();
    //     $sale_projects = [
    //         'forSale' => $saleProjects,
    //         'forRent' => $rentProjects,
    //         'forOffPlan' => $offPlanProjects,
    //     ];
        
    //     $logo =get_image_url(setting('admin_logo'));
    //     $banner = get_image_url(setting('theme-flex-home-vi-home_banner'));
  
      
    //     $HomePage = Page::where('name','Home')->first();
    //     if($HomePage){
    //         $pageBanner = $HomePage->image;
    //         $pageBannerImage =  asset('storage/' . $pageBanner);
           
          
    //         $seoMeta = MetaBox::where('reference_id', $HomePage->id)->where('reference_type','Botble\Page\Models\Page')->first();
    //         if($seoMeta){
    //             $seoMetaDec = $seoMeta->meta_value;
    //             $metaTitle =  $seoMetaDec[0]['seo_title'];
    //             $metaDesc =  $seoMetaDec[0]['seo_description'];
    //         }
    //         else{
    //             $metaTitle =  null;
    //             $metaDesc =  null;
    //         }
    //     }


    //     // $getTopDevelopers = Investor::where('is_featured',1)->orderBy('id','DESC')->limit(10)->get();
    //     $getTopDevelopers = Investor::whereNotNull('banner_image')
    //     ->whereNotNull('description')
    //     ->whereHas('slug', function ($query) {
    //             $query->where('reference_type', 'Botble\RealEstate\Models\Investor')
    //                   ->where('prefix', 'investors');
    //     })
    //       ->withCount([
    //         'projects as projects_count' => function ($query) {
    //             $query->where('status', 'selling'); // Only count projects with status = 1
    //         }
    //         ])
    //     ->orderBy('projects_count', 'DESC') // Sort by number of projects
    //     ->orderBy('id','DESC')
    //     ->limit(6)->get();
        
    //     $developers = array();
    //     $communities = array();
    //     $blogs = array();
    //     if(!$getTopDevelopers->isEmpty()){
    //         foreach ($getTopDevelopers as $key => $top1) {
    //             if($top1->banner_image){
    //                 $defaultBannerImageNew = get_image_url($top1->banner_image_updated);
    //                 if($defaultBannerImageNew != null){
    //                     $defaultBannerImage = $defaultBannerImageNew;
    //                 }
    //                 else{
    //                     $defaultBannerImage = get_image_url($top1->banner_image);
    //                 }
    //             }
    //             else{
    //                 $defaultBannerImage = get_image_url('developer-banners/placeholder.png');
    //             }
             
    //             $defaultLogoImage = get_image_url($top1->developer_logo);

    //             // $developerLogo = $top1->developer_logo;
    //             // $DefaultImage = asset('storage/' .$developerLogo);
    //             // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
    //             // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
    //             // // Ensure there's a slash between folder and filename if missing
    //             // $logoDev = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $logo);

    //             $checkSlug = Slug::where('reference_id',$top1->id)->where('reference_type','Botble\RealEstate\Models\Investor')->first();
    //             if($checkSlug){
    //                 $slugDat = $checkSlug->key;
    //             }
    //             else
    //             {
    //                 $newSlug = new Slug;
    //                 $newSlug->key = Str::slug($top1->name);
    //                 $newSlug->reference_id = $top1->id;
    //                 $newSlug->reference_type = 'Botble\RealEstate\Models\Investor';
    //                 $newSlug->prefix = 'investors';
    //                 $newSlug->created_at = Carbon::now();
    //                 $newSlug->save();
    //                 $slugDat = $newSlug->key;
    //             }


    //             $developers[] = [
    //                 'id' => $top1->id,
    //                 'name' => $top1->name,
    //                 'logo' => $defaultLogoImage,
    //                 'banner_image' => $defaultBannerImage,
    //                 'slug' => $slugDat,
    //                 'projects_count' => $top1->projects_count,
    //             ];
    //         }
    //     }




    //     // $getTopCommunities = DubaiLocations::where('is_featured',1)->orderBy('id','DESC')->limit(10)->get();
    //     $getTopCommunities = DubaiLocations::whereNotNull('content')
    //     ->whereNotNull('banner_image')
    //     ->whereHas('slug', function ($query) {
    //         $query->where('reference_type', 'Botble\RealEstate\Models\DubaiLocations')
    //               ->where('prefix', 'communities');
    //     })
    //         ->withCount([
    //         'projects as projects_count' => function ($query) {
    //             $query->where('status', 'selling'); // Only count projects with status = 1
    //         }
    //         ])
    //     ->orderBy('projects_count', 'DESC') // Sort by number of projects
    //     ->orderBy('id','DESC')
    //     ->limit(6)->get();
     
    //     if(!$getTopCommunities->isEmpty()){
    //         foreach ($getTopCommunities as $key => $top2) {
    //             $comSlug = optional($top2->slug)->key;
    //             if($comSlug == null){
    //                 continue;
    //             }
    //             if($top2->banner_image){
    //              $CommImageNew = get_image_url($top2->banner_image_updated);
    //                 if($CommImageNew != null){
    //                     $CommImage = $CommImageNew;
    //                 }
    //                 else{
    //                      $CommImage = get_image_url($top2->banner_image);
    //                 }
    //             }
    //             else{
    //                 $CommImage = get_image_url('community_image2.jpeg');  
    //             }
    //             $communities[] = [
    //                 'id' => $top2->id,
    //                 'slug'=> $comSlug, // safe access to the key
    //                 'community' => $top2->community,
    //                 'banner_image' => $CommImage,
    //                 'projects_count' => $top2->projects_count,
    //             ];
    //         }
    //     }






    //     $getTopBlogs = Post::where('status','published')
    //     ->with(['slugable'])
    //     ->orderBy('id','DESC')
    //     ->limit(6)->get();
    //     if(!$getTopBlogs->isEmpty()){
    //         foreach ($getTopBlogs as $key => $blog) {
    //             $blogs[] = [
    //                     'id' => $blog->id,
    //                     'slug' => $blog->slug,
    //                     'name' => $blog->name,
    //                     'image' => RvMedia::url($blog->image) ?? null,
    //             ];
    //         }
    //     }


    //     $result_array = [
    //         // 'logo_image' => Theme::asset()->url('images/logo.png'),
    //         // 'banner_image' => Theme::asset()->url('images/banner.jpg'),
    //         // 'logo_image' => $logo,
    //         'id' => $HomePage->id,
    //         'page_name' => $HomePage->name,
    //         'meta_title' => $metaTitle,
    //         'meta_description' => $metaDesc,
    //         'banner_image' => $pageBannerImage,
    //         'page_content' => $HomePage->content,
    //         // 'total_published_properties' => $totalPublishedProjects,
    //         'sale_properties' => $sale_projects,
    //         'top_developers' => $developers,
    //         'top_communities' => $communities,
    //         'top_blogs' => $blogs,
    //     ];
   

    //     return $response
    //     ->setData($result_array)
    //     // ->setError()
    //     // ->setMessage($ex->getMessage())
    //       // ->setMessage('Results Retrieved')
    //     ->toApiResponse();
   

    // }


      public function home(Request $request, BaseHttpResponse $response)
    {
      
        $totalPublishedProjects = 0;
        $sale_projects = array();
        $saleProjects = array();
        $rentProjects = array();
        $offPlanProjects = array();
        $projectRepository = app(ProjectInterface::class);
     
        $search_data = array();
        $search_data = [
            'order_by' => $request->order_by,
        ];

        $filters = [
            // 'completion_status' => 'off_plan',
            'status' => 'selling',
            'isArea' => 1,
        ];

        $params = [
            'paginate' => [
                'per_page'      => 12,
                'current_paged' => 1,
            ],
            'order_by' => ['re_projects.updated_at' => 'DESC'],
        ];


        $forOffPlanProjects = $projectRepository->getProjects($filters, $params);
        // $forOffPlanProjects=$forOffPlanProjects['props'];
        if(!$forOffPlanProjects->isEmpty()){
            foreach ( $forOffPlanProjects as $key => $value) {
           
                if($value->agent){
                    $valueAgent = $value->agent;
                    // $agentPhone = $valueAgent->phone;
                    // $agentEmail = $valueAgent->email;

                    $rawPhone = $valueAgent->phone;
                    $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                    $agentPhone = trim($agentPhone); // Just in case
                    $rawEmail = trim($valueAgent->email);
                    $agentEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
                    $agentWhatsApp = $agentPhone;
                }
                else{
                    $agentPhone = null;
                    $agentEmail = null;
                    $agentWhatsApp = null;
                }
                if($value->images){
                    // $projectDefaultImage3 = asset('storage/' . $value->image);
                    $projectDefaultImageNew = get_image_url($value->banner_image_updated);
                    if($projectDefaultImageNew != null){
                        $projectDefaultImage3 = $projectDefaultImageNew;
                    }
                    else{
                        $projectDefaultImage3 = get_image_url($value->image);
                    }
                }
                else{
                     $projectDefaultImage3 = null;
                     $projectDefaultImageNew = null;
                }

                // $slugData = Slug::where('reference_id',$value->id)->where('prefix',SlugHelper::getPrefix(Property::class))->first();
                $slugData = Slug::where('reference_id',$value->id)->where('prefix','projects')->first();
                if($slugData){
                    $projSlug3 = $slugData->key;
                }
                else{
                    $projSlug3 = null; 
                }

        
                if($value->location){
                    $dubaiLocation3= $value->location; 
                }
                else if($value->dubai_location){
                    $getDubaiLocation = $value->dubai_location;
                    $dubaiLocation3=$getDubaiLocation->community;
                }
                else{
                    $dubaiLocation3 = null;
                }

                $getProjInvestor3 = Investor::where('id',$value->investor_id)->first();
                if($getProjInvestor3){
                    $developerLogo3 = $getProjInvestor3->developer_logo;
                    $DefaultImage3 = asset('storage/' .$developerLogo3);
                    $logo3 = str_replace(['\\"', '"'], '', $DefaultImage3);
                    $logo3 = str_replace(['\\"', '\\\\', '\\'], '', $logo3);
         
                    // Ensure there's a slash between folder and filename if missing
                    $logoDev3 = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $logo3);
                }
                else{
                    $logoDev3 = null;
                }


                $offPlanProjects[] = [
                    'id' => $value->id,
                    // 'purpose' => $value->purpose,
                    'completion_status' => $value->completion_status,
                    'name' => $value->name,
                    'developer_logo' => $logoDev3,
                    'slug' => $projSlug3,
                    'image' => $projectDefaultImage3,
                    // 'image_new' => $projectDefaultImageNew,
                    'price_unit' => $value->price_unit ? $value->price_unit : 'AED',
                    'price' => $value->price_from ? $value->price_from : 0,
                    'type' => $value->category ? $value->category->name : '',
                    'location' => $dubaiLocation3,
                    'number_bedroom' => $value->number_bedroom,
                    'number_bathroom' => $value->number_bathroom,
                    // 'square' => $value->square ? $value->square .' sq.ft' : 0  .' sq.ft',
                    'square' => $value->area_from ? $value->area_from .' sq.ft' : 0  .' sq.ft',
                    'agent_phone' => $agentPhone,
                    'agent_email' => $agentEmail,
                    'agent_whatsapp' => $agentWhatsApp,
                ];   
            }
         
        }


        $result_array = array();
        $sale_projects = [
            'forSale' => $saleProjects,
            'forRent' => $rentProjects,
            'forOffPlan' => $offPlanProjects,
        ];
        
        $logo =get_image_url(setting('admin_logo'));
        $banner = get_image_url(setting('theme-flex-home-vi-home_banner'));
  
      
        $HomePage = Page::where('name','Home')->first();
        if($HomePage){
            $pageBanner = $HomePage->image;
            $pageBannerImage =  asset('storage/' . $pageBanner);
           
          
            $seoMeta = MetaBox::where('reference_id', $HomePage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
        }


        // $getTopDevelopers = Investor::where('is_featured',1)->orderBy('id','DESC')->limit(10)->get();
        $getTopDevelopers = Investor::whereNotNull('banner_image')
        ->whereNotNull('description')
        ->whereHas('slug', function ($query) {
                $query->where('reference_type', 'Botble\RealEstate\Models\Investor')
                      ->where('prefix', 'investors');
        })
          ->withCount([
            'projects as projects_count' => function ($query) {
                $query->where('status', 'selling'); // Only count projects with status = 1
            }
            ])
        ->orderBy('projects_count', 'DESC') // Sort by number of projects
        ->orderBy('id','DESC')
        ->limit(6)->get();
        
        $developers = array();
        $communities = array();
        $blogs = array();
        if(!$getTopDevelopers->isEmpty()){
            foreach ($getTopDevelopers as $key => $top1) {
                if($top1->banner_image){
                    $defaultBannerImageNew = get_image_url($top1->banner_image_updated);
                    if($defaultBannerImageNew != null){
                        $defaultBannerImage = $defaultBannerImageNew;
                    }
                    else{
                        $defaultBannerImage = get_image_url($top1->banner_image);
                    }
                }
                else{
                    $defaultBannerImage = get_image_url('developer-banners/placeholder.png');
                }
             
                $defaultLogoImage = get_image_url($top1->developer_logo);

                // $developerLogo = $top1->developer_logo;
                // $DefaultImage = asset('storage/' .$developerLogo);
                // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                // // Ensure there's a slash between folder and filename if missing
                // $logoDev = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $logo);

                $checkSlug = Slug::where('reference_id',$top1->id)->where('reference_type','Botble\RealEstate\Models\Investor')->first();
                if($checkSlug){
                    $slugDat = $checkSlug->key;
                }
                else
                {
                    $CHECK = Slug::where('key',Str::slug($top1->name))->first();
                    if($CHECK){
                         $slugDat = $CHECK->key;
                    }
                    else{
                        $newSlug = new Slug;
                        $newSlug->key = Str::slug($top1->name);
                        $newSlug->reference_id = $top1->id;
                        $newSlug->reference_type = 'Botble\RealEstate\Models\Investor';
                        $newSlug->prefix = 'investors';
                        $newSlug->created_at = Carbon::now();
                        $newSlug->save();
                        $slugDat = $newSlug->key;
                    }   
                }


                $developers[] = [
                    'id' => $top1->id,
                    'name' => $top1->name,
                    'logo' => $defaultLogoImage,
                    'banner_image' => $defaultBannerImage,
                    'slug' => $slugDat,
                    'projects_count' => $top1->projects_count,
                ];
            }
        }




        // $getTopCommunities = DubaiLocations::where('is_featured',1)->orderBy('id','DESC')->limit(10)->get();
        $getTopCommunities = DubaiLocations::whereNotNull('content')
        ->whereNotNull('banner_image')
        ->whereHas('slug', function ($query) {
            $query->where('reference_type', 'Botble\RealEstate\Models\DubaiLocations')
                  ->where('prefix', 'communities');
        })
            ->withCount([
            'projects as projects_count' => function ($query) {
                $query->where('status', 'selling'); // Only count projects with status = 1
            }
            ])
        ->orderBy('projects_count', 'DESC') // Sort by number of projects
        ->orderBy('id','DESC')
        ->limit(6)->get();
     
        if(!$getTopCommunities->isEmpty()){
            foreach ($getTopCommunities as $key => $top2) {
                $comSlug = optional($top2->slug)->key;
                if($comSlug == null){
                    continue;
                }
                if($top2->banner_image){
                 $CommImageNew = get_image_url($top2->banner_image_updated);
                    if($CommImageNew != null){
                        $CommImage = $CommImageNew;
                    }
                    else{
                         $CommImage = get_image_url($top2->banner_image);
                    }
                }
                else{
                    $CommImage = get_image_url('community_image2.jpeg');  
                }
                $communities[] = [
                    'id' => $top2->id,
                    'slug'=> $comSlug, // safe access to the key
                    'community' => $top2->community,
                    'banner_image' => $CommImage,
                    'projects_count' => $top2->projects_count,
                ];
            }
        }






        $getTopBlogs = Post::where('status','published')
        ->with(['slugable'])
        ->orderBy('id','DESC')
        ->limit(6)->get();
        if(!$getTopBlogs->isEmpty()){
            foreach ($getTopBlogs as $key => $blog) {
                $blogs[] = [
                        'id' => $blog->id,
                        'slug' => $blog->slug,
                        'name' => $blog->name,
                        'image' => RvMedia::url($blog->image) ?? null,
                ];
            }
        }


        $logo2 =get_image_url(setting('admin_logo'));
        $homeTitle =setting('home_title');
        $homeSubTitle =setting('home_sub_title');
        // $phone =setting('theme-flex-home-hotline');

        $rawPhone = setting('theme-flex-home-hotline');
        $phone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
        $phone = trim($phone); // Just in case


        $whatsapp =setting('theme-flex-home-hotline');
        $homepage_media_type = setting('homepage_media_type');
        if($homepage_media_type){
            $mediaType = $homepage_media_type;
        }
        else{
            $mediaType = 'image';
        }

        if($mediaType == 'image'){
            if(setting('homepage_image_1')){
                $media_image_or_video_1 = get_image_url(setting('homepage_image_1'));
            }
            else{
                $media_image_or_video_1 = $pageBannerImage;
            }
            
            if(setting('homepage_image_2')){
                $media_image_or_video_2 = get_image_url(setting('homepage_image_2'));
            }
            else{
                $media_image_or_video_2 = $pageBannerImage;
            }

            if(setting('homepage_image_3')){
                $media_image_or_video_3 = get_image_url(setting('homepage_image_3'));
            }
            else{
                $media_image_or_video_3 = $pageBannerImage;
            }

            if(setting('homepage_image_4')){
                $media_image_or_video_4 = get_image_url(setting('homepage_image_4'));
            }
            else{
                $media_image_or_video_4 = $pageBannerImage;
            }

            if(setting('homepage_image_5')){
                $media_image_or_video_5 = get_image_url(setting('homepage_image_5'));
            }
            else{
                $media_image_or_video_5 = $pageBannerImage;
            }

            if(setting('homepage_image_6')){
                $media_image_or_video_6 = get_image_url(setting('homepage_image_6'));
            }
            else{
                $media_image_or_video_6 = $pageBannerImage;
            }
        }
        else{
            if(setting('homepage_video_1')){
                $media_image_or_video_1 = get_image_url(setting('homepage_video_1'));
            }
            else{
                $media_image_or_video_1 = null;
            }
            
            if(setting('homepage_video_2')){
                $media_image_or_video_2 = get_image_url(setting('homepage_video_2'));
            }
            else{
                $media_image_or_video_2 = null;
            }

            if(setting('homepage_video_3')){
                $media_image_or_video_3 = get_image_url(setting('homepage_video_3'));
            }
            else{
                $media_image_or_video_3 = null;
            }

            if(setting('homepage_video_4')){
                $media_image_or_video_4 = get_image_url(setting('homepage_video_4'));
            }
            else{
                $media_image_or_video_4 = null;
            }

            if(setting('homepage_video_5')){
                $media_image_or_video_5 = get_image_url(setting('homepage_video_5'));
            }
            else{
                $media_image_or_video_5 = null;
            }

            if(setting('homepage_video_6')){
                $media_image_or_video_6 = get_image_url(setting('homepage_video_6'));
            }
            else{
                $media_image_or_video_6 = null;
            }
        }
     
          $topUsers = Testimonial::select([
                'name',
                'picture',
                DB::raw('COUNT(*) as review_count')
            ])
            ->groupBy('name', 'picture')
            ->orderByDesc('review_count')
            ->limit(5)
            ->get()
            ->map(function ($review) {
                return [
                    'user_name' => $review->name,
                    'user_pic' => get_image_url($review->picture),
                ];
            });
             // Get average rating
            $averageRating = Testimonial::avg('rating');
            // Get total reviews count
            $totalReviews = Testimonial::count();

        $top_projects_section = array();
        $topProjects = array();
        $salePropertiesData = array();
        $rentPropertiesData = array();
        $featuredCommunitiesData = array();
        // $totalLaunches = Property::where('moderation_status','approved')->count();
        // $totalLaunches = Property::where('new_launch',1)->count();
        $totalLaunches = Project::where('new_launch',1)->count();
        $totalPopularAreas = DubaiLocations::where('is_featured',1)->count();
        
        $query = Project::where('status','selling');
        if(!empty($request->order_by)){
            if($request->order_by == 1){  // ASCENDING
                $query->orderBy('created_at', 'DESC');
            }
            else if($request->order_by == 2){ // DESCENDING
                $query->orderBy('created_at', 'ASC');
            }
            else{
               $query->orderBy('created_at', 'DESC');
            }
        }
        else{
            $query->orderBy('created_at', 'DESC');
        }

        $totalProjects = $query->count();
        $getTopProjects = $query->limit(3)->get();
        // $getTopProjects = Project::where('status','selling')->orderBy('id','DESC')->limit(3)->get();
        

        if(!$getTopProjects->isEmpty()){
            foreach ($getTopProjects as $key => $top) {
                $agentData = array();
                $categoriesData = array();
                $checkSlug = Slug::where('reference_id',$top->id)->where('reference_type','Botble\RealEstate\Models\Project')->first();
                if($checkSlug){
                    $slugDat = $checkSlug->key;
                }
                else
                {
                    $CHECK = Slug::where('key',Str::slug($top->name))->first();
                    if($CHECK){
                         $slugDat = $CHECK->key;
                    }
                    else{
                        $newSlug = new Slug;
                        $newSlug->key = Str::slug($top->name);
                        $newSlug->reference_id = $top->id;
                        $newSlug->reference_type = 'Botble\RealEstate\Models\Project';
                        $newSlug->prefix = 'projects';
                        $newSlug->created_at = Carbon::now();
                        $newSlug->save();
                        $slugDat = $newSlug->key;
                    }   

                   
                }

        
                if($top->location){
                    $dubaiLocation= $top->location; 
                }
                else if($top->dubai_location){
                    $getDubaiLocation = $top->dubai_location;
                    $dubaiLocation=$getDubaiLocation->community;
                }
                else{
                    $dubaiLocation = null;
                }

                if($top->investor){
                    $getDeveloper = $top->investor;
                    $developerName=$getDeveloper->name;
                }
                else{
                    $developerName= null;
                }

                if($top->agent){
                    $valueAgent = $top->agent;
               
                    if($valueAgent->phone && $valueAgent->profile_image){
                        // $agentPhone = $valueAgent->phone;
                        $agentImage = get_object_image($valueAgent->profile_image);

                        $rawPhone = $valueAgent->phone;
                        $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                        $agentPhone = trim($agentPhone); // Just in case
                        $agentWhatsApp = $agentPhone;
                        $agentData = [
                            'image' => $agentImage,
                            'phone' => $agentPhone,
                            'whatsApp' => $agentWhatsApp,
                        ];
                    }
                    else{
                        $agentData = [];
                    }    
                }
                else{
                    $agentData = [];
                }

                $projectCategoryIDs = array();
                $categoriesData = array();
                $getProjectCategories = ProjectCategories::where('project_id',$top->id)->get();
                if(!$getProjectCategories->isEmpty()){
                    foreach ($getProjectCategories as $key => $value2) {
                        $projectCategoryIDs[] = $value2->category_id;
                    }
                }
                $projectCategoryIDs[] = $top->category_id;
                $projectCategoryIDs = array_unique($projectCategoryIDs);
                $getCategories = Category::whereIn('id',$projectCategoryIDs)->where('status','published')->get();
                if(!$getCategories->isEmpty()){
                    foreach ($getCategories as $key => $value3) {
                        $categoriesData[] = $value3->name;
                    }
                }

                $multiProjectImages = array();
                $projImages = $top->images;
                if(!empty($projImages)){
                     $imagesArray = is_string($projImages) ? json_decode($projImages, true) : $projImages;
                     // Make sure it's actually an array and not null/false after decode
                    if (is_array($imagesArray)) {
                        $multiProjectImages = array_map(function ($relativePath) {
                            return asset('storage/' . $relativePath);
                        }, $imagesArray);
                    }
                    // Map relative paths to asset URLs
                    // $multiProjectImages = array_map(function ($relativePath) {
                    //     return asset('storage/' . $relativePath);
                    // }, $projImages);
                }
                $topProjects[] = [
                    'id' => $top->id,
                    'name' => $top->name,
                    'slug' => $slugDat,
                    'price_from' => $top->price_from,
                    'location' => $dubaiLocation,
                    'devevloper' => $developerName,
                    'handover' => $top->date_finish,
                    'agent_data' => $agentData,
                    'categories' => $categoriesData,
                    'images' => $multiProjectImages,
                ];
            }
        }
        $top_projects_section = [
            'projects_found' => $totalProjects,
            'projects' => $topProjects
        ];

        $totalProjects = Project::where('status','selling')->count();
        $getSaleProperties = Property::where('moderation_status','approved')->whereIn('purpose',['Sale','sale'])->orderBy('id','DESC')->limit(3)->get();
        $getRentProperties = Property::where('moderation_status','approved')->whereIn('purpose',['Rent','rent'])->orderBy('id','DESC')->limit(3)->get();
        if(!$getSaleProperties->isEmpty()){
            foreach ($getSaleProperties as $key => $value) {
                $agentData2 = array();
                $multiSaleImages = array();
                $salePropImages = $value->images;
                if(!empty($salePropImages)){
                    // Map relative paths to asset URLs
                    $Array = is_string($salePropImages) ? json_decode($salePropImages, true) : $salePropImages;
                    if(is_array($Array)){
                        $multiSaleImages = array_map(function ($relativePath) {
                            return asset('storage/' . $relativePath);
                        }, $Array);
                    }
                   
                }
              
                 $checkSlug = Slug::where('reference_id',$value->id)->where('reference_type','Botble\RealEstate\Models\Property')->first();
                if($checkSlug){
                    // $checkSlug->key = Str::slug($value->name);
                    // $checkSlug->updated_at = Carbon::now();
                    // $checkSlug->update();
                    $slugDat = $checkSlug->key;
                }
                else
                {
                    $CHECK = Slug::where('key',Str::slug($value->name))->first();
                    if($CHECK){
                         $slugDat = $CHECK->key;
                    }
                    else{
                        $newSlug = new Slug;
                        $newSlug->key = Str::slug($value->name);
                        $newSlug->reference_id = $value->id;
                        $newSlug->reference_type = 'Botble\RealEstate\Models\Property';
                        $newSlug->prefix = 'properties';
                        $newSlug->created_at = Carbon::now();
                        $newSlug->save();
                        $slugDat = $newSlug->key;
                    } 

                    
                }
                //////////////////////////////////////////////////////////////////

                
                if($value->agent){
                    $valueAgent = $value->agent;
                    if($valueAgent->phone && $valueAgent->profile_image){
                        // $agentPhone = $valueAgent->phone;
                        $agentImage = get_object_image($valueAgent->profile_image);

                        $rawPhone = $valueAgent->phone;
                        $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                        $agentPhone = trim($agentPhone); // Just in case
                        $agentWhatsApp = $agentPhone;
                        $agentData2 = [
                            'image' => $agentImage,
                            'phone' => $agentPhone,
                            'whatsApp' => $agentWhatsApp,
                        ];
                    }
                    else{
                        $agentData2 = [];
                    }     
                }
                else{
                   $agentData2 = [];
                }
                if($value->default){
                     $propertyDefaultImage = asset('storage/' . $value->default);
                }
                else{
                     $propertyDefaultImage = null;
                }
              
                $slugData = Slug::where('reference_id',$value->id)->where('prefix',SlugHelper::getPrefix(Property::class))->first();
                if($slugData){
                    $propSlug = $slugData->key;
                }
                else{
                    $propSlug = null; 
                }

              
                if($value->location){
                    $dubaiLocation= $value->location; 
                }
                else if($value->dubai_location){
                    $getDubaiLocation = $value->dubai_location;
                    $dubaiLocation=$getDubaiLocation->community;
                }
                else{
                    $dubaiLocation = null;
                }
                $propertyCategoryIDs = array();
                $valuePropertyCategories = array();
                $getPropertyCategories = PropertyCategories::where('property_id',$value->id)->get();
                if(!$getPropertyCategories->isEmpty()){
                    foreach ($getPropertyCategories as $key => $value2) {
                        $propertyCategoryIDs[] = $value2->category_id;
                    }
                }
                 
                $propertyCategoryIDs = array_unique($propertyCategoryIDs);
                $getCategories = Category::whereIn('id',$propertyCategoryIDs)->where('status','published')->get();
                if(!$getCategories->isEmpty()){
                    foreach ($getCategories as $key => $value3) {
                        $valuePropertyCategories[] = $value3->name;
                    }
                }
                else{
                    $valuePropertyCategories[] = $value->category->name;
                }
              
                $salePropertiesData[] = [
                    'id' => $value->id,
                    'slug' => $propSlug,
                    'purpose' => $value->purpose,
                    'name' => $value->name,
                    // 'image' => $propertyDefaultImage,
                    'images' => $multiSaleImages,
                    'price' => $value->price ? $value->price : 0,
                    'location' => $dubaiLocation,
                    'agent_data' => $agentData2,
                    'number_bedroom' => $value->number_bedroom ?? 0,
                    'number_bathroom' => $value->number_bathroom ?? 0,
                    'square' => $value->square ? $value->square .' sq.ft' : 0  .' sq.ft',
                    'property_categories' => $valuePropertyCategories,     
                ];  
            }
        }
        


        if(!$getRentProperties->isEmpty()){
            foreach ($getRentProperties as $key => $value4) {
                $agentData3 = array();
                  $multiRentImages = array();
                $rentPropImages = $value->images;
                if(!empty($rentPropImages)){
                    // Map relative paths to asset URLs
                    $Array = is_string($rentPropImages) ? json_decode($rentPropImages, true) : $rentPropImages;
                    if(is_array($Array)){
                        $multiRentImages = array_map(function ($relativePath) {
                            return asset('storage/' . $relativePath);
                        }, $Array);
                    }
                   
                }

                 $checkSlug = Slug::where('reference_id',$value4->id)->where('reference_type','Botble\RealEstate\Models\Property')->first();
                if($checkSlug){
                    $checkSlug->key = Str::slug($value4->name);
                    $checkSlug->updated_at = Carbon::now();
                    $checkSlug->update();
                    $slugDat = $checkSlug->key;
                }
                else
                {
                    $CHECK = Slug::where('key',Str::slug($value4->name))->first();
                    if($CHECK){
                         $slugDat = $CHECK->key;
                    }
                    else{
                        $newSlug = new Slug;
                        $newSlug->key = Str::slug($value4->name);
                        $newSlug->reference_id = $value4->id;
                        $newSlug->reference_type = 'Botble\RealEstate\Models\Property';
                        $newSlug->prefix = 'properties';
                        $newSlug->created_at = Carbon::now();
                        $newSlug->save();
                        $slugDat = $newSlug->key;
                    }

                 
                }
                //////////////////////////////////////////////////////////////////

                
                if($value4->agent){
                    $valueAgent = $value4->agent;
                    if($valueAgent->phone && $valueAgent->profile_image){
                        // $agentPhone = $valueAgent->phone;
                        $agentImage = get_object_image($valueAgent->profile_image);

                        $rawPhone = $valueAgent->phone;
                        $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                        $agentPhone = trim($agentPhone); // Just in case
                        $agentWhatsApp = $agentPhone;
                        $agentData3 = [
                            'image' => $agentImage,
                            'phone' => $agentPhone,
                            'whatsApp' => $agentWhatsApp,
                        ];
                    }
                    else{
                        $agentData3 = [];
                    } 
                }
                else{
                   $agentData3 = [];
                }
                if($value4->default_image){
                     $propertyDefaultImage = asset('storage/' . $value4->default_image);
                }
                else{
                     $propertyDefaultImage = null;
                }
              
                $slugData = Slug::where('reference_id',$value4->id)->where('prefix',SlugHelper::getPrefix(Property::class))->first();
                if($slugData){
                    $propSlug = $slugData->key;
                }
                else{
                    $propSlug = null; 
                }

             
                if($value4->location){
                    $dubaiLocation= $value4->location; 
                }
                else if($value4->dubai_location){
                    $getDubaiLocation = $value4->dubai_location;
                    $dubaiLocation=$getDubaiLocation->community;
                }
                else{
                    $dubaiLocation = null;
                }
                $propertyCategoryIDs = array();
                $value4PropertyCategories = array();
                $getPropertyCategories = PropertyCategories::where('property_id',$value4->id)->get();
                if(!$getPropertyCategories->isEmpty()){
                    foreach ($getPropertyCategories as $key => $value5) {
                        $propertyCategoryIDs[] = $value5->category_id;
                    }
                }
                 
                $propertyCategoryIDs = array_unique($propertyCategoryIDs);
                $getCategories = Category::whereIn('id',$propertyCategoryIDs)->where('status','published')->get();
                if(!$getCategories->isEmpty()){
                    foreach ($getCategories as $key => $value6) {
                        $value4PropertyCategories[] = $value6->name;
                    }
                }
                else{
                    $value4PropertyCategories[] = $value6->category->name;
                }
              
                $rentPropertiesData[] = [
                    'id' => $value4->id,
                    'slug' => $propSlug,
                    'purpose' => $value4->purpose,
                    'name' => $value4->name,
                    // 'image' => $propertyDefaultImage,
                    'images' => $multiRentImages,
                    'price' => $value4->price ? $value4->price : 0,
                    'location' => $dubaiLocation,
                    'agent_data' => $agentData,
                    'number_bedroom' => $value4->number_bedroom ?? 0,
                    'number_bathroom' => $value4->number_bathroom ?? 0,
                    'square' => $value4->square ? $value4->square .' sq.ft' : 0  .' sq.ft',
                    'property_categories' => $value4PropertyCategories,     
                ];  
            }
        }

        // $getFeaturedCommunities = DubaiLocations::where('is_featured',1)->orderBy('id','DESC')->limit(3)->get();
        $getFeaturedCommunities = DubaiLocations::select('re_dubai_locations.*')
        ->where('is_featured', 1)
        ->whereIn('id', function($q) {
            $q->selectRaw('MAX(id)')
              ->from('re_dubai_locations')
              ->where('is_featured', 1)
              ->groupBy('community');
        })
        ->orderBy('id', 'DESC')
        ->limit(3)
        ->get();
        if(!$getFeaturedCommunities->isEmpty()){
            foreach ($getFeaturedCommunities as $key => $getFeaturedCommunity) {
                if($getFeaturedCommunity->banner_image){
                     $getFeaturedCommunityImageNew = get_image_url($getFeaturedCommunity->banner_image_updated);
                        if($getFeaturedCommunityImageNew != null){
                            $getFeaturedCommunityImage = $getFeaturedCommunityImageNew;
                        }
                        else{
                             $getFeaturedCommunityImage = get_image_url($getFeaturedCommunity->banner_image);
                        }
                }
                else{
                    $getFeaturedCommunityImage = get_image_url('community_image2.jpeg');  
                }
            
                $checkSlug = Slug::where('reference_id',$getFeaturedCommunity->id)->where('prefix','communities')->first();
                if($checkSlug){
                    $slugDatCommunity= $checkSlug->key;
                }
                else{
                    continue;
                }

               $featuredCommunitiesData[] = [
                    'id' => $getFeaturedCommunity->id,
                    'slug' => $slugDatCommunity,
                    'name' => $getFeaturedCommunity->community,
                    'image' => $getFeaturedCommunityImage,
               ];
            }
        }

        if(setting('total_customers')){
             $total_customers =  setting('total_customers');
        }
        else{
            $total_customers = 0;
        }

        if(setting('total_revenue')){
             $total_revenue =  setting('total_revenue');
        }
        else{
            $total_revenue = 0;
        }


        if(setting('total_years_of_work')){
             $total_years_of_work =  setting('total_years_of_work');
        }
        else{
            $total_years_of_work = 0;
        }


        if(setting('top_performing_agents')){
             $top_performing_agents =  setting('top_performing_agents');
        }
        else{
            $top_performing_agents = 0;
        }

       
        if(setting('total_languages')){
            $total_languages =  setting('total_languages');
        }
        else{
            $total_languages = 0;
        }

        $totalProperties = Property::where('moderation_status','approved')->count();
        $getTopAgents = Agent::where('status', 'published')
                        ->whereNotNull('profile_image')
                        ->get();
        $topAgents = array();
    
        if(!$getTopAgents->isEmpty()){
            foreach ($getTopAgents as $key => $topAgent) {
                $topAgents[] = [
                    'id' => $topAgent->id,
                    'image' => get_object_image($topAgent->profile_image)
                ];
            }
        }

     
        $newArticles = array();
        $valueFaqsData = array();
      
        $getPosts = Post::where('status','published')->where('is_featured',1)->whereNotNull('image')->whereNotNull('content')->with(['slugable'])->orderBy('id','DESC')->limit(4)->get();
        if(!$getPosts->isEmpty()){
            $categoryPost = null;
            foreach ($getPosts as $key => $Post) {
                $formattedDate = Carbon::parse($Post->created_at)->format('F d, Y');
                if(!$Post->categories->isEmpty()){
                    foreach ($Post->categories as $key => $postCategory) {
                        if($key == 0){
                            $categoryPost = $postCategory->name;
                        }
                    }
                }
                $newArticles[] = [
                    'id' => $Post->id,
                    'slug' => $Post->slug,
                    'name' => $Post->name,
                    'image' => RvMedia::url($Post->image) ?? null,
                    'created_date' => $formattedDate,
                    'category' => $categoryPost,
                ];
            }   
        }

         // ---- FAQs logic ----
        $faqs = json_decode(setting('faqs'), true) ?? [];

        $perPageFaqs = 5;
        $pageFaq = max((int) $request->get('faq_page', 1), 1);

        $collection = collect($faqs);
        $total = $collection->count();
        $lastPageFaq = (int) ceil($total / $perPageFaqs);
        
        $paginatedFaqs = $collection->forPage($pageFaq, $perPageFaqs)->values();
        $loadMoreUrlFaq = ($pageFaq < $lastPageFaq)
        ? route('home', ['faq_page' => $pageFaq + 1])
        : null;

        $valueFaqsData = [
            'Faqs' => $paginatedFaqs,
            'pagination' => [
                'total' => $total,
                'per_page' => $perPageFaqs,
                'current_page' => $pageFaq,
                'last_page' => $lastPageFaq
            ],
            'load_more_url' => $loadMoreUrlFaq
        ];
    
          $facebook =setting('theme-flex-home-facebook') ?? null;
           $twitter =setting('theme-flex-home-twitter') ?? null;
           $instagram =setting('theme-flex-home-instagram') ?? null;
           $linkedin =setting('theme-flex-home-linkedin') ?? null;
           $youtube =setting('theme-flex-home-youtube') ?? null;
           $tiktok =setting('theme-flex-home-tiktok') ?? null;
            $middleVideo =setting('middle_video') ?? null;
            $middleVideoType =setting('middle_video_type') ?? null;
            if($middleVideoType == 'file'){
                $middleVideoType = 'video';
                $middleVideo = get_object_image(setting('middle_video_file')) ?? null;
            }
            else{
                $middleVideoType = 'youtube';
                $middleVideo = setting('middle_video_youtube') ?? null;
            }
        $result_array = [
            // 'logo_image' => Theme::asset()->url('images/logo.png'),
            // 'banner_image' => Theme::asset()->url('images/banner.jpg'),
            // 'logo_image' => $logo,
            'search_parameters' => $search_data,
            'id' => $HomePage->id,
            'page_name' => $HomePage->name,
            'page_title' => $HomePage->page_title,
            'page_description' => $HomePage->page_description,
            'meta_title' => $metaTitle,
            'meta_description' => $metaDesc,
            'logo' => $logo2,
            'phone' => $phone,
            'title' => $homeTitle,
            'sub_title' => $homeSubTitle,
            'media_type' => $mediaType,
            'media_image_or_video_1' => $media_image_or_video_1,
            'media_image_or_video_2' => $media_image_or_video_2,
            'media_image_or_video_3' => $media_image_or_video_3,
            'media_image_or_video_4' => $media_image_or_video_4,
            'middle_video_type' => $middleVideoType,
            'middle_video_part' => $middleVideo,
            'top_review_users' => $topUsers,
            'average_rating' => round($averageRating, 2),
            'total_reviews' => $totalReviews,
            'total_launches' => $totalLaunches,
            'total_popular_areas' => $totalPopularAreas,
            'top_projects_section' => $top_projects_section,
            'featured_communities' => $featuredCommunitiesData,
            'sale_properties' =>$salePropertiesData,
            'rent_properties' =>$rentPropertiesData,
            'total_customers' => $total_customers,
            'total_revenue' => $total_revenue,
            'total_years_of_work' => $total_years_of_work,
            'total_agents' => $top_performing_agents,
            'total_languages' => $total_languages,
            'total_properties' => $totalProperties,
            'top_agents' => $topAgents,
            'newsArticles' => $newArticles,
            'answers_section' => $valueFaqsData,
            'facebook' => $facebook,
            'twitter' => $twitter,
            'instagram' => $instagram,
            'linkedin' => $linkedin,
            'youtube' => $youtube,
            'tiktok' => $tiktok,
        ];
   
     
        return $response
        ->setData($result_array)
        // ->setError()
        // ->setMessage($ex->getMessage())
          // ->setMessage('Results Retrieved')
        ->toApiResponse();
   

    }



    public function settings(Request $request, BaseHttpResponse $response)
    {
        $logo2 =get_image_url(setting('admin_logo'));
        $siteTitle =setting('theme-flex-home-site_title');
        $seoTitle =setting('theme-flex-home-seo_title');
        $seoDesc =setting('theme-flex-home-seo_description');
        $phone =setting('theme-flex-home-hotline');
        $whatsapp =setting('theme-flex-home-hotline');
        $address =setting('theme-flex-home-address');
        $email =setting('theme-flex-home-email');
        $google_analytics =setting('google_analytics');
    
    
        $developers = array();
        $communities = array();

     

        // $getTopDevelopers = Investor::where('is_featured',1)->orderBy('id','DESC')->limit(10)->get();
        $getTopDevelopers = Investor::whereNotNull('banner_image')->
        whereNotNull('description')
         ->whereHas('slug', function ($query) {
                $query->where('reference_type', 'Botble\RealEstate\Models\Investor')
                      ->where('prefix', 'investors');
         })
          ->withCount([
            'projects as projects_count' => function ($query) {
                $query->where('status', 'selling'); // Only count projects with status = 1
            }
            ])
        ->orderBy('projects_count', 'DESC') // Sort by number of projects
        ->orderBy('id','DESC')
        ->limit(10)->get();


        if(!$getTopDevelopers->isEmpty()){
            foreach ($getTopDevelopers as $key => $top1) {
                $developerLogo = $top1->developer_logo;
                $DefaultImage = asset('storage/' .$developerLogo);
                $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                // Ensure there's a slash between folder and filename if missing
                $logoDev = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $logo);


                $checkSlug = Slug::where('reference_id',$top1->id)->where('reference_type','Botble\RealEstate\Models\Investor')->first();
                if($checkSlug){
                    $slugDat = $checkSlug->key;
                }
                else
                {
                    $CHECK = Slug::where('key',Str::slug($top1->name))->first();
                    if($CHECK){
                         $slugDat = $CHECK->key;
                    }
                    else{
                        $newSlug = new Slug;
                        $newSlug->key = Str::slug($top1->name);
                        $newSlug->reference_id = $top1->id;
                        $newSlug->reference_type = 'Botble\RealEstate\Models\Investor';
                        $newSlug->prefix = 'investors';
                        $newSlug->created_at = Carbon::now();
                        $newSlug->save();
                        $slugDat = $newSlug->key;
                    }

                    
                }


                $developers[] = [
                    'id' => $top1->id,
                    'name' => $top1->name,
                    'image' => $logoDev,
                    'slug' => $slugDat,
                ];
            }
        }
    
        
        // $getTopCommunities = DubaiLocations::where('is_featured',1)->orderBy('id','DESC')->limit(10)->get();
        $getTopCommunities = DubaiLocations::
        whereNotNull('content')
        ->whereNotNull('banner_image')
        ->whereHas('slug', function ($query) {
            $query->where('reference_type', 'Botble\RealEstate\Models\DubaiLocations')
                  ->where('prefix', 'communities');
        })
          ->withCount([
            'projects as projects_count' => function ($query) {
                $query->where('status', 'selling'); // Only count projects with status = 1
            }
            ])
        ->orderBy('projects_count', 'DESC') // Sort by number of projects
        ->orderBy('id','DESC')
        ->limit(10)->get();
     
        if(!$getTopCommunities->isEmpty()){
            foreach ($getTopCommunities as $key => $top2) {
                $comSlug = optional($top2->slug)->key;
                if($comSlug == null){
                    continue;
                }
                if($top2->banner_image){
                    $CommImage = get_image_url($top2->banner_image);
                }
                else{
                    $CommImage = get_image_url('community_image2.jpeg');  
                }
                $communities[] = [
                    'id' => $top2->id,
                    'slug'=> $comSlug, // safe access to the key
                    'community' => $top2->community,
                    'community_ar' => $top2->community_ar,
                    // 'image' => asset('storage/community_image2.jpeg'),
                    'image' => $CommImage,
                    'subcommunity' => $top2->subcommunity,
                    'subcommunity_ar' => $top2->subcommunity_ar,
                    // 'property' => $top2->property,
                    // 'property_ar' => $top2->property_ar,
                    'city_ar' => $top2->city_ar,
                    'city' => $top2->city,
                    'city_ar' => $top2->city_ar,
                ];
            }
        }

        
        $banner = get_image_url(setting('theme-flex-home-vi-home_banner'));
  
      
        $result_array = [
            // 'logo_image' => Theme::asset()->url('images/logo.png'),
            // 'banner_image' => Theme::asset()->url('images/banner.jpg'),
            'analytics_id' => $google_analytics,
            'logo_image' => $logo2,
            'banner_image' => $banner,
            'site_title' => $siteTitle,
            'meta_title' => $seoTitle,
            'meta_description' => $seoDesc,
            'address' => $address,
            'phone' => $phone,
            'email' => $email,
            'whatsapp' => $whatsapp,
            'top_developers' => $developers,
            'top_communities' => $communities
        ];
   

        return $response
        ->setData($result_array)
        // ->setError()
        // ->setMessage($ex->getMessage())
          // ->setMessage('Results Retrieved')
        ->toApiResponse();
    }

    public function developers(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
    
        $DeveloperPage = Page::where('name','Developers')->first();
        if($DeveloperPage){
            $pageBanner = $DeveloperPage->image;
            $pageBannerImage =  asset('storage/' . $pageBanner);
            $seoMeta = MetaBox::where('reference_id', $DeveloperPage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
        



            $featuredDevelopersData = array();
            $getFeaturedDevelopers = Investor::select('re_investors.*')
            // ->where('is_featured', 1)
            ->where('status', 'published')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get();
            if(!$getFeaturedDevelopers->isEmpty()){
                foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                    if($getFeaturedDeveloper->developer_logo){
                            $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                            $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                            $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                     
                    }
                    else{
                        $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                    }
                
                    $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                    if($checkSlug){
                        $slugDatDeveloper= $checkSlug->key;
                    }
                    else{
                        continue;
                    }

                   $featuredDevelopersData[] = [
                        'id' => $getFeaturedDeveloper->id,
                        'slug' => $slugDatDeveloper,
                        'logo' => $logo,
                   ];
                }
            }



           // Step 1: Find the user with most reviews and highest average rating
            $topUser = DB::table('re_reviews')
                ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
                ->groupBy('name', 'designation')
                ->orderByDesc('review_count')
                ->orderByDesc('avg_rating')
                ->first();

            if (!$topUser) {
                $topReviewData = [];
            }
            else{
                // Step 2: Get the best review (highest rating) from that user
                $topReview = DB::table('re_reviews')
                    ->where('name', $topUser->name)
                    ->orderByDesc('rating')
                    ->first();
                $topReviewData[] =[
                    'review'       => $topReview->review,
                    'rating'       => (float) $topReview->rating,
                    'name'         => $topReview->name,
                    'designation'  => $topReview->designation ?? 'Apartments in Dubai',
                ];
            }
       
            $search_text = $request->search_text;
            $order_by = $request->order_by;

            $search_data = array();
            $search_data = [
                'text' => $search_text,
                'order_by' => $order_by,
            ];  

            $developersDataResult = array();
            $developersData = array();
              
            // $query = Investor::where('status','published')
            //   ->whereHas('slug', function ($query) {
            //         $query->where('reference_type', 'Botble\RealEstate\Models\Investor')
            //               ->where('prefix', 'investors');
            //     })
            //     ->whereNotNull('developer_logo');

            //       // Apply search filter on developer name
            // if (!empty($search_text)) {
            //     $query->where('name', 'LIKE', '%' . $search_text . '%');
            // }
     

            // // Apply community filter by checking if developer has projects in that community
            // if (!empty($order_by)) {
            //     if($order_by == 1){
            //         // $query->orderBy('created_at', 'DESC');
            //         $query->orderBy('id', 'DESC');
            //     }
            //     else if($order_by == 2){
            //         // $query->orderBy('created_at', 'ASC');
            //         $query->orderBy('id', 'ASC');
            //     }
            //     else{
            //         // $query->orderBy('created_at', 'DESC');
            //         $query->orderBy('id', 'DESC');
            //     }
            // }
            // else{
            //     // $query->orderBy('created_at', 'DESC');
            //     $query->orderBy('id', 'DESC');
            // }

            //  $getDevelopers = $query->paginate(16);

        

            // ------- BASE QUERY -------
        $storagePath = public_path('storage');

        $baseQuery = Investor::where('status', 'published')
            ->whereHas('slug', function ($q) {
                $q->where('reference_type', 'Botble\RealEstate\Models\Investor')
                  ->where('prefix', 'investors');
            });
        
        // Search
        if (!empty($search_text)) {
            $baseQuery->where('name', 'LIKE', '%' . $search_text . '%');
        }

        // Ordering
        $orderDirection = 'DESC';
        if (!empty($order_by)) {
            if ($order_by == 1) $orderDirection = 'DESC';
            elseif ($order_by == 2) $orderDirection = 'ASC';
        }

        // ------- FETCH BASE CANDIDATES -------
        $candidates = $baseQuery
            ->whereNotNull('developer_logo')
            ->orderBy('id', $orderDirection)
            ->get(['id', 'developer_logo']);

        // Fetch slugs separately (avoids N+1 queries)
        $slugs = Slug::where('prefix', 'investors')
            ->whereIn('reference_id', $candidates->pluck('id'))
            ->pluck('key', 'reference_id'); // [id => slug]

        // ------- FILTER: FILE EXISTS + DISTINCT BY SLUG -------
        $uniqueSlugs = [];
        $validIds = [];

        foreach ($candidates as $cand) {
        
            // Skip if slug missing
            if (!isset($slugs[$cand->id])) {
                continue;
            }
        
            $slug = $slugs[$cand->id];
        
            // Normalize logo path
            $logoPath = trim($cand->developer_logo, "\"\\/ \t\n\r\0\x0B");
            $fullPath = $storagePath . '/' . ltrim($logoPath, '/');
        
            // Skip if logo file missing
            // if (!file_exists($fullPath)) {
            //     continue;
            // }
        
            // DISTINCT BY SLUG
            if (!isset($uniqueSlugs[$slug])) {
                $uniqueSlugs[$slug] = true;
                $validIds[] = $cand->id;
            }
        }

        // ------- FINAL PAGINATED RESULT -------
        if (empty($validIds)) {
            $getDevelopers = new LengthAwarePaginator([], 0, 16, 1, [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
            ]);
        } else {
            $finalQuery = Investor::whereIn('id', $validIds)
                ->whereHas('slug', function ($q) {
                    $q->where('reference_type', 'Botble\RealEstate\Models\Investor')
                      ->where('prefix', 'investors');
                })
                ->orderBy('id', $orderDirection);
            
            $getDevelopers = $finalQuery->paginate(16);
        }

            $pagination = [
                'current_page' => $getDevelopers->currentPage(),
                'last_page' => $getDevelopers->lastPage(),
                'per_page' => $getDevelopers->perPage(),
                'total' => $getDevelopers->total(),
                'next_page_url' => $getDevelopers->nextPageUrl(),
                'prev_page_url' => $getDevelopers->previousPageUrl(),
                'from' => $getDevelopers->firstItem(),
                'to' => $getDevelopers->lastItem(),
            ];
            
              if(!$getDevelopers->isEmpty()){
                foreach ($getDevelopers as $key => $getDeveloper) {
                  
                    if($getDeveloper->developer_logo){
                                $storagePath = public_path('storage');
                                $logoPath = trim($getDeveloper->developer_logo, "\"\\/ \t\n\r\0\x0B"); // Remove quotes, slashes, whitespace
                                $fullPath = $storagePath . '/' . ltrim($logoPath, '/'); // Avoid double slash
                                // dd($fullPath);
                                if (file_exists($fullPath)) {
                                    $defaultLogoImage = get_image_url($getDeveloper->developer_logo);
                                    $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                                    $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                                }
                                else{
                                    $defaultLogoImage = get_image_url($getDeveloper->developer_logo);
                                    $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                                    $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                                    // $logo = null;
                                }
                    }
                    else if($getDeveloper->banner_image){
                        $logo = get_image_url($getDeveloper->banner_image);
                    }
                    else{
                        $logo = get_image_url('community_image2.jpeg');  
                    }
                
                    $checkSlug = Slug::where('reference_id',$getDeveloper->id)->where('prefix','investors')->first();
                    if($checkSlug){
                        $slugDatDeveloper= $checkSlug->key;
                    }
                    else{
                        continue;
                    }

                   $developersData[] = [
                        'id' => $getDeveloper->id,
                        'slug' => $slugDatDeveloper,
                        'logo' => $logo,
                   ];
                }

              
                $developersDataResult = [
                    'developers' => $developersData,
                    'pagination' => $pagination,
                ];

            }
         

            $result_array = [
                'search_parameters' => $search_data,
                'id' => $DeveloperPage->id,
                'page_name' => $DeveloperPage->name,
                'page_title' => $DeveloperPage->page_title,
                'page_description' => $DeveloperPage->page_description,
                'meta_title' => $metaTitle,
                'meta_description' => $metaDesc,
                'developers_section' => $developersDataResult,
                'top_review' => $topReviewData,
                'popular_developers' => $featuredDevelopersData,
            ];
        }
        return $response
        ->setData($result_array)
     
        ->toApiResponse();

    
    }
    public function communities(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
    
        $CommunityPage = Page::where('name','Communities')->first();
        if($CommunityPage){
            $pageBanner = $CommunityPage->image;
            $pageBannerImage =  asset('storage/' . $pageBanner);
            $seoMeta = MetaBox::where('reference_id', $CommunityPage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
        
            if($CommunityPage->name == 'Communities' || $CommunityPage->name == 'communities'){
                $pageName = 'Areas';
            }
            else{
                $pageName = $CommunityPage->name;
            }

                $featuredDevelopersData = array();
            $getFeaturedDevelopers = Investor::select('re_investors.*')
            // ->where('is_featured', 1)
            ->where('status', 'published')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get();
            if(!$getFeaturedDevelopers->isEmpty()){
                foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                    if($getFeaturedDeveloper->developer_logo){
                            $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                            $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                            $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                            // $DefaultImage = asset('storage/' . $forDev->developer_logo);
                            // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                            // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                    }
                    else{
                        $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                    }
                
                    $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                    if($checkSlug){
                        $slugDatDeveloper= $checkSlug->key;
                    }
                    else{
                        continue;
                    }

                   $featuredDevelopersData[] = [
                        'id' => $getFeaturedDeveloper->id,
                        'slug' => $slugDatDeveloper,
                        'logo' => $logo,
                   ];
                }
            }



           // Step 1: Find the user with most reviews and highest average rating
            $topUser = DB::table('re_reviews')
                ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
                ->groupBy('name', 'designation')
                ->orderByDesc('review_count')
                ->orderByDesc('avg_rating')
                ->first();

            if (!$topUser) {
                $topReviewData = [];
            }
            else{
                // Step 2: Get the best review (highest rating) from that user
                $topReview = DB::table('re_reviews')
                    ->where('name', $topUser->name)
                    ->orderByDesc('rating')
                    ->first();
                $topReviewData[] =[
                    'review'       => $topReview->review,
                    'rating'       => (float) $topReview->rating,
                    'name'         => $topReview->name,
                    'designation'  => $topReview->designation ?? 'Apartments in Dubai',
                ];
            }

                $areasSection = array();
                $areasData = array();
          
             
                $search_text = $request->search_text;
                $order_by = $request->order_by;

                $search_data = array();
                $search_data = [
                    'text' => $search_text,
                    'order_by' => $order_by,
                ];  

                $query = DubaiLocations::
                    whereNull('subcommunity')
                    ->whereNull('property')
                    // ->whereNotNull('content')
                    // ->whereNotNull('banner_image')
                    ->whereHas('slug', function ($query) {
                            $query->where('reference_type', 'Botble\RealEstate\Models\DubaiLocations')
                                  ->where('prefix', 'communities');
                    })
                    ->withCount(['projects as projects_count' => function ($q) {
                        $q->where('status', 'selling'); // Only selling projects
                    }]);
                  
                if (!empty($search_text)) {
                    $query->where('community', 'LIKE', '%' . $search_text . '%');
                }
                  // Apply community filter by checking if developer has projects in that community
                if (!empty($order_by)) {
                    if($order_by == 1){
                        // $query->orderBy('created_at', 'DESC');
                        // $query->orderBy('id', 'DESC');
                         $query->orderBy('projects_count', 'DESC');
                    $query->orderBy('id', 'DESC');
                    }
                    else if($order_by == 2){
                             $query->orderBy('projects_count', 'ASC');
                    $query->orderBy('id', 'ASC');
                    }
                    else{
                           $query->orderBy('projects_count', 'DESC');
                    $query->orderBy('id', 'DESC');
                    }
                }
                else{
                        $query->orderBy('projects_count', 'DESC');
                    $query->orderBy('id', 'DESC');
                }

                $getCommunities = $query->distinct()
                     ->paginate(16);

               
                  

                if(!$getCommunities->isEmpty()){
                    foreach ($getCommunities as $key => $getCommunity) {
                        $checkSlug = Slug::where('reference_id',$getCommunity->id)->where('prefix', 'communities')->first();
                        if($checkSlug){
                            $slugDatCommunity= $checkSlug->key;
                        }
                        else{
                            continue;
                        }

                       $areasData[] = [
                            'id' => $getCommunity->id,
                            'slug' => $slugDatCommunity,
                            'name' => $getCommunity->community,
                            'projects_count' => $getCommunity->projects_count,
                       ];
                    }

                    $pagination = [
                        'current_page' => $getCommunities->currentPage(),
                        'last_page' => $getCommunities->lastPage(),
                        'per_page' => $getCommunities->perPage(),
                        'total' => $getCommunities->total(),
                        'next_page_url' => $getCommunities->nextPageUrl(),
                        'prev_page_url' => $getCommunities->previousPageUrl(),
                        'from' => $getCommunities->firstItem(),
                        'to' => $getCommunities->lastItem(),
                    ];
                
                
                    $areasSection = [
                        'areas' => $areasData,
                        'pagination' => $pagination,
                    ];

                }

            $result_array = [
                'search_parameters' => $search_data,
                'id' => $CommunityPage->id,
                'page_name' => $pageName,
                'page_title' => $CommunityPage->page_title,
                'meta_title' => $metaTitle,
                'meta_description' => $metaDesc,
                'areas_section' => $areasSection,
                'top_review' => $topReviewData,
                'popular_developers' => $featuredDevelopersData,
                
            ];
        }
        return $response
        ->setData($result_array)
     
        ->toApiResponse();

    
    }


    public function about_us(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
    
        $AboutPage = Page::where('name','About Us')->first();
        if($AboutPage){
            $pageBanner = $AboutPage->image;
            $pageBannerImage =  asset('storage/' . $pageBanner);
            $seoMeta = MetaBox::where('reference_id', $AboutPage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
        


          



            $middleVideo =setting('middle_video') ?? null;
            $middleVideoType =setting('middle_video_type') ?? null;
            if($middleVideoType == 'file'){
                $middleVideoType = 'video';
                $middleVideo = get_object_image(setting('middle_video_file')) ?? null;
            }
            else{
                $middleVideoType = 'youtube';
                $middleVideo = setting('middle_video_youtube') ?? null;
            }

            $featuredDevelopersData = array();
            $getFeaturedDevelopers = Investor::select('re_investors.*')
            // ->where('is_featured', 1)
            ->where('status', 'published')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get();
            if(!$getFeaturedDevelopers->isEmpty()){
                foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                    if($getFeaturedDeveloper->developer_logo){
                            $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                            $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                            $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                            // $DefaultImage = asset('storage/' . $forDev->developer_logo);
                            // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                            // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                    }
                    else{
                        $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                    }
                
                    $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                    if($checkSlug){
                        $slugDatDeveloper= $checkSlug->key;
                    }
                    else{
                        continue;
                    }

                   $featuredDevelopersData[] = [
                        'id' => $getFeaturedDeveloper->id,
                        'slug' => $slugDatDeveloper,
                        'logo' => $logo,
                   ];
                }
            }



            if(setting('total_customers')){
                 $total_customers =  setting('total_customers');
            }
            else{
                $total_customers = 0;
            }

            if(setting('total_revenue')){
                 $total_revenue =  setting('total_revenue');
            }
            else{
                $total_revenue = 0;
            }


            if(setting('total_years_of_work')){
                 $total_years_of_work =  setting('total_years_of_work');
            }
            else{
                $total_years_of_work = 0;
            }


            if(setting('top_performing_agents')){
                 $top_performing_agents =  setting('top_performing_agents');
            }
            else{
                $top_performing_agents = 0;
            }

        
            if(setting('total_languages')){
                $total_languages =  setting('total_languages');
            }
            else{
                $total_languages = 0;
            }


          
            $featuredCommunitiesData = array();
            $getFeaturedCommunities = DubaiLocations::select('re_dubai_locations.*')
            ->where('is_featured', 1)
            ->whereIn('id', function($q) {
                $q->selectRaw('MAX(id)')
                  ->from('re_dubai_locations')
                  ->where('is_featured', 1)
                  ->groupBy('community');
            })
            ->orderBy('id', 'DESC')
            ->limit(3)
            ->get();
            if(!$getFeaturedCommunities->isEmpty()){
                foreach ($getFeaturedCommunities as $key => $getFeaturedCommunity) {
                    if($getFeaturedCommunity->banner_image){
                         $getFeaturedCommunityImageNew = get_image_url($getFeaturedCommunity->banner_image_updated);
                            if($getFeaturedCommunityImageNew != null){
                                $getFeaturedCommunityImage = $getFeaturedCommunityImageNew;
                            }
                            else{
                                 $getFeaturedCommunityImage = get_image_url($getFeaturedCommunity->banner_image);
                            }
                    }
                    else{
                        $getFeaturedCommunityImage = get_image_url('community_image2.jpeg');  
                    }
                
                    $checkSlug = Slug::where('reference_id',$getFeaturedCommunity->id)->where('prefix','communities')->first();
                    if($checkSlug){
                        $slugDatCommunity= $checkSlug->key;
                    }
                    else{
                        continue;
                    }

                   $featuredCommunitiesData[] = [
                        'id' => $getFeaturedCommunity->id,
                        'slug' => $slugDatCommunity,
                        'name' => $getFeaturedCommunity->community,
                        'image' => $getFeaturedCommunityImage,
                   ];
                }
            }



            $getTopAgents = Agent::where('status', 'published')
                            ->where('is_featured',1)
                            ->whereNotNull('profile_image')
                            ->orderBy('id','DESC')
                            ->limit(2)
                            ->get();
            $topAgents = array();
            
            if(!$getTopAgents->isEmpty()){
                foreach ($getTopAgents as $key => $topAgent) {
                    if($topAgent->featured_video1){
                        $featuredVideo = $topAgent->featured_video1;
                    }
                    else if($topAgent->featured_video2){
                        $featuredVideo = $topAgent->featured_video1;
                    }
                    else{
                        $featuredVideo = null;
                    }
                    $topAgents[] = [
                        'id' => $topAgent->id,
                        'name' => $topAgent->name,
                        'designation' => $topAgent->title ?? null,
                        'image' => get_object_image($topAgent->profile_image),
                        'facebook' => $topAgent->facebook ?? null,
                        'twitter' => $topAgent->twitter ?? null,
                        'instagram' => $topAgent->instagram ?? null,
                        'linkedin' => $topAgent->linkedin ?? null,
                        'featured_video' => $featuredVideo,
                    ];
                }
            }



            $topUser = DB::table('re_reviews')
                ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
                ->groupBy('name', 'designation')
                ->orderByDesc('review_count')
                ->orderByDesc('avg_rating')
                ->first();

            if (!$topUser) {
                $topReviewData = [];
            }
            else{
                // Step 2: Get the best review (highest rating) from that user
                $topReview = DB::table('re_reviews')
                    ->where('name', $topUser->name)
                    ->orderByDesc('rating')
                    ->first();
                $topReviewData[] =[
                    'review'       => $topReview->review,
                    'rating'       => (float) $topReview->rating,
                    'name'         => $topReview->name,
                    'designation'  => $topReview->designation ?? 'Apartments in Dubai',
                ];
            }


            if(setting('total_offices')){
                $total_offices =  setting('total_offices');
            }
            else{
                $total_offices = 0;
            }

            if(setting('total_closed_deals')){
                $total_closed_deals =  setting('total_closed_deals');
            }
            else{
                $total_closed_deals = 0;
            }

            if(setting('total_satisfied_clients')){
                $total_satisfied_clients =  setting('total_satisfied_clients');
            }
            else{
                $total_satisfied_clients = 0;
            }

            if(setting('total_industry_rewards')){
                $total_industry_rewards =  setting('total_industry_rewards');
            }
            else{
                $total_industry_rewards = 0;
            }




            $mediaType = $AboutPage->about_us_media_type;
            if($mediaType == 'image'){
                $media_image_or_video_1 = get_image_url($AboutPage->about_us_image1);
                $media_image_or_video_2 = get_image_url($AboutPage->about_us_image2);
                $media_image_or_video_3 = get_image_url($AboutPage->about_us_image3);
                $media_image_or_video_4 = get_image_url($AboutPage->about_us_image4);
                $media_image_or_video_5 = get_image_url($AboutPage->about_us_image5);
            }
            else{
                $media_image_or_video_1 = $AboutPage->about_us_video1;
                $media_image_or_video_2 = $AboutPage->about_us_video2;
                $media_image_or_video_3 = $AboutPage->about_us_video3;
                $media_image_or_video_4 = $AboutPage->about_us_video4;
                $media_image_or_video_5 = $AboutPage->about_us_video5;
            }


            $result_array = [
                'id' => $AboutPage->id,
                'page_name' => $AboutPage->name,
                'page_title' => $AboutPage->page_title,
                'page_description' => $AboutPage->page_description,
                'meta_title' => $metaTitle,
                'meta_description' => $metaDesc,
                'media_type' => $mediaType,
                'media_image_or_video_1' => $media_image_or_video_1,
                'media_image_or_video_2' => $media_image_or_video_2,
                'media_image_or_video_3' => $media_image_or_video_3,
                'media_image_or_video_4' => $media_image_or_video_4,
                'media_image_or_video_5' => $media_image_or_video_5,
                // 'middle_video_type' => $middleVideoType,
                // 'middle_video_part' => $middleVideo,
                // 'total_agents' => (int)$top_performing_agents,
                // 'total_offices' => (int)$total_offices,
                // 'total_closed_deals' => (int)$total_closed_deals,
                // 'total_satisfied_clients' => (int)$total_satisfied_clients,
                // 'total_years_of_work' => (int)$total_years_of_work,
                // 'total_industry_rewards' => (int)$total_industry_rewards,

                'total_agents' => $top_performing_agents < 10 ? sprintf('%02d', $top_performing_agents) : (string)$top_performing_agents,
                'total_offices' => $total_offices < 10 ? sprintf('%02d', $total_offices) : (string)$total_offices,
                'total_closed_deals' => $total_closed_deals < 10 ? sprintf('%02d', $total_closed_deals) : (string)$total_closed_deals,
                'total_satisfied_clients' => $total_satisfied_clients < 10 ? sprintf('%02d', $total_satisfied_clients) : (string)$total_satisfied_clients,
                'total_years_of_work' => $total_years_of_work < 10 ? sprintf('%02d', $total_years_of_work) : (string)$total_years_of_work,
                'total_industry_rewards' => $total_industry_rewards < 10 ? sprintf('%02d', $total_industry_rewards) : (string)$total_industry_rewards,

                'image_1' => $AboutPage->about_us_main_video? $AboutPage->about_us_main_video :get_image_url('video/about_page_1.mp4'),
                'image_2' =>$AboutPage->about_us_assisting_section_image? get_image_url($AboutPage->about_us_assisting_section_image) : get_image_url('projects-1/pr2.png'),
                'top_agents' => $topAgents,
                'featured_communities' => $featuredCommunitiesData,
                'video_image_section' => [
                    'video_1' => $AboutPage->about_us_sectiontwo_video_1? $AboutPage->about_us_sectiontwo_video_1 :get_image_url('video/about_page_2.mp4'),
                    'image_1' => $AboutPage->about_us_sectiontwo_image_1? get_image_url($AboutPage->about_us_sectiontwo_image_1) :get_image_url('images/c3.png'),
                    'video_2' => $AboutPage->about_us_sectiontwo_video_2? $AboutPage->about_us_sectiontwo_video_2 :get_image_url('video/about_page_3.mp4'),
                    'image_2' => $AboutPage->about_us_sectiontwo_image_2? get_image_url($AboutPage->about_us_sectiontwo_image_2) :get_image_url('images/c2.png'),
                    'video_3' => $AboutPage->about_us_sectiontwo_video_3? $AboutPage->about_us_sectiontwo_video_3 :get_image_url('video/about_page_4.mp4'),
                    'image_3' => $AboutPage->about_us_sectiontwo_image_3? get_image_url($AboutPage->about_us_sectiontwo_image_3) :get_image_url('images/c1.png'),

                    // 'video_1' => get_image_url('video/about_page_2.mp4'),
                    // 'image_1' => get_image_url('images/c3.png'),
                    // 'video_2' => get_image_url('video/about_page_3.mp4'),
                    // 'image_2' => get_image_url('images/c2.png'),
                    // 'video_3' => get_image_url('video/about_page_4.mp4'),
                    // 'image_3' => get_image_url('images/c1.png'),
                ],
                'top_review' => $topReviewData,
                'popular_developers' => $featuredDevelopersData,
            ];
        }
        return $response
        ->setData($result_array)
     
        ->toApiResponse();

    
    }




      public function ourTeam(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
    
        $TeamPage = Page::where('name','OUR TEAM')->orWhere('name','Our Team')->orWhere('name','Our team')->orWhere('name','our team')->first();
        if($TeamPage){
            $seoMeta = MetaBox::where('reference_id', $TeamPage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  'OUR TEAM';
                $metaDesc =  'OUR TEAM';
            }
        }
        else{
            $metaTitle =  'OUR TEAM';
            $metaDesc =  'OUR TEAM';
        }


         



            $featuredDevelopersData = array();
            $getFeaturedDevelopers = Investor::select('re_investors.*')
            // ->where('is_featured', 1)
            ->where('status', 'published')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get();
            if(!$getFeaturedDevelopers->isEmpty()){
                foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                    if($getFeaturedDeveloper->developer_logo){
                            $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                            $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                            $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                            // $DefaultImage = asset('storage/' . $forDev->developer_logo);
                            // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                            // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                    }
                    else{
                        $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                    }
                
                    $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                    if($checkSlug){
                        $slugDatDeveloper= $checkSlug->key;
                    }
                    else{
                        continue;
                    }

                   $featuredDevelopersData[] = [
                        'id' => $getFeaturedDeveloper->id,
                        'slug' => $slugDatDeveloper,
                        'logo' => $logo,
                   ];
                }
            }



        


         

            $getTopAgents = Agent::where('status', 'published')
                            ->where('is_featured',1)
                            ->whereNotNull('profile_image')
                            ->orderBy('id','DESC')
                            ->limit(3)
                            ->get();
            $topAgents = array();
            
            if(!$getTopAgents->isEmpty()){
                foreach ($getTopAgents as $key => $topAgent) {
                    $rawPhone = $topAgent->phone;
                    $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                    $agentPhone = trim($agentPhone); // Just in case
                    $rawEmail = trim($topAgent->email);
                    $agentEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
                    $agentWhatsApp = $agentPhone;

                    $topAgents[] = [
                        'id' => $topAgent->id,
                        'name' => $topAgent->name,
                        'designation' => $topAgent->title ?? null,
                        'image' => get_object_image($topAgent->profile_image),
                        'linkedin' => $topAgent->linkedin ?? null,
                        'instagram' => $topAgent->instagram ?? null,
                        'whatsApp' => $agentWhatsApp ?? null,
                        'email' => $agentEmail ?? null,
                     
                      
                    ];
                }
            }



            $getOtherAgents = Agent::where('status', 'published')
                            ->where('is_featured',0)
                            ->whereNotNull('profile_image')
                            ->orderBy('id','ASC')
                            ->get();
            $otherAgents = array();
            
            if(!$getOtherAgents->isEmpty()){
                foreach ($getOtherAgents as $key => $otherAgent) {
                    $rawPhone = $otherAgent->phone;
                    $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                    $agentPhone = trim($agentPhone); // Just in case
                    $rawEmail = trim($otherAgent->email);
                    $agentEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
                    $agentWhatsApp = $agentPhone;
                    $otherAgents[] = [
                        'id' => $otherAgent->id,
                        'name' => $otherAgent->name,
                        'designation' => $otherAgent->title ?? null,
                        'image' => get_object_image($otherAgent->profile_image),
                        'whatsApp' => $agentWhatsApp ?? null,
                        'email' => $agentEmail ?? null,
                    ];
                }
            }


            $topUser = DB::table('re_reviews')
                ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
                ->groupBy('name', 'designation')
                ->orderByDesc('review_count')
                ->orderByDesc('avg_rating')
                ->first();

            if (!$topUser) {
                $topReviewData = [];
            }
            else{
                // Step 2: Get the best review (highest rating) from that user
                $topReview = DB::table('re_reviews')
                    ->where('name', $topUser->name)
                    ->orderByDesc('rating')
                    ->first();
                $topReviewData[] =[
                    'review'       => $topReview->review,
                    'rating'       => (float) $topReview->rating,
                    'name'         => $topReview->name,
                    'designation'  => $topReview->designation ?? 'Apartments in Dubai',
                ];
            }

            $result_array = [
                'id' => $TeamPage->id,
                'page_name' => $TeamPage->name,
                // 'page_title' => "The experts behind our success.",
                // 'page_description' => "Dedicated professionals focused on transforming your property goals into success.",
                'page_title' => $TeamPage->page_title,
                'page_description' => $TeamPage->page_description,
                'meta_title' => $metaTitle,
                'meta_description' => $metaDesc,
                'top_agents' => $topAgents,
                'video_1' => $TeamPage->our_team_video? $TeamPage->our_team_video : get_image_url('video/our_team_video_1.mp4'),
                // 'title' => 'Join the LBP community today!',
                // 'sub_title' => 'Discover how we can help you find, sell or rent properties with ease.',
                'title' => $TeamPage->our_team_title,
                'sub_title' => $TeamPage->our_team_sub_title,
                'other_agents' => $otherAgents,
                'top_review' => $topReviewData,
                'popular_developers' => $featuredDevelopersData,

              
            ];
        
        return $response
        ->setData($result_array)
     
        ->toApiResponse();

    
    }




       public function contact(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
    
        $ContactPage = Page::where('name','CONTACT US')->first();
        if($ContactPage){
            $seoMeta = MetaBox::where('reference_id', $ContactPage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
        
            $facebook =setting('theme-flex-home-facebook') ?? null;
           $twitter =setting('theme-flex-home-twitter') ?? null;
           $instagram =setting('theme-flex-home-instagram') ?? null;
           $linkedin =setting('theme-flex-home-linkedin') ?? null;
           $youtube =setting('theme-flex-home-youtube') ?? null;
            $phone =setting('theme-flex-home-hotline') ?? null;
              $email =setting('theme-flex-home-email') ?? null;
            $location =setting('theme-flex-home-address') ?? null;
            $featuredDevelopersData = array();
            $getFeaturedDevelopers = Investor::select('re_investors.*')
            // ->where('is_featured', 1)
            ->where('status', 'published')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get();
            if(!$getFeaturedDevelopers->isEmpty()){
                foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                    if($getFeaturedDeveloper->developer_logo){
                            $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                            $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                            $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                            // $DefaultImage = asset('storage/' . $forDev->developer_logo);
                            // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                            // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                    }
                    else{
                        $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                    }
                
                    $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                    if($checkSlug){
                        $slugDatDeveloper= $checkSlug->key;
                    }
                    else{
                        continue;
                    }

                   $featuredDevelopersData[] = [
                        'id' => $getFeaturedDeveloper->id,
                        'slug' => $slugDatDeveloper,
                        'logo' => $logo,
                   ];
                }
            }


            $topUser = DB::table('re_reviews')
                ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
                ->groupBy('name', 'designation')
                ->orderByDesc('review_count')
                ->orderByDesc('avg_rating')
                ->first();

            if (!$topUser) {
                $topReviewData = [];
            }
            else{
                // Step 2: Get the best review (highest rating) from that user
                $topReview = DB::table('re_reviews')
                    ->where('name', $topUser->name)
                    ->orderByDesc('rating')
                    ->first();
                $topReviewData[] =[
                    'review'       => $topReview->review,
                    'rating'       => (float) $topReview->rating,
                    'name'         => $topReview->name,
                    'designation'  => $topReview->designation ?? 'Apartments in Dubai',
                ];
            }


            if(setting('total_business_hours')){
                $total_business_hours =  setting('total_business_hours');
            }
            else{
                $total_business_hours = null;
            }

            $result_array = [
                'id' => $ContactPage->id,
                'page_name' => $ContactPage->name,
                // 'page_title' => "Have questions or need assistance?",
                // 'page_description' => "We’re always ready to assist! From answering your questions to guiding your next move, our team is here to support you every step of the way.",
                'page_title' => $ContactPage->page_title,
                'page_description' => $ContactPage->page_description,
                'meta_title' => $metaTitle,
                'meta_description' => $metaDesc,
                'email' => $email,
                'phone' => $phone,
                'location' => $location,
                // 'business_hours' =>  'Monday - Friday (9:00 AM - 6 PM)',
                'business_hours' =>  $total_business_hours,
                'facebook' => $facebook,
                'twitter' => $twitter,
                'instagram' => $instagram,
                'linkedin' => $linkedin,
                'top_review' => $topReviewData,
                'popular_developers' => $featuredDevelopersData,
            ];
        }
        return $response
        ->setData($result_array)
     
        ->toApiResponse();

    
    }





       public function career(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
    
        $CareerPage = Page::where('name','CAREER')->first();
        if($CareerPage){
            $seoMeta = MetaBox::where('reference_id', $CareerPage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
    
            $featuredDevelopersData = array();
            $getFeaturedDevelopers = Investor::select('re_investors.*')
            // ->where('is_featured', 1)
            ->where('status', 'published')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get();
            if(!$getFeaturedDevelopers->isEmpty()){
                foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                    if($getFeaturedDeveloper->developer_logo){
                            $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                            $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                            $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                            // $DefaultImage = asset('storage/' . $forDev->developer_logo);
                            // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                            // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                    }
                    else{
                        $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                    }
                
                    $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                    if($checkSlug){
                        $slugDatDeveloper= $checkSlug->key;
                    }
                    else{
                        continue;
                    }

                   $featuredDevelopersData[] = [
                        'id' => $getFeaturedDeveloper->id,
                        'slug' => $slugDatDeveloper,
                        'logo' => $logo,
                   ];
                }
            }



            $featuredCareerData = array();
            $getFeaturedJobs = Career::select('careers.*')
            // ->where('is_featured', 1)
            ->where('status', 'published')
            ->orderBy('id', 'DESC')
            ->limit(3)
            ->get();
            if(!$getFeaturedJobs->isEmpty()){
                foreach ($getFeaturedJobs as $key => $getFeaturedJob) {
                   
                   $featuredCareerData[] = [
                        'id' => $getFeaturedJob->id,
                        'name' => $getFeaturedJob->name,
                        'location' => $getFeaturedJob->location,
                        'salary' => $getFeaturedJob->salary,
                        'no_of_posts' => $getFeaturedJob->posts,
                        'experience' => $getFeaturedJob->experience,
                   ];
                }
            }


            
            $topUser = DB::table('re_reviews')
                ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
                ->groupBy('name', 'designation')
                ->orderByDesc('review_count')
                ->orderByDesc('avg_rating')
                ->first();

            if (!$topUser) {
                $topReviewData = [];
            }
            else{
                // Step 2: Get the best review (highest rating) from that user
                $topReview = DB::table('re_reviews')
                    ->where('name', $topUser->name)
                    ->orderByDesc('rating')
                    ->first();
                $topReviewData[] =[
                    'review'       => $topReview->review,
                    'rating'       => (float) $topReview->rating,
                    'name'         => $topReview->name,
                    'designation'  => $topReview->designation ?? 'Apartments in Dubai',
                ];
            }

            $result_array = [
                'id' => $CareerPage->id,
                'page_name' => $CareerPage->name,
                // 'page_title' => "Let’s build something extraordinary",
                // 'page_description' => "Passionate professionals dedicated to turning unique visions into extraordinary real estate success.",
                'page_title' => $CareerPage->page_title,
                'page_description' => $CareerPage->page_description,
                'meta_title' => $metaTitle,
                'meta_description' => $metaDesc,
                'video_1' => $CareerPage->career_video? $CareerPage->career_video :get_image_url('video/career_video_1.mp4'),
                'career_jobs' => $featuredCareerData,
                'top_review' => $topReviewData,
                'popular_developers' => $featuredDevelopersData,
            ];
        }
        return $response
        ->setData($result_array)
     
        ->toApiResponse();

    
    }




    

    public function getBlogDetail(BaseHttpResponse $response , $blog_id)
    {

        $result_array = array();
    
        $blog =  Post::where('id',$blog_id)
          ->with(['slugable'])
          ->first();
        if (!$blog) {
             return $response
            ->setError()
            ->setMessage('Given Blog ID Does Not Exists In Records!!!')
            ->toApiResponse();
        }
    
        if($blog){
            $blogTags = array();
            $blogCategories = array();
            if($blog->image){
                    $BlogImage = RvMedia::url($blog->image);
            }
            else{
                $BlogImage = null;  
            }
            if(!$blog->tags->isEmpty()){
                foreach ($blog->tags as $key => $tag) {
                   $blogTags[] = $tag->name;
                }
            }
            if(!$blog->categories->isEmpty()){
                foreach ($blog->categories as $key => $category) {
                   $blogCategories[] = $category->name;
                }
            }

            $featuredDevelopersData = array();
            $getFeaturedDevelopers = Investor::select('re_investors.*')
            // ->where('is_featured', 1)
            ->where('status', 'published')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get();
            if(!$getFeaturedDevelopers->isEmpty()){
                foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                    if($getFeaturedDeveloper->developer_logo){
                            $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                            $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                            $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                            // $DefaultImage = asset('storage/' . $forDev->developer_logo);
                            // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                            // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                    }
                    else{
                        $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                    }
                
                    $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                    if($checkSlug){
                        $slugDatDeveloper= $checkSlug->key;
                    }
                    else{
                        continue;
                    }

                   $featuredDevelopersData[] = [
                        'id' => $getFeaturedDeveloper->id,
                        'slug' => $slugDatDeveloper,
                        'logo' => $logo,
                   ];
                }
            }



            $recentPosts = [];
            $getPosts = Post::where('status','published')->whereNotNull('image')->whereNotNull('content')->with(['slugable'])->orderBy('id','DESC')->limit(4)->get();
            if(!$getPosts->isEmpty()){
                $categoryPost = null;
                foreach ($getPosts as $key => $Post) {
                    $formattedDate = Carbon::parse($Post->created_at)->format('F d, Y');
                    if(!$Post->categories->isEmpty()){
                        foreach ($Post->categories as $key => $postCategory) {
                            if($key == 0){
                                $categoryPost = $postCategory->name;
                            }
                        }
                    }
                    $recentPosts[] = [
                        'id' => $Post->id,
                        'slug' => $Post->slug,
                        'name' => $Post->name,
                        'image' => RvMedia::url($Post->image) ?? null,
                        'created_date' => $formattedDate,
                        'category' => $categoryPost,
                    ];
                }   
            }



             $topUser = DB::table('re_reviews')
                ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
                ->groupBy('name', 'designation')
                ->orderByDesc('review_count')
                ->orderByDesc('avg_rating')
                ->first();

            if (!$topUser) {
                $topReviewData = [];
            }
            else{
                // Step 2: Get the best review (highest rating) from that user
                $topReview = DB::table('re_reviews')
                    ->where('name', $topUser->name)
                    ->orderByDesc('rating')
                    ->first();
                $topReviewData[] =[
                    'review'       => $topReview->review,
                    'rating'       => (float) $topReview->rating,
                    'name'         => $topReview->name,
                    'designation'  => $topReview->designation ?? 'Apartments in Dubai',
                ];
            }

            
            $result_array = [
                'id' => $blog->id,
                'slug' => $blog->slug,
                // 'image' => asset('storage/community_image.png'),
                'image' => $BlogImage,
                'name' => $blog->name,
                // 'description' => $blog->description,
                'content' => $blog->content,
                'recent_publications' => $recentPosts,
                'top_review' => $topReviewData,
                'popular_developers' => $featuredDevelopersData,
                // 'tags' => $blogTags,
                // 'categories' => $blogCategories,
                // 'total_views' => $blog->views,
                // 'format_type' => $blog->format_type,
                // 'created_at' => $blog->created_at,
            ];
        
            return $response
            ->setData($result_array)
            // ->setError()
            // ->setMessage($ex->getMessage())
              ->setMessage('Result Retrieved')
            ->toApiResponse();
        }
        else{
            return $response
            // ->setData($result_array)
            ->setError()
            // ->setMessage($ex->getMessage())
            ->setMessage('Invalid Blog ID. Does not exist')
            ->toApiResponse();
        }

    }





    public function subscribeNewsLetter(NewsLetterRequest $request, BaseHttpResponse $response)
    {
        try {

            $check = NewsLetter::where('email',$request->input('email'))->first();
            if($check){
                return $response
                ->setError()
                ->setMessage('You have already subscribed to our newsletter.');
            }

        
            if($request->input('email')){
                $new  = new NewsLetter;
                $new->email = $request->input('email');
                $new->save();
            }
        
        
            EmailHandler::setModule(CONTACT_MODULE_SCREEN_NAME)
            ->setVariableValues([
                'name'    => $new->name ?? 'N/A',
                'email'   => $new->email ?? 'N/A',
                'status'   => $new->status ?? 'N/A',
                'content' => 'N/A',
                'link'    => 'N/A',
                'subject' => 'NewsLetter Subscription',
            ])
            ->sendUsingTemplate('notice');


            return $response->setMessage(trans('Thank you for subscribing our newsletter'));
        } catch (Exception $ex) {
            info($ex->getMessage());
            return $response
                ->setError()
                ->setMessage($ex->getMessage());
        }
    }





       public function applyForJob(CareerApplicantRequest $request, BaseHttpResponse $response)
    {
        try {

         
          
        
            $contact = $this->careerApplicantRepository->getModel();
            $contact->fill($request->input());

            $file = $request->file('cv_file');
            if(!$file->isValid()) {
                return response()->json(['invalid_file_upload'], 400);
            }
            $path = public_path() . '/applicants/';
            $rand = rand(10,1000);
            $filename = 'CV_'.$rand.'.'.$file->getClientOriginalExtension();
            $file->move($path, $filename );
            $contact->cv_file = 'applicants/'.$filename;
            $this->careerApplicantRepository->createOrUpdate($contact);

            // CAREER_MODULE_SCREEN_NAME

         
            $rawPhone = $contact->phone;
            $contactPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
            $contactPhone = trim($contactPhone); // Just in case
            $rawEmail = trim($contact->email);
            $contactEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
            $contactWhatsApp = $contactPhone;

            // $cvUrl =anchor_link(url('/').'/'. $contact->cv_file, 'Download');
            $cvUrl = url($contact->cv_file); // Full absolute URL: https://yoursite.com/applicants/CV_1234.pdf
            $jobName = $contact->career->name ?? 'Not specified';
          
            $recipient= setting('admin_email', setting('email_from_address', config('mail.from.address')));
        //    $recipient = 'ali.750hz@gmail.com';
        
            EmailHandler::setModule(CAREER_MODULE_SCREEN_NAME)
            ->setVariableValues([
                'candidate_name'    => $contact->name ?? 'N/A',
                'candidate_email'   => $contactEmail,
                'candidate_phone'   => $contactPhone,
                // 'candidate_cover'   => $contact->cover ?? 'N/A',
                'candidate_cv'      => $cvUrl,
                'job_name'          => $jobName,
                'site_title'        => setting('site_title', 'Our Company'),
                'site_url'          => url('/'),
            ])
            ->sendUsingTemplate('notice', $recipient);

            // EmailHandler::setModule(CAREER_MODULE_SCREEN_NAME)
            // ->setVariableValues([
            //     'candidate_name'    => $contact->name ?? 'N/A',
            //     'candidate_subject' => 'Career Job Application',
            //     'candidate_email'   => $contactEmail ?? 'N/A',
            //     'candidate_phone'   => $contactPhone ?? 'N/A',
            //     'candidate_cover' => $contact->cover ?? 'N/A',
            //     'candidate_cv' => $cv,
            //     'job_name' => $contact->career->name ?? 'N/A',
            // ])
            // ->sendUsingTemplate('notice','ali.750hz@gmail.com');



            
            return $response->setMessage('Applied for the position successfully');
            dd("123");
        } catch (Exception $ex) {
            info($ex->getMessage());
            return $response
                ->setError()
                ->setMessage($ex->getMessage().'There was an error in applying for job. Please try again later.');
        }
    }



          public function blog(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
    
        $BlogPage = Page::where('name','News & Articles')->first();
        if($BlogPage){
            $pageBanner = $BlogPage->image;
            $pageBannerImage =  asset('storage/' . $pageBanner);
            $seoMeta = MetaBox::where('reference_id', $BlogPage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
        

            $newArticlesWithVideos = array();
            $getPostWithVideos = Post::where('status','published')->whereNotNull('image')->whereNotNull('content')->whereNotNull('video')->with(['slugable'])->orderBy('id','DESC')->limit(2)->get();
            if(!$getPostWithVideos->isEmpty()){
                $categoryPost = null;
                foreach ($getPostWithVideos as $key => $Post) {
                    $formattedDate = Carbon::parse($Post->created_at)->format('F d, Y');
                    if(!$Post->categories->isEmpty()){
                        foreach ($Post->categories as $key => $postCategory) {
                            if($key == 0){
                                $categoryPost = $postCategory->name;
                            }
                        }
                    }
                    $newArticlesWithVideos[] = [
                        'id' => $Post->id,
                        'slug' => $Post->slug,
                        'name' => $Post->name,
                        'image' => RvMedia::url($Post->image) ?? null,
                        'video' => $Post->video ?? null,
                        'created_date' => $formattedDate,
                        'category' => $categoryPost,
                    ];
                }   
            }


            $newArticles = array();
            $getPosts = Post::where('status','published')->whereNotNull('image')->whereNotNull('content')->with(['slugable'])->orderBy('id','DESC')->limit(3)->get();
            if(!$getPosts->isEmpty()){
                $categoryPost = null;
                foreach ($getPosts as $key => $Post) {
                    $formattedDate = Carbon::parse($Post->created_at)->format('F d, Y');
                    if(!$Post->categories->isEmpty()){
                        foreach ($Post->categories as $key => $postCategory) {
                            if($key == 0){
                                $categoryPost = $postCategory->name;
                            }
                        }
                    }
                    $newArticles[] = [
                        'id' => $Post->id,
                        'slug' => $Post->slug,
                        'name' => $Post->name,
                        'image' => RvMedia::url($Post->image) ?? null,
                        'created_date' => $formattedDate,
                        'category' => $categoryPost,
                    ];
                }   
            }


            $getTopAgents = Agent::where('status', 'published')
                            ->whereNotNull('profile_image')
                            ->get();
            $topAgents = array();
            
            if(!$getTopAgents->isEmpty()){
                foreach ($getTopAgents as $key => $topAgent) {
                    $topAgents[] = [
                        'id' => $topAgent->id,
                        'image' => get_object_image($topAgent->profile_image)
                    ];
                }
            }


            $otherNewArticles = array();
            $getPostOthers = Post::where('status','published')->whereNotNull('image')->whereNotNull('content')->with(['slugable'])->orderBy('id','ASC')->limit(3)->get();
            if(!$getPostOthers->isEmpty()){
                $categoryPost = null;
                foreach ($getPostOthers as $key => $Post) {
                    $formattedDate = Carbon::parse($Post->created_at)->format('F d, Y');
                    if(!$Post->categories->isEmpty()){
                        foreach ($Post->categories as $key => $postCategory) {
                            if($key == 0){
                                $categoryPost = $postCategory->name;
                            }
                        }
                    }
                    $otherNewArticles[] = [
                        'id' => $Post->id,
                        'slug' => $Post->slug,
                        'name' => $Post->name,
                        'image' => RvMedia::url($Post->image) ?? null,
                        'created_date' => $formattedDate,
                        'category' => $categoryPost,
                    ];
                }   
            }


            $featuredDevelopersData = array();
            $getFeaturedDevelopers = Investor::select('re_investors.*')
            // ->where('is_featured', 1)
            ->where('status', 'published')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get();
            if(!$getFeaturedDevelopers->isEmpty()){
                foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                    if($getFeaturedDeveloper->developer_logo){
                            $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                            $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                            $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                            // $DefaultImage = asset('storage/' . $forDev->developer_logo);
                            // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                            // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                    }
                    else{
                        $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                    }
                
                    $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                    if($checkSlug){
                        $slugDatDeveloper= $checkSlug->key;
                    }
                    else{
                        continue;
                    }

                   $featuredDevelopersData[] = [
                        'id' => $getFeaturedDeveloper->id,
                        'slug' => $slugDatDeveloper,
                        'logo' => $logo,
                   ];
                }
            }

            $topUser = DB::table('re_reviews')
                ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
                ->groupBy('name', 'designation')
                ->orderByDesc('review_count')
                ->orderByDesc('avg_rating')
                ->first();

            if (!$topUser) {
                $topReviewData = [];
            }
            else{
                // Step 2: Get the best review (highest rating) from that user
                $topReview = DB::table('re_reviews')
                    ->where('name', $topUser->name)
                    ->orderByDesc('rating')
                    ->first();
                $topReviewData[] =[
                    'review'       => $topReview->review,
                    'rating'       => (float) $topReview->rating,
                    'name'         => $topReview->name,
                    'designation'  => $topReview->designation ?? 'Apartments in Dubai',
                ];
            }

            $result_array = [
                'id' => $BlogPage->id,
                'page_name' => $BlogPage->name,
                // 'page_title' => "Luxe Balsam Properties news & articles",
                'page_title' => $BlogPage->page_title,
                'meta_title' => $metaTitle,
                'meta_description' => $metaDesc,
                'news_articles_with_videos' => $newArticlesWithVideos,
                'news_articles' => $newArticles,
                'top_agents' => $topAgents,
                'other_news_articles' => $otherNewArticles,
                'top_review' => $topReviewData,
                'popular_developers' => $featuredDevelopersData,
            ];
        }
        return $response
        ->setData($result_array)
     
        ->toApiResponse();

    
    }









    public function service(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
    
        $ServicePage = Page::where('name','Service')->first();
        if($ServicePage){
            $pageBanner = $ServicePage->image;
            $pageBannerImage =  asset('storage/' . $pageBanner);
            $seoMeta = MetaBox::where('reference_id', $ServicePage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
        
            $result_array = [
                'id' => $ServicePage->id,
                'page_name' => $ServicePage->name,
                'meta_title' => $metaTitle,
                'meta_description' => $metaDesc,
                'banner_image'=> $pageBannerImage,
                'page_content' => $ServicePage->content,
            ];
        }
        return $response
        ->setData($result_array)
     
        ->toApiResponse();

    
    }


 



 
  


      public function homeBackUp(Request $request, BaseHttpResponse $response)
    {
      
        $totalPublishedProperties = 0;
        $sale_properties = array();
        $saleProperties = array();
        $rentProperties = array();
        $offPlanProperties = array();
        $propertyRepository = app(PropertyInterface::class);
        $filtersCount = [
            /*'purpose' => 'sale',*/
            'moderation_status' => 'approved',
        ];
        $publishedProperties = Property::where('moderation_status','approved')->count();
        $totalPublishedProperties = $publishedProperties;

        $filters = [
            /*'purpose' => 'sale',*/
            'purpose' => 'Sale',
            'is_featured' => 1,
        ];

        $params = [
            'paginate' => [
                'per_page'      => 9,
                'current_paged' => 1,
            ],
            'order_by' => ['re_properties.created_at' => 'DESC'],
        ];

        $forSaleProperties = $propertyRepository->getProperties($filters, $params);
     
        $forSaleProperties=$forSaleProperties['props'];
        if(!$forSaleProperties->isEmpty()){
            foreach ( $forSaleProperties as $key => $value) {
                if($value->agent){
                    $valueAgent = $value->agent;
                    // $agentPhone = $valueAgent->phone;
                    // $agentEmail = $valueAgent->email;

                    $rawPhone = $valueAgent->phone;
                    $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                    $agentPhone = trim($agentPhone); // Just in case
                    $rawEmail = trim($valueAgent->email);
                    $agentEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
                    $agentWhatsApp = $agentPhone;
                }
                else{
                    $agentPhone = null;
                    $agentEmail = null;
                    $agentWhatsApp = null;
                }
                if($value->default_image){
                     $propertyDefaultImage = asset('storage/' . $value->default_image);
                }
                else{
                     $propertyDefaultImage = null;
                }
                $slugData = Slug::where('reference_id',$value->id)->where('prefix',SlugHelper::getPrefix(Property::class))->first();
            
                if($slugData){
                    $propSlug = $slugData->key;
                }
                else{
                    $propSlug = null; 
                }


                if($value->location){
                    $dubaiLocation= $value->location; 
                }
                else if($value->dubai_location){
                    $getDubaiLocation = $value->dubai_location;
                    $dubaiLocation=$getDubaiLocation->community;
                }
                else{
                    $dubaiLocation = null;
                }

                $getPropInvestor1 = Investor::where('id',$value->investor_id)->first();
                if($getPropInvestor1){
                    $developerLogo1 = $getPropInvestor1->developer_logo;
                    $DefaultImage1 = asset('storage/' .$developerLogo1);
                    $logo1 = str_replace(['\\"', '"'], '', $DefaultImage1);
                    $logo1 = str_replace(['\\"', '\\\\', '\\'], '', $logo1);
         
                    // Ensure there's a slash between folder and filename if missing
                    $logoDev1 = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $logo1);
                }
                else{
                    $logoDev1 = null;
                }


                $saleProperties[] = [
                    'id' => $value->id,
                    'purpose' => $value->purpose,
                    'completion_status' => $value->completion_status,
                    'name' => $value->name,
                    'developer_logo' => $logoDev1,
                    'slug'=> $propSlug,
                    'image' => $propertyDefaultImage,
                    'price_unit' => $value->price_unit ? $value->price_unit : 'AED',
                    'price' => $value->price ? $value->price : 0,
                    'type' => $value->category ? $value->category->name : '',
                    'location' => $dubaiLocation,
                    'number_bedroom' => $value->number_bedroom,
                    'number_bathroom' => $value->number_bathroom,
                    'square' => $value->square ? $value->square .' sq.ft' : 0  .' sq.ft',
                    'agent_phone' => $agentPhone,
                    'agent_email' => $agentEmail,
                    'agent_whatsapp' => $agentWhatsApp,
                ];   
            }
        }
    
        $filters['purpose'] = 'Rent';
        $filters['is_featured'] = 1;
        $forRentProperties = $propertyRepository->getProperties($filters, $params);
        $forRentProperties=$forRentProperties['props'];
        if(!$forRentProperties->isEmpty()){
            foreach ( $forRentProperties as $key => $value) {
                if($value->agent){
                    $valueAgent = $value->agent;
                    // $agentPhone = $valueAgent->phone;
                    // $agentEmail = $valueAgent->email;

                    $rawPhone = $valueAgent->phone;
                    $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                    $agentPhone = trim($agentPhone); // Just in case
                    $rawEmail = trim($valueAgent->email);
                    $agentEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
                    $agentWhatsApp = $agentPhone;
                }
                else{
                    $agentPhone = null;
                    $agentEmail = null;
                    $agentWhatsApp = null;
                }
                if($value->default_image){
                     $propertyDefaultImage2 = asset('storage/' . $value->default_image);
                }
                else{
                     $propertyDefaultImage2 = null;
                }

                $slugData = Slug::where('reference_id',$value->id)->where('prefix',SlugHelper::getPrefix(Property::class))->first();
                if($slugData){
                    $propSlug2 = $slugData->key;
                }
                else{
                    $propSlug2 = null; 
                }
              
                if($value->location){
                    $dubaiLocation2= $value->location; 
                }
                else if($value->dubai_location){
                    $getDubaiLocation = $value->dubai_location;
                    $dubaiLocation2=$getDubaiLocation->community;
                }
                else{
                    $dubaiLocation2 = null;
                }


                $getPropInvestor2 = Investor::where('id',$value->investor_id)->first();
                if($getPropInvestor2){
                    $developerLogo2 = $getPropInvestor2->developer_logo;
                    $DefaultImage2 = asset('storage/' .$developerLogo2);
                    $logo2 = str_replace(['\\"', '"'], '', $DefaultImage2);
                    $logo2 = str_replace(['\\"', '\\\\', '\\'], '', $logo2);
         
                    // Ensure there's a slash between folder and filename if missing
                    $logoDev2 = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $logo2);
                }
                else{
                    $logoDev2 = null;
                }


                $rentProperties[] = [
                    'id' => $value->id,
                    'purpose' => $value->purpose,
                    'completion_status' => $value->completion_status,
                    'name' => $value->name,
                    'developer_logo' => $logoDev2,
                    'slug' => $propSlug2,
                    'image' => $propertyDefaultImage2,
                    'price_unit' => $value->price_unit ? $value->price_unit : 'AED',
                    'price' => $value->price ? $value->price : 0,
                    'type' => $value->category ? $value->category->name : '',
                    'location' => $dubaiLocation2,
                    'number_bedroom' => $value->number_bedroom,
                    'number_bathroom' => $value->number_bathroom,
                    'square' => $value->square ? $value->square .' sq.ft' : 0  .' sq.ft',
                    'agent_phone' => $agentPhone,
                    'agent_email' => $agentEmail,
                    'agent_whatsapp' => $agentWhatsApp,
                ];  
            }
        }



        $filters = [
            'completion_status' => 'off_plan',
            // 'is_featured' => 1,
        ];



        $forOffPlanProperties = $propertyRepository->getProperties($filters, $params);
        $forOffPlanProperties=$forOffPlanProperties['props'];
        if(!$forOffPlanProperties->isEmpty()){
            foreach ( $forOffPlanProperties as $key => $value) {
                if($value->agent){
                    $valueAgent = $value->agent;
                    // $agentPhone = $valueAgent->phone;
                    // $agentEmail = $valueAgent->email;

                    $rawPhone = $valueAgent->phone;
                    $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                    $agentPhone = trim($agentPhone); // Just in case
                    $rawEmail = trim($valueAgent->email);
                    $agentEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
                    $agentWhatsApp = $agentPhone;
                }
                else{
                    $agentPhone = null;
                    $agentEmail = null;
                    $agentWhatsApp = null;
                }
                if($value->default_image){
                     $propertyDefaultImage3 = asset('storage/' . $value->default_image);
                }
                else{
                     $propertyDefaultImage3 = null;
                }
                $slugData = Slug::where('reference_id',$value->id)->where('prefix',SlugHelper::getPrefix(Property::class))->first();
                if($slugData){
                    $propSlug3 = $slugData->key;
                }
                else{
                    $propSlug3 = null; 
                }

              
                if($value->location){
                    $dubaiLocation3= $value->location; 
                }
                else if($value->dubai_location){
                    $getDubaiLocation = $value->dubai_location;
                    $dubaiLocation3=$getDubaiLocation->community;
                }
                else{
                    $dubaiLocation3 = null;
                }

                $getPropInvestor3 = Investor::where('id',$value->investor_id)->first();
                if($getPropInvestor3){
                    $developerLogo3 = $getPropInvestor3->developer_logo;
                    $DefaultImage3 = asset('storage/' .$developerLogo3);
                    $logo3 = str_replace(['\\"', '"'], '', $DefaultImage3);
                    $logo3 = str_replace(['\\"', '\\\\', '\\'], '', $logo3);
         
                    // Ensure there's a slash between folder and filename if missing
                    $logoDev3 = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $logo3);
                }
                else{
                    $logoDev3 = null;
                }


                $offPlanProperties[] = [
                    'id' => $value->id,
                    'purpose' => $value->purpose,
                    'completion_status' => $value->completion_status,
                    'name' => $value->name,
                    'developer_logo' => $logoDev3,
                    'slug' => $propSlug3,
                    'image' => $propertyDefaultImage3,
                    'price_unit' => $value->price_unit ? $value->price_unit : 'AED',
                    'price' => $value->price ? $value->price : 0,
                    'type' => $value->category ? $value->category->name : '',
                    'location' => $dubaiLocation3,
                    'number_bedroom' => $value->number_bedroom,
                    'number_bathroom' => $value->number_bathroom,
                    'square' => $value->square ? $value->square .' sq.ft' : 0  .' sq.ft',
                    'agent_phone' => $agentPhone,
                    'agent_email' => $agentEmail,
                    'agent_whatsapp' => $agentWhatsApp,
                ];   
            }
         
        }


        $result_array = array();
        $sale_properties = [
            'forSale' => $saleProperties,
            'forRent' => $rentProperties,
            'forOffPlan' => $offPlanProperties,
        ];
        
        $logo =get_image_url(setting('admin_logo'));
        $banner = get_image_url(setting('theme-flex-home-vi-home_banner'));
  
      
        $HomePage = Page::where('name','Home')->first();
        if($HomePage){
            $pageBanner = $HomePage->image;
            $pageBannerImage =  asset('storage/' . $pageBanner);
           
          
            $seoMeta = MetaBox::where('reference_id', $HomePage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
        }


        $result_array = [
            // 'logo_image' => Theme::asset()->url('images/logo.png'),
            // 'banner_image' => Theme::asset()->url('images/banner.jpg'),
            // 'logo_image' => $logo,
            'id' => $HomePage->id,
            'page_name' => $HomePage->name,
            'meta_title' => $metaTitle,
            'meta_description' => $metaDesc,
            'banner_image' => $pageBannerImage,
            'page_content' => $HomePage->content,
            // 'total_published_properties' => $totalPublishedProperties,
            'sale_properties' => $sale_properties,
        ];
   

        return $response
        ->setData($result_array)
        // ->setError()
        // ->setMessage($ex->getMessage())
          // ->setMessage('Results Retrieved')
        ->toApiResponse();
   

    }


    public function privacy(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
    
        $PrivacyPage = Page::where('name','Privacy Policy')->first();
        if($PrivacyPage){
            $pageBanner = $PrivacyPage->image;
            $pageBannerImage =  asset('storage/' . $pageBanner);
            $seoMeta = MetaBox::where('reference_id', $PrivacyPage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
        
            $result_array = [
                'id' => $PrivacyPage->id,
                'page_name' => $PrivacyPage->name,
                'meta_title' => $metaTitle,
                'meta_description' => $metaDesc,
                'banner_image'=> $pageBannerImage,
                'page_content' => $PrivacyPage->content,
            ];
        }
        return $response
        ->setData($result_array)
     
        ->toApiResponse();

    
    }




    public function terms_condition(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
    
        $TermPage = Page::where('name','Terms And Conditions')->first();
        if($TermPage){
            $pageBanner = $TermPage->image;
            $pageBannerImage =  asset('storage/' . $pageBanner);
            $seoMeta = MetaBox::where('reference_id', $TermPage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
        
            $result_array = [
                'id' => $TermPage->id,
                'page_name' => $TermPage->name,
                'meta_title' => $metaTitle,
                'meta_description' => $metaDesc,
                'banner_image'=> $pageBannerImage,
                'page_content' => $TermPage->content,
            ];
        }
        return $response
        ->setData($result_array)
     
        ->toApiResponse();

    
    }



    public function disclaimer(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
    
        $DisclaimPage = Page::where('name','Disclaimer')->first();
        if($DisclaimPage){
            $pageBanner = $DisclaimPage->image;
            $pageBannerImage =  asset('storage/' . $pageBanner);
            $seoMeta = MetaBox::where('reference_id', $DisclaimPage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
        
            $result_array = [
                'id' => $DisclaimPage->id,
                'page_name' => $DisclaimPage->name,
                'meta_title' => $metaTitle,
                'meta_description' => $metaDesc,
                'banner_image'=> $pageBannerImage,
                'page_content' => $DisclaimPage->content,
            ];
        }
        return $response
        ->setData($result_array)
     
        ->toApiResponse();

    
    }


    public function getProperties(Request $request, BaseHttpResponse $response)
    {

      
        $sale_properties = array();
        $salePropertiesData = array();

      
       
        $search_data = array();
        $type = $request->type;
        $search_text = $request->search_text;
        $property_type_id = $request->property_type_id;
        $min_price = $request->min_price;
        $max_price = $request->max_price;
        $number_bedrooms = $request->number_bedrooms;
        $order_by = $request->order_by;
        $sort_by_price = $request->sort_by_price;
        $search_data = [
            'type' => $type,
            'text' => $search_text,
            'property_type_id' => $property_type_id,
            'min_price' => $min_price,
            'max_price' => $max_price,
            'number_bedrooms' => $number_bedrooms,
            'order_by' => $order_by,
            'sort_by_price' => $sort_by_price,
        ];  

        $query = Property::where('moderation_status', 'approved'); // Initial condition
        // 1. Filter by type (e.g., Sale / Rent) - assuming 'type' maps to 'purpose'
       
        if (!empty($type)) {
            if($type == 'Buy' || $type == 'buy'){
                $type = 'Sale';
            }
            $query->whereIn('purpose', [$type, ucfirst(strtolower($type))]);
        }
        // 2. Search text (match in title, address, description, etc.)
       if (!empty($search_text)) {
            $query->where(function ($q) use ($search_text) {
                // 1. Match in property title
                $q->where('name', 'LIKE', '%' . $search_text . '%');
            
                // 2. Match in redubailocation.community via LEFT JOIN
                $q->orWhereHas('dubai_location', function ($locQuery) use ($search_text) {
                    $locQuery->where('community', 'LIKE', '%' . $search_text . '%');
                });

                $q->orWhereHas('investor', function ($invQuery) use ($search_text) {
                    $invQuery->where('name', 'LIKE', '%' . $search_text . '%');
                });
            });
        }
        // Property Type
        if (!empty($property_type_id)) {
            $query->where('category_id', $property_type_id);
        }
        // Price Range
        if (!empty($min_price)) {
            $query->where('price', '>=', $min_price);
        }
        if (!empty($max_price)) {
            $query->where('price', '<=', $max_price);
        }

        // Bedrooms
        if (!empty($number_bedrooms)) {
            $query->where('number_bedroom','>=', $number_bedrooms);
        }


        if(!empty($order_by)){
            if($order_by == 1){  // ASCENDING
                $query->orderBy('created_at', 'desc');
            }
            else if($order_by == 2){ // DESCENDING
                $query->orderBy('created_at', 'asc');
            }
            else{
               $query->orderBy('created_at', 'desc');
            }
        }
        else{
            $query->orderBy('created_at', 'desc');
        }
        

        if(!empty($sort_by_price)){
            if($sort_by_price == 1){  // ASCENDING
                $query->orderBy('price', 'asc');
            }
            else if($sort_by_price == 2){ // DESCENDING
                $query->orderBy('price', 'desc');
            }
            else{
               $query->orderBy('price', 'asc');
            }
        }
        else{
            $query->orderBy('price', 'asc');
        }
        
      

        // Get total count
        $totalProperties = $query->count();
        // Paginate results
        $getSaleProperties = $query->paginate(9)->appends($search_data);
        // $totalProperties = Property::where('moderation_status','approved')->whereIn('purpose',['Sale','sale'])->count();
        // $getSaleProperties = Property::where('moderation_status','approved')->whereIn('purpose',['Sale','sale'])->orderBy('id','DESC')->paginate(9);

        // $getRentProperties = Property::where('moderation_status','approved')->whereIn('purpose',['Rent','rent'])->orderBy('id','DESC')->limit(3)->get();
        
        $pagination = [
            'current_page' => $getSaleProperties->currentPage(),
            'last_page' => $getSaleProperties->lastPage(),
            'per_page' => $getSaleProperties->perPage(),
            'total' => $getSaleProperties->total(),
            'next_page_url' => $getSaleProperties->nextPageUrl(),
            'prev_page_url' => $getSaleProperties->previousPageUrl(),
            'from' => $getSaleProperties->firstItem(),
            'to' => $getSaleProperties->lastItem(),
        ];

        if(!$getSaleProperties->isEmpty()){
            foreach ($getSaleProperties as $key => $value) {
                $agentData2 = array();
                $multiSaleImages = array();
                $salePropImages = $value->images;
            
              

                 if (!empty($salePropImages)) {
                    $storagePath = public_path('storage');
                    $Array = is_string($salePropImages) ? json_decode($salePropImages, true) : $salePropImages;  
                    if(is_array($Array)){
                        $multiSaleImages = array_map(function ($relativePath) {
                            return get_image_url($relativePath);
                        }, array_filter($Array, function ($relativePath) use ($storagePath) {
                            $relativePath = trim($relativePath);
                            if (empty($relativePath)) return false;
                            $fullPath = $storagePath . '/' . trim($relativePath, '/');
                            return file_exists($fullPath);
                        }));
                    }
                    
                } else {
                    $multiSaleImages = [];
                }

                 $checkSlug = Slug::where('reference_id',$value->id)->where('reference_type','Botble\RealEstate\Models\Property')->first();
                if($checkSlug){
                    // $checkSlug->key = Str::slug($value->name);
                    // $checkSlug->updated_at = Carbon::now();
                    // $checkSlug->update();
                    $slugDat = $checkSlug->key;
                }
                else
                {
                    $CHECK = Slug::where('key',Str::slug($value->name))->first();
                    if($CHECK){
                         $slugDat = $CHECK->key;
                    }
                    else{
                        $newSlug = new Slug;
                        $newSlug->key = Str::slug($value->name);
                        $newSlug->reference_id = $value->id;
                        $newSlug->reference_type = 'Botble\RealEstate\Models\Property';
                        $newSlug->prefix = 'properties';
                        $newSlug->created_at = Carbon::now();
                        $newSlug->save();
                        $slugDat = $newSlug->key;
                    }

                    
                }
                //////////////////////////////////////////////////////////////////

                
                if($value->agent){
                    $valueAgent = $value->agent;
                    if($valueAgent->phone && $valueAgent->profile_image){
                        // $agentPhone = $valueAgent->phone;
                        $agentImage = get_object_image($valueAgent->profile_image);

                        $rawPhone = $valueAgent->phone;
                        $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                        $agentPhone = trim($agentPhone); // Just in case
                        $agentWhatsApp = $agentPhone;
                        $agentData2 = [
                            'image' => $agentImage,
                            'phone' => $agentPhone,
                            'whatsApp' => $agentWhatsApp,
                        ];
                    }
                    else{
                        $agentData2 = [];
                    }     
                }
                else{
                   $agentData2 = [];
                }
                // if($value->default_image){
                //      $propertyDefaultImage = asset('storage/' . $value->default_image);
                // }
                // else{
                //      $propertyDefaultImage = null;
                // }
              
                $slugData = Slug::where('reference_id',$value->id)->where('prefix',SlugHelper::getPrefix(Property::class))->first();
                if($slugData){
                    $propSlug = $slugData->key;
                }
                else{
                    $propSlug = null; 
                }

    
                $dubaiLocationLat = null;
                $dubaiLocationLng = null;

                if($value->location && $value->lat && $value->long){
                    $dubaiLocation= $value->location; 
                    $dubaiLocationLat = $value->lat;
                    $dubaiLocationLng = $value->long;
                }
                else if($value->dubai_location){
                    $getDubaiLocation = $value->dubai_location;
                    if($getDubaiLocation->lat && $getDubaiLocation->long){
                        $dubaiLocation=$getDubaiLocation->community;
                        $dubaiLocationLat = $getDubaiLocation->lat;
                        $dubaiLocationLng = $getDubaiLocation->long;
                    }
                    else{
                        $dubaiLocation = null;
                    }
                }
                else{
                    $dubaiLocation = null;
                }

                $propertyCategoryIDs = array();
                $valuePropertyCategories = array();
                $getPropertyCategories = PropertyCategories::where('property_id',$value->id)->get();
                if(!$getPropertyCategories->isEmpty()){
                    foreach ($getPropertyCategories as $key => $value2) {
                        $propertyCategoryIDs[] = $value2->category_id;
                    }
                }
                 
                $propertyCategoryIDs = array_unique($propertyCategoryIDs);
                $getCategories = Category::whereIn('id',$propertyCategoryIDs)->where('status','published')->get();
                if(!$getCategories->isEmpty()){
                    foreach ($getCategories as $key => $value3) {
                        $valuePropertyCategories[] = $value3->name;
                    }
                }
                else{
                    $valuePropertyCategories[] = $value->category->name;
                }
              

                if($dubaiLocationLat == null){
                    $dubaiLocationLat = $value->lat;
                }
                if($dubaiLocationLng == null){
                    $dubaiLocationLng = $value->long;
                }

                $salePropertiesData[] = [
                    'id' => $value->id,
                    'slug' => $propSlug,
                    'purpose' => $value->purpose,
                    'name' => $value->name,
                    // 'image' => $propertyDefaultImage,
                    'images' => $multiSaleImages,
                    'price' => $value->price ? $value->price : 0,
                    'location' => $dubaiLocation,
                    'lat' => $dubaiLocationLat,
                    'lng' => $dubaiLocationLng,
                    'agent_data' => $agentData2,
                    'number_bedroom' => $value->number_bedroom ?? 0,
                    'number_bathroom' => $value->number_bathroom ?? 0,
                    'square' => $value->square ? $value->square .' sq.ft' : 0  .' sq.ft',
                    'property_categories' => $valuePropertyCategories,     
                ];  
            }
        }

        $result_array = array();
    
       

        if(!empty($salePropertiesData)){
            $sale_properties = [
                'message' => 'Properties retrieved successfully',
                'properties_found' => $totalProperties,
                'properties' => $salePropertiesData,
                'pagination' => $pagination,
            ];
        }
        else{
            $sale_properties = [
                'message' => 'No Properties Found',
                'properties_found' => $totalProperties,
                'properties' => $salePropertiesData,
                'pagination' => $pagination,
            ];
        }
       

        $PropertyPage = Page::where('name','Properties')->first();
        if($PropertyPage){
             $pageBanner = $PropertyPage->image;
            $pageBannerImage =  asset('storage/' . $pageBanner);
            $seoMeta = MetaBox::where('reference_id', $PropertyPage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
        }

    

        $featuredCommunitiesData = array();
        $getFeaturedCommunities = DubaiLocations::select('re_dubai_locations.*')
        ->where('is_featured', 1)
        ->whereIn('id', function($q) {
            $q->selectRaw('MAX(id)')
              ->from('re_dubai_locations')
              ->where('is_featured', 1)
              ->groupBy('community');
        })
        ->orderBy('id', 'DESC')
        ->limit(3)
        ->get();
         if(!$getFeaturedCommunities->isEmpty()){
            foreach ($getFeaturedCommunities as $key => $getFeaturedCommunity) {
                if($getFeaturedCommunity->banner_image){
                     $getFeaturedCommunityImageNew = get_image_url($getFeaturedCommunity->banner_image_updated);
                        if($getFeaturedCommunityImageNew != null){
                            $getFeaturedCommunityImage = $getFeaturedCommunityImageNew;
                        }
                        else{
                             $getFeaturedCommunityImage = get_image_url($getFeaturedCommunity->banner_image);
                        }
                }
                else{
                    $getFeaturedCommunityImage = get_image_url('community_image2.jpeg');  
                }
            
                $checkSlug = Slug::where('reference_id',$getFeaturedCommunity->id)->where('prefix','communities')->first();
                if($checkSlug){
                    $slugDatCommunity= $checkSlug->key;
                }
                else{
                    continue;
                }

               $featuredCommunitiesData[] = [
                    'id' => $getFeaturedCommunity->id,
                    'slug' => $slugDatCommunity,
                    'name' => $getFeaturedCommunity->community,
                    'image' => $getFeaturedCommunityImage,
               ];
            }
        }



        $featuredDevelopersData = array();
        $getFeaturedDevelopers = Investor::select('re_investors.*')
        // ->where('is_featured', 1)
        ->where('status', 'published')
        ->orderBy('id', 'DESC')
        ->limit(5)
        ->get();
        if(!$getFeaturedDevelopers->isEmpty()){
            foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                if($getFeaturedDeveloper->developer_logo){
                        $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                        $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                        $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                        // $DefaultImage = asset('storage/' . $forDev->developer_logo);
                        // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                        // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                }
                else{
                    $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                }
            
                $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                if($checkSlug){
                    $slugDatDeveloper= $checkSlug->key;
                }
                else{
                    continue;
                }

               $featuredDevelopersData[] = [
                    'id' => $getFeaturedDeveloper->id,
                    'slug' => $slugDatDeveloper,
                    'logo' => $logo,
               ];
            }
        }



           // Step 1: Find the user with most reviews and highest average rating
        $topUser = DB::table('re_reviews')
            ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
            ->groupBy('name', 'designation')
            ->orderByDesc('review_count')
            ->orderByDesc('avg_rating')
            ->first();

        if (!$topUser) {
            $topReviewData = [];
        }
        else{
            // Step 2: Get the best review (highest rating) from that user
            $topReview = DB::table('re_reviews')
                ->where('name', $topUser->name)
                ->orderByDesc('rating')
                ->first();
            $topReviewData[] =[
                'review'       => $topReview->review,
                'rating'       => (float) $topReview->rating,
                'name'         => $topReview->name,
                'designation'  => $topReview->designation ?? 'Apartments in Dubai',
            ];
        }
       



        if($PropertyPage->name == 'Properties' || $PropertyPage->name == 'properties'){
            $pageName = 'Buy Properties';
        }
        else{
            $pageName = $PropertyPage->name;
        }
        $result_array = [
            'search_parameters' => $search_data,
            'id' => $PropertyPage->id,
            'page_name' => $pageName,
            'page_title' => $PropertyPage->page_title,
            'page_description' => $PropertyPage->page_description,
            'meta_title' => $metaTitle,
            'meta_description' => $metaDesc,
            'properties_section' => $sale_properties,
      
            'popular_searches' => $featuredCommunitiesData,
            'top_review' => $topReviewData,
            'popular_developers' => $featuredDevelopersData,
            'content' => $PropertyPage->content,
        ];
   

        return $response
        ->setData($result_array)
     
        ->toApiResponse();
   

    }





     public function getCommercialProperties(Request $request, BaseHttpResponse $response)
    {

        $sale_properties = array();
        $commercialPropertiesData = array();

        $search_data = array();
        $order_by = $request->order_by;
        $sort_by_price = $request->sort_by_price;
        $search_data = [
            'order_by' => $order_by,
            'sort_by_price' => $sort_by_price,
        ];  
        $query = Property::where('moderation_status', 'approved')->where('living_type','commercial');
        if(!empty($order_by)){
            if($order_by == 1){  // ASCENDING
                $query->orderBy('created_at', 'desc');
            }
            else if($order_by == 2){ // DESCENDING
                $query->orderBy('created_at', 'asc');
            }
            else{
               $query->orderBy('created_at', 'desc');
            }
        }
        else{
            $query->orderBy('created_at', 'desc');
        }
        

        if(!empty($sort_by_price)){
            if($sort_by_price == 1){  // ASCENDING
                $query->orderBy('price', 'asc');
            }
            else if($sort_by_price == 2){ // DESCENDING
                $query->orderBy('price', 'desc');
            }
            else{
               $query->orderBy('price', 'asc');
            }
        }
        else{
            $query->orderBy('price', 'asc');
        }

        $totalProperties = $query->count();
        $getCommercialProperties = $query->paginate(9)->appends($search_data);
      
        
        if(!$getCommercialProperties->isEmpty()){
            foreach ($getCommercialProperties as $key => $value) {
                $agentData2 = array();
                $multiCommImages = array();
                $commercialPropImages = $value->images;
        
                 if (!empty($commercialPropImages)) {
                    $storagePath = public_path('storage');
                    $Array = is_string($commercialPropImages) ? json_decode($commercialPropImages, true) : $commercialPropImages;    
                    if(is_array($Array)){
                        $multiCommImages = array_map(function ($relativePath) {
                            return get_image_url($relativePath);
                        }, array_filter($Array, function ($relativePath) use ($storagePath) {
                            $relativePath = trim($relativePath);
                            if (empty($relativePath)) return false;
                            $fullPath = $storagePath . '/' . trim($relativePath, '/');
                            return file_exists($fullPath);
                        }));
                    }    
                    
                } else {
                    $multiCommImages = [];
                }

                 $checkSlug = Slug::where('reference_id',$value->id)->where('reference_type','Botble\RealEstate\Models\Property')->first();
                if($checkSlug){
                    // $checkSlug->key = Str::slug($value->name);
                    // $checkSlug->updated_at = Carbon::now();
                    // $checkSlug->update();
                    $slugDat = $checkSlug->key;
                }
                else
                {
                    $CHECK = Slug::where('key',Str::slug($value->name))->first();
                    if($CHECK){
                         $slugDat = $CHECK->key;
                    }
                    else{
                        $newSlug = new Slug;
                        $newSlug->key = Str::slug($value->name);
                        $newSlug->reference_id = $value->id;
                        $newSlug->reference_type = 'Botble\RealEstate\Models\Property';
                        $newSlug->prefix = 'properties';
                        $newSlug->created_at = Carbon::now();
                        $newSlug->save();
                        $slugDat = $newSlug->key;
                    }

                    
                }
                //////////////////////////////////////////////////////////////////

                
                if($value->agent){
                    $valueAgent = $value->agent;
                    if($valueAgent->phone && $valueAgent->profile_image){
                     
                        $agentImage = get_object_image($valueAgent->profile_image);

                        $rawPhone = $valueAgent->phone;
                        $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                        $agentPhone = trim($agentPhone); // Just in case
                        $agentWhatsApp = $agentPhone;
                        $agentData2 = [
                            'image' => $agentImage,
                            'phone' => $agentPhone,
                            'whatsApp' => $agentWhatsApp,
                        ];
                    }
                    else{
                        $agentData2 = [];
                    }     
                }
                else{
                   $agentData2 = [];
                }
                if($value->default_image){
                     $propertyDefaultImage = asset('storage/' . $value->default_image);
                }
                else{
                     $propertyDefaultImage = null;
                }
              
                $slugData = Slug::where('reference_id',$value->id)->where('prefix',SlugHelper::getPrefix(Property::class))->first();
                if($slugData){
                    $propSlug = $slugData->key;
                }
                else{
                    $propSlug = null; 
                }

    
                $dubaiLocationLat = null;
                $dubaiLocationLng = null;
    
                if($value->location && $value->lat && $value->long){
                    $dubaiLocation= $value->location; 
                    $dubaiLocationLat = $value->lat;
                    $dubaiLocationLng = $value->long;
                }
                else if($value->dubai_location){
                    $getDubaiLocation = $value->dubai_location;
                    if($getDubaiLocation->lat && $getDubaiLocation->long){
                        $dubaiLocation=$getDubaiLocation->community;
                        $dubaiLocationLat = $getDubaiLocation->lat;
                        $dubaiLocationLng = $getDubaiLocation->long;
                    }
                    else{
                        $dubaiLocation = null;
                    }
                }
                else{
                    $dubaiLocation = null;
                }

                $propertyCategoryIDs = array();
                $valuePropertyCategories = array();
                $getPropertyCategories = PropertyCategories::where('property_id',$value->id)->get();
                if(!$getPropertyCategories->isEmpty()){
                    foreach ($getPropertyCategories as $key => $value2) {
                        $propertyCategoryIDs[] = $value2->category_id;
                    }
                }
                $propertyCategoryIDs[] = $value->category_id;
                $propertyCategoryIDs = array_unique($propertyCategoryIDs);
                $getCategories = Category::whereIn('id',$propertyCategoryIDs)->where('status','published')->get();
                if(!$getCategories->isEmpty()){
                    foreach ($getCategories as $key => $value3) {
                        $valuePropertyCategories[] = $value3->name;
                    }
                }
                else{
                    $valuePropertyCategories[] = $value->category->name;
                }
              

                if($dubaiLocationLat == null){
                    $dubaiLocationLat = $value->lat;
                }
                if($dubaiLocationLng == null){
                    $dubaiLocationLng = $value->long;
                }

                if($value->investor){
                    $getDeveloper = $value->investor;
                    $developerName=$getDeveloper->name;
                }
                else{
                    $developerName= null;
                }

                $commercialPropertiesData[] = [
                    'id' => $value->id,
                    'slug' => $propSlug,
                    'name' => $value->name,
                    'price' => $value->price ? $value->price : 0,
                    'location' => $dubaiLocation,
                    'lat' => $dubaiLocationLat,
                    'lng' => $dubaiLocationLng,
                    'developer' => $developerName,
                    'handover' => $value->completion_date,
                    'images' => $multiCommImages,
                    'agent_data' => $agentData2,
                    'property_categories' => $valuePropertyCategories,     
                ];  
            }
        }

        $result_array = array();
        // Pagination metadata
        $pagination = [
            'current_page' => $getCommercialProperties->currentPage(),
            'last_page' => $getCommercialProperties->lastPage(),
            'per_page' => $getCommercialProperties->perPage(),
            'total' => $getCommercialProperties->total(),
            'next_page_url' => $getCommercialProperties->nextPageUrl(),
            'prev_page_url' => $getCommercialProperties->previousPageUrl(),
            'from' => $getCommercialProperties->firstItem(),
            'to' => $getCommercialProperties->lastItem(),
        ];


        $sale_properties = [
            'properties_found' => $totalProperties,
            'properties' => $commercialPropertiesData,
            'pagination' => $pagination,
        ];

        $PropertyPage = Page::where('name','Commercial')->first();
        if($PropertyPage){
            $pageBanner = $PropertyPage->image;
            $pageBannerImage =  asset('storage/' . $pageBanner);
            $seoMeta = MetaBox::where('reference_id', $PropertyPage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
        }

    

      


        $featuredDevelopersData = array();
        $getFeaturedDevelopers = Investor::select('re_investors.*')
        // ->where('is_featured', 1)
        ->where('status', 'published')
        ->orderBy('id', 'DESC')
        ->limit(5)
        ->get();
        if(!$getFeaturedDevelopers->isEmpty()){
            foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                if($getFeaturedDeveloper->developer_logo){
                        $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                        $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                        $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                        // $DefaultImage = asset('storage/' . $forDev->developer_logo);
                        // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                        // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                }
                else{
                    $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                }
            
                $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                if($checkSlug){
                    $slugDatDeveloper= $checkSlug->key;
                }
                else{
                    continue;
                }

               $featuredDevelopersData[] = [
                    'id' => $getFeaturedDeveloper->id,
                    'slug' => $slugDatDeveloper,
                    'logo' => $logo,
               ];
            }
        }



           // Step 1: Find the user with most reviews and highest average rating
        $topUser = DB::table('re_reviews')
            ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
            ->groupBy('name', 'designation')
            ->orderByDesc('review_count')
            ->orderByDesc('avg_rating')
            ->first();

        if (!$topUser) {
            $topReviewData = [];
        }
        else{
            // Step 2: Get the best review (highest rating) from that user
            $topReview = DB::table('re_reviews')
                ->where('name', $topUser->name)
                ->orderByDesc('rating')
                ->first();
            $topReviewData[] =[
                'review'       => $topReview->review,
                'rating'       => (float) $topReview->rating,
                'name'         => $topReview->name,
                'designation'  => $topReview->designation ?? 'Apartments in Dubai',
            ];
        }
       

        $pageName = $PropertyPage->name;
    
        if($PropertyPage->commercial_video){
            $mediaContent = $PropertyPage->commercial_video;
        }
        else if($PropertyPage->image){
                $storagePath = public_path('storage');
                $fullPath = $storagePath . '/' . trim($PropertyPage->image, '/');
                if (file_exists($fullPath)) {
                    $mediaContent = get_image_url($PropertyPage->image);
                }
                else{
                    $mediaContent = null;
                }
        }
        else{
            $mediaContent = null;
        }

        $propertyAmenties = [];
        $getPropFeatures = Feature::where('status','published')->orderBy('id','DESC')->limit(8)->get();
        if(!$getPropFeatures->isEmpty()){
            foreach ($getPropFeatures as $key => $valueProp) {
                $propertyAmenties[] = [
                    'name' => $valueProp->name, 
                ];
            }
        }

        $result_array = [
            'search_parameters' => $search_data,
            'id' => $PropertyPage->id,
            'page_name' => $pageName,
            'page_title' => $PropertyPage->page_title,
            'page_description' => $PropertyPage->page_description,
            'meta_title' => $metaTitle,
            'meta_description' => $metaDesc,
            'media' => $mediaContent,
            'content' => $PropertyPage->content,
            'property_features' => $propertyAmenties,
            'properties_section' => $sale_properties,
            'secondary_content' => $PropertyPage->commercial_secondary_description,
            'top_review' => $topReviewData,
            'popular_developers' => $featuredDevelopersData,
         
        ];
   

        return $response
        ->setData($result_array)
        // ->setError()
        // ->setMessage($ex->getMessage())
          // ->setMessage('Results Retrieved')
        ->toApiResponse();
   

    }



         public function getTemplates(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
        $getAllTemplates = Template::orderBy('id','DESC')->get();
        if(!$getAllTemplates->isEmpty()){
            foreach ($getAllTemplates as $key => $template) {
                $result_array[] = [
                    'id' => $template->id,
                    'name' => $template->name,
                ];
            }
        }
          return $response
        ->setData($result_array)
        // ->setError()
        // ->setMessage($ex->getMessage())
          // ->setMessage('Results Retrieved')
        ->toApiResponse();
    }




          public function getProjectSites(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
        $getAllProjectSites = ProjectSite::orderBy('id','DESC')->get();
        if(!$getAllProjectSites->isEmpty()){
            foreach ($getAllProjectSites as $key => $site) {
                $result_array[] = [
                    'id' => $site->id,
                    'project_id' => $site->project_id,
                    'template_id' => $site->template_id,
                    'site_url' => $site->site_url,
                ];
            }
        }
          return $response
        ->setData($result_array)
        // ->setError()
        // ->setMessage($ex->getMessage())
          // ->setMessage('Results Retrieved')
        ->toApiResponse();
    }



       public function getProjects(Request $request, BaseHttpResponse $response)
    {

       
        $search_data = array();
        $dubai_location_id = $request->dubai_location_id;
        $search_text = $request->search_text;
        $property_type_id = $request->property_type_id;
        $min_price = $request->min_price;
        $max_price = $request->max_price;
        $number_bedrooms = $request->number_bedrooms;
        $order_by = $request->order_by;
        $sort_by_price = $request->sort_by_price;
        $developerSlug = $request->developer_slug;
        $categoryName = $request->category;
      
        

      
        $search_data = [
            'dubai_location_id' => $dubai_location_id,
            'text' => $search_text,
            'property_type_id' => $property_type_id,
            'min_price' => $min_price,
            'max_price' => $max_price,
            'number_bedrooms' => $number_bedrooms,
            'order_by' => $order_by,
            'sort_by_price' => $sort_by_price,
            'category' => $categoryName,
        ];  
     
        $result_array = array();
        $sale_projects = array();
        $saleProjects = array();
        $rentProjects = array();
        $offPlanProjects = array();
        $saleProjectsResult = array();
        $rentProjectsResult = array();
        $topProjectsResults = array();
        $projectRepository = app(ProjectInterface::class);
      
        if($sort_by_price){
            if($sort_by_price == 1){  // ASCENDING
                $sort = 'price-lh';
              
            }
            else if($sort_by_price == 2){ // DESCENDING
                $sort = 'price-hl';
             
            }
            else{
                $sort = 'price-lh';
               
            }
        }
        else{
          
            $sort = null;
          
        
        }


        if($order_by){
            if($order_by == 1){
                $sortOrder = 'ASC';
            }
            else if($order_by == 2){
                $sortOrder = 'DESC';
            }
        }
        else{
            $sortOrder = 'ASC';
        }


       
        if($developerSlug){
            $slugRepository = app(SlugInterface::class);
            $slugDev = Slug::where('key',$developerSlug)->where('prefix','investors')->orderBy('id','DESC')->first();
            // $slugDev = $slugRepository->getFirstBy(['slugs.key' => $developerSlug, 'prefix' => 'investors']);
            if (!$slugDev) {
                abort(404);
            }
        
           
            $investorDev = Investor::where('id',$slugDev->reference_id)
            ->first();
        
            if (!$investorDev) {
                abort(404);
            }
            
            $filters = [
                'status' => 'selling',
                'completion_status' => 'Offplan',
                'category_id' => $property_type_id,
                'bedroom' => $number_bedrooms,
                'min_price' => $min_price,
                'max_price' => $max_price,
                'sort_by' => $sort,
                'keyword' => $search_text,
                'dubai_location_id' => $dubai_location_id,
                'investor_id' => $investorDev->id,
            ];
        }
        else{
            $filters = [
                'status' => 'selling',
                'completion_status' => 'Offplan',
                'category_id' => $property_type_id,
                'bedroom' => $number_bedrooms,
                'min_price' => $min_price,
                'max_price' => $max_price,
                'sort_by' => $sort,
                'keyword' => $search_text,
                'dubai_location_id' => $dubai_location_id,
            ];
        }
         


        if($categoryName){
            $categoryIDs = array();
            // $getRelatedCategories = Category::where('name',$categoryName)->get();
            // if(!$getRelatedCategories->isEmpty()){
            //     foreach ($getRelatedCategories as $key => $related_category) {
            //         $categoryIDs[] = $related_category->id;
            //     }
            // }
            // Use LIKE operator for partial match
            $getRelatedCategories = Category::whereRaw("
                LOWER(REPLACE(name, ' ', '_')) LIKE ?
            ", ['%' . $categoryName . '%'])->get();

         
            if ($getRelatedCategories->isNotEmpty()) {
                foreach ($getRelatedCategories as $related_category) {
                    $categoryIDs[] = $related_category->id;
                }
            }
            
            if($developerSlug){
                $filters = [
                    'status' => 'selling',
                    'completion_status' => 'Offplan',
                    'category_id' => $property_type_id,
                    'bedroom' => $number_bedrooms,
                    'min_price' => $min_price,
                    'max_price' => $max_price,
                    'sort_by' => $sort,
                    'keyword' => $search_text,
                    'dubai_location_id' => $dubai_location_id,
                    'investor_id' => $investorDev->id,
                    'category_ids' => $categoryIDs,
                ];
            }
            else{
                $filters = [
                    'status' => 'selling',
                    'completion_status' => 'Offplan',
                    'category_id' => $property_type_id,
                    'bedroom' => $number_bedrooms,
                    'min_price' => $min_price,
                    'max_price' => $max_price,
                    'sort_by' => $sort,
                    'keyword' => $search_text,
                    'dubai_location_id' => $dubai_location_id,
                    'category_ids' => $categoryIDs,
                ];
            }
        }
        else{
            if($developerSlug){
                $filters = [
                    'status' => 'selling',
                    'completion_status' => 'Offplan',
                    'category_id' => $property_type_id,
                    'bedroom' => $number_bedrooms,
                    'min_price' => $min_price,
                    'max_price' => $max_price,
                    'sort_by' => $sort,
                    'keyword' => $search_text,
                    'dubai_location_id' => $dubai_location_id,
                    'investor_id' => $investorDev->id,
                ];
            }
            else{
                $filters = [
                    'status' => 'selling',
                    'completion_status' => 'Offplan',
                    'category_id' => $property_type_id,
                    'bedroom' => $number_bedrooms,
                    'min_price' => $min_price,
                    'max_price' => $max_price,
                    'sort_by' => $sort,
                    'keyword' => $search_text,
                    'dubai_location_id' => $dubai_location_id,
                ];
            }
        }

        


       
        $currentPage = $request->input('page', 1); // default to 1 if not passed
    
      
        // $totalProjects = Project::where('status','selling')->where('completion_status','Offplan')->count();

        $params = [
            'paginate' => [
                'per_page'      => 9,
                'current_paged' => $currentPage,
            ],
            'order_by' => ['re_projects.created_at' => $sortOrder],
        ];

       

        
        $forOffPlanProjects = $projectRepository->getProjects($filters, $params);
        $totalProjects = $projectRepository->countProjects($filters);
      
         $paginationData =  [
                    'total' => $forOffPlanProjects->total(),
                    'per_page' => $forOffPlanProjects->perPage(),
                    'current_page' => $forOffPlanProjects->currentPage(),
                    'last_page' => $forOffPlanProjects->lastPage(),
                    'from' => $forOffPlanProjects->firstItem(),
                    'to' => $forOffPlanProjects->lastItem(),
                    'links' => [
                        'first' => $forOffPlanProjects->url(1),
                        'last' => $forOffPlanProjects->url($forOffPlanProjects->lastPage()),
                        'prev' => $forOffPlanProjects->previousPageUrl(),
                        'next' => $forOffPlanProjects->nextPageUrl(),
                    ],
        ];

        if(!$forOffPlanProjects->isEmpty()){
            foreach ($forOffPlanProjects as $key => $top) {
                $agentData = array();
                $categoriesData = array();
                $checkSlug = Slug::where('reference_id',$top->id)->where('reference_type','Botble\RealEstate\Models\Project')->first();
                if($checkSlug){
                    $slugDat = $checkSlug->key;
                }
                else
                {
                    $CHECK = Slug::where('key',Str::slug($top->name))->first();
                    if($CHECK){
                         $slugDat = $CHECK->key;
                    }
                    else{
                        $newSlug = new Slug;
                        $newSlug->key = Str::slug($top->name);
                        $newSlug->reference_id = $top->id;
                        $newSlug->reference_type = 'Botble\RealEstate\Models\Project';
                        $newSlug->prefix = 'projects';
                        $newSlug->created_at = Carbon::now();
                        $newSlug->save();
                        $slugDat = $newSlug->key;
                    }

                    
                }

                $dubaiLocationLat = null;
                $dubaiLocationLng = null;
             
                if($top->location && $top->lat && $top->long){
                    $dubaiLocation= $top->location; 
                    $dubaiLocationLat = $top->lat;
                    $dubaiLocationLng = $top->long;
                }
                else if($top->dubai_location){
                    $getDubaiLocation = $top->dubai_location;
                    if($getDubaiLocation->lat && $getDubaiLocation->long){
                        $dubaiLocation=$getDubaiLocation->community;
                        $dubaiLocationLat = $getDubaiLocation->lat;
                        $dubaiLocationLng = $getDubaiLocation->long;
                    }
                    else{
                        $dubaiLocation = null;
                    }
                }
                else{
                    $dubaiLocation = null;
                }


                if($top->investor){
                    $getDeveloper = $top->investor;
                    $developerName=$getDeveloper->name;
                    $developerID = $top->investor_id;
                }
                else{
                    $developerName= null;
                    $developerID = null;
                }

                if($top->agent){
                    $valueAgent = $top->agent;
               
                    if($valueAgent->phone && $valueAgent->profile_image){
                        // $agentPhone = $valueAgent->phone;
                        $agentImage = get_object_image($valueAgent->profile_image);


                        $rawPhone = $valueAgent->phone;
                        $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                        $agentPhone = trim($agentPhone); // Just in case
                        $agentWhatsApp = $agentPhone;
                        $agentData = [
                            'image' => $agentImage,
                            'phone' => $agentPhone,
                            'whatsApp' => $agentWhatsApp,
                        ];
                    }
                    else{
                        $agentData = [];
                    }    
                }
                else{
                    $agentData = [];
                }

                $projectCategoryIDs = array();
                $categoriesData = array();
                $getProjectCategories = ProjectCategories::where('project_id',$top->id)->get();
                if(!$getProjectCategories->isEmpty()){
                    foreach ($getProjectCategories as $key => $value2) {
                        $projectCategoryIDs[] = $value2->category_id;
                    }
                }
                $projectCategoryIDs[] = $top->category_id;
                $projectCategoryIDs = array_unique($projectCategoryIDs);
                $getCategories = Category::whereIn('id',$projectCategoryIDs)->where('status','published')->get();
                if(!$getCategories->isEmpty()){
                    foreach ($getCategories as $key => $value3) {
                        $categoriesData[] = $value3->name;
                    }
                }

                $multiProjectImages = array();
                $projImages = $top->images;

                if (!empty($projImages)) {
                    $storagePath = public_path('storage');  
                    $imagesArray = is_string($projImages) ? json_decode($projImages, true) : $projImages;  
                  
                    if (is_array($imagesArray)) {
                        $multiProjectImages = array_map(function ($relativePath) {
                            return get_image_url($relativePath);
                        }, array_filter($imagesArray, function ($relativePath) use ($storagePath) {
                            $relativePath = trim($relativePath);
                            if (empty($relativePath)) return false;
                            $fullPath = $storagePath . '/' . trim($relativePath, '/');
                            return file_exists($fullPath);
                        }));
                    } 
                  
                } else {
                    $multiProjectImages = [];
                }

                if($dubaiLocationLat == null){
                    $dubaiLocationLat = $top->lat;
                }
                if($dubaiLocationLng == null){
                    $dubaiLocationLng = $top->long;
                }
                $topProjects[] = [
                    'id' => $top->id,
                    'name' => $top->name,
                    'slug' => $slugDat,
                    'price_from' => $top->price_from,
                    'location' => $dubaiLocation,
                    'lat' => $dubaiLocationLat,
                    'lng' => $dubaiLocationLng,
                    'devevloper' => $developerName,
                    'investor_id' => $developerID,
                    'handover' => $top->date_finish,
                    'agent_data' => $agentData,
                    'categories' => $categoriesData,
                    'images' => $multiProjectImages,
                ];  
            }

            $topProjectsResults = [
                'message' => 'Projects retrieved successfully',
                'data' => $topProjects,
                'pagination' => $paginationData,
            ];
        }
        else 
        {
            // No projects found — return structured response with message
            $topProjectsResults = [
                'message' => 'No Projects Found',
                'data' => [],
                'pagination' => $paginationData,
            ];
        }


        $result_array = array();
        $sale_properties = [
            'projects_found' => $totalProjects,
            'projects' => $topProjectsResults
        ];

       
        $ProjectPage = Page::where('name','Projects')->first();
        if($ProjectPage){
             $pageBanner = $ProjectPage->image;
            // $pageBannerImage =  asset('storage/' . $pageBanner);
            $pageBannerImage =  get_image_url($pageBanner);
            $seoMeta = MetaBox::where('reference_id', $ProjectPage->id)->where('reference_type','Botble\Page\Models\Page')->first();
            if($seoMeta){
                $seoMetaDec = $seoMeta->meta_value;
                $metaTitle =  $seoMetaDec[0]['seo_title'];
                $metaDesc =  $seoMetaDec[0]['seo_description'];
            }
            else{
                $metaTitle =  null;
                $metaDesc =  null;
            }
        }

    

        $featuredCommunitiesData = array();
        $getFeaturedCommunities = DubaiLocations::select('re_dubai_locations.*')
        ->where('is_featured', 1)
        ->whereIn('id', function($q) {
            $q->selectRaw('MAX(id)')
              ->from('re_dubai_locations')
              ->where('is_featured', 1)
              ->groupBy('community');
        })
        ->orderBy('id', 'DESC')
        ->limit(3)
        ->get();
         if(!$getFeaturedCommunities->isEmpty()){
            foreach ($getFeaturedCommunities as $key => $getFeaturedCommunity) {
                if($getFeaturedCommunity->banner_image){
                     $getFeaturedCommunityImageNew = get_image_url($getFeaturedCommunity->banner_image_updated);
                        if($getFeaturedCommunityImageNew != null){
                            $getFeaturedCommunityImage = $getFeaturedCommunityImageNew;
                        }
                        else{
                             $getFeaturedCommunityImage = get_image_url($getFeaturedCommunity->banner_image);
                        }
                }
                else{
                    $getFeaturedCommunityImage = get_image_url('community_image2.jpeg');  
                }
            
                $checkSlug = Slug::where('reference_id',$getFeaturedCommunity->id)->where('prefix','communities')->first();
                if($checkSlug){
                    $slugDatCommunity= $checkSlug->key;
                }
                else{
                    continue;
                }

               $featuredCommunitiesData[] = [
                    'id' => $getFeaturedCommunity->id,
                    'slug' => $slugDatCommunity,
                    'name' => $getFeaturedCommunity->community,
                    'image' => $getFeaturedCommunityImage,
               ];
            }
        }



        $featuredDevelopersData = array();
        $getFeaturedDevelopers = Investor::select('re_investors.*')
        // ->where('is_featured', 1)
        ->where('status', 'published')
        ->orderBy('id', 'DESC')
        ->limit(5)
        ->get();
        if(!$getFeaturedDevelopers->isEmpty()){
            foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                if($getFeaturedDeveloper->developer_logo){
                        $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                        $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                        $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                        // $DefaultImage = asset('storage/' . $forDev->developer_logo);
                        // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                        // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                }
                else{
                    $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                }
            
                $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                if($checkSlug){
                    $slugDatDeveloper= $checkSlug->key;
                }
                else{
                    continue;
                }

               $featuredDevelopersData[] = [
                    'id' => $getFeaturedDeveloper->id,
                    'slug' => $slugDatDeveloper,
                    'logo' => $logo,
               ];
            }
        }



           // Step 1: Find the user with most reviews and highest average rating
        $topUser = DB::table('re_reviews')
            ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
            ->groupBy('name', 'designation')
            ->orderByDesc('review_count')
            ->orderByDesc('avg_rating')
            ->first();

        if (!$topUser) {
            $topReviewData = [];
        }
        else{
            // Step 2: Get the best review (highest rating) from that user
            $topReview = DB::table('re_reviews')
                ->where('name', $topUser->name)
                ->orderByDesc('rating')
                ->first();
            $topReviewData[] =[
                'review'       => $topReview->review,
                'rating'       => (float) $topReview->rating,
                'name'         => $topReview->name,
                'designation'  => $topReview->designation ?? 'Apartments in Dubai',
            ];
        }
       

       
        if($ProjectPage->name == 'Projects' || $ProjectPage->name == 'projects'){
            $pageName = 'Offplan';
        }
        else{
            $pageName = $ProjectPage->name;
        }
        $result_array = [
            'search_parameters' => $search_data,
            'id' => $ProjectPage->id,
            'page_name' => $pageName,
            'page_title' => $ProjectPage->page_title,
            'page_description' => $ProjectPage->page_description,
            'meta_title' => $metaTitle,
            'meta_description' => $metaDesc,
            'projects_section' => $sale_properties,
            'popular_searches' => $featuredCommunitiesData,
       
            'top_review' => $topReviewData,
            'popular_developers' => $featuredDevelopersData,
            'content' => $ProjectPage->content,
        ];
   
        
        return $response
        ->setData($result_array)
    
        ->toApiResponse();
   

    }



    public function getPropertyTypes(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
        $categoryRepository = app(CategoryInterface::class);
        $categories = $categoryRepository->pluck('re_categories.id','re_categories.name');
        if(!empty($categories)){
            foreach ($categories as $category_name => $category_id) {
                $result_array[] = [
                    'id' => $category_id,
                    'name' => $category_name,
                ];
            }
        }
   
     
     
        return $response
        ->setData($result_array)
     
        ->toApiResponse();

    }







    public function getPropertyDetail(BaseHttpResponse $response , $property_slug)
    {
   
      
        $result_array = array();
        $propertyRepository = app(PropertyInterface::class);
     

        // $property = $propertyRepository->getProperty($property_id);
        $slugRepository = app(SlugInterface::class);

        $slug = Slug::where('key',$property_slug)->where('prefix',SlugHelper::getPrefix(Property::class))->orderBy('id','DESC')->first();
        // $slug = $slugRepository->getFirstBy(['slugs.key' => $property_slug, 'prefix' => SlugHelper::getPrefix(Property::class)]);
        if (!$slug) {
            abort(404);
        }
        
        $property = $propertyRepository->getProperty($slug->reference_id, ['features', 'project', 'currency', 'author', 'category']);
        if (!$property) {
            abort(404);
        }
     
        if($property){
            $multiImages = array();
            $propertyFloorPlans = array();
            $propertyBrochures = array();
            $propImages = $property->images;
            $propFloorPlans = $property->floor_plans;
            $propBrouchers = $property->brochures;
            // if(!empty($propImages)){
            //     // Map relative paths to asset URLs
            //     $multiImages = array_map(function ($relativePath) {
            //         return asset('storage/' . $relativePath);
            //     }, $propImages);
            // }

            if (!empty($propImages)) {
                $storagePath = public_path('storage');   
                $Array = is_string($propImages) ? json_decode($propImages, true) : $propImages;    
                if(is_array($Array)){
                    $multiImages = array_map(function ($relativePath) {
                        return get_image_url($relativePath);
                    }, array_filter($Array, function ($relativePath) use ($storagePath) {
                        $relativePath = trim($relativePath);
                        if (empty($relativePath)) return false;
                        $fullPath = $storagePath . '/' . trim($relativePath, '/');
                        return file_exists($fullPath);
                    }));
                }
                
            } else {
                $multiImages = [];
            }

            if(!empty($propFloorPlans)){
                // Map relative paths to asset URLs
                $Array = is_string($propFloorPlans) ? json_decode($propFloorPlans, true) : $propFloorPlans;    
                if(is_array($Array)){
                    $propertyFloorPlans = array_map(function ($relativePath2) {
                        return asset('storage/' . $relativePath2);
                    }, $Array);
                }
                
            }
            if(!empty($propBrouchers)){
                // Map relative paths to asset URLs
                $Array = is_string($propBrouchers) ? json_decode($propBrouchers, true) : $propBrouchers;    
                if(is_array($Array)){
                    $propertyBrochures = array_map(function ($relativePath3) {
                        return asset('storage/' . $relativePath3);
                    }, $Array);
                }
                
            }
           if($property->category){
             $propertyCategory= $property->category;
             $propertyType = $propertyCategory->name;
           }
           else{
            $propertyType = null;
           }

      
          
            if($property->default_image_one){
              
                if(!empty($property->default_image_one)){
                    $getDefault = Arr::first($property->default_image_one);
                    $storagePath = public_path('storage');
                    $fullPath = $storagePath . '/' . trim($getDefault, '/');
                    if (file_exists($fullPath)) {
                        $propertyDefaultImage = get_image_url($getDefault);
                    }
                    else{
                        $propertyDefaultImage = null;
                    }
                }
                else{
                    $propertyDefaultImage = null;
                }
               
            }
            else if($property->default_image_two){
              
                $storagePath = public_path('storage');
                $fullPath = $storagePath . '/' . trim($property->default_image_two, '/');
                
                if (file_exists($fullPath)) {
                   
                    $propertyDefaultImage = get_image_url($property->default_image_two);
                }
                else{
                    $propertyDefaultImage = null;
                }
            }
            else{
                 $propertyDefaultImage = null;
            }

          
            if($property->qr_code){
                $storagePath = public_path('storage'); // e.g. C:\...\public\storage
                $relativePath = trim($property->qr_code, '/'); // removes leading/trailing slashes
                            
                $fullPath = $storagePath . '/' . $relativePath;
                            
                // Normalize the path (handles mixed / and \)
                $fullPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $fullPath);
             
                if (file_exists($fullPath)) {
                    $propertyQRCode = get_image_url($property->qr_code);
                }
                else{
                    $propertyQRCode = null;
                }
            }
            else{
                 $propertyQRCode = null;
            }

            if($property->agent){
                $propertyAgent = $property->agent;
                $agentName = $propertyAgent->name;
                $agentImage = get_image_url($propertyAgent->profile_image);
                // $agentPhone = $propertyAgent->phone;
                // $agentEmail = $propertyAgent->email;

                $rawPhone = $propertyAgent->phone;
                $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                $agentPhone = trim($agentPhone); // Just in case
                $rawEmail = trim($propertyAgent->email);
                $agentEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
                $agentWhatsApp = $agentPhone;
            }
            else{
                $agentPhone = null;
                $agentName = null;
                $agentImage = null;
                $agentEmail = null;
                $agentWhatsApp = null;
            }

            $propertyFeatureIds =  array();
            $propertyAmenties =  array();
            $propertyFeatures = DB::table('re_property_features')
            ->where('property_id', $property->id)
            ->get();
            if(!$propertyFeatures->isEmpty()){
                foreach ($propertyFeatures as $key => $propFeature) {
                    $propertyFeatureIds[] = $propFeature->feature_id;
                }
            }
            $getPropFeatures = Feature::whereIn('id',$propertyFeatureIds)->where('status','published')->get();
            if(!$getPropFeatures->isEmpty()){
                foreach ($getPropFeatures as $key => $valueProp) {
                    $propertyAmenties[] = [
                        'name' => $valueProp->name,
                        // 'icon' => get_object_image(json_decode($valueProp->icon)),
                        // 'icon' =>  Theme::asset()->url('images/'.str_replace("\"","", $valueProp->icon)),
                       
                    ];
                }
            }
            $faqRaw = $property->faqs;
            $faqFormatted = [];
             // Parse the FAQ JSON
             if ($faqRaw) {
                $pairs = explode('$', $faqRaw);
                foreach ($pairs as $pair) {
                    [$question, $answer] = explode(':', $pair, 2); // limit to 2 in case answer has ":"
                    $faqFormatted[] = [
                        'question' => trim($question),
                        'answer' => trim($answer),
                    ];
                }
            }
        

             // Parse Floor Plan Details
            $floorPlanDetails = [];
            if ($property->floor_plan_details) {
                $floorPlanDetails = json_decode($property->floor_plan_details, true); // convert to array
            }


            if($property->location){
                $dubaiLocation= $property->location; 
            }
            else if($property->dubai_location){
                $getDubaiLocation = $property->dubai_location;
                $dubaiLocation=$getDubaiLocation->community;
            }
            else{
                $dubaiLocation = null;
            }

           
            
            $brochureLink = null;
            $propBrouchers = $property->brochures;
            
            if(!empty($propBrouchers)){
           
                $storagePath = public_path('storage');
                    // Filter existing files only, then map to URLs
                $Array = is_string($propBrouchers) ? json_decode($propBrouchers, true) : $propBrouchers;    
                if(is_array($Array)){
                    $propertyBrochures = array_map(function ($relativePath) {
                        $safePath = str_replace(' ', '%20', trim($relativePath)); // Always safe
                        return get_image_url($safePath);
                        }, array_filter($Array, function ($relativePath) use ($storagePath) {
                        $relativePath = trim($relativePath);
                        if (empty($relativePath)) return false;
                        $fullPath = $storagePath . '/' . trim($relativePath, '/');
                        return file_exists($fullPath);
                    }));
                }
                

            }
            if(isset($propertyBrochures[0])){
                $brochureLink = $propertyBrochures[0];
            }

            $investorProp = Investor::where('id',$property->investor_id)->first();
       
            if ($investorProp) {
                $slugDev = Slug::where('reference_id',$property->investor_id)->where('prefix','investors')->orderBy('id','DESC')->first();
                // $slugDev = $slugRepository->getFirstBy(['slugs.reference_id' => $property->investor_id, 'prefix' => 'investors']);
                if($slugDev){
                    $devSlug = $slugDev->key;
                }
                else{
                    $devSlug = null;
                }
                $developerName = $investorProp->name;
                $devLogo4 = $investorProp->developer_logo;
                $DefaultImage4 = asset('storage/' .$devLogo4);
                $logo4 = str_replace(['\\"', '"'], '', $DefaultImage4);
                $logo4 = str_replace(['\\"', '\\\\', '\\'], '', $logo4);
                $logoDev4 = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $logo4);
    
                $developerDetails = [
                    'id' => $investorProp->id,
                    'name' => $developerName,
                    'slug' => $devSlug,
                    'logo' => $logoDev4,
                    'is_featured' => $investorProp->is_featured,
                    'status' => $investorProp->status,
                    'description' => $investorProp->description,
                ];
            }
            else{
                $developerName = null;
                $developerDetails = [];
            }
          

            if($developerName && $dubaiLocation){
                $metaTitle = $property->name. ' By ' .$developerName. ' at ' .$dubaiLocation;
            }
            else if($developerName){
                $metaTitle = $property->name. ' at ' .$dubaiLocation;
            }
            else if($dubaiLocation){
                $metaTitle = $property->name. ' By ' .$developerName;
            }
            else{
                $metaTitle = $property->name;
            }
            if($property->completion_status == 'off-plan'){
                $completionStatus = 'Off Plan';
            }
            else if($property->completion_status == 'ready'){
                $completionStatus = 'Ready';
            }
            else if($property->completion_status == 'completed_property'){
                $completionStatus = 'Ready';
            }


            $economicAttractions = [];
            $economicExperienceData = [];
            $getPropertyAttractions = PropertyAttractions::where('property_id',$property->id)->get();
            
            if(!$getPropertyAttractions->isEmpty()){
                foreach ($getPropertyAttractions as $key => $value) {
                    $storagePath = public_path('storage');
                    if($value->attraction){
                        if($value->attraction->image){
                            $fullPath = $storagePath . '/' . trim($value->attraction->image, '/');
                            if (file_exists($fullPath)) {
                                $valueAttractionImage = get_image_url($value->attraction->image);
                            }
                            else{
                                $valueAttractionImage = null;
                            }
                        }
                        else{
                            $valueAttractionImage = null;
                        }



                        if($value->attraction->icon){
                            $fullPath = $storagePath . '/' . trim($value->attraction->icon, '/');
                            if (file_exists($fullPath)) {
                                $valueAttractionIcon = get_image_url($value->attraction->icon);
                            }
                            else{
                                $valueAttractionIcon = null;
                            }
                        }
                        else{
                            $valueAttractionIcon = null;
                        }

                        if($valueAttractionImage == null && $valueAttractionIcon == null){
                            continue;
                        }

                        if($value->attraction->long == null || $value->attraction->lat == null){
                            continue;
                        }
                    }
                    else{
                        continue;
                    }
                
                    $economicAttractions[] = [
                        'id'=>$value->id,
                        'attraction' => $value->attraction->title,
                        'title' => $value->title,
                        'attraction_type' => $value->attraction->type,
                        'image' => $valueAttractionImage,
                        'icon' => $valueAttractionIcon,
                        'longitude' => $value->attraction->long,
                        'latitude' => $value->attraction->lat,
                    ];
                }
            }

            if(!empty($economicAttractions)){
                $economicAppealData = [
                    'attraction_types' => [
                        'All',
                        'Attraction',
                        'Education',
                        'Hospital'
                    ],
                    'description' => $property->attraction_desc,
                    'attractions' => $economicAttractions,
                ];


                // $economicExperienceData = [
                //     'title' => $property->attraction_secondary_title,
                //     'description' => $property->attraction_secondary_desc,
                //     'image' => $property->attraction_secondary_image ? get_image_url($property->attraction_secondary_image) : null,
                //     'attractions' => $economicAttractions,
                // ];
            }
            else{
                $economicAppealData = [];
                // $economicExperienceData = [];
            }

            $decoded = json_decode($property->json_content);
            $whySection = collect($decoded ?? [])->map(function ($item) {
                
                        
                if($item->image){
                    $storagePath = public_path('storage');
                    $fullPath = $storagePath . '/' . trim($item->image, '/');
                  
                    if (file_exists($fullPath)) {
                        $whyImage = get_image_url($item->image);
                    }
                    else{
                        $whyImage = null;
                    }
                }
                else{
                    $whyImage = null;
                }
                return [
                    'image'       => $whyImage,
                    'title'       => $item->title ?? '',
                    'description' => $item->description ?? '',
                ];
            })->filter()->values(); // Remove nulls, reindex





            $featuredDevelopersData = array();
            $getFeaturedDevelopers = Investor::select('re_investors.*')
            // ->where('is_featured', 1)
            ->where('status', 'published')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get();
            if(!$getFeaturedDevelopers->isEmpty()){
                foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                    if($getFeaturedDeveloper->developer_logo){
                            $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                            $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                            $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                            // $DefaultImage = asset('storage/' . $forDev->developer_logo);
                            // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                            // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                    }
                    else{
                        $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                    }
                
                    $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                    if($checkSlug){
                        $slugDatDeveloper= $checkSlug->key;
                    }
                    else{
                        continue;
                    }

                   $featuredDevelopersData[] = [
                        'id' => $getFeaturedDeveloper->id,
                        'slug' => $slugDatDeveloper,
                        'logo' => $logo,
                   ];
                }
            }

           // Step 1: Find the user with most reviews and highest average rating
            $topUser = DB::table('re_reviews')
                ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
                ->groupBy('name', 'designation')
                ->orderByDesc('review_count')
                ->orderByDesc('avg_rating')
                ->first();

            if (!$topUser) {
                $topReviewData = [];
            }
            else{
                // Step 2: Get the best review (highest rating) from that user
                $topReview = DB::table('re_reviews')
                    ->where('name', $topUser->name)
                    ->orderByDesc('rating')
                    ->first();
                $topReviewData[] =[
                    'review'       => $topReview->review,
                    'rating'       => (float) $topReview->rating,
                    'name'         => $topReview->name,
                    'designation'  => $topReview->designation ?? 'Apartments in Dubai',
                ];
            }


            $investorProp = Investor::where('id',$property->investor_id)
                ->whereNotNull('banner_image')->whereNotNull('description')
                // ->whereHas('slug', function ($query) {
                //     $query->where('reference_type', 'Botble\RealEstate\Models\Investor')
                //           ->where('prefix', 'investors');
                // })
                // ->withCount([
                // 'projects as total_projects_count' => function ($query) {
                //     $query->where('status', 'selling'); // Only count projects with status = 1
                // }])
            ->first();


            $otherProperties = [];
            if ($investorProp) {
                $getInvestorProperties = $investorProp->properties;
           
                if(!$getInvestorProperties->isEmpty()){
                    foreach ($getInvestorProperties as $key => $value) {
                        if($value->id == $property->id){
                            continue;
                        }
                        $agentData2 = array();
                        $multiSaleImages = array();
                        $salePropImages = $value->images;

                         if (!empty($salePropImages)) {
                            $storagePath = public_path('storage');   
                            $Array = is_string($salePropImages) ? json_decode($salePropImages, true) : $salePropImages;    
                            if(is_array($Array)){
                                $multiSaleImages = array_map(function ($relativePath) {
                                    return get_image_url($relativePath);
                                }, array_filter($Array, function ($relativePath) use ($storagePath) {
                                    $relativePath = trim($relativePath);
                                    if (empty($relativePath)) return false;
                                    $fullPath = $storagePath . '/' . trim($relativePath, '/');
                                    return file_exists($fullPath);
                                }));
                            }
                            
                        } else {
                            $multiSaleImages = [];
                        }
                    
                        $checkSlug = Slug::where('reference_id',$value->id)->where('reference_type','Botble\RealEstate\Models\Property')->first();
                        if($checkSlug){
                            $slugDat = $checkSlug->key;
                        }
                        else
                        {
                            $CHECK = Slug::where('key',Str::slug($value->name))->first();
                            if($CHECK){
                                 $slugDat = $CHECK->key;
                            }
                            else{
                                $newSlug = new Slug;
                                $newSlug->key = Str::slug($value->name);
                                $newSlug->reference_id = $value->id;
                                $newSlug->reference_type = 'Botble\RealEstate\Models\Property';
                                $newSlug->prefix = 'properties';
                                $newSlug->created_at = Carbon::now();
                                $newSlug->save();
                                $slugDat = $newSlug->key;
                            }

                           
                        }
                        //////////////////////////////////////////////////////////////////
                    

                        if($value->agent){
                            $valueAgent = $value->agent;
                            if($valueAgent->phone && $valueAgent->profile_image){
                             
                                $agentImage = get_object_image($valueAgent->profile_image);
                            
                                $rawPhone = $valueAgent->phone;
                                $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                                $agentPhone = trim($agentPhone); // Just in case
                                $agentWhatsApp = $agentPhone;
                                $agentData2 = [
                                    'image' => $agentImage,
                                    'phone' => $agentPhone,
                                    'whatsApp' => $agentWhatsApp,
                                ];
                            }
                            else{
                                $agentData2 = [];
                            }     
                        }
                        else{
                           $agentData2 = [];
                        }
                        $slugData = Slug::where('reference_id',$value->id)->where('prefix',SlugHelper::getPrefix(Property::class))->first();
                        if($slugData){
                            $propSlug = $slugData->key;
                        }
                        else{
                            $propSlug = null; 
                        }
                    
                    
                        $dubaiLocationLat = null;
                        $dubaiLocationLng = null;
                      
                        if($value->location && $value->lat && $value->long){
                            $dubaiLocation= $value->location; 
                            $dubaiLocationLat = $value->lat;
                            $dubaiLocationLng = $value->long;
                        }
                        else if($value->dubai_location){
                            $getDubaiLocation = $value->dubai_location;
                            if($getDubaiLocation->lat && $getDubaiLocation->long){
                                $dubaiLocation=$getDubaiLocation->community;
                                $dubaiLocationLat = $getDubaiLocation->lat;
                                $dubaiLocationLng = $getDubaiLocation->long;
                            }
                            else{
                                $dubaiLocation = null;
                            }
                        }
                        else{
                            $dubaiLocation = null;
                        }

                    
                        $propertyCategoryIDs = array();
                        $valuePropertyCategories = array();
                        $getPropertyCategories = PropertyCategories::where('property_id',$value->id)->get();
                        if(!$getPropertyCategories->isEmpty()){
                            foreach ($getPropertyCategories as $key => $value2) {
                                $propertyCategoryIDs[] = $value2->category_id;
                            }
                        }

                        $propertyCategoryIDs = array_unique($propertyCategoryIDs);
                        $getCategories = Category::whereIn('id',$propertyCategoryIDs)->where('status','published')->get();
                        if(!$getCategories->isEmpty()){
                            foreach ($getCategories as $key => $value3) {
                                $valuePropertyCategories[] = $value3->name;
                            }
                        }
                        else{
                            $valuePropertyCategories[] = $value->category->name;
                        }
                    
                    
                        if($dubaiLocationLat == null){
                            $dubaiLocationLat = $value->lat;
                        }
                        if($dubaiLocationLng == null){
                            $dubaiLocationLng = $value->long;
                        }
                    
                        $otherProperties[] = [
                            'id' => $value->id,
                            'slug' => $propSlug,
                            'purpose' => $value->purpose,
                            'name' => $value->name,
                            'images' => $multiSaleImages,
                            'price' => $value->price ? $value->price : 0,
                            'location' => $dubaiLocation,
                            'lat' => $dubaiLocationLat,
                            'lng' => $dubaiLocationLng,
                            'agent_data' => $agentData2,
                            'number_bedroom' => $value->number_bedroom ?? 0,
                            'number_bathroom' => $value->number_bathroom ?? 0,
                            'square' => $value->square ? $value->square .' sq.ft' : 0  .' sq.ft',
                            'property_categories' => $valuePropertyCategories,     
                        ]; 
                    }
                }
            }



            // $result_array = [
            //     'meta_title' => $metaTitle,
            //     'id' => $property->id,
            //     'name' => $property->name,
            //     'banner_image' => $propertyDefaultImage,
            //     'qr_code' => $propertyQRCode,
            //      'broucher_link' => $brochureLink,
            //     'location' => $dubaiLocation,
            //     'developer_name' => $developerName,
            //     'qr_code_desc' => $property->qr_code_desc,
            //     'price' => $property->price,
            //     'completion_date' => $property->completion_date,
            //     'square' => $property->square,
            //     'number_bedroom' => $property->number_bedroom,
            //     'number_bathroom' => $property->number_bathroom,
            //     'number_garage' => $property->garage,
            //     'type' => $completionStatus,
            //     'property_status' => ucfirst($property->purpose),
            //     'number_parking_spaces' => $property->parking_spaces,
            //     'amenities' => $propertyAmenties,
            //     'economic_appeal' => $economicAppealData,
            //     'images' => $multiImages,
            //     'We_cover_all_your_requirements' => $whySection,
            //     'agent_id' => $property->agent_id,
            //     'agent_phone' => $agentPhone,
            //     'agent_whatsapp' => $agentWhatsApp,
            //     'video' => $property->video,
            //     'other_properties' => $otherProperties,
            //     'top_review' => $topReviewData,
            //     'popular_developers' => $featuredDevelopersData,
            // ];
            // =============== STATIC DUMMY DATA REPLACEMENT ===============
        // Replace ONLY the $result_array assignment with static data
        $result_array = [
            'meta_title' => $metaTitle,
            'id' => $property->id,
            'name' => $property->name,
            'banner_image' => $propertyDefaultImage,
            'qr_code' => $propertyQRCode,
            'broucher_link' => get_image_url('test_banner.pdf'),
            'location' => $dubaiLocation,
            'developer_name' => $developerName,
            'qr_code_desc' => $property->qr_code_desc,
            'price' => $property->price,
            'completion_date' => $property->completion_date,
            'square' => $property->square,
            'number_bedroom' => (int)$property->number_bedroom,
            'number_bathroom' => (int)$property->number_bathroom,
            'number_garage' => $property->garage,
            'type' => $completionStatus,
            'property_status' => ucfirst($property->purpose),
            'number_parking_spaces' =>$property->parking_spaces,
            'amenities' => [
                ['name' => 'Swimming Pool'],
                ['name' => '24/7 Security'],
                ['name' => 'Gymnasium'],
                ['name' => 'Smart Home System'],
                ['name' => 'Private Beach Access']
            ],
            'economic_appeal' => $economicAppealData,
            'images' => $multiImages,
            'We_cover_all_your_requirements' => [
                [
                    'image' => get_image_url('test_why_image.png'),
                    'title' => 'Premium Location',
                    'description' => 'Situated in the heart of Dubai Marina with panoramic views'
                ],
                [
                    'image' => get_image_url('test_why_image.png'),
                    'title' => 'Luxury Finishes',
                    'description' => 'High-end materials and designer interiors throughout'
                ],
                [
                    'image' => get_image_url('test_why_image.png'),
                    'title' => 'Smart Living',
                    'description' => 'Integrated smart home technology for modern comfort'
                ]
            ],
            'agent_id' => $property->agent_id,
            'agent_phone' => $agentPhone,
            'agent_whatsapp' => $agentWhatsApp,
            'video' => 'https://manage.tanamiproperties.com/Project/ProjectVideo/1557/Videos/Kaya_at_Town_Square.mp4',
            'other_properties' => [
                [
                    'id' => 1001,
                    'slug' => 'dubai-marina-penthouse',
                    'purpose' => 'sale',
                    'name' => 'Marina Penthouse',
                    'images' => [get_image_url('test_property_image.png'), get_image_url('test_property_image.png')],
                    'price' => 3200000,
                    'location' => 'Dubai Marina',
                    'lat' => 25.0712,
                    'lng' => 55.1412,
                    'agent_data' => [
                        'image' => get_image_url('test_agent.jpg'),
                        'phone' => '+971509876543',
                        'whatsApp' => '+971509876543'
                    ],
                    'number_bedroom' => 3,
                    'number_bathroom' => 2,
                    'square' => '2100 sq.ft',
                    'property_categories' => ['Luxury', 'Apartment']
                ],
                [
                    'id' => 1002,
                    'slug' => 'palm-jumeirah-villa',
                    'purpose' => 'sale',
                    'name' => 'Palm Villa',
                    'images' => [get_image_url('test_property_image.png'), get_image_url('test_property_image.png')],
                    'price' => 8750000,
                    'location' => 'Palm Jumeirah',
                    'lat' => 25.1412,
                    'lng' => 55.1212,
                    'agent_data' => [
                        'image' => get_image_url('test_agent.jpg'),
                        'phone' => '+971501122334',
                        'whatsApp' => '+971501122334'
                    ],
                    'number_bedroom' => 5,
                    'number_bathroom' => 4,
                    'square' => '4500 sq.ft',
                    'property_categories' => ['Villa', 'Luxury']
                ]
            ],
            'top_review' => $topReviewData,
            'popular_developers' => $featuredDevelopersData
        ];
        // =============== END STATIC DUMMY DATA ===============
           
            return $response
            ->setData($result_array)
            // ->setError()
            // ->setMessage($ex->getMessage())
              ->setMessage('Results Retrieved')
            ->toApiResponse();
        }
        else{
            return $response
            // ->setData($result_array)
            ->setError()
            // ->setMessage($ex->getMessage())
            ->setMessage('Invalid Property ID. Does not exists')
            ->toApiResponse();
        }
    
    }
  




         public function getProjectDetail(Request $request, BaseHttpResponse $response , $project_slug)
    {
   
     
        $result_array = array();
        $projectRepository = app(ProjectInterface::class);
     

        // $property = $propertyRepository->getProperty($property_id);
        $slugRepository = app(SlugInterface::class);

        $slug = Slug::where('key',$project_slug)->where('prefix',SlugHelper::getPrefix(Project::class))->orderBy('id','DESC')->first();
        // $slug = $slugRepository->getFirstBy(['slugs.key' => $project_slug, 'prefix' => SlugHelper::getPrefix(Project::class)]);
        if (!$slug) {
            abort(404);
        }
   

        // $project = $projectRepository->getProject($slug->reference_id, ['features', 'project', 'currency', 'author', 'category']);
        $property = Project::with(['features', 'property', 'currency', 'category'])
        ->findOrFail($slug->reference_id);
        if (!$property) {
            abort(404);
        }
      
        if($property){
            $multiImages = array();
            $gallaryInterior = array();
            $propertyFloorPlans = array();
            $propertyBrochures = array();
            $propImages = $property->images;
            $propGalleryInteriorImages = $property->gallery_interior;
             
            $propFloorPlans = $property->floor_plan;
            $propBrouchers = $property->brochure;
            // if(!empty($propImages)){
            //     // Map relative paths to asset URLs
            //     $multiImages = array_map(function ($relativePath) {
            //         // return asset('storage/' . $relativePath);
            //         return get_image_url($relativePath);
            //     }, $propImages);
            // }
            if (!empty($propImages)) {
                $storagePath = public_path('storage');    
                $imagesArray = is_string($propImages) ? json_decode($propImages, true) : $propImages;  
                if (is_array($imagesArray)) {
                    $multiImages = array_map(function ($relativePath) {
                        return get_image_url($relativePath);
                    }, array_filter($imagesArray, function ($relativePath) use ($storagePath) {
                        $relativePath = trim($relativePath);
                        if (empty($relativePath)) return false;
                        $fullPath = $storagePath . '/' . trim($relativePath, '/');
                        return file_exists($fullPath);
                    }));
                }
                
            } else {
                $multiImages = [];
            }

            // if(!empty($propGalleryInteriorImages)){
                 
            //     $gallaryInterior = array_map(function ($relativePathInterior) {
            //         return get_image_url($relativePathInterior);
            //     }, $propGalleryInteriorImages);
            // }
            if (!empty($propGalleryInteriorImages)) {
                $storagePath = public_path('storage');
                $imagesArray = is_string($propGalleryInteriorImages) ? json_decode($propGalleryInteriorImages, true) : $propGalleryInteriorImages;
                if(is_array($imagesArray)){
                    $gallaryInterior = array_map(function ($relativePath) {
                        return get_image_url($relativePath);
                    }, array_filter($imagesArray, function ($relativePath) use ($storagePath) {
                        $relativePath = trim($relativePath);
                        if (empty($relativePath)) return false;
                        $fullPath = $storagePath . '/' . trim($relativePath, '/');
                        return file_exists($fullPath);
                    }));
                }
               
            } else {
                $gallaryInterior = [];
            }

            if(!empty($propFloorPlans)){
                // Map relative paths to asset URLs
                $floorPlanArray = is_string($propFloorPlans) ? json_decode($propFloorPlans, true) : $propFloorPlans;
                if(is_array($floorPlanArray)){
                    $propertyFloorPlans = array_map(function ($relativePath2) {
                        // return asset('storage/' . $relativePath2);
                        return get_image_url($relativePath2);
                    }, $floorPlanArray);
                }   
             
            }
            if(!empty($propBrouchers)){
                // Map relative paths to asset URLs
                $Array = is_string($propBrouchers) ? json_decode($propBrouchers, true) : $propBrouchers;
                if(is_array($Array)){
                    $propertyBrochures = array_map(function ($relativePath3) {
                        // return asset('storage/' . $relativePath3);
                         return get_image_url($relativePath3);
                    }, $Array);
                }
                
            }
           if($property->category){
             $projectCategory= $property->category;
             $projectType = $projectCategory->name;
           }
           else{
            $projectType = null;
           }

           if($property->images){
                $storagePath = public_path('storage');
                $fullPath = $storagePath . '/' . trim($property->image, '/');
                if (file_exists($fullPath)) {
                    $projectDefaultImage = get_image_url($property->image);
                }
                else{
                    $projectDefaultImage = null;
                }


                $fullPath = $storagePath . '/' . trim($property->second_image, '/');
                if (file_exists($fullPath)) {
                    $bannerImage2 = get_image_url($property->second_image);
                }
                else{
                    $bannerImage2 = null;
                }
           }
           else{
                $projectDefaultImage = null;
                $bannerImage2 = null;
           }


            if($property->qr_code){
                $storagePath = public_path('storage');
                $fullPath = $storagePath . '/' . trim($property->qr_code, '/');
                if (file_exists($fullPath)) {
                    $propertyQRCode = get_image_url($property->qr_code);
                }
                else{
                    $propertyQRCode = null;
                }
            }
            else{
                 $propertyQRCode = null;
            }

      
            if($property->logo){
                $storagePath = public_path('storage');
                $fullPath = $storagePath . '/' . trim($property->logo, '/');
                if (file_exists($fullPath)) {
                    $propertyLogo = get_image_url($property->logo);
                }
                else{
                    $propertyLogo = null;
                }
            }
            else{
                 $propertyLogo = null;
            }



            if($property->brochure_image){
                $storagePath = public_path('storage');
                $fullPath = $storagePath . '/' . trim($property->brochure_image, '/');
                if (file_exists($fullPath)) {
                    $propertyBrochureImage = get_image_url($property->brochure_image);
                }
                else{
                    $propertyBrochureImage = null;
                }
            }
            else{
                 $propertyBrochureImage = null;
            }

           
          

            if($property->agent){
                $propertyAgent = $property->agent;
                $agentName = $propertyAgent->name;
                $agentDesignation = $propertyAgent->title ?? null;
                $agentImage = get_image_url($propertyAgent->profile_image);
                // $agentPhone = $propertyAgent->phone;
                // $agentEmail = $propertyAgent->email;

                $rawPhone = $propertyAgent->phone;
                $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                $agentPhone = trim($agentPhone); // Just in case
                $rawEmail = trim($propertyAgent->email);
                $agentEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
                $agentWhatsApp = $agentPhone;
            }
            else{
                $agentPhone = null;
                $agentName = null;
                $agentDesignation = null;
                $agentImage = null;
                $agentEmail = null;
                $agentWhatsApp = null;
            }

            $propertyFeatureIds =  array();
            $propertyAmenties =  array();
       
               $propertyFeatures = DB::table('re_project_features')
            ->where('project_id', $property->id)
            ->get();
            if(!$propertyFeatures->isEmpty()){
                foreach ($propertyFeatures as $key => $propFeature) {
                    $propertyFeatureIds[] = $propFeature->feature_id;
                }
            }
            $getPropFeatures = Feature::whereIn('id',$propertyFeatureIds)->where('status','published')->get();
            if(!$getPropFeatures->isEmpty()){
                foreach ($getPropFeatures as $key => $valueProp) {
                    $propertyAmenties[] = [
                        'name' => $valueProp->name,
                        // 'icon' => get_object_image(json_decode($valueProp->icon)),
                        // 'icon' =>  Theme::asset()->url('images/'.str_replace("\"","", $valueProp->icon)),
                       
                    ];
                }
            }
            $faqRaw = $property->faqs;
            $faqFormatted = [];
            $faqFormattedData = [];
             // Parse the FAQ JSON
            // if ($faqRaw) {
            //     $pairs = explode('$', $faqRaw);
            //     foreach ($pairs as $pair) {
            //         [$question, $answer] = explode(':', $pair, 2); // limit to 2 in case answer has ":"
            //         $faqFormatted[] = [
            //             'question' => trim($question),
            //             'answer' => trim($answer),
            //         ];
            //     }
            // }
            // else{
            // }
        

          

            if ($faqRaw) {
                $pairs = explode('$', $faqRaw);

                foreach ($pairs as $pair) {
                    $parts = explode(':', $pair, 2);
                
                    if (count($parts) < 2) {
                        // Handle malformed pair: either skip or use default
                        Log::error("Malformed FAQ pair: '{$pair}'");
                        continue; // skip invalid entries
                    }
                
                    $question = trim($parts[0]);
                    $answer = trim($parts[1]);
                
                    $faqFormatted[] = [
                        'question' => $question,
                        'answer' => $answer,
                    ];
                }
                // Pagination setup
                $perPage2 = 5;
                $page2 = max((int) $request->get('faq_page', 1), 1);
                $page2 = max(1, $page2); // Ensure valid page number

                $total2 = count($faqFormatted);
                $lastPage2 = (int) ceil($total2 / $perPage2);
                $offset2 = ($page2 - 1) * $perPage2;

                // Slice current page items
                $paginatedFaqs2 = array_slice($faqFormatted, $offset2, $perPage2);
                // $loadMoreUrl = URL::current() . '?' . http_build_query($query2);
                $loadMoreUrl = ($page2 < $lastPage2)
                ? route('project_detail', ['id'=>$project_slug, 'faq_page' => $page2 + 1])
                : null;

                $faqFormattedData = [
                    'Faqs' => $paginatedFaqs2,
                    'pagination' => [
                        'total' => $total2,
                        'per_page' => $perPage2,
                        'current_page' => $page2,
                        'last_page' => $lastPage2,
                    ],
                    'load_more_url' => $page2 < $lastPage2 ? $loadMoreUrl : null,
                ];
            }
            else{
            }


             // Parse Floor Plan Details
            $floorPlanDetails = [];
            if ($property->floor_plan_details) {
                $floorPlanDetails = json_decode($property->floor_plan_details, true); // convert to array
            }



            
            if($property->location){
                $dubaiLocation= $property->location; 
            }
            else if($property->dubai_location){
                $getDubaiLocation = $property->dubai_location;
                $dubaiLocation=$getDubaiLocation->community;
            }
            else{
                $dubaiLocation = null;
            }

            $brochureLink = null;
            $propBrouchers = $property->brochure;
            
            if(!empty($propBrouchers)){
                // Map relative paths to asset URLs
                // $propertyBrochures = array_map(function ($relativePath3) {
                //     if (strpos($relativePath3, ' ') !== false) {
                //         $safePath = str_replace(' ', '%20', $relativePath3);
                //     } else {
                //         $safePath = $relativePath3; // No spaces, use as-is
                //     }
                //     // return asset('storage/' . $relativePath3);
                //      return get_image_url($safePath);
                // }, $propBrouchers);

                $storagePath = public_path('storage');
                    // Filter existing files only, then map to URLs
                $Array = is_string($propBrouchers) ? json_decode($propBrouchers, true) : $propBrouchers;
                if(is_array($Array)){
                    $propertyBrochures = array_map(function ($relativePath) {
                        $safePath = str_replace(' ', '%20', trim($relativePath)); // Always safe
                        return get_image_url($safePath);
                        }, array_filter($Array, function ($relativePath) use ($storagePath) {
                        $relativePath = trim($relativePath);
                        if (empty($relativePath)) return false;
                        $fullPath = $storagePath . '/' . trim($relativePath, '/');
                        return file_exists($fullPath);
                    }));
                }
                

            }
            if(isset($propertyBrochures[0])){
                $brochureLink = $propertyBrochures[0];
            }
            
            
            $investorProj = Investor::where('id',$property->investor_id)
                ->whereNotNull('banner_image')->whereNotNull('description')
                // ->whereHas('slug', function ($query) {
                //     $query->where('reference_type', 'Botble\RealEstate\Models\Investor')
                //           ->where('prefix', 'investors');
                // })
                ->withCount([
                'projects as total_projects_count' => function ($query) {
                    $query->where('status', 'selling'); // Only count projects with status = 1
                }])
            ->first();
       
       

               $communityProj = DubaiLocations::where('id',$property->dubai_location_id)
                ->whereNotNull('content')
                ->whereNotNull('banner_image')
                ->whereHas('slug', function ($query) {
                    $query->where('reference_type', 'Botble\RealEstate\Models\DubaiLocations')
                          ->where('prefix', 'communities');
                })
              ->withCount([
            'projects as total_projects_count' => function ($query) {
                $query->where('status', 'selling'); // Only count projects with status = 1
            }])
            ->first();


            if ($communityProj) {
                $slugDev = Slug::where('reference_id',$property->dubai_location_id)->where('prefix','communities')->orderBy('id','DESC')->first();
                // $slugDev = $slugRepository->getFirstBy(['slugs.reference_id' => $property->dubai_location_id, 'prefix' => 'communities']);
                if($slugDev){
                    $devSlug2 = $slugDev->key;
                }
                else{
                    $devSlug2 = null;
                }
                $communityName = $communityProj->community;
                
                if($communityProj->banner_image){
                    $CommunityImage = get_image_url($communityProj->banner_image);
                }
                else{
                    $CommunityImage = get_image_url('community_image2.jpeg');  
                }
                $communityDetails = [
                    'id' => $communityProj->id,
                    'name' =>  $communityName,
                    'logo' => $CommunityImage,
                    'slug' => $devSlug2,
                    'total_projects' => $communityProj->total_projects_count,
                ];
            }
            else{
                $communityDetails = [];
            }





            $developerProjects = [];
            if ($investorProj) {
                $getInvestorProjects = $investorProj->projects;
                if(!$getInvestorProjects->isEmpty()){
                    foreach ($getInvestorProjects as $key => $top) {
                            if($key > 2){
                                continue;
                            }
                            $agentData = array();
                            $categoriesData = array();
                            $checkSlug = Slug::where('reference_id',$top->id)->where('reference_type','Botble\RealEstate\Models\Project')->first();
                            if($checkSlug){
                                $slugDat = $checkSlug->key;
                            }
                            else
                            {
                                $CHECK = Slug::where('key',Str::slug($top->name))->first();
                                if($CHECK){
                                     $slugDat = $CHECK->key;
                                }
                                else{
                                    $newSlug = new Slug;
                                    $newSlug->key = Str::slug($top->name);
                                    $newSlug->reference_id = $top->id;
                                    $newSlug->reference_type = 'Botble\RealEstate\Models\Project';
                                    $newSlug->prefix = 'projects';
                                    $newSlug->created_at = Carbon::now();
                                    $newSlug->save();
                                    $slugDat = $newSlug->key;
                                }

                                
                            }
                        
                            if($top->location){
                                $dubaiLocation2= $top->location;
                             
                            }
                            else if($top->dubai_location){
                                $getDubaiLocation = $top->dubai_location;
                                $dubaiLocation2=$getDubaiLocation->community;
                            }
                            else{
                                $dubaiLocation2 = null;
                            }
                        
                              
                            if($top->investor){
                                $getDeveloper = $top->investor;
                                $developerName=$getDeveloper->name;
                            }
                            else{
                                $developerName= null;
                            }
                        
                            if($top->agent){
                                $valueAgent = $top->agent;
                            
                                if($valueAgent->phone && $valueAgent->profile_image){
                                    // $agentPhone = $valueAgent->phone;
                                    $agentImage = get_object_image($valueAgent->profile_image);

                                    $rawPhone = $valueAgent->phone;
                                    $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                                    $agentPhone = trim($agentPhone); // Just in case
                                    $agentWhatsApp = $agentPhone;
                                    $agentData = [
                                        'image' => $agentImage,
                                        'phone' => $agentPhone,
                                        'whatsApp' => $agentWhatsApp,
                                    ];
                                }
                                else{
                                    $agentData = [];
                                }    
                            }
                            else{
                                $agentData = [];
                            }
                        
                            $projectCategoryIDs = array();
                            $categoriesData = array();
                            $getProjectCategories = ProjectCategories::where('project_id',$top->id)->get();
                            if(!$getProjectCategories->isEmpty()){
                                foreach ($getProjectCategories as $key => $value2) {
                                    $projectCategoryIDs[] = $value2->category_id;
                                }
                            }
                            $projectCategoryIDs[] = $top->category_id;
                            $projectCategoryIDs = array_unique($projectCategoryIDs);
                            $getCategories = Category::whereIn('id',$projectCategoryIDs)->where('status','published')->get();
                            if(!$getCategories->isEmpty()){
                                foreach ($getCategories as $key => $value3) {
                                    $categoriesData[] = $value3->name;
                                }
                            }
                        
                            $multiProjectImages = array();
                            $projImages = $top->images;
                            if(!empty($projImages)){
                                $imagesArray = is_string($projImages) ? json_decode($projImages, true) : $projImages;
                                if(is_array($imagesArray)){
                                    // Map relative paths to asset URLs
                                    $multiProjectImages = array_map(function ($relativePath) {
                                        return asset('storage/' . $relativePath);
                                    }, $imagesArray);
                                }
                              
                            }
                            $developerProjects[] = [
                                'id' => $top->id,
                                'name' => $top->name,
                                'slug' => $slugDat,
                                'price_from' => $top->price_from,
                                'location' => $dubaiLocation2,
                                'devevloper' => $developerName,
                                'handover' => $top->date_finish,
                                'agent_data' => $agentData,
                                'categories' => $categoriesData,
                                'images' => $multiProjectImages,
                            ];
                    }
                }
            
                $slugDev = $slugRepository->getFirstBy(['slugs.reference_id' => $property->investor_id, 'prefix' => 'investors']);
                if($slugDev){
                    $devSlug = $slugDev->key;
                }
                else{
                    $devSlug = null;
                }
                $developerName = $investorProj->name;
                // $devLogo4 = $investorProj->developer_logo;
                // $DefaultImage4 = asset('storage/' .$devLogo4);
                // $logo4 = str_replace(['\\"', '"'], '', $DefaultImage4);
                // $logo4 = str_replace(['\\"', '\\\\', '\\'], '', $logo4);
                // $logoDev4 = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $logo4);
                if($investorProj->banner_image){
                    $defaultBannerImageNewDeveloper = get_image_url($investorProj->banner_image_updated);
                    if($defaultBannerImageNewDeveloper != null){
                        $defaultBannerImageDeveloper = $defaultBannerImageNewDeveloper;
                    }
                    else{
                        $DefaultImage4 = asset('storage/' .$investorProj->banner_image);
                        $defaultBannerImageDeveloper4 = str_replace(['\\"', '"'], '', $DefaultImage4);
                        $defaultBannerImageDeveloper4 = str_replace(['\\"', '\\\\', '\\'], '', $defaultBannerImageDeveloper4);
                        $defaultBannerImageDeveloper = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $defaultBannerImageDeveloper4);
                        // $defaultBannerImageDeveloper = get_image_url($investorProj->banner_image);
                    }
                }
                else{
                    $defaultBannerImageDeveloper = get_image_url('developer-banners/placeholder.png');
                }
    
                $developerDetails = [
                    // 'id' => $investorProj->id,
                    // 'slug' => $devSlug,
                    'banner_image' => $defaultBannerImageDeveloper,
                    'description' => $investorProj->description,
                ];
            }
            else{
                $developerName = null;
                $developerDetails = [];
            }
          

            if($developerName && $dubaiLocation){
                $metaTitle = $property->name. ' By ' .$developerName. ' at ' .$dubaiLocation;
            }
            else if($developerName){
                $metaTitle = $property->name. ' By ' .$developerName;
            }
            else if($dubaiLocation){
                $metaTitle = $property->name. ' at ' .$dubaiLocation;
            }
            else{
                $metaTitle = $property->name;
            }

        $economicAttractions = [];
        $economicExperienceData = [];
        $getProjectAttractions = ProjectAttractions::where('project_id',$property->id)->get();
        if(!$getProjectAttractions->isEmpty()){
            foreach ($getProjectAttractions as $key => $value) {
                $storagePath = public_path('storage');
                if($value->attraction){
                    if($value->attraction->image){
                        $fullPath = $storagePath . '/' . trim($value->attraction->image, '/');
                        if (file_exists($fullPath)) {
                            $valueAttractionImage = get_image_url($value->attraction->image);
                        }
                        else{
                            $valueAttractionImage = null;
                        }
                    }
                    else{
                        $valueAttractionImage = null;
                    }



                    if($value->attraction->icon){
                        $fullPath = $storagePath . '/' . trim($value->attraction->icon, '/');
                        if (file_exists($fullPath)) {
                            $valueAttractionIcon = get_image_url($value->attraction->icon);
                        }
                        else{
                            $valueAttractionIcon = null;
                        }
                    }
                    else{
                        $valueAttractionIcon = null;
                    }

                    if($valueAttractionImage == null && $valueAttractionIcon == null){
                        continue;
                    }

                    if($value->attraction->long == null || $value->attraction->lat == null){
                        continue;
                    }
                }
                else{
                    continue;
                }
              
                $economicAttractions[] = [
                    'id'=>$value->id,
                    'attraction' => $value->attraction->title,
                    'title' => $value->title,
                    'attraction_type' => $value->attraction->type,
                    'image' => $valueAttractionImage,
                    'icon' => $valueAttractionIcon,
                    'longitude' => $value->attraction->long,
                    'latitude' => $value->attraction->lat,
                ];
            }
        }

        if(!empty($economicAttractions)){
            $economicAppealData = [
                'attraction_types' => [
                    'All',
                    'Attraction',
                    'Education',
                    'Hospital'
                ],
                'description' => $property->attraction_desc,
                'attractions' => $economicAttractions,
            ];


            $economicExperienceData = [
                'title' => $property->attraction_secondary_title,
                'description' => $property->attraction_secondary_desc,
                'image' => $property->attraction_secondary_image ? get_image_url($property->attraction_secondary_image) : null,
                'attractions' => $economicAttractions,
            ];
        }
        else{
            $economicAppealData = [];
            $economicExperienceData = [];
        }
           


           

            $featuredDevelopersData = array();
            $getFeaturedDevelopers = Investor::select('re_investors.*')
            // ->where('is_featured', 1)
            ->where('status', 'published')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get();
            if(!$getFeaturedDevelopers->isEmpty()){
                foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                    if($getFeaturedDeveloper->developer_logo){
                            $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                            $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                            $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                            // $DefaultImage = asset('storage/' . $forDev->developer_logo);
                            // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                            // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                    }
                    else{
                        $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                    }
                
                    $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                    if($checkSlug){
                        $slugDatDeveloper= $checkSlug->key;
                    }
                    else{
                        continue;
                    }

                   $featuredDevelopersData[] = [
                        'id' => $getFeaturedDeveloper->id,
                        'slug' => $slugDatDeveloper,
                        'logo' => $logo,
                   ];
                }
            }



           // Step 1: Find the user with most reviews and highest average rating
            $topUser = DB::table('re_reviews')
                ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
                ->groupBy('name', 'designation')
                ->orderByDesc('review_count')
                ->orderByDesc('avg_rating')
                ->first();

            if (!$topUser) {
                $topReviewData = [];
            }
            else{
                // Step 2: Get the best review (highest rating) from that user
                $topReview = DB::table('re_reviews')
                    ->where('name', $topUser->name)
                    ->orderByDesc('rating')
                    ->first();
                $topReviewData[] =[
                    'review'       => $topReview->review,
                    'rating'       => (float) $topReview->rating,
                    'name'         => $topReview->name,
                    'designation'  => $topReview->designation ?? 'Apartments in Dubai',
                ];
            }



                // ---- FAQs logic ----
            $faqs = json_decode(setting('faqs'), true) ?? [];

            $perPageFaqs = 5;
            $pageFaq = max((int) $request->get('faq_page', 1), 1);

            $collection = collect($faqs);
            $total = $collection->count();
            $lastPageFaq = (int) ceil($total / $perPageFaqs);
            
            $paginatedFaqs = $collection->forPage($pageFaq, $perPageFaqs)->values();
            $loadMoreUrlFaq = ($pageFaq < $lastPageFaq)
            ? route('project_detail', ['id'=>$project_slug, 'faq_page' => $pageFaq + 1])
            : null;

            $valueFaqsData = [
                'Faqs' => $paginatedFaqs,
                'pagination' => [
                    'total' => $total,
                    'per_page' => $perPageFaqs,
                    'current_page' => $pageFaq,
                    'last_page' => $lastPageFaq
                ],
                'load_more_url' => $loadMoreUrlFaq
            ];

            if($property->area_from && $property->area_to){
                $averageSizeTextBox = $property->area_from.' sq. ft to '.$property->area_to.' sq. ft';
            }
            else if($property->area_from){
                $averageSizeTextBox = $property->area_from.' sq. ft';
            }
            else if($property->area_to){
                $averageSizeTextBox = $property->area_to.' sq. ft';
            }
            else{
                $averageSizeTextBox = null;
            }



            $projectCategoryIDs = array();
            $categoriesData = array();
            $propertyTypeTextBox = null;
            $getProjectCategories = ProjectCategories::where('project_id',$property->id)->get();
            if(!$getProjectCategories->isEmpty()){
                foreach ($getProjectCategories as $key => $value2) {
                    $projectCategoryIDs[] = $value2->category_id;
                }
            }
            $projectCategoryIDs[] = $property->category_id;
            $projectCategoryIDs = array_unique($projectCategoryIDs);
            $getCategories = Category::whereIn('id',$projectCategoryIDs)->where('status','published')->get();
            if(!$getCategories->isEmpty()){
                foreach ($getCategories as $key => $value3) {
                    $categoriesData[] = $value3->name;
                    $propertyTypeTextBox = implode(',',$categoriesData);
                }
            }

            // $floorPlanData = array();
            // $getProjectFloorPlans = ProjectFloorPlan::where('project_id',$property->id)->get();
            
            // // Step 1: Prepare types array (always starts with 'All')
            // $ProjectFloorPlanTypes = ['All']; // Always include 'All' as first element
            // if(!$getProjectFloorPlans->isEmpty()){
            //      // Extract distinct bedroom counts and sort: non-zero ascending, Studio (0) last
            //     $bedroomCounts = $getProjectFloorPlans->pluck('no_of_bedrooms')
            //         ->unique()
            //         ->filter(function ($count) {
            //             // Keep 0, but exclude null, '', or invalid values
            //             return is_numeric($count); // This keeps 0 and filters out non-numeric/null
            //         })
            //         ->map(function ($count) {
            //             return (int)$count; // Ensure integer values
            //         })
            //         ->values();
                
            //     // Separate non-zero and zero (Studio) counts
            //     $nonZero = $bedroomCounts->filter(fn($count) => $count > 0)->sort()->values();
            //     $zero = $bedroomCounts->filter(fn($count) => $count === 0);
                       
            //      // Combine in required order: non-zero first, then Studio
            //     $orderedBedroomCounts = $nonZero->merge($zero)->toArray();
               
            //     // Convert to labels (0 → Studio, others → "X Bed")
            //     $typeLabels = array_map(function ($count) {
            //         return $count == 0 ? 'Studio' : "{$count} Bed";
            //     }, $orderedBedroomCounts);

            //     $ProjectFloorPlanTypes = array_merge($ProjectFloorPlanTypes, $typeLabels);
             
              
            //    // Step 2: Build 'All' group (only valid floor plans with non-empty URL)
            //     $validPlansAll = $getProjectFloorPlans->filter(function ($item) {
            //         return !empty(trim($item->floor_plan_url));
            //     });
            //     $nameTypes = array();
            //     // Step 2: Add 'All' group (all floor plans as indexed array)
            //     $floorPlanData['All'] = $validPlansAll->map(function ($item) use ($nameTypes) {
            //         $url = trim($item->floor_plan_url);
            //         // 🔧 URL Processing: Check if it's external or internal
            //         $processedUrl = $url && str_starts_with($url, 'http') 
            //             ? $url 
            //             : get_image_url($url); // Internal: convert to asset URL

                       

            //         return [
            //             'type' => $item->type,
            //             'area' => $item->area,
            //             'price' => $item->price,
            //             'price_per_square' => $item->price_per_square,
            //             'floor_plan_url' => $processedUrl,
            //         ];
            //     })->values()->toArray(); // 🔑 Re-index to remove numeric keys
              
            //     // Step 3: Build type-specific groups in correct order
            //     foreach ($orderedBedroomCounts as $count) {
            //         $label = ($count == 0) ? 'Studio' : "{$count} Bed";

            //         // Filter by bedroom count first
            //         $plansForCount = $getProjectFloorPlans->where('no_of_bedrooms', $count);

            //         // Then filter valid URLs
            //         $validPlansForCount = $plansForCount->filter(function ($item) {
            //             return !empty(trim($item->floor_plan_url));
            //         });
                
            //         $floorPlanData[$label] = $validPlansForCount->map(function ($item) {
            //             $url2 = trim($item->floor_plan_url);
            //             $processedUrl2 = $url2 && str_starts_with($url2, 'http') 
            //                 ? $url2 
            //                 : get_image_url($url2);

            //             return [
            //                 'type' => $item->type,
            //                 'area' => $item->area,
            //                 'price' => $item->price,
            //                 'price_per_square' => $item->price_per_square,
            //                 'floor_plan_url' => $processedUrl2,
            //             ];
            //         })->values()->toArray();
            //     }
            // }
    

            $floorPlanData = [];
            $getProjectFloorPlans = ProjectFloorPlan::where('project_id', $property->id)->get();
            
            $ProjectFloorPlanTypes = ['All'];
            
            if (!$getProjectFloorPlans->isEmpty()) {
                // Extract distinct bedroom counts and sort
                $bedroomCounts = $getProjectFloorPlans->pluck('no_of_bedrooms')
                    ->unique()
                    ->filter(fn($count) => is_numeric($count))
                    ->map(fn($count) => (int)$count)
                    ->values();
            
                $nonZero = $bedroomCounts->filter(fn($count) => $count > 0)->sort()->values();
                $zero = $bedroomCounts->filter(fn($count) => $count === 0);
                // $orderedBedroomCounts = $nonZero->merge($zero)->toArray();
                $orderedBedroomCounts = $zero->merge($nonZero)->toArray();
            
                $typeLabels = array_map(fn($count) => $count == 0 ? 'Studio' : "{$count} Bed", $orderedBedroomCounts);
                $ProjectFloorPlanTypes = array_merge($ProjectFloorPlanTypes, $typeLabels);
            
                // 🧩 Step 2: "All" group
                $validPlansAll = $getProjectFloorPlans->filter(fn($item) => !empty(trim($item->floor_plan_url)));
            
                // Build names array (not unique, includes image)
                $allTypeNames = $validPlansAll->map(function ($item) {
                    $url2 = trim($item->floor_plan_url);
                    $image = $url2 && str_starts_with($url2, 'http') ? $url2 : get_image_url($url2);
                    return [
                        'type' => $item->type,
                        'image' => $image,
                    ];
                })->values()->toArray();
            
               
            
                // 🧩 Step 3: Bedroom-based groups
                foreach ($orderedBedroomCounts as $count) {
                    $label = ($count == 0) ? 'Studio' : "{$count} Bed";
            
                    $plansForCount = $getProjectFloorPlans->where('no_of_bedrooms', $count)
                        ->filter(fn($item) => !empty(trim($item->floor_plan_url)));
            
                    // Build names array for this bedroom count (not unique, includes image)
                    $namesForCount = $plansForCount->map(function ($item) {
                        $url2 = trim($item->floor_plan_url);
                        $image = $url2 && str_starts_with($url2, 'http') ? $url2 : get_image_url($url2);
                        // $image = !empty($item->image) ? get_image_url($item->image) : null;
                        return [
                            'type' => $item->type,
                            'image' => $image,
                        ];
                    })->values()->toArray();
            
                    $floorPlanData[$label] = $plansForCount->map(function ($item) use ($namesForCount) {
                        $url2 = trim($item->floor_plan_url);
                        $processedUrl2 = $url2 && str_starts_with($url2, 'http') ? $url2 : get_image_url($url2);
            
                        return [
                            'type' => $item->type,
                            'area' => $item->area,
                            'price' => $item->price,
                            'price_per_square' => $item->price_per_square,
                            'floor_plan_url' => $processedUrl2,
                            // 🆕 names array with type + image
                            'names' => $namesForCount,
                        ];
                    })->values()->toArray();
                }



                $floorPlanData['All'] = $validPlansAll->map(function ($item) use ($allTypeNames) {
                    $url = trim($item->floor_plan_url);
                    $processedUrl = $url && str_starts_with($url, 'http') ? $url : get_image_url($url);
            
                    return [
                        'type' => $item->type,
                        'area' => $item->area,
                        'price' => $item->price,
                        'price_per_square' => $item->price_per_square,
                        'floor_plan_url' => $processedUrl,
                        // 🆕 names array (each item has type + image)
                        'names' => $allTypeNames,
                    ];
                })->values()->toArray();

            }

            $projectCategoryIDs = array();
            $categoriesData = array();
            $getProjectCategories = ProjectCategories::where('project_id',$property->id)->get();
            if(!$getProjectCategories->isEmpty()){
                foreach ($getProjectCategories as $key => $value2) {
                    $projectCategoryIDs[] = $value2->category_id;
                }
            }
            $projectCategoryIDs[] = $property->category_id;
            $projectCategoryIDs = array_unique($projectCategoryIDs);
            $getCategories = Category::whereIn('id',$projectCategoryIDs)->where('status','published')->get();
            if(!$getCategories->isEmpty()){
                foreach ($getCategories as $key => $value3) {
                    $categoriesData[] = [
                        'id' => $value3->id,
                        'name' => $value3->name,
                    ];
                }
            }

            if($property->payment_plan_single){
                $paymentPlanSingle = explode(',',$property->payment_plan_single);
             
                $easyPlan = $paymentPlanSingle[0];
            }
            else{
                $easyPlan = null;
            }
            $result_array = [
                'meta_title' => $metaTitle,
                'id' => $property->id,
                'slug' => $project_slug,
                'logo' => $propertyLogo,
                'name' => $property->name,
                'location' => $dubaiLocation,
                'developer_name' => $developerName,
                'starting_price' => $property->price_from,
                'easy_payment_plan' => $easyPlan,
                'hand_over' => $property->date_finish,
                'number_bedroom' => $property->number_bedroom,
                'number_bathroom' => $property->number_bathroom,
                'description' => $property->content,
                'qr_code' => $propertyQRCode,
                'qr_code_desc' => $property->qr_code_desc,
                'banner_image' => $projectDefaultImage,
                'economic_apppeal' => $economicAppealData,
                'banner_image_2' => $bannerImage2,
                'features_textbox' => $property->features_text,
                'investment_potential_textbox' => $property->investment_potential,
                'average_size_textbox' => $averageSizeTextBox,
                'property_type_textbox' =>  $propertyTypeTextBox,
                'completion_due_date_textbox' =>  $property->date_finish,
                'amenities' => $propertyAmenties,
                'floor_plans' => $floorPlanData,
                // 'floor_plans' => $propertyFloorPlans,         // contains asset image paths
                // 'floor_plan_details' => $floorPlanDetails,   //contains type and area of each floor plan
                'gallery_exterior' => $multiImages,
                'gallery_interior' => $gallaryInterior,
                'economic_experience' => $economicExperienceData,
                'brochure_image' => $propertyBrochureImage,
                'broucher_link' => $brochureLink,
                'developer_detail' => $developerDetails,
                'developer_projects' => $developerProjects,
                'faqs' => $valueFaqsData,
                //    'faqs' => $faqFormattedData,
                'agent_name' => $agentName,
                'agent_designation' => $agentDesignation,
                'agent_image' => $agentImage,
                // 'agent_phone' => $agentPhone,
                // 'agent_email' => $agentEmail,
                'agent_whatsapp' => $agentWhatsApp,
                'top_review' => $topReviewData,
                'popular_developers' => $featuredDevelopersData,
                'categories' => $categoriesData
            ];
           
            return $response
            ->setData($result_array)
            // ->setError()
            // ->setMessage($ex->getMessage())
              ->setMessage('Results Retrieved')
            ->toApiResponse();
        }
        else{
            return $response
            // ->setData($result_array)
            ->setError()
            // ->setMessage($ex->getMessage())
            ->setMessage('Invalid Property ID. Does not exists')
            ->toApiResponse();
        }
    
    }





      public function getProjectSiteDetail(BaseHttpResponse $response ,$template_id, $project_slug)
    {
       
        $result_array = array();
        $topBarArray = array();
        $headerArray = array();
          $sectionOneArray = array();
            $sectionTwoArray = array();
              $sectionThreeArray = array();
        $amenitiesArray = array();
        $videoSection = null;
        $imagesSliderArray = array();
        $communityFeaturesArray = array();
        $propertiesSectionArray = array();
        $faqsArray = array();
        $footerArray = array();

        $topBarArray = [
            "logo_type"=> "Text",
            "logo"=> "The Oasis Website",
            "whatsapp"=> "+923125577435",
            "email"=> "ali.750hz@gmail.com",
            "phone"=> "+923125577434"
        ];

        $headerArray = [
            "heading"=> "The Oasis Website",
            "sub_heading"=> "The Oasis Website Sub Title",
           "banner_image"=> get_image_url('page-images/banner.jpg'),
            // "banner_image"=> "http://localhost:8000/storage/page-images/developer1-dvb38oix.png"
        ];

        $sectionOneArray = [
            "title"=> "Section One Title",
            "description"=> "<p>Section One Description</p>",
            "image_one"=> get_image_url('page-images/banner-410x270.jpg'),
            "image_two"=> get_image_url('page-images/banner-410x270.jpg'),
            "image_three"=> get_image_url('page-images/banner-410x270.jpg'),
            "image_four"=> get_image_url('page-images/banner-410x270.jpg'),
            "bullet_points"=> [
                [
                    "icon"=> get_image_url('page-images/banner-150x150.jpg'),
                    "title"=> "Section One Bullet Point 1",
                    "subtitle"=> "Section One Bullet Point 1 Sub"
                ],
                [
                    "icon"=> get_image_url('page-images/banner-150x150.jpg'),
                    "title"=> "Section One Bullet Point 2",
                    "subtitle"=> "Section One Bullet Point 2 Sub"
                ]
            ]
        ];
        $sectionTwoArray = [
            "title"=> "Section Two Title",
            "description"=> "<p>TSection Two Description</p>",
            "banner_image"=> get_image_url('page-images/banner.jpg'),
            "bullet_points"=> [
                [
                    "icon"=> get_image_url('page-images/banner-150x150.jpg'),
                    "title"=> "Section Two Bullet Points 1",
                    "subtitle"=> "Section Two Bullet Points 1"
                ],
                [
                    "icon"=> get_image_url('page-images/banner-150x150.jpg'),
                    "title"=> "Section Two Bullet Points 2",
                    "subtitle"=> "Section Two Bullet Points 2"
                ]
            ]
        ];
        $sectionThreeArray = [
            "title"=> "Section Three Title",
            "description"=> "<p>Section Three Description</p>",
            "banner_image"=> get_image_url('page-images/banner.jpg'),
            "bullet_points"=> [
                [
                    "icon"=> get_image_url('page-images/banner-150x150.jpg'),
                    "title"=> "Section Three Bullet Points 1",
                    "subtitle"=> "Section Three Bullet Points 1"
                ],
                [
                    "icon"=> get_image_url('page-images/banner-150x150.jpg'),
                    "title"=> "Section Three Bullet Points 2",
                    "subtitle"=> "Section Three Bullet Points 2"
                ]
            ]
        ];
        $amenitiesArray = [
            "title"=> "Amenities Title",
            "description"=> "<p>Amenities Desc</p>",
            "amenities"=> [
                [
                    "icon"=> get_image_url('page-images/banner-150x150.jpg'),
                    "name"=> "Security",
                    "subtitle"=> "Security"
                ],
                [
                    "icon"=> get_image_url('page-images/banner-150x150.jpg'),
                    "name"=> "Wifi",
                    "subtitle"=> "Wifi"
                ]
            ]
        ];
        $communityFeaturesArray = [
            "title"=> "Community Features Title",
            "description"=> "<p>Community Decriptrion</p>",
            "image"=> get_image_url('page-images/service-ciz44grf-410x270.png'),
            "features"=> [
                [
                    "icon"=> get_image_url('page-images/banner-150x150.jpg'),
                    "name"=> "Garden",
                    "subtitle"=> "Garden Feature"
                ],
                [
                    "icon"=> get_image_url('page-images/banner-150x150.jpg'),
                    "name"=> "Lounge",
                    "subtitle"=> "Lounge Feature"
                ]
            ]
        ];
        $videoSection = "https://www.youtube.com/watch?v=blyZM1UfkEo";
        $imagesSliderArray = [
            get_image_url('page-images/service-ciz44grf-410x270.png'),
            get_image_url('page-images/service-ciz44grf-150x150.png'),
           get_image_url('page-images/aboutimg-bociejj3.png'),
             get_image_url('page-images/community-duh-1hjy.png'),
            get_image_url('page-images/contactimg-bsx6zzvs.png'),
        ];
        $propertiesSectionArray = [
            "title"=> "Properties Section",
            "description"=> "Properties Description",
            "properties"=> [
                [
                    "id"=> 8380,
                    "slug"=> "binghatti-elite",
                    "image"=> get_image_url('properties/Binghatti_Elite/images/binghatti-elite_banner.jpg'),
                    "name"=> "Binghatti Elite",
                    "bedrooms"=> 5,
                    "price"=> "1700000",
                    "area"=> 790,
                    "category"=> "Studios",
                    "brochure"=> get_image_url('page-images/brochure.pdf')
                ],
                [
                    "id"=> 9282,
                    "slug"=> "hillmont-residences",
                    "image"=> get_image_url('properties/NSHAMA_The_Mayfair/images/nshama-the-mayfair_banner.jpg'),
                    "name"=> "Hillmont Residences",
                    "bedrooms"=> 6,
                    "price"=> "1800000",
                    "area"=> 890,
                    "category"=> "Studios",
                    "brochure"=> get_image_url('page-images/brochure.pdf')
                ],
                [
                    "id"=> 9024,
                    "slug"=> "nshama-the-mayfair",
                    "image"=> get_image_url('properties/NSHAMA_The_Mayfair/images/nshama-the-mayfair_banner.jpg'),
                    "name"=> "Ocean Star 3",
                    "bedrooms"=> 6,
                    "price"=> "1800000",
                    "area"=> 890,
                    "category"=> "Studios",
                    "brochure"=> get_image_url('page-images/brochure.pdf')
                ],
            ]
        ];

        $faqsArray = [
            [
                "question"=> "Faq 1",
                "answer"=> "Faq Ans 1"
            ],
            [
                "question"=> "Faq 2",
                "answer"=> "Faq Ans 2"
            ]
        ];

        $footerArray = [
            "logo_type"=> "Text",
            "logo"=> "The Oasis Website",
            "description"=> "<p>Footer Description</p>",
            "facebook"=> "https://www.facebook.com/springfielduae",
            "twitter"=> "https://twitter.com/Springfieldubai",
            "instagram"=> "https://www.instagram.com/springfielduae/",
            "linkedin"=> "https://www.instagram.com/springfielduae/",
            "address"=> "22 Lane 4",
            "footer_line"=> "Footer Line"
        ];

          $LocationSectionArray = [
            "title"=> "Location Section",
            "description"=> "Location Section Description",
            "bullet_points"=> [
                [
                  
                    "title"=> "30 Min",
                    "subtitle"=> "To Sheikh Zayed Road"
                ],
                [
                   
                    "title"=> "20 Min",
                    "subtitle"=> "To Palm Jumeirah"
                ]
            ]
        ];



        $result_array = [
            'project_id' => 196,
            'template_id' => 2,
            'project_site_id' => null,
            'topBar' => $topBarArray,
            'header' => $headerArray,
            'section_one' => $sectionOneArray,
            'section_two' => $sectionTwoArray,
            'section_three' => $sectionThreeArray,
            'amenities' => $amenitiesArray,
            'community_features' => $communityFeaturesArray,
            'video' => $videoSection,
            'images_slider' => $imagesSliderArray,
            'properties' => $propertiesSectionArray,
            'location_section' => $LocationSectionArray,
            'faqs' => $faqsArray,
            'footer' => $footerArray,
        ];



        return $response
          ->setData($result_array)
          // ->setError()
          // ->setMessage($ex->getMessage())
            ->setMessage('Result Retrieved')
          ->toApiResponse();
    
  
    }




        public function getProjectSiteDetail2(BaseHttpResponse $response ,$template_id, $project_slug)
    {
        $checkTemplate = Template::where('id',$template_id)->first();
        if($checkTemplate == null){
             return $response
            ->setError()
            ->setCode(404)
            ->setMessage('Invalid Tempate ID. Does not exists')
            ->toApiResponse();
        }

        $slugRepository = app(SlugInterface::class);

        $slug = Slug::where('key',$project_slug)->where('prefix',SlugHelper::getPrefix(Project::class))->orderBy('id','DESC')->first();
        // $slug = $slugRepository->getFirstBy(['slugs.key' => $project_slug, 'prefix' => SlugHelper::getPrefix(Project::class)]);
        if (!$slug) {
            return $response
            ->setError()
            ->setCode(404)
            ->setMessage('Invalid Project Slug. Does not exists')
            ->toApiResponse();
        }
   

        $project = Project::with(['features', 'property', 'currency', 'category'])
        ->findOrFail($slug->reference_id);
        if (!$project) {
            return $response
            ->setError()
            ->setCode(404)
            ->setMessage('Invalid Project Slug. Does not exists')
            ->toApiResponse();
        }


        $checkProjectSite = ProjectSite::where('template_id',$template_id)->where('project_id',$project->id)->first();
        if($checkProjectSite == null){
            return $response
            ->setError()
            ->setCode(404)
            ->setMessage('Given Project is not yet deployed on given template')
            ->toApiResponse();
        }
        $result_array = array();
        $topBarArray = array();
        $headerArray = array();
          $sectionOneArray = array();
            $sectionTwoArray = array();
              $sectionThreeArray = array();
        $amenitiesArray = array();
        $videoSection = null;
        $imagesSliderArray = array();
        $communityFeaturesArray = array();
        $propertiesSectionArray = array();
        $LocationSectionArray = array();
        $faqsArray = array();
        $footerArray = array();



        $sectionOneDecode = json_decode($checkProjectSite->secondary_bullet_points,true);
        $icons = data_get($sectionOneDecode, 'icon', []);
        $titles   = data_get($sectionOneDecode, 'title', []);
        $subtitles   = data_get($sectionOneDecode, 'subtitle', []);
        $sectionOneBulletPoints = array_map(
            function ($q, $a,$b) {
                $iconPath = asset('secondary_bullet_icons/'.$q);
                return [
                    'icon' => $iconPath,
                    'title'   => $a,
                    'subtitle'   => $b,
                ];
            },
            $icons,
            $titles,
            $subtitles
        );
     
        $sectionOneArray = [
            'title' => $checkProjectSite->secondary_title,
            'description' => $checkProjectSite->secondary_description,
            'image_one' => get_image_url($checkProjectSite->secondary_image_one),
            'image_two' => get_image_url($checkProjectSite->secondary_image_two),
            'image_three' => get_image_url($checkProjectSite->secondary_image_three),
            'image_four' => get_image_url($checkProjectSite->secondary_image_four),
            'bullet_points'=> $sectionOneBulletPoints,
        ];















        $sectionTwoDecode = json_decode($checkProjectSite->tertiary_bullet_points,true);
        $icons = data_get($sectionTwoDecode, 'icon', []);
        $titles   = data_get($sectionTwoDecode, 'title', []);
        $subtitles   = data_get($sectionTwoDecode, 'subtitle', []);
        $sectionTwoBulletPoints = array_map(
            function ($q, $a,$b) {
                $iconPath = asset('tertiary_bullet_icons/'.$q);
                return [
                    'icon' => $iconPath,
                    'title'   => $a,
                    'subtitle'   => $b,
                ];
            },
            $icons,
            $titles,
            $subtitles
        );
     
        $sectionTwoArray = [
            'title' => $checkProjectSite->tertiary_title,
            'description' => $checkProjectSite->tertiary_description,
            'banner_image' => get_image_url($checkProjectSite->tertiary_banner_image),
            'bullet_points'=> $sectionTwoBulletPoints,
        ];










        $sectionThreeDecode = json_decode($checkProjectSite->quarternary_bullet_points,true);
        $icons = data_get($sectionThreeDecode, 'icon', []);
        $titles   = data_get($sectionThreeDecode, 'title', []);
        $subtitles   = data_get($sectionThreeDecode, 'subtitle', []);
        $sectionThreeBulletPoints = array_map(
            function ($q, $a,$b) {
                $iconPath = asset('quarternary_bullet_icons/'.$q);
                return [
                    'icon' => $iconPath,
                    'title'   => $a,
                    'subtitle'   => $b,
                ];
            },
            $icons,
            $titles,
            $subtitles
        );
     
        $sectionThreeArray = [
            'title' => $checkProjectSite->quarternary_title,
            'description' => $checkProjectSite->quarternary_description,
            'banner_image' => get_image_url($checkProjectSite->quarternary_banner_image),
            'bullet_points'=> $sectionThreeBulletPoints,
        ];

        $videoSection = $checkProjectSite->video;

        if(!empty($checkProjectSite->images)){
         
            $Array = is_string($checkProjectSite->images) ? json_decode($checkProjectSite->images, true) : $checkProjectSite->images;    
            if(is_array($Array)){
                // Map relative paths to asset URLs
                $imagesSliderArray = array_map(function ($relativePath) {
                    // return asset('storage/' . $relativePath);
                    return get_image_url($relativePath);
                }, json_decode($Array,true));
            }
           
        }


       
        if($checkProjectSite->logo_type == 1){
            $logoType = __('Text');
            $Logo = $checkProjectSite->logo_text;
        }
        else{
            $logoType = __('Image');
            $Logo = get_image_url($checkProjectSite->logo_image);
        }
        $headerBannerImage = get_image_url($checkProjectSite->header_banner_image);
        $topBarArray = [
            'logo_type' => $logoType,
            'logo' => $Logo,
            'whatsapp' => $checkProjectSite->whatsapp_number,
            'email' => $checkProjectSite->email,
            'phone' => $checkProjectSite->phone_number,
        ];
        $headerArray = [
            'heading' => $checkProjectSite->heading,
            'sub_heading' => $checkProjectSite->sub_title,
            'banner_image' => $headerBannerImage,
        ];

        $featuresDecode = json_decode($checkProjectSite->community_features,true);
        $icons = data_get($featuresDecode, 'icon', []);
        $feature_ids   = data_get($featuresDecode, 'feature_id', []);
        $subtitles   = data_get($featuresDecode, 'subtitle', []);
        $featuresArray = array_map(
            function ($q, $a,$b) {
                $iconPath = asset('community_feature_icons/'.$q);
                $getFeatureInfo = Feature::where('id',$a)->first();
                if($getFeatureInfo){
                    $featureName = $getFeatureInfo->name;
                }
                else{
                     $featureName = null;
                }
                return [
                    'icon' => $iconPath,
                    'name'   => $featureName,
                    'subtitle'   => $b,
                ];
            },
            $icons,
            $feature_ids,
            $subtitles
        );
        $communityFeaturesArray = [
            'title' => $checkProjectSite->community_features_title,
            'description' => $checkProjectSite->community_features_description,
            'image' => get_image_url($checkProjectSite->community_feature_banner_image),
            'features'=>$featuresArray,
        ];



        $amenitiesDecode = json_decode($checkProjectSite->amenities,true);
        $icons = data_get($amenitiesDecode, 'icon', []);
        $amenities_ids   = data_get($amenitiesDecode, 'amenity_id', []);
        $subtitles   = data_get($amenitiesDecode, 'subtitle', []);
        $amenitiesArrayData = array_map(
            function ($q, $a,$b) {
                $iconPath = asset('amenities_icons/'.$q);
                $getAmenityInfo = Feature::where('id',$a)->first();
                if($getAmenityInfo){
                    $amenityName = $getAmenityInfo->name;
                }
                else{
                     $amenityName = null;
                }
                return [
                    'icon' => $iconPath,
                    'name'   => $amenityName,
                    'subtitle'   => $b,
                ];
            },
            $icons,
            $amenities_ids,
            $subtitles
        );
        $amenitiesArray = [
            'title' => $checkProjectSite->amenities_title,
            'description' => $checkProjectSite->amenities_description,
            'amenities'=>$amenitiesArrayData,
        ];


        $faqsDecode = json_decode($checkProjectSite->faqs,true);
        $questions = data_get($faqsDecode, 'question', []);
        $answers   = data_get($faqsDecode, 'answer', []);
        $faqsArray = array_map(
            function ($q, $a) {
                return [
                    'question' => $q,
                    'answer'   => $a,
                ];
            },
            $questions,
            $answers
        );
     
    
        $footerArray = [
            'logo_type' => $logoType,
            'logo' => $Logo,
            'description' => $checkProjectSite->footer_description,
            'facebook' => $checkProjectSite->facebook,
            'twitter' => $checkProjectSite->twitter,
            'instagram' => $checkProjectSite->instagram,
            'linkedin' => $checkProjectSite->linkedin,
            'address' => $checkProjectSite->address,
            'footer_line' => $checkProjectSite->footer_line,
        ];

        $propertiesArray = array();
        if(!$checkProjectSite->project->property->isEmpty()){
            foreach ($checkProjectSite->project->property as $key => $prop) {
                $checkSlug = Slug::where('reference_id',$prop->id)->where('reference_type','Botble\RealEstate\Models\Property')->first();
                if($checkSlug){
                    $slugDat = $checkSlug->key;
                }
                else
                {
                    continue;
                }

                // if($prop->default_image){
                //      $propertyDefaultImage = asset('storage/' . $prop->default_image);
                // }
                // else{
                //      $propertyDefaultImage = null;
                // }


                $brochureLink = null;
                $propBrouchers = $prop->brochures;
                if(!empty($propBrouchers)){
                    // Map relative paths to asset URLs
                     $Array = is_string($propBrouchers) ? json_decode($propBrouchers, true) : $propBrouchers;    
            if(is_array($Array)){
                 $propertyBrochures = array_map(function ($relativePath3) {
                        return asset('storage/' . $relativePath3);
                }, $Array);
            }
                   
                }
                if(isset($propertyBrochures[0])){
                    $brochureLink = $propertyBrochures[0];
                }

                $propertiesArray[] =[
                    'id' => $prop->id,
                    'slug' => $slugDat,
                    'image' => get_image_url($prop->image),
                    'name' => $prop->image,
                    'bedrooms' => $prop->number_bedroom,
                    'price' => $prop->price,
                    'area' => $prop->square,
                    'category' => $prop->category->name,
                    'brochure' => $brochureLink,
                ];
            }
        }
        $propertiesSectionArray = [
            'title' => $checkProjectSite->properties_section_title,
            'description' => $checkProjectSite->properties_section_description,
            'properties' => $propertiesArray,
        ];
      



        $locationSectionDecode = json_decode($checkProjectSite->location_section_bullets,true);
        $titles   = data_get($locationSectionDecode, 'title', []);
        $subtitles   = data_get($locationSectionDecode, 'subtitle', []);
        $locationSectionBulletPoints = array_map(
            function ($a,$b) {
                return [
                    'title'   => $a,
                    'subtitle'   => $b,
                ];
            },
            $titles,
            $subtitles
        );


        $LocationSectionArray = [
            'title' => $checkProjectSite->location_section_title,
            'description' => $checkProjectSite->location_section_description,
            'bullet_points' => $locationSectionBulletPoints,
        ];


        $result_array = [
            'project_id' => $checkProjectSite->project_id,
            'template_id' => $checkProjectSite->template_id,
            'project_site_id' => $checkProjectSite->id,
            'topBar' => $topBarArray,
            'header' => $headerArray,
            'section_one' => $sectionOneArray,
            'section_two' => $sectionTwoArray,
            'section_three' => $sectionThreeArray,
            'amenities' => $amenitiesArray,
            'community_features' => $communityFeaturesArray,
            'video' => $videoSection,
            'images_slider' => $imagesSliderArray,
            'properties' => $propertiesSectionArray,
            'location_section' => $LocationSectionArray,
            'faqs' => $faqsArray,
            'footer' => $footerArray,
        ];



     

        return $response
          ->setData($result_array)
          // ->setError()
          // ->setMessage($ex->getMessage())
            ->setMessage('Result Retrieved')
          ->toApiResponse();
    
  
    }


    public function postContact(ContactRequestApi $request, BaseHttpResponse $response)
    {
        try {
          
            $contactRepository = app(ContactInterface::class);
            $contact = $contactRepository->getModel();
            $contact->fill($request->input());
            $ajax = $request->input('ajax');

            $contactRepository->createOrUpdate($contact);


            $rawPhone = $contact->phone;
            $contactPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
            $contactPhone = trim($contactPhone); // Just in case
            $rawEmail = trim($contact->email);
            $contactEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
            $contactWhatsApp = $contactPhone;


            $recipient = setting('admin_email');
            // $recipient = 'ali.750hz@gmail.com';

            EmailHandler::setModule(CONTACT_MODULE_SCREEN_NAME)
                ->setVariableValues([
                    'contact_name'    => $contact->name ?? 'N/A',
                    'contact_subject' => $contact->subject ?? 'N/A',
                    'contact_email'   => $contactEmail ?? 'N/A',
                    'contact_phone'   => $contactPhone ?? 'N/A',
                    'contact_address' => $contact->address ?? 'N/A',
                    'contact_content' => $contact->content ?? 'N/A',
                ])
                ->sendUsingTemplate('notice',$recipient);
                if(!empty($ajax)){
                    echo json_encode(['status' => 200, 'message' => 'Message Send Successfully. Thank you for contacting luxe Balsam.']);
                    exit;
                }
            return $response->setMessage(trans('Message Send Successfully. Thank you for contacting luxe Balsam'));
        } catch (Exception $exception) {
            info($exception->getMessage());
            return $response
                ->setError()
                ->setMessage(trans('plugins/contact::contact.email.failed'));
        }
    }





    public function getPostContactPurposes(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
    
        $result_array = [
            'buy a property' => "I'd like to buy a property",
            'discuss advertising' => "I'd like to discuss advertising",
            'business idea' => "I'd like to share a business idea",
            'list property' => "I'd like to list a proeprty with you",
            'general comment' => "I have a general comment",
            'rent a property' => "I'd like to rent a property",
            'join team' => "I'd like to join your team",
        ];
        return $response
        ->setData($result_array)
        // ->setError()
        // ->setMessage($ex->getMessage())
          // ->setMessage('Results Retrieved')
        ->toApiResponse();

    }







    public function getDevelopers(Request $request, BaseHttpResponse $response)
    {

        $result_array = array();
        $investors = array();
        $slugDat = null;
        $investorRepository = app(InvestorInterface::class);
        
        $search_text = $request->search_text;
        $order_by = $request->order_by;

        $search_data = array();
        $search_data = [
            'text' => $search_text,
            'order_by' => $order_by,
        ];  

        $query = Investor::where('status', 'published')
         ->whereNotNull('banner_image')
         ->whereNotNull('description')
         ->withCount([
        'projects as projects_count' => function ($query) {
            $query->where('status', 'selling'); 
        },
        'communities' 
        ])
        ->whereHas('slug', function ($query) {
            $query->where('reference_type', 'Botble\RealEstate\Models\Investor')
                  ->where('prefix', 'investors');
        })
        ->with(['slug' => function ($query) {
            $query->where('reference_type', 'Botble\RealEstate\Models\Investor')
                  ->where('prefix', 'investors');
        }]);

         // Apply search filter on developer name
        if (!empty($search_text)) {
            $query->where('name', 'LIKE', '%' . $search_text . '%');
        }
     

        // Apply community filter by checking if developer has projects in that community
        if (!empty($order_by)) {
            if($order_by == 1){
                // $query->orderBy('created_at', 'DESC');
                $query->orderBy('projects_count', 'DESC');
                $query->orderBy('id', 'DESC');
            }
            else if($order_by == 2){
                // $query->orderBy('created_at', 'ASC');
                $query->orderBy('projects_count', 'ASC');
                $query->orderBy('id', 'ASC');
            }
            else{
                // $query->orderBy('created_at', 'DESC');
                $query->orderBy('projects_count', 'DESC');
                $query->orderBy('id', 'DESC');
            }
        }
        else{
            // $query->orderBy('created_at', 'DESC');
            $query->orderBy('projects_count', 'DESC');
            $query->orderBy('id', 'DESC');
        }

        $forDevelopers = $query
        // ->orderBy('projects_count', 'DESC')
        // ->orderBy('id', 'DESC')
        ->paginate(12);

      

        if(!$forDevelopers->isEmpty()){
            foreach ($forDevelopers as $key => $forDev) {
                if($forDev->banner_image){
                    $defaultBannerImageNew = get_image_url($forDev->banner_image_updated);
                    if($defaultBannerImageNew != null){
                        $defaultBannerImage = $defaultBannerImageNew;
                    }
                    else{
                        $defaultBannerImage = get_image_url($forDev->banner_image);
                    }
                }
                else{
                    $defaultBannerImage = get_image_url('developer-banners/placeholder.png');
                }
             
                $defaultLogoImage = get_image_url($forDev->developer_logo);
                $DefaultImage = asset('storage/' . $forDev->developer_logo);
                $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                // Ensure there's a slash between folder and filename if missing
                $logo = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $logo);
            
                $slugDat = optional($forDev->slug)->key; // safe access to the 
               
                if($forDev->description){
                    // $shortDescription = $this->limitWordsWithTags($forDev->description, 50);
                    $descriptionWords = str_word_count(strip_tags($forDev->description), 1);
                    $shortDescription = implode(' ', array_slice($descriptionWords, 0, 500));
                    if (count($descriptionWords) > 500) {
                        $shortDescription .= '...';
                    }
                }
                else{
                    $shortDescription = null;
                }
              
            
                $investors[] = [
                    'id' => $forDev->id,
                    'name' => $forDev->name,
                    'slug' => $slugDat,
                    // 'logo' => $logo,
                    'logo' => $defaultLogoImage,
                    'banner_image' => $defaultBannerImage,
                    'projects' => $forDev->projects_count,
                    'communities' => $forDev->communities_count,
                    'description' => $shortDescription,
                ];
            }
               $result_array = [
                'developers' => $investors,
                'pagination' => [
                    'total' => $forDevelopers->total(),
                    'per_page' => $forDevelopers->perPage(),
                    'current_page' => $forDevelopers->currentPage(),
                    'last_page' => $forDevelopers->lastPage(),
                    'from' => $forDevelopers->firstItem(),
                    'to' => $forDevelopers->lastItem(),
                    'links' => [
                        'first' => $forDevelopers->url(1),
                        'last' => $forDevelopers->url($forDevelopers->lastPage()),
                        'prev' => $forDevelopers->previousPageUrl(),
                        'next' => $forDevelopers->nextPageUrl(),
                    ],
                ],
            ];
        }
    
    

       



        return $response
        ->setData($result_array)
        // ->setError()
        // ->setMessage($ex->getMessage())
          // ->setMessage('Results Retrieved')
        ->toApiResponse();
   

    }




  public function limitWordsWithTags($string, $wordLimit = 50)
{
    // Load the string into DOMDocument
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="utf-8" ?>' . $string); // @ to suppress warnings

    // Get all text nodes
    $xpath = new DOMXPath($doc);
    $textNodes = $xpath->query('//text()[not(ancestor::script)][not(ancestor::style)]');

    $wordCount = 0;
    $nodesToRemove = [];

    foreach ($textNodes as $node) {
        $words = preg_split('/\s+/', trim($node->nodeValue), -1, PREG_SPLIT_NO_EMPTY);
        $wordCount += count($words);

        if ($wordCount > $wordLimit) {
            $wordsToKeep = array_slice($words, 0, $wordLimit - ($wordCount - count($words)));
            $node->nodeValue = implode(' ', $wordsToKeep) . '...';
            $nodesToRemove[] = $node;
        }
    }

    // Remove excess text nodes
    foreach ($nodesToRemove as $node) {
        $next = $node->nextSibling;
        while ($next) {
            $next->parentNode->removeChild($next);
            $next = $node->nextSibling;
        }
    }

    // Extract the HTML, removing DOCTYPE and html/body tags
    $body = $doc->getElementsByTagName('body')->item(0);
    $result = '';
    foreach ($body->childNodes as $child) {
        $result .= $doc->saveHTML($child);
    }

    return $result;
}



    public function getDeveloperDetail(BaseHttpResponse $response , $developer_slug)
    {

        $result_array = array();
     
        // $property = $propertyRepository->getProperty($property_id);
        $slugRepository = app(SlugInterface::class);
     
        $slug = Slug::where('key',$developer_slug)->where('prefix','investors')->orderBy('id','DESC')->first();
        // $slug = $slugRepository->getFirstBy(['slugs.key' => $developer_slug, 'prefix' => 'investors']);
        if (!$slug) {
            abort(404);
        }
   
        $investor = Investor::where('id',$slug->reference_id)
        ->withCount([
        'projects as total_projects_count' => function ($query) {
            $query->where('status', 'selling'); // Only count projects with status = 1
        }])
        ->first();
    
        if (!$investor) {

            abort(404);
        }
     
        if($investor){
            $developer_projects = array();
            $developer_property_types = array();
           $DefaultImage = asset('storage/' .$investor->developer_logo);
           $logo = str_replace(['\\"', '"'], '', $DefaultImage);
           $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

           // Ensure there's a slash between folder and filename if missing
           $logo = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $logo);


           $DefaultBannerImage = asset('storage/' .$investor->banner_image);
           $banner_image = str_replace(['\\"', '"'], '', $DefaultBannerImage);
           $banner_image = str_replace(['\\"', '\\\\', '\\'], '', $banner_image);
           $banner_image = preg_replace('/(developer-logos-\d+)([a-zA-Z0-9\-]+\.(png|jpg|jpeg|gif))/', '$1/$2', $banner_image);


       





               $developerProjects = Project::where('investor_id',$investor->id)->get();
            if(!$developerProjects->isEmpty()){
                foreach ($developerProjects as $key => $devProp) {
                    $slug2 = $slugRepository->getFirstBy(['slugs.reference_id' => $devProp->id, 'prefix' => 'projects']);
                    if($slug2){
                        $devPropSlug = $slug2->key;
                    }
                    else{
                        $devPropSlug = null;
                    }

                    if($devProp->images){
                        // $propertyDefaultImage = asset('storage/' . $devProp->default_image);
                        $propertyDefaultImage = get_image_url($devProp->image);
                   }
                   else{
                        $propertyDefaultImage = null;
                   }

                    $developer_projects[] = [
                        'id' => $devProp->id,
                        'name' => $devProp->name,
                        'slug' => $devPropSlug,
                        'default_image' =>  $propertyDefaultImage,
                    ];
                }
            }
            
           

          
            $getDevProp = Project::where('investor_id',$investor->id)->first();
            if($getDevProp != null){
                $devPropName = $getDevProp->name;
            
                if($getDevProp->location){
                    $devPropLocation= $getDevProp->location; 
                }
                else if($getDevProp->dubai_location){
                    $getDubaiLocation = $getDevProp->dubai_location;
                    $devPropLocation=$getDubaiLocation->community;
                }
                else{
                    $devPropLocation = null;
                }

                // $metaTitle = $property->name. ' By ' .$investor->name. ' at ' .$dubaiLocation;
                $metaTitle = $investor->name. ' Off Plan Projects in Dubai UAE - Luxury Real Estate Projects ';
                // <Developer Name> Off Plan Projects in Dubai UAE - Luxury Real Estate Projects

            }
            else{
                $metaTitle = 'Developers';
            }
            $investorId = $investor->id;
            $categories = Category::whereHas('pivotProjects', function ($query) use ($investorId) {
                $query->whereHas('investor', function ($q) use ($investorId) {
                    $q->where('id', $investorId);
                });
            })->get();
            // dd($categories);
            if(!$categories->isEmpty()){
                foreach ($categories as $key => $cat) {
                    $developer_property_types[] = [
                        'id' => $cat->id,
                        'name' => $cat->name,
                    ];
                }
            }
        
            // $totalDubaiLocations = DB::table('re_properties')
            //     ->where('investor_id', $investorId)
            //     ->distinct('dubai_location_id')
            //     ->count('dubai_location_id');

                $totalDubaiLocations = DB::table('re_projects')
                ->where('investor_id', $investorId)
                ->distinct('dubai_location_id')
                ->count('dubai_location_id');

                // $totalProjects = DB::table('re_properties')
                // ->where('investor_id', $investorId)
                // ->whereNotNull('project_id')
                // ->where('project_id', '!=', 0)
                // ->distinct('project_id')
                // ->count('project_id');

        

                $totalProjects = DB::table('re_projects')
                ->where('investor_id', $investorId)
                ->where('status', 'selling')
                ->count('id');


            if($investor->video){
                $mediaContent = $investor->video;
            }
            else if($investor->banner_image){
                    $storagePath = public_path('storage');
                    $fullPath = $storagePath . '/' . trim($investor->banner_image, '/');
                    if (file_exists($fullPath)) {
                        $mediaContent = get_image_url($investor->banner_image);
                    }
                    else{
                        $mediaContent = null;
                    }
            }
            else{
                $mediaContent = null;
            }

            $listingSection = array();
            $listingArray = array();
            $propertiesSection = array();
            $totalDeveloperProjects = Project::where('status','selling')->where('investor_id',$investor->id)->count();
            $getDeveloperProjects = Project::where('status','selling')->where('investor_id',$investor->id)->orderBy('id','DESC')->limit(3)->get();
            // $getRentProperties = Property::where('moderation_status','approved')->whereIn('purpose',['Rent','rent'])->orderBy('id','DESC')->limit(3)->get();
            if(!$getDeveloperProjects->isEmpty()){
                foreach ($getDeveloperProjects as $key => $top) {
                    $agentData = array();
                    $categoriesData = array();
                    $checkSlug = Slug::where('reference_id',$top->id)->where('reference_type','Botble\RealEstate\Models\Project')->first();
                    if($checkSlug){
                        $slugDat = $checkSlug->key;
                    }
                    else
                    {
                        $CHECK = Slug::where('key',Str::slug($top->name))->first();
                        if($CHECK){
                             $slugDat = $CHECK->key;
                        }
                        else{
                            $newSlug = new Slug;
                            $newSlug->key = Str::slug($top->name);
                            $newSlug->reference_id = $top->id;
                            $newSlug->reference_type = 'Botble\RealEstate\Models\Project';
                            $newSlug->prefix = 'projects';
                            $newSlug->created_at = Carbon::now();
                            $newSlug->save();
                            $slugDat = $newSlug->key;
                        }

                        
                    }

                    $dubaiLocationLat = null;
                    $dubaiLocationLng = null;
                   

                    if($top->location && $top->lat && $top->long){
                        $dubaiLocation= $top->location; 
                        $dubaiLocationLat = $top->lat;
                        $dubaiLocationLng = $top->long;
                    }
                    else if($top->dubai_location){
                        $getDubaiLocation = $top->dubai_location;
                        if($getDubaiLocation->lat && $getDubaiLocation->long){
                            $dubaiLocation=$getDubaiLocation->community;
                            $dubaiLocationLat = $getDubaiLocation->lat;
                            $dubaiLocationLng = $getDubaiLocation->long;
                        }
                        else{
                            $dubaiLocation = null;
                        }
                    }
                    else{
                        $dubaiLocation = null;
                    }

                    if($top->investor){
                        $getDeveloper = $top->investor;
                        $developerName=$getDeveloper->name;
                    }
                    else{
                        $developerName= null;
                    }

                    if($top->agent){
                        $valueAgent = $top->agent;
                    
                        if($valueAgent->phone && $valueAgent->profile_image){
                            // $agentPhone = $valueAgent->phone;
                            $agentImage = get_object_image($valueAgent->profile_image);


                            $rawPhone = $valueAgent->phone;
                            $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                            $agentPhone = trim($agentPhone); // Just in case
                            $agentWhatsApp = $agentPhone;
                            $agentData = [
                                'image' => $agentImage,
                                'phone' => $agentPhone,
                                'whatsApp' => $agentWhatsApp,
                            ];
                        }
                        else{
                            $agentData = [];
                        }    
                    }
                    else{
                        $agentData = [];
                    }

                    $projectCategoryIDs = array();
                    $categoriesData = array();
                    $getProjectCategories = ProjectCategories::where('project_id',$top->id)->get();
                    if(!$getProjectCategories->isEmpty()){
                        foreach ($getProjectCategories as $key => $value2) {
                            $projectCategoryIDs[] = $value2->category_id;
                        }
                    }
                    $projectCategoryIDs[] = $top->category_id;
                    $projectCategoryIDs = array_unique($projectCategoryIDs);
                    $getCategories = Category::whereIn('id',$projectCategoryIDs)->where('status','published')->get();
                    if(!$getCategories->isEmpty()){
                        foreach ($getCategories as $key => $value3) {
                            $categoriesData[] = $value3->name;
                        }
                    }

                    $multiProjectImages = array();
                    $projImages = $top->images;
                

                    if (!empty($projImages)) {
                        $storagePath = public_path('storage');      
                        $imagesArray = is_string($projImages) ? json_decode($projImages, true) : $projImages; 
                        if(is_array($imagesArray)){
                            $multiProjectImages = array_map(function ($relativePath) {
                                return get_image_url($relativePath);
                            }, array_filter($imagesArray, function ($relativePath) use ($storagePath) {
                                $relativePath = trim($relativePath);
                                if (empty($relativePath)) return false;
                                $fullPath = $storagePath . '/' . trim($relativePath, '/');
                                return file_exists($fullPath);
                            }));
                        }
                        
                    } else {
                        $multiProjectImages = [];
                    }

                    if(!empty($multiProjectImages)){
                        $propertiesSection[] = [
                            'id' => $top->id,
                            'slug' => $slugDat,
                            'image' => $multiProjectImages[0],
                        ];
                    }

                    // if($dubaiLocationLat == null){
                    //     $dubaiLocationLat = $top->lat;
                    // }
                    // if($dubaiLocationLng == null){
                    //     $dubaiLocationLng = $top->long;
                    // }

                


                    $listingArray[] = [
                        'id' => $top->id,
                        'slug' => $slugDat,
                        'name' => $top->name,
                        'images' => $multiProjectImages,
                        'location' => $dubaiLocation,
                        'lat' => $dubaiLocationLat,
                        'lng' => $dubaiLocationLng,
                        'price' => $top->price_from,
                        'agent_data' => $agentData,
                        'number_bedroom' => $top->number_bedroom ?? 0,
                        'number_bathroom' => $top->number_bathroom ?? 0,
                        // 'devevloper' => $developerName,
                        // 'handover' => $top->date_finish,
                        'square' => $top->areaa_from ? $top->areaa_from .' sq.ft' : 0  .' sq.ft',
                        'categories' => $categoriesData,
                       
                    ];
                }
            }
           


            $listingSection = [
                'projects_found' => $totalDeveloperProjects,
                'projects' => $listingArray,
            ];



            $featuredDevelopersData = array();
            $getFeaturedDevelopers = Investor::select('re_investors.*')
            // ->where('is_featured', 1)
            ->where('status', 'published')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get();
            if(!$getFeaturedDevelopers->isEmpty()){
                foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                    if($getFeaturedDeveloper->developer_logo){
                            $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                            $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                            $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                            // $DefaultImage = asset('storage/' . $forDev->developer_logo);
                            // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                            // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                    }
                    else{
                        $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                    }
                
                    $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                    if($checkSlug){
                        $slugDatDeveloper= $checkSlug->key;
                    }
                    else{
                        continue;
                    }

                   $featuredDevelopersData[] = [
                        'id' => $getFeaturedDeveloper->id,
                        'slug' => $slugDatDeveloper,
                        'logo' => $logo,
                   ];
                }
            }



            // Step 1: Find the user with most reviews and highest average rating
            $topUser = DB::table('re_reviews')
                ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
                ->groupBy('name', 'designation')
                ->orderByDesc('review_count')
                ->orderByDesc('avg_rating')
                ->first();
            if (!$topUser) {
                $topReviewData = [];
            }
            else{
                // Step 2: Get the best review (highest rating) from that user
                $topReview = DB::table('re_reviews')
                    ->where('name', $topUser->name)
                    ->orderByDesc('rating')
                    ->first();
                $topReviewData[] =[
                    'review'       => $topReview->review,
                    'rating'       => (float) $topReview->rating,
                    'name'         => $topReview->name,
                    'designation'  => $topReview->designation ?? 'Apartments in Dubai',
                ];
            }



            if($investor->qr_code){
                $storagePath = public_path('storage');
                $fullPath = $storagePath . '/' . trim($investor->qr_code, '/');
                if (file_exists($fullPath)) {
                    $investorQRCode = get_image_url($investor->qr_code);
                }
                else{
                    $investorQRCode = null;
                }
            }
            else{
                 $investorQRCode = null;
            }



            if($investor->secondary_section_image){
                $storagePath = public_path('storage');
                $fullPath = $storagePath . '/' . trim($investor->secondary_section_image, '/');
                if (file_exists($fullPath)) {
                    $investorSecondaryImage = get_image_url($investor->secondary_section_image);
                }
                else{
                    $investorSecondaryImage = null;
                }
            }
            else{
                 $investorSecondaryImage = null;
            }
            // $whySection =  array();
            $decoded = json_decode($investor->json_content);
          
            $whySection = collect($decoded ?? [])->map(function ($item) {
                
                        
                if($item->image){
                    $storagePath = public_path('storage');
                    $fullPath = $storagePath . '/' . trim($item->image, '/');
                  
                    if (file_exists($fullPath)) {
                        $whyImage = get_image_url($item->image);
                    }
                    else{
                        $whyImage = null;
                    }
                }
                else{
                    $whyImage = null;
                }
                return [
                    'image'       => $whyImage,
                    'title'       => $item->title ?? '',
                    'description' => $item->description ?? '',
                ];
            })->filter()->values(); // Remove nulls, reindex
         
            $result_array = [
                'meta_title' => $metaTitle,
                'id' => $investor->id,
                'name' => $investor->name,
                'slug' => $developer_slug,
                // 'logo' => $logo,
                'media' => $mediaContent,
                'qr_code' => $investorQRCode,
                'units_completed' => $investor->units_completed,
                'projects_annually' => $investor->projects_annually,
                'active_projects' => $investor->active_projects,
                'description' => $investor->description,
                'listing_section' => $listingSection,
                'why_section' => $whySection,
                'properties_section' => $propertiesSection,

                'secondary_section_title' => $investor->secondary_section_title,
                'secondary_section_image' => $investorSecondaryImage,
                'secondary_section_description' => $investor->secondary_section_desc,
                'top_review' => $topReviewData,
                'popular_developers' => $featuredDevelopersData,
                // 'developer_communities' => $totalDubaiLocations,
                // 'total_developer_projects' => $investor->total_projects_count,
                // 'developer_properties' => $developer_projects,
                // 'developer_property_types' => $developer_property_types
            ];
           
            return $response
            ->setData($result_array)
            // ->setError()
            // ->setMessage($ex->getMessage())
              ->setMessage('Result Retrieved')
            ->toApiResponse();
        }
        else{
            return $response
            // ->setData($result_array)
            ->setError()
            // ->setMessage($ex->getMessage())
            ->setMessage('Invalid Investor ID. Does not exists')
            ->toApiResponse();
        }
    
    }
  







    public function importInvestors(Excel $excel,Request $request,BaseHttpResponse $response)
    {
        if(!$request->hasFile('import_file')){
            // $response['status'] = false;
            // $response['message'] = 'Please upload excel file';
            // return response()->json($response,500);

            return $response
            ->setMessage('Please upload excel file.')
            ->setPreviousUrl(url()->previous())->toApiResponse();
        }
        try {
            $investorImport = new InvestorImport();
                // Initiate the import process
            Excel::import($investorImport, $request->file('import_file'));
            // Excel::import(new InvestorImport(), $request->file('import_file'));
            // Return success message
            return $response
            ->setMessage('Import started at background now...')
            ->setData(['import_id' => $investorImport->getImportId()])
            ->setPreviousUrl(url()->previous())->toApiResponse();
 
         } catch (\Exception $e) {
             // Log the error for debugging
             Log::error('Investor import failed: ' . $e->getMessage());
             return $response
                 ->setError()
                 ->setMessage('Failed to start import: ' . $e->getMessage())
                 ->setPreviousUrl(url()->previous())->toApiResponse();
         }

   
    }




    public function checkInvestorImportStatus(Request $request, BaseHttpResponse $response)
{
    $importId = $request->input('import_id');
    if (!$importId) {
        return $response
            ->setError()
            ->setMessage('Import ID is required.')
            ->toApiResponse();
    }

    // Fetch stats directly from cache using the provided importId
    $stats = Cache::get($importId, [
        'inserted' => 0,
        'updated' => 0,
        'rejected' => 0,
        'total' => 0,
        'processed' => 0,
    ]);

    // Check if import is complete
    $isComplete = $stats['processed'] >= $stats['total'];
    // Generate message similar to InvestorImport::getMessage
    $message = $isComplete
        ? "Import completed: {$stats['inserted']} inserted, {$stats['updated']} updated, {$stats['rejected']} rejected."
        : 'Import is still processing...';

    return $response
        ->setData([
            'total' => $stats['total'],
            'inserted' => $stats['inserted'],
            'updated' => $stats['updated'],
            'rejected' => $stats['rejected'],
            'processed' => $stats['processed'],
            'is_complete' => $isComplete,
           'message' => $message,
        ])
        ->setMessage($isComplete ? 'Import completed.' : 'Import in progress.')
        ->toApiResponse();
}




public function importProjects(Excel $excel,Request $request,BaseHttpResponse $response)
{
    if(!$request->hasFile('import_file')){
        // $response['status'] = false;
        // $response['message'] = 'Please upload excel file';
        // return response()->json($response,500);

        return $response
        ->setMessage('Please upload excel file.')
        ->setPreviousUrl(url()->previous())->toApiResponse();
    }
    try {
        $projectImport = new ProjectImport();
            // Initiate the import process
        Excel::import($projectImport, $request->file('import_file'));
        // Excel::import(new ProjectImport(), $request->file('import_file'));
        // Return success message
        return $response
        ->setMessage('Import started at background now...')
        ->setData(['import_id' => $projectImport->getImportId()])
        ->setPreviousUrl(url()->previous())->toApiResponse();

     } catch (\Exception $e) {
         // Log the error for debugging
         Log::error('Project import failed: ' . $e->getMessage());
         return $response
             ->setError()
             ->setMessage('Failed to start import: ' . $e->getMessage())
             ->setPreviousUrl(url()->previous())->toApiResponse();
     }


}




public function checkProjectImportStatus(Request $request, BaseHttpResponse $response)
{
    $importId = $request->input('import_id');
    if (!$importId) {
        return $response
            ->setError()
            ->setMessage('Import ID is required.')
            ->toApiResponse();
    }

    // Fetch stats directly from cache using the provided importId
    $stats = Cache::get($importId, [
        'inserted' => 0,
        'updated' => 0,
        'rejected' => 0,
        'total' => 0,
        'processed' => 0,
    ]);

    // Check if import is complete
    $isComplete = $stats['processed'] >= $stats['total'];
    // Generate message similar to InvestorImport::getMessage
    $message = $isComplete
        ? "Import completed: {$stats['inserted']} inserted, {$stats['updated']} updated, {$stats['rejected']} rejected."
        : 'Import is still processing...';

    return $response
        ->setData([
            'total' => $stats['total'],
            'inserted' => $stats['inserted'],
            'updated' => $stats['updated'],
            'rejected' => $stats['rejected'],
            'processed' => $stats['processed'],
            'is_complete' => $isComplete,
           'message' => $message,
        ])
        ->setMessage($isComplete ? 'Import completed.' : 'Import in progress.')
        ->toApiResponse();
}






public function postConsult(ConsultRequestApi $request, BaseHttpResponse $response,    PropertyInterface $propertyRepository,
ProjectInterface $projectRepository)
{
    try {
          
        $consultRepository = app(ConsultInterface::class);
        $consult = $consultRepository->getModel();

        $sendTo = null;
        $link = null;
        $subject = null;
       
        if($request->input('project_id')){
            $checkProj = Project::where('id',$request->input('project_id'))->first();
            if($checkProj == null){
                return $response
                ->setError()
                ->setMessage('Given Project ID Does Not Exists'); 
            }
            $request->merge(['project_id' => $request->input('project_id')]);
           
            $project = $projectRepository->findById($request->input('project_id'));
         
            if ($project) {
                $link = $project->url;
                $subject = $project->name;
            }
        }
     
      
        
        if($request->input('property_id')){
            $checkProp = Property::where('id',$request->input('property_id'))->first();
            if($checkProp == null){
                return $response
                ->setError()
                ->setMessage('Given Property ID Does Not Exists'); 
            }
            $request->merge(['property_id' => $request->input('property_id')]);
            $property = $propertyRepository->findById($request->input('property_id'), ['author']);
            if ($property && $property->author->email) {
                $sendTo = $property->author->email;
                $link = $property->url;
                $subject = $property->name;
            }
        }
         
        if($request->input('template_id')){
            $checkTemp = Template::where('id',$request->input('template_id'))->first();
            if($checkTemp == null){
                return $response
                ->setError()
                ->setMessage('Given Template ID Does Not Exists'); 
            }
            $request->merge(['template_id' => $request->input('template_id')]);
        }
        
        if($request->input('project_site_id')){
          
            $checkProjSite = ProjectSite::where('id',$request->input('project_site_id'))->first();
            if($checkProjSite == null){
                return $response
                ->setError()
                ->setMessage('Given Project Site ID Does Not Exists'); 
            }
            $request->merge(['project_site_id' => $request->input('project_site_id')]);
        }
    
        if($request->input('has_invested_before')){
            $request->merge(['has_invested_before' => $request->input('has_invested_before')]);
        }
        else{
            $request->merge(['has_invested_before' => 0]);
        }


        


        if($request->input('category_id')){
            $checkCat = Category::where('id',$request->input('category_id'))->first();
            if($checkCat == null){
                return $response
                ->setError()
                ->setMessage('Given Category ID Does Not Exists'); 
            }
            $request->merge(['category_id' => $request->input('category_id')]);
        }


      
        if($request->input('is_brochure')){
            $request->merge(['is_brochure' => (int)$request->input('is_brochure')]);     
        }
        else{
            $request->merge(['is_brochure' => 0]);
        }

           

        if($request->input('is_floor_plan')){
            $request->merge(['is_floor_plan' => (int)$request->input('is_floor_plan')]);
        }
        else{
            $request->merge(['is_floor_plan' => 0]);
        }

       
        if($request->input('is_brochure')){
               if($request->input('project_id')){
                    $adminEmail= setting('admin_email', setting('email_from_address', config('mail.from.address')));
                    if($adminEmail){
                        try {
                            \Mail::html("
                                <h1>Request For Brochure From Project {$checkProj->name},</h1>
                                <p>Name: <strong>{$request->name}</strong>.</p><br/>
                                <p>Email: <strong>{$request->email}</strong>.</p><br/>
                                <p>Phone: <strong>{$request->phone}</strong>.</p><br/>
                            ", function ($message) use ($adminEmail, $checkProj) {
                                $message->to($adminEmail)
                                        ->subject("Brochure Request for {$checkProj->name}")
                                        ->from(
                                            setting('email_from_address', config('mail.from.address')),
                                            setting('email_from_name', config('app.name'))
                                        );
                            });
                           
                        } catch (\Exception $e) {
                          
                            dd($e->getMessage());
                            info('Failed to send brochure email: ' . $e->getMessage());
                            // Log but don't stop execution
                        }
                    }
                    // $brochureLink = null;
                    // $brochureAbsolutePath = null;
                    // $propBrouchers = $checkProj->brochure;
                    // if(!empty($propBrouchers)){
                    //     $storagePath = public_path('storage');
                    //         // Filter existing files only, then map to URLs
                    //     foreach ($propBrouchers as $relativePath) {
                    //         $relativePath = trim($relativePath);
                    //         if (empty($relativePath)) continue;
                                    
                    //         $fullPath = $storagePath . '/' . ltrim($relativePath, '/');
                    //         if (file_exists($fullPath)) {
                    //             $brochureAbsolutePath = $fullPath;
                    //             break; // Use first existing file
                    //         }
                    //     }
                    // }
                   
                    //  if ($brochureAbsolutePath) {
                       
                    //     $rawPhone = $request->input('phone');
                    //     $Phone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                    //     $updatedPhone = trim($Phone); // Just in case
                    //     $rawEmail = trim($request->input('email'));
                    //     $userEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
                    //     $updatedWhatsApp = $updatedPhone;

                          
                    //     if($userEmail){
                    //         try {
                    //             \Mail::html("
                    //                 <h1>Hello,</h1>
                    //                 <p>Thank you for your interest in <strong>{$checkProj->name}</strong>.</p>
                    //                 <p>Please find the brochure attached to this email.</p>
                    //                 <p>Best regards,<br/>" . htmlspecialchars(setting('email_from_name', config('app.name'))) . "</p>
                    //             ", function ($message) use ($userEmail, $brochureAbsolutePath, $checkProj) {
                    //                 $message->to($userEmail)
                    //                         ->subject("Brochure for {$checkProj->name}")
                    //                         ->from(
                    //                             setting('email_from_address', config('mail.from.address')),
                    //                             setting('email_from_name', config('app.name'))
                    //                         )
                    //                         ->attach($brochureAbsolutePath, [
                    //                             'as' => 'Brochure-' . basename($brochureAbsolutePath),
                    //                             'mime' => mime_content_type($brochureAbsolutePath),
                    //                         ]);
                    //             });
                               
                    //         } catch (\Exception $e) {
                              
                    //             dd($e->getMessage());
                              
                    //             info('Failed to send brochure email: ' . $e->getMessage());
                    //             // Log but don't stop execution
                    //         }
                    //     }
                    // }
            }
        }




   
        if ($request->input('is_floor_plan')) {
            if ($request->input('project_id')) {
                    $adminEmail= setting('admin_email', setting('email_from_address', config('mail.from.address')));
                 
                    if($adminEmail){
                        try {
                            \Mail::html("
                                <h1>Request For Floor Plan From Project {$checkProj->name},</h1>
                                <p>Name: <strong>{$request->name}</strong>.</p><br/>
                                <p>Email: <strong>{$request->email}</strong>.</p><br/>
                                <p>Phone: <strong>{$request->phone}</strong>.</p><br/>
                            ", function ($message) use ($adminEmail, $checkProj) {
                                $message->to($adminEmail)
                                        ->subject("Floor Plan Request for {$checkProj->name}")
                                        ->from(
                                            setting('email_from_address', config('mail.from.address')),
                                            setting('email_from_name', config('app.name'))
                                        );
                            });
                           
                        } catch (\Exception $e) {
                          
                            dd($e->getMessage());
                            info('Failed to send brochure email: ' . $e->getMessage());
                            // Log but don't stop execution
                        }
                    }


                    // $getProjectFloorPlans = ProjectFloorPlan::where('project_id', $checkProj->id)->get();
                    // // Filter only those with valid floor_plan_url
                    // $validFloorPlans = $getProjectFloorPlans->filter(function ($item) {
                    //     return !empty(trim($item->floor_plan_url));
                    // });
                
                    // if ($validFloorPlans->isEmpty()) {
                    //     info("No valid floor plans found for project ID: {$checkProj->id}");
                    // } 
                    // else {
                    //     $rawEmail = trim($request->input('email'));
                    //     $userEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL);
                    
                    //     if ($userEmail) {
                    //         try {
                    //             // We'll pick the first valid floor plan (you can extend to multiple later)
                    //             $plan = $validFloorPlans->first();
                    //             $url = trim($plan->floor_plan_url);
                            
                    //             $attachmentPath = null;
                    //             $attachmentName = null;
                    //             $attachmentMime = null;
                            
                    //             if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
                    //                 // 🔽 EXTERNAL: Download from URL
                    //                 $fileName = basename(parse_url($url, PHP_URL_PATH));
                    //                 if (empty($fileName)) {
                    //                     $fileName = "floor-plan-{$plan->id}.jpg";
                    //                 }
                    //                 $fileName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $fileName);
                                
                    //                 $tempFilePath = sys_get_temp_dir() . '/' . $fileName;
                    //                 $imageContent = @file_get_contents($url);
                                
                    //                 if ($imageContent === false) {
                    //                     info("Failed to download floor plan from URL: {$url}");
                    //                     return $response
                    //                         ->setError()
                    //                         ->setMessage('Could not download floor plan from the provided link.');
                    //                 }
                                
                    //                 if (file_put_contents($tempFilePath, $imageContent) === false) {
                    //                     info("Failed to save downloaded floor plan: {$tempFilePath}");
                    //                     return $response
                    //                         ->setError()
                    //                         ->setMessage('Could not save downloaded floor plan.');
                    //                 }
                                
                    //                 $attachmentPath = $tempFilePath;
                    //                 $attachmentName = $fileName;
                    //                 $attachmentMime = $this->guessMimeType($tempFilePath) ?? 'application/octet-stream';
                                
                    //                 // Flag to clean up temp file after email send
                    //                 $cleanupTempFile = true;
                    //             } else {
                    //                 // 📁 INTERNAL: Local asset path (e.g. service/image.png)
                    //                 $storagePath = public_path('storage');
                    //                 $cleanPath = ltrim($url, '/'); // Remove leading slash
                    //                 $fullLocalPath = $storagePath . '/' . $cleanPath;
                                
                    //                 if (!file_exists($fullLocalPath)) {
                    //                     info("Local floor plan file not found: {$fullLocalPath}");
                    //                     return $response
                    //                         ->setError()
                    //                         ->setMessage('Requested floor plan is not available locally.');
                    //                 }
                                
                    //                 $attachmentPath = $fullLocalPath;
                    //                 $attachmentName = basename($cleanPath);
                    //                 $attachmentMime = mime_content_type($fullLocalPath) ?: 'application/octet-stream';
                                
                    //                 $cleanupTempFile = false; // No cleanup needed for local files
                    //             }
                            
                    //             // ✉️ Send Email with Attachment
                    //             \Mail::html("
                    //                 <h1>Hello,</h1>
                    //                 <p>Thank you for your interest in <strong>{$checkProj->name}</strong>.</p>
                    //                 <p>Please find the requested floor plan attached.</p>
                    //                 <p>Best regards,<br/>" . htmlspecialchars(setting('email_from_name', config('app.name'))) . "</p>
                    //             ", function ($message) use ($userEmail, $attachmentPath, $attachmentName, $attachmentMime, $checkProj) {
                    //                 $message->to($userEmail)
                    //                         ->subject("Floor Plan: {$checkProj->name}")
                    //                         ->from(
                    //                             setting('email_from_address', config('mail.from.address')),
                    //                             setting('email_from_name', config('app.name'))
                    //                         )
                    //                         ->attach($attachmentPath, [
                    //                             'as' => $attachmentName,
                    //                             'mime' => $attachmentMime,
                    //                         ]);
                    //             });
                            
                                  
                    //             // 🔧 Cleanup: Only delete temp file if it was downloaded
                    //             if (isset($cleanupTempFile) && $cleanupTempFile) {
                    //                 @unlink($attachmentPath);
                    //             }
                            
                    //         } catch (\Exception $e) {
                    //             info('Failed to send floor plan email: ' . $e->getMessage());
                    //             return $response
                    //                 ->setError()
                    //                 ->setMessage('Failed to process or send floor plan. '.$e->getMessage());
                    //         }
                    //     }
                    // }
            }
        }
      
        $consult->fill($request->input());
        
      
     
        if(!$request->input('is_brochure') && !$request->input('is_floor_plan')){
           
            $rawPhone = $consult->phone;
            $consultPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
            $consultPhone = trim($consultPhone); // Just in case
            $rawEmail = trim($consult->email);
            $consultEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
            $consultWhatsApp = $consultPhone;
         
            EmailHandler::setModule(REAL_ESTATE_MODULE_SCREEN_NAME)
                ->setVariableValues([
                    'consult_name'    => $consult->name ?? 'N/A',
                    'consult_email'   => $consultEmail ?? 'N/A',
                    'consult_phone'   => $consultPhone ?? 'N/A',
                    'consult_content' => $consult->content ?? 'N/A',
                    'consult_link'    => $link ?? 'N/A',
                    'consult_subject' => $subject ?? 'N/A',
                ])
                ->sendUsingTemplate('notice', $sendTo);
        }
 
    
        $CONSULT = $consultRepository->createOrUpdate($consult);
        
        $getConsult = Consult::where('id',$CONSULT->id)->first();

        if($request->input('is_brochure')){
            $checkConsultEmail = ConsultEmail::where('consult_id',$getConsult->id)->where('email',$request->input('email'))
                                ->where('is_brochure',1)->first();
            if(!$checkConsultEmail){
                $newConsultEmail = new ConsultEmail;
                $newConsultEmail->consult_id = $CONSULT->id;
                $newConsultEmail->email = $request->input('email');
                $newConsultEmail->is_brochure = 1;
                $newConsultEmail->save();
            }
        }
        else if($request->input('is_floor_plan')){
            $checkConsultEmail = ConsultEmail::where('consult_id',$getConsult->id)->where('email',$request->input('email'))
                                ->where('is_floor_plan',1)->first();
            if(!$checkConsultEmail){
                $newConsultEmail = new ConsultEmail;
                $newConsultEmail->consult_id = $CONSULT->id;
                $newConsultEmail->email = $request->input('email');
                $newConsultEmail->is_floor_plan = 1;
                $newConsultEmail->save();
            }
        }

        $mapped = $this->mapLead($consult);
        $mapped['COMMENTS'] .= "\n\nInternal Lead ID: " . $consult->id;
        // dd($mapped);
        $this->pushToBitrix($mapped);

     
        return $response->setMessage('Lead Send Successfully');
    } catch (Exception $ex) {
        info($ex->getMessage());
        return $response
            ->setError()
            ->setMessage(trans('plugins/real-estate::consult.email.failed'));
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



protected function mapLead($lead)
{
    if($lead->property){
        $leadProperty = $lead->property;
        $propertyReference = $leadProperty->Property_Ref_No;
    }
    else{
        $propertyReference ='No Ref'; 
    }
 
    return [
        'TITLE' => 'Lead from Portal - ' . ($propertyReference),
        'NAME' => $lead->name ?? 'Unknown',
        'PHONE' => [
            ['VALUE' => $lead->phone ?? '', 'VALUE_TYPE' => 'MOBILE']
        ],
        'EMAIL' => [
            ['VALUE' => $lead->email ?? '', 'VALUE_TYPE' => 'WORK']
        ],
        'COMMENTS' => $lead->content ?? '',
        'SOURCE_ID' => 'WEB',
    ];
}





protected function pushToBitrix(array $fields)
{
    $response = Http::post(env('BITRIX_WEBHOOK_URL'), [
        'fields' => $fields,
    ]);
    if (!$response->successful()) {
        Log::error('Failed to push lead to Bitrix: ' . $response->body());
    }
}







public function getTestmonials(Request $request, BaseHttpResponse $response)
{

    $testmonials = array();
    $result_testmonials = array();

    $getData = Agent::orderBy('id','DESC')->paginate(20);

    if(!$getData->isEmpty()){
        foreach ( $getData as $key => $value) {
            $rawPhone = $value->phone;
            $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
            $agentPhone = trim($agentPhone); // Just in case
            $rawEmail = trim($value->email);
            $agentEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
            $agentWhatsApp = $agentPhone;

            $testmonials[] = [
                'id' => $value->id,
                'name' => $value->name,
                'title' => $value->title,
                'phone' => $agentPhone,
                'email' => $agentEmail,
                'whats_app' => $agentWhatsApp,
                'pic' =>  get_image_url($value->profile_image),
            ];   
        }
    }

    $responseData = [
        'testmonials' => $testmonials,
        'pagination' => [
            'total' => $getData->total(),
            'per_page' => $getData->perPage(),
            'current_page' => $getData->currentPage(),
            'last_page' => $getData->lastPage(),
            'from' => $getData->firstItem(),
            'to' => $getData->lastItem(),
            'links' => [
                'first' => $getData->url(1),
                'last' => $getData->url($getData->lastPage()),
                'prev' => $getData->previousPageUrl(),
                'next' => $getData->nextPageUrl(),
            ],
        ],
    ];
    return $response
    ->setData($responseData)
    ->toApiResponse();
}






public function getTestmonialsData(Request $request, BaseHttpResponse $response)
{

    $testmonials = array();
    $result_testmonials = array();

    $getData = Testimonial::orderBy('id','DESC')->paginate(20);

    if(!$getData->isEmpty()){
        foreach ( $getData as $key => $value) {
            $testmonials[] = [
                'id' => $value->id,
                'name' => $value->name,
                'pic' => get_object_image($value->picture),
                'review_date' => $value->review_date,
                'rating' => $value->rating,
                'review' => $value->review,
            ];   
        }
    }

    $responseData = [
        'testmonials' => $testmonials,
        'pagination' => [
            'total' => $getData->total(),
            'per_page' => $getData->perPage(),
            'current_page' => $getData->currentPage(),
            'last_page' => $getData->lastPage(),
            'from' => $getData->firstItem(),
            'to' => $getData->lastItem(),
            'links' => [
                'first' => $getData->url(1),
                'last' => $getData->url($getData->lastPage()),
                'prev' => $getData->previousPageUrl(),
                'next' => $getData->nextPageUrl(),
            ],
        ],
    ];
    return $response
    ->setData($responseData)
    ->toApiResponse();
}





public function getCommunities(Request $request, BaseHttpResponse $response)
{

    $result_array = array();
    $communitiesArray = array();
    $slugDat = null;
    
   

    // Manual pagination
    $page = request()->get('page', 1);
    $perPage = 12;



    $subQuery = DB::table('re_dubai_locations as dl')
    ->select(
        'dl.*',
    
        DB::raw('(
            SELECT COUNT(DISTINCT p.id)
            FROM re_projects as p
            WHERE p.status = "selling"
              AND p.dubai_location_id = dl.id
        ) as projects_count'),
        
     
        DB::raw('(
            SELECT COUNT(DISTINCT i.id)
            FROM re_investors as i
            JOIN re_projects as p ON i.id = p.investor_id
            WHERE p.dubai_location_id = dl.id
        ) as developers_count'),
    
    )
    ->whereNotNull('dl.content')
    ->whereNotNull('dl.banner_image');


$LocationsRaw = DB::table(DB::raw("({$subQuery->toSql()}) as sub"))
    ->mergeBindings($subQuery)
    ->orderBy('projects_count', 'desc')
    ->orderBy('id', 'desc')
    ->skip(($page - 1) * $perPage)
    ->take($perPage)
    ->get();

// Total count of filtered locations
$totalCount = DB::table('re_dubai_locations as dl')
    ->whereNotNull('dl.content')
    ->whereNotNull('dl.banner_image')
    ->count();

$communities = new LengthAwarePaginator(
    $LocationsRaw, 
    $totalCount, 
    $perPage, 
    $page, 
    ['path' => request()->url(), 'query' => request()->query()]
);

 
    if(!$communities->isEmpty()){
        foreach ($communities as $key => $comm) {
            if($comm->banner_image){
                 $CommImageNew = get_image_url($comm->banner_image_updated);
                    if($CommImageNew != null){
                        $CommImage = $CommImageNew;
                    }
                    else{
                         $CommImage = get_image_url($comm->banner_image);
                    }
            }
            else{
                $CommImage = get_image_url('community_image2.jpeg');  
            }
           
            $checkSlug = Slug::where('reference_id',$comm->id)->where('prefix','communities')->first();
            if($checkSlug){
                $slugDat= $checkSlug->key;
            }
            else{
                continue;
            }

         
            // $slugDat = optional($comm->slug)->key; // safe access to the key
            $communitiesArray[] = [
                'id' => $comm->id,
                'slug' => $slugDat,
                'image' => $CommImage,
                // 'image' => get_image_url($comm->banner_image),
                'community' => $comm->community,
                // 'sub_community' => $comm->sub_community,
                'lat' => $comm->lat,
                'lng' => $comm->long,
                'location' => $comm->location,
                'projects' => $comm->projects_count,
                'developers' => $comm->developers_count,
            ];
        }
         $result_array = [
                'communities' => $communitiesArray,
                'pagination' => [
                    'total' => $communities->total(),
                    'per_page' => $communities->perPage(),
                    'current_page' => $communities->currentPage(),
                    'last_page' => $communities->lastPage(),
                    'from' => $communities->firstItem(),
                    'to' => $communities->lastItem(),
                    'links' => [
                        'first' => $communities->url(1),
                        'last' => $communities->url($communities->lastPage()),
                        'prev' => $communities->previousPageUrl(),
                        'next' => $communities->nextPageUrl(),
                    ],
                ],
            ];

    }


    return $response
    ->setData($result_array)
    // ->setError()
    // ->setMessage($ex->getMessage())
      // ->setMessage('Results Retrieved')
    ->toApiResponse();


}
































































public function getCommunitiesList(Request $request, BaseHttpResponse $response)
{

    $result_array = array();
    $communitiesArray = array();
    $slugDat = null;
 


    $subQuery = DB::table('re_dubai_locations as dl')
    ->select(
        'dl.*',
        // Count projects with status = "selling" and matching dubai_location_id
        DB::raw('(
            SELECT COUNT(DISTINCT p.id)
            FROM re_projects as p
            WHERE p.status = "selling"
              AND p.dubai_location_id = dl.id
        ) as projects_count'),
        
        // Count all distinct developers (investors) for the location
        DB::raw('(
            SELECT COUNT(DISTINCT i.id)
            FROM re_investors as i
            JOIN re_projects as p ON i.id = p.investor_id
            WHERE p.dubai_location_id = dl.id
        ) as developers_count'),
        // DB::raw('(
        //     SELECT COUNT(DISTINCT p.investor_id)
        //     FROM re_projects as p
        //     WHERE p.dubai_location_id = dl.id
        //       AND p.investor_id IS NOT NULL
        // ) as developers_count')
    )
    ->whereNotNull('dl.content')
    ->whereNotNull('dl.banner_image');


$communities = DB::table(DB::raw("({$subQuery->toSql()}) as sub"))
    ->mergeBindings($subQuery)
    ->orderBy('projects_count', 'desc')
    ->orderBy('id', 'desc')
    ->get();


  

 
    if(!$communities->isEmpty()){
        foreach ($communities as $key => $comm) {
            if($comm->banner_image){
                 $CommImageNew = get_image_url($comm->banner_image_updated);
                    if($CommImageNew != null){
                        $CommImage = $CommImageNew;
                    }
                    else{
                         $CommImage = get_image_url($comm->banner_image);
                    }
            }
            else{
                $CommImage = get_image_url('community_image2.jpeg');  
            }
           
            $checkSlug = Slug::where('reference_id',$comm->id)->where('prefix','communities')->first();
            if($checkSlug){
                $slugDat= $checkSlug->key;
            }
            else{
                continue;
            }

         
            // $slugDat = optional($comm->slug)->key; // safe access to the key
            $communitiesArray[] = [
                'id' => $comm->id,
                'community' => $comm->community,
            ];
        }
    

    }


    return $response
    ->setData($communitiesArray)
    // ->setError()
    // ->setMessage($ex->getMessage())
      // ->setMessage('Results Retrieved')
    ->toApiResponse();


}


public function getCommunityDetail(Request $request, BaseHttpResponse $response)
{

    $search_data = array();
    $dubai_location_id = $request->dubai_location_id;
    $search_text = $request->search_text;
    $property_type_id = $request->property_type_id;
    $min_price = $request->min_price;
    $max_price = $request->max_price;
    $number_bedrooms = $request->number_bedrooms;
    $order_by = $request->order_by;
    $sort_by_price = $request->sort_by_price;
    $developerSlug = $request->developer_slug;
    
    
     if (!$request->dubai_location_id) {
        abort(404);
     }
    $search_data = [
        'dubai_location_id' => $dubai_location_id,
        'text' => $search_text,
        'property_type_id' => $property_type_id,
        'min_price' => $min_price,
        'max_price' => $max_price,
        'number_bedrooms' => $number_bedrooms,
        'order_by' => $order_by,
        'sort_by_price' => $sort_by_price,
    ];  

    // Get pagination parameters
    $perPage = request()->get('per_page', 12);
    $page = request()->get('page', 1);
    $result_array = array();
 
    $community = DubaiLocations::where('id',$dubai_location_id)->first();
    if($community == null){
        return $response
        ->setData($result_array)
        ->setMessage('Given Community With ID Does Not Exists!!!')
        ->toApiResponse();
    }

    $checkSlug = Slug::where('reference_id',$dubai_location_id)->where('reference_type','Botble\RealEstate\Models\DubaiLocations')
    ->where('prefix','communities')->first();
    if (!$checkSlug) {
        // abort(404);
        $CHECK = Slug::where('key',Str::slug($community->community))->first();
        if($CHECK){
             $slugDat = $CHECK->key;
        }
        else{
            $newSlug = new Slug;
            $newSlug->key = Str::slug($community->community);
            $newSlug->reference_id = $community->id;
            $newSlug->reference_type = 'Botble\RealEstate\Models\DubaiLocations';
            $newSlug->prefix = 'communities';
            $newSlug->created_at = Carbon::now();
            $newSlug->save();
            $slugDat = $newSlug->key;
        }

       
    }

  
  
    // $community =  DubaiLocations::where('id',$checkSlug->reference_id)->first();
    // if (!$community) {
    //     abort(404);
    // }
    // if($community->content == null){
    //     return $response
    //     ->setData($result_array)
    //     ->setMessage('Given Community Has Its Content Null!!!')
    //     ->toApiResponse();
    // }
    if($community->property != null){
        return $response
        ->setData($result_array)
        ->setMessage('Given Community Has Its Property Not Null!!!')
        ->toApiResponse();
    }
  
    if($community->subcommunity != null){
        return $response
        ->setData($result_array)
        ->setMessage('Given Community Has Its SubCommunity Not Null!!!')
        ->toApiResponse();
    }


    if($community){
            // if($community->banner_image){
            //     $CommunityImage = get_image_url($community->banner_image);
            // }
            // else{
            //     $CommunityImage = get_image_url('community_image2.jpeg');  
            // }

            // // Paginate developers
            // $paginator = $community->developers()
            // ->select('re_investors.id', 're_investors.name', 're_investors.developer_logo', 're_investors.banner_image', 're_investors.banner_image_updated')
            // ->whereNotNull('re_investors.banner_image')->whereNotNull('re_investors.description')
            // ->whereHas('slug', function ($query) {
            //     $query->where('reference_type', 'Botble\RealEstate\Models\Investor')
            //           ->where('prefix', 'investors');
            // })
            // ->with(['slug' => function ($query) {
            //     $query->where('reference_type', 'Botble\RealEstate\Models\Investor')
            //           ->where('prefix', 'investors');
            // }])
            //    ->withCount([
            //     'projects as projects_count' => function ($query) {
            //         $query->where('status', 'selling'); // Only count projects with status = 1
            //     }])
            // ->distinct()
            // ->paginate($perPage, ['*'], 'page', $page);

            //  // Get list of developers for this community using relationship
            // // Map developers
            // $developers = $paginator->getCollection()->map(function ($dev) {
            //     if ($dev->banner_image) {
            //         $defaultBannerImageNew = get_image_url($dev->banner_image_updated);
            //         $defaultBannerImage = $defaultBannerImageNew ?: get_image_url($dev->banner_image);
            //     } else {
            //         $defaultBannerImage = get_image_url('developer-banners/placeholder.png');
            //     }
            //     $devSlug = $dev->slug;
            //     if($devSlug){
            //         $Slug = $devSlug->key;
            //     }
            //     else{
            //         $Slug = null;
            //     }


            //     if($dev->description){
            //         // $shortDescription = $this->limitWordsWithTags($forDev->description, 50);
            //         $descriptionWords = str_word_count(strip_tags($dev->description), 1);
            //         $shortDescription = implode(' ', array_slice($descriptionWords, 0, 500));
            //         if (count($descriptionWords) > 500) {
            //             $shortDescription .= '...';
            //         }
            //     }
            //     else{
            //         $shortDescription = null;
            //     }
              

            //     return [
            //         'id' => $dev->id,
            //         'name' => $dev->name,
            //         'slug' => $Slug,
            //         'logo' => $dev->developer_logo ? get_image_url($dev->developer_logo) : null,
            //         'banner_image' => $defaultBannerImage,
            //         'projects' => $dev->projects_count,
            //         'description' => $shortDescription
            //     ];
            // });

            // $paginator->setCollection($developers);
            // $pagination = [
            //     'total' => $paginator->total(),
            //     'per_page' => $paginator->perPage(),
            //     'current_page' => $paginator->currentPage(),
            //     'last_page' => $paginator->lastPage(),
            //     'from' => $paginator->firstItem(),
            //     'to' => $paginator->lastItem(),
            //     'links' => [
            //         'first' => $paginator->url(1),
            //         'last' => $paginator->url($paginator->lastPage()),
            //         'prev' => $paginator->previousPageUrl(),
            //         'next' => $paginator->nextPageUrl(),
            //     ],
            // ];


            
        if($community->qr_code){
            $storagePath = public_path('storage');
            $fullPath = $storagePath . '/' . trim($community->qr_code, '/');
            if (file_exists($fullPath)) {
                $communityQRCode = get_image_url($community->qr_code);
            }
            else{
                $communityQRCode = null;
            }
        }
        else{
             $communityQRCode = null;
        }


            $featuredDevelopersData = array();
            $getFeaturedDevelopers = Investor::select('re_investors.*')
            // ->where('is_featured', 1)
            ->where('status', 'published')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get();
            if(!$getFeaturedDevelopers->isEmpty()){
                foreach ($getFeaturedDevelopers as $key => $getFeaturedDeveloper) {
                    if($getFeaturedDeveloper->developer_logo){
                            $defaultLogoImage = get_image_url($getFeaturedDeveloper->developer_logo);
                            $logo = str_replace(['\\"', '"'], '', $defaultLogoImage);
                            $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);
                            // $DefaultImage = asset('storage/' . $forDev->developer_logo);
                            // $logo = str_replace(['\\"', '"'], '', $DefaultImage);
                            // $logo = str_replace(['\\"', '\\\\', '\\'], '', $logo);

                    }
                    else{
                        $getFeaturedDeveloperImage = get_image_url('community_image2.jpeg');  
                    }
                
                    $checkSlug = Slug::where('reference_id',$getFeaturedDeveloper->id)->where('prefix','investors')->first();
                    if($checkSlug){
                        $slugDatDeveloper= $checkSlug->key;
                    }
                    else{
                        continue;
                    }

                   $featuredDevelopersData[] = [
                        'id' => $getFeaturedDeveloper->id,
                        'slug' => $slugDatDeveloper,
                        'logo' => $logo,
                   ];
                }
            }



        // Step 1: Find the user with most reviews and highest average rating
        $topUser = DB::table('re_reviews')
            ->select('name', 'designation', DB::raw('COUNT(*) as review_count, AVG(rating) as avg_rating'))
            ->groupBy('name', 'designation')
            ->orderByDesc('review_count')
            ->orderByDesc('avg_rating')
            ->first();
        if (!$topUser) {
            $topReviewData = [];
        }
        else{
            // Step 2: Get the best review (highest rating) from that user
            $topReview = DB::table('re_reviews')
                ->where('name', $topUser->name)
                ->orderByDesc('rating')
                ->first();
            $topReviewData[] =[
                'review'       => $topReview->review,
                'rating'       => (float) $topReview->rating,
                'name'         => $topReview->name,
                'designation'  => $topReview->designation ?? 'Apartments in Dubai',
            ];
        }



        $featuredCommunitiesData = array();
        $getFeaturedCommunities = DubaiLocations::select('re_dubai_locations.*')
        ->where('is_featured', 1)
        ->whereIn('id', function($q) {
            $q->selectRaw('MAX(id)')
              ->from('re_dubai_locations')
              ->where('is_featured', 1)
              ->groupBy('community');
        })
        ->orderBy('id', 'DESC')
        ->limit(3)
        ->get();
         if(!$getFeaturedCommunities->isEmpty()){
            foreach ($getFeaturedCommunities as $key => $getFeaturedCommunity) {
                if($getFeaturedCommunity->banner_image){
                     $getFeaturedCommunityImageNew = get_image_url($getFeaturedCommunity->banner_image_updated);
                        if($getFeaturedCommunityImageNew != null){
                            $getFeaturedCommunityImage = $getFeaturedCommunityImageNew;
                        }
                        else{
                             $getFeaturedCommunityImage = get_image_url($getFeaturedCommunity->banner_image);
                        }
                }
                else{
                    $getFeaturedCommunityImage = get_image_url('community_image2.jpeg');  
                }
            
                $checkSlug = Slug::where('reference_id',$getFeaturedCommunity->id)->where('prefix','communities')->first();
                if($checkSlug){
                    $slugDatCommunity= $checkSlug->key;
                }
                else{
                    continue;
                }

               $featuredCommunitiesData[] = [
                    'id' => $getFeaturedCommunity->id,
                    'slug' => $slugDatCommunity,
                    'name' => $getFeaturedCommunity->community,
                    'image' => $getFeaturedCommunityImage,
               ];
            }
        }


        $areaProjectSection = array();
        $areaProjects = array();
        // $totalAreaProperties = Project::where('status','selling')->where('dubai_location_id',$community->id)->count();
        // $getAreaProperties = Project::where('status','selling')->where('dubai_location_id',$community->id)->orderBy('id','DESC')->paginate(9);

        $query = Project::where('status','selling')->where('dubai_location_id',$community->id); // Initial condition
        
        if (!empty($search_text)) {
            $query->where(function ($q) use ($search_text) {
                // 1. Match in property title
                $q->where('name', 'LIKE', '%' . $search_text . '%');
            
                // 2. Match in redubailocation.community via LEFT JOIN
                $q->orWhereHas('dubai_location', function ($locQuery) use ($search_text) {
                    $locQuery->where('community', 'LIKE', '%' . $search_text . '%');
                });

                $q->orWhereHas('investor', function ($invQuery) use ($search_text) {
                    $invQuery->where('name', 'LIKE', '%' . $search_text . '%');
                });
            });
        }
         // Property Type
        if (!empty($property_type_id)) {
            $query->where('category_id', $property_type_id);
        }
        // Price Range
        if (!empty($min_price)) {
            $query->where('price_from', '>=', $min_price);
        }
        if (!empty($max_price)) {
            $query->where('price_from', '<=', $max_price);
        }

        // Bedrooms
        if (!empty($number_bedrooms)) {
            $query->where('number_bedroom','>=', $number_bedrooms);
        }

         if(!empty($order_by)){
            if($order_by == 1){  // ASCENDING
                $query->orderBy('created_at', 'desc');
            }
            else if($order_by == 2){ // DESCENDING
                $query->orderBy('created_at', 'asc');
            }
            else{
               $query->orderBy('created_at', 'desc');
            }
        }
        else{
            $query->orderBy('created_at', 'desc');
        }
        

        if(!empty($sort_by_price)){
            if($sort_by_price == 1){  // ASCENDING
                $query->orderBy('price_from', 'asc');
            }
            else if($sort_by_price == 2){ // DESCENDING
                $query->orderBy('price_from', 'desc');
            }
            else{
               $query->orderBy('price_from', 'asc');
            }
        }
        else{
            $query->orderBy('price_from', 'asc');
        }
        $totalAreaProperties = $query->count();
        $getAreaProperties = $query->paginate(9)->appends($search_data);
        // $getRentProperties = Property::where('moderation_status','approved')->whereIn('purpose',['Rent','rent'])->orderBy('id','DESC')->limit(3)->get();
        if(!$getAreaProperties->isEmpty()){
            foreach ($getAreaProperties as $key => $top) {
               $agentData = array();
                $categoriesData = array();
                $checkSlug = Slug::where('reference_id',$top->id)->where('reference_type','Botble\RealEstate\Models\Project')->first();
                if($checkSlug){
                    $slugDat = $checkSlug->key;
                }
                else
                {
                    $CHECK = Slug::where('key',Str::slug($top->name))->first();
                    if($CHECK){
                         $slugDat = $CHECK->key;
                    }
                    else{
                         $newSlug = new Slug;
                        $newSlug->key = Str::slug($top->name);
                        $newSlug->reference_id = $top->id;
                        $newSlug->reference_type = 'Botble\RealEstate\Models\Project';
                        $newSlug->prefix = 'projects';
                        $newSlug->created_at = Carbon::now();
                        $newSlug->save();
                        $slugDat = $newSlug->key;
                    }

                   
                }

                $dubaiLocationLat = null;
                $dubaiLocationLng = null;
               
                if($top->location && $top->lat && $top->long){
                    $dubaiLocation= $top->location; 
                    $dubaiLocationLat = $top->lat;
                    $dubaiLocationLng = $top->long;
                }
                else if($top->dubai_location){
                    $getDubaiLocation = $top->dubai_location;
                    if($getDubaiLocation->lat && $getDubaiLocation->long){
                        $dubaiLocation=$getDubaiLocation->community;
                        $dubaiLocationLat = $getDubaiLocation->lat;
                        $dubaiLocationLng = $getDubaiLocation->long;
                    }
                    else{
                        $dubaiLocation = null;
                    }
                }
                else{
                    $dubaiLocation = null;
                }

                if($top->investor){
                    $getDeveloper = $top->investor;
                    $developerName=$getDeveloper->name;
                }
                else{
                    $developerName= null;
                }

                if($top->agent){
                    $valueAgent = $top->agent;
               
                    if($valueAgent->phone && $valueAgent->profile_image){
                        // $agentPhone = $valueAgent->phone;
                        $agentImage = get_object_image($valueAgent->profile_image);


                        $rawPhone = $valueAgent->phone;
                        $agentPhone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
                        $agentPhone = trim($agentPhone); // Just in case
                        $agentWhatsApp = $agentPhone;
                        $agentData = [
                            'image' => $agentImage,
                            'phone' => $agentPhone,
                            'whatsApp' => $agentWhatsApp,
                        ];
                    }
                    else{
                        $agentData = [];
                    }    
                }
                else{
                    $agentData = [];
                }

                $projectCategoryIDs = array();
                $categoriesData = array();
                $getProjectCategories = ProjectCategories::where('project_id',$top->id)->get();
                if(!$getProjectCategories->isEmpty()){
                    foreach ($getProjectCategories as $key => $value2) {
                        $projectCategoryIDs[] = $value2->category_id;
                    }
                }
                $projectCategoryIDs[] = $top->category_id;
                $projectCategoryIDs = array_unique($projectCategoryIDs);
                $getCategories = Category::whereIn('id',$projectCategoryIDs)->where('status','published')->get();
                if(!$getCategories->isEmpty()){
                    foreach ($getCategories as $key => $value3) {
                        $categoriesData[] = $value3->name;
                    }
                }

                $multiProjectImages = array();
                $projImages = $top->images;
              

                if (!empty($projImages)) {
                    $storagePath = public_path('storage');       
                    $imagesArray = is_string($projImages) ? json_decode($projImages, true) : $projImages; 
                    if(is_array($imagesArray)){
                        $multiProjectImages = array_map(function ($relativePath) {
                            return get_image_url($relativePath);
                        }, array_filter($imagesArray, function ($relativePath) use ($storagePath) {
                            $relativePath = trim($relativePath);
                            if (empty($relativePath)) return false;
                            $fullPath = $storagePath . '/' . trim($relativePath, '/');
                            return file_exists($fullPath);
                        }));
                    } 
                } else {
                    $multiProjectImages = [];
                }

                if($dubaiLocationLat == null){
                    $dubaiLocationLat = $top->lat;
                }
                if($dubaiLocationLng == null){
                    $dubaiLocationLng = $top->long;
                }
                $areaProjects[] = [
                    'id' => $top->id,
                    'name' => $top->name,
                    'slug' => $slugDat,
                    'price_from' => $top->price_from,
                    'location' => $dubaiLocation,
                    'lat' => $dubaiLocationLat,
                    'lng' => $dubaiLocationLng,
                    'devevloper' => $developerName,
                    'handover' => $top->date_finish,
                    'agent_data' => $agentData,
                    'categories' => $categoriesData,
                    'images' => $multiProjectImages,
                ];
            }
        }
        $pagination = [
            'current_page' => $getAreaProperties->currentPage(),
            'last_page' => $getAreaProperties->lastPage(),
            'per_page' => $getAreaProperties->perPage(),
            'total' => $getAreaProperties->total(),
            'next_page_url' => $getAreaProperties->nextPageUrl(),
            'prev_page_url' => $getAreaProperties->previousPageUrl(),
            'from' => $getAreaProperties->firstItem(),
            'to' => $getAreaProperties->lastItem(),
        ];


        $areaProjectSection = [
            'projects_found' => $totalAreaProperties,
            'projects' => $areaProjects,
            'pagination' => $pagination,
        ];

        $result_array = [
            'search_parameters' => $search_data,
            'id' => $community->id,
            'name' => $community->community,
            'page_description' => $community->description ?? null,
            'qr_code' => $communityQRCode,
            // 'image' => $CommunityImage,
            'lat' => $community->lat,
            'lng' => $community->long,
            // 'location' => $community->location,
            // 'content' => $community->content,
            'area_projects_section' => $areaProjectSection,
            'popular_searches' => $featuredCommunitiesData,
            'top_review' => $topReviewData,
            'popular_developers' => $featuredDevelopersData,
        ];
       

        //    $getCommunities = DubaiLocations::
        //             whereNull('subcommunity')
        //             ->whereNull('property')
        //             // ->whereNotNull('content')
        //             // ->whereNotNull('banner_image')
        //             ->whereHas('slug', function ($query) {
        //                     $query->where('reference_type', 'Botble\RealEstate\Models\DubaiLocations')
        //                           ->where('prefix', 'communities');
        //             })
        //             ->withCount(['projects as projects_count' => function ($q) {
        //                 $q->where('status', 'selling'); // Only selling projects
        //             }])
        //             ->distinct()
        //             ->orderBy('projects_count', 'DESC')
        //             ->orderBy('id', 'DESC')
                   
        //              ->paginate(16);

        return $response
        ->setData($result_array)
        // ->setError()
        // ->setMessage($ex->getMessage())
          ->setMessage('Results Retrieved')
        ->toApiResponse();
    }
    else{
        return $response
        // ->setData($result_array)
        ->setError()
        // ->setMessage($ex->getMessage())
        ->setMessage('Invalid Community Slug. Does not exist')
        ->toApiResponse();
    }

}












public function updateCommunitiesContent(Request $request, BaseHttpResponse $response)
{

    $communitiesArray = array();
    $slugDat = null;
    
    // $communities = DubaiLocations::whereNotNull('content')->whereNotNull('location')->whereNull('property')->get();
    // $communities = DubaiLocations::orderBy('id','DESC')->get();
    $communities = DubaiLocations::whereNull('subcommunity')->whereNull('property')->orderBy('id','DESC')->get();
    // $communities = DubaiLocations::whereNotNull('subcommunity')->whereNull('property')->orderBy('id','DESC')->get();
    // $communities = DubaiLocations::whereNotNull('subcommunity')->whereNotNull('property')->orderBy('id','DESC')->get();
 
    if(!$communities->isEmpty()){
        foreach ($communities as $key => $comm) {
                $checkSlug = Slug::where('reference_id',$comm->id)->where('reference_type','Botble\RealEstate\Models\DubaiLocations')->first();
                if($checkSlug){
                    continue;
                }
                else
                {
                    $newSlug = new Slug;
                    // $newSlug->key = Str::slug($comm->community);
                    // $newSlug->key = Str::slug($comm->subcommunity);

                    if($comm->property == "" || $comm->property == " "){
                        $newSlug->key = Str::slug($comm->community);
                    }
                    else{
                        $newSlug->key = Str::slug($comm->community);
                    }
                   
                    $newSlug->reference_id = $comm->id;
                    $newSlug->reference_type = 'Botble\RealEstate\Models\DubaiLocations';
                    $newSlug->prefix = 'communities';
                    $newSlug->created_at = Carbon::now();
                    $newSlug->save();
                }
        }
    }


    return $response
    // ->setData($communitiesArray)
    // ->setError()
    // ->setMessage($ex->getMessage())
      ->setMessage('Done')
    ->toApiResponse();


}




public function updateCommunityContent(Request $request, BaseHttpResponse $response)
{

    $communitiesArray = array();
    $slugDat = null;
    
    // $communities = DubaiLocations::whereNotNull('content')->whereNotNull('location')->whereNull('property')->get();
    $community = DubaiLocations::orderBy('id','DESC')->first();
    if($community){
        $community->content = 'Mina Rashid is a vibrant waterfront community in Dubai that blends maritime heritage with modern luxury living. Located along the Arabian Gulf, it offers residents stunning sea views, a world-class marina, and easy access to cultural and leisure attractions. Designed with elegant residences, promenade cafes, and lush parks, Mina Rashid also features the historic QE2 cruise ship and a yacht club, reflecting its rich nautical history. This upscale neighborhood provides a unique coastal lifestyle while being conveniently close to the heart of Dubai.';
        $community->location = $community->community;
        $community->update();
    }


    return $response
    // ->setData($communitiesArray)
    // ->setError()
    // ->setMessage($ex->getMessage())
      ->setMessage('Done')
    ->toApiResponse();


}



public function deleteCommunitiesSlug(Request $request, BaseHttpResponse $response)
{

    $communitiesArray = array();
    $slugDat = null;
    
    // $communities = DubaiLocations::whereNotNull('content')->whereNotNull('location')->whereNull('property')->get();
    $communities = DubaiLocations::orderBy('id','DESC')->get();
    // $communities = DubaiLocations::whereNotNull('content')->whereNull('subcommunity')->whereNull('property')->orderBy('id','DESC')->get();
    if(!$communities->isEmpty()){
        foreach ($communities as $key => $comm) {
                $checkSlug = Slug::where('reference_id',$comm->id)->where('reference_type','Botble\RealEstate\Models\DubaiLocations')->first();
                if($checkSlug){
                    $checkSlug->delete();  
                }
                else
                {
                    continue;
                }
        }
    }


    return $response
    // ->setData($communitiesArray)
    // ->setError()
    // ->setMessage($ex->getMessage())
      ->setMessage('Done')
    ->toApiResponse();


}



public function handleTest(){
        // Projects
        $projects = Project::whereNull('banner_image_updated')->orderBy('id','DESC')->get();
        if(!$projects->isEmpty()){
            foreach ($projects as $key => $project) {
                if($project->images){
                    $originalPath = public_path('storage/' . $project->image);
                    // $originalPath = get_image_url($project->image);
                      if (File::exists($originalPath)) {
                        $updatedPath =  DashboardController::generate_banner_image($project->image);
                        // Save the new path to DB
                        if ($updatedPath) {
                            $project->banner_image_updated = $updatedPath;
                            $project->save();
                        }
                    }
                }  
            }
        }
}




  public function getBlogs(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
        $postRepository = app(PostInterface::class);
        $data = $postRepository
            ->getModel()
            ->where(['status' => BaseStatusEnum::PUBLISHED])
            ->with(['tags', 'categories', 'author', 'slugable'])
            ->select([
                'posts.id',
                'posts.name',
                'posts.description',
                'posts.content',
                'posts.image',
                'posts.created_at',
                'posts.status',
                'posts.updated_at',
                'posts.author_id',
                'posts.author_type',
            ])
            ->paginate($request->input('page', 12));

            $getAllPosts = Post::where('status',BaseStatusEnum::PUBLISHED)
             ->with(['slugable'])
             ->paginate(12);
            if(!$getAllPosts->isEmpty()){
                $post_array = array();
                foreach ($getAllPosts as $key => $post) {
                   $post_array[] = [
                        'id' => $post->id,
                        'slug' => $post->slug,
                        'name' => $post->name,
                        'image' => RvMedia::url($post->image) ?? null,
                   ];
                }
                $result_array = [
                'posts' => $post_array,
                'pagination' => [
                    'total' => $getAllPosts->total(),
                    'per_page' => $getAllPosts->perPage(),
                    'current_page' => $getAllPosts->currentPage(),
                    'last_page' => $getAllPosts->lastPage(),
                    'from' => $getAllPosts->firstItem(),
                    'to' => $getAllPosts->lastItem(),
                    'links' => [
                        'first' => $getAllPosts->url(1),
                        'last' => $getAllPosts->url($getAllPosts->lastPage()),
                        'prev' => $getAllPosts->previousPageUrl(),
                        'next' => $getAllPosts->nextPageUrl(),
                    ],
                ],
            ];
            }
        return $response
            ->setData($result_array)
            ->toApiResponse();
    }





    public function receiveBayutLeads (Request $request){
         // 1. Get raw body content
     
        $body = $request->getContent();
           
        // 2. Get the Bayut signature from header
        $signature = $request->header('X-Bayut-Signature');
      
         // 3. Retrieve secret key
        $secret_key = env('BAYUT_API_SECRET_KEY');
        
        // 4. Compute expected signature
        $expectedSignature = md5($secret_key . $body,false);
    
        $pushInfo = new PushLead;
        $pushInfo->portal = 'bayut';
        $pushInfo->header_signature = $signature;
        $pushInfo->expected_signature = $expectedSignature;
        $pushInfo->payload = $body;
        $pushInfo->created_at = Carbon::now();
        $pushInfo->save();
    
         // 5. Validate signature
        if (!$signature || $signature !== $expectedSignature) {
            Log::error('Bayut webhook signature validation failed.');
            return response('Invalid signature', 403);
        }
        // 6. Decode JSON payload
        $payload = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('Invalid JSON payload: ' . json_last_error_msg());
            return response('Invalid Payload JSON', 400);
        }
        $service = new LeadPushService();
          $service->PushFromPortal($payload);
        return response('Webhook received and processed successfully', 200);
         
    
    }




     public function receivePropertyFinderLeads (Request $request){
        // 1. Get raw body first
        $body = $request->getContent();

        // 2. Get signature from header
        $signature = $request->header('X-Propertyfinder-Signature');

        // 3. Retrieve API key
        $apiKey = env('PROPERTYFINDER_API_KEY');
     

        $expectedSignature = md5($apiKey . $body);


        $pushInfo = new PushLead;
        $pushInfo->portal = 'property_finder';
        $pushInfo->header_signature = $signature;
        $pushInfo->expected_signature = $expectedSignature;
        $pushInfo->payload = $body;
        $pushInfo->created_at = Carbon::now();
        $pushInfo->save();


       

         // 4. Validate signature
        if (!$signature || empty($body)) {
            Log::error('Missing signature or body');
            return response('Invalid request', 400);
        }

       
        
        if ($signature !== $expectedSignature) {
            Log::error('Signature mismatch');
            return response('Invalid signature', 403);
        }
      
         // 5. Decode JSON payload
        $payload = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('Invalid JSON payload: ' . json_last_error_msg());
            return response('Invalid JSON', 400);
        }

      
        $lead = $payload['data'];
   

  
        if(isset($payload['data']['relationships']['agents']['data'][0]['attributes']['full_name'])){
            $name = $payload['data']['relationships']['agents']['data'][0]['attributes']['full_name'];
        }
        else{
            $name = null;
        }
        if(isset($payload['data']['relationships']['agents']['data'][0]['attributes']['email'])){
            $email = $payload['data']['relationships']['agents']['data'][0]['attributes']['email'];
        }
        else{
            $email = null;
        }
        if(isset($payload['data']['relationships']['agents']['data'][0]['attributes']['whatsapp_phone_number'])){
            $phone = $payload['data']['relationships']['agents']['data'][0]['attributes']['whatsapp_phone_number'];
        }
        else{
            $phone = null;
        }

          if(isset($payload['data']['relationships']['properties'][0]['data']['attributes']['type'])){
                $propertyType = $payload['data']['relationships']['properties'][0]['data']['attributes']['type'];
          }
          else{
            $propertyType = null;
          }


        if(isset($payload['data']['relationships']['properties'][0]['data']['attributes']['reference'])){
                $propertyRef = $payload['data']['relationships']['properties'][0]['data']['attributes']['reference'];
          }
          else{
            $propertyRef = null;
          }


        if(isset($payload['data']['relationships']['properties'][0]['data']['id'])){
                $propertyID = $payload['data']['relationships']['properties'][0]['data']['id'];
          }
          else{
            $propertyID = null;
          }


    $carbonDate = Carbon::createFromFormat('Y-m-d\TH:i:s\Z', $payload['data']['attributes']['received_at'], 'UTC');
    $mysqlTimestamp = $carbonDate->format('Y-m-d H:i:s');

          $result = [
            'id' => $payload['data']['id'],
            'portal' => $payload['data']['type'],
            'agent' => [
                'name' => $name,
                'email'       => $email,
                'phone'       => $phone,
            ],
          'current_type' => $propertyType,
             'property_reference' => $propertyRef,
             'message' => $payload['data']['attributes']['message'],
            'date_time' => $mysqlTimestamp,
            'created_at'      => Carbon::now(),
              'property_id' => $propertyID,
                'project_id'  => null,
            
        ];

       
        $service = new LeadPushService();
          $service->PushFromPortal($result);
        return response('Webhook processed', 200);
         
    
    }

    public function fetchProjectData($id){
         $project = Project::find($id);
     
        if (!$project) {
            return response()->json([], 404);
        }
       

        if($project->agent){
            $projectAgent = $project->agent;
            // $whatsApp = $projectAgent->phone;
            // $phone = $projectAgent->phone;
            // $email = $projectAgent->email;

            $rawPhone = $projectAgent->phone;
            $phone = preg_replace('/[^+\d]/', '', $rawPhone); // Removes everything except + and 0-9
            $phone = trim($phone); // Just in case
            $rawEmail = trim($projectAgent->email);
            $email = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;
            $whatsApp = $phone;

            $facebook = $projectAgent->facebook;
            $instagram = $projectAgent->instagram;
            $twitter = $projectAgent->twitter;
            $linkedIn = $projectAgent->linkedin;
        }
        else{

        $phone =setting('theme-flex-home-hotline');
        $whatsApp =setting('theme-flex-home-hotline');
        $email =setting('theme-flex-home-email');

            $facebook = null;
            $instagram = null;
            $twitter =null;
            $linkedIn = null;
        }
     
          $address =setting('theme-flex-home-address');
      

        $logo = setting('admin_logo');
        $sliderImages = [];
        foreach ($project->images as $key => $image) {
            // $updatedImage =get_image_url($image, 'thumb', false, config('media.default-img'));
              $updatedImage =get_image_url($image);
           $sliderImages[] = $updatedImage;
           
        }
        $faqs = null;
        $faqs = $project->faqs;



        $propertyFeatureIds =  array();
        $propertyAmenties =  array();
    
         $propertyFeatures = DB::table('re_project_features')
        ->where('project_id', $project->id)
        ->get();
        if(!$propertyFeatures->isEmpty()){
            foreach ($propertyFeatures as $key => $propFeature) {
                $propertyFeatureIds[] = $propFeature->feature_id;
            }
        }
        $getPropFeatures = Feature::whereIn('id',$propertyFeatureIds)->where('status','published')->get();
        if(!$getPropFeatures->isEmpty()){
            foreach ($getPropFeatures as $key => $valueProp) {
                $propertyAmenties[] = [
                    'icon' => get_object_image(json_decode($valueProp->icon)),
                    'title' => $valueProp->name,
                    'sub_title' => $valueProp->name,
                ];
            }
        }



        return response()->json([
            'name' => $project->name,
            'id'   => $project->id,
            'video' => $project->video,
            'main_image' => $project->banner, // Path like "projects/25H_Heimat/images/image.jpg"
            'whatsapp'   => $whatsApp,
             'email'   => $email,
              'phone'   => $phone,
               'facebook'   => $facebook,
             'instagram'   => $instagram,
              'twitter'   => $twitter,
               'linkedIn'   => $linkedIn,
               'address'   => $address,
             
                'logo_image' => $logo,
                'slider_images' => $sliderImages,
                'faqs' => $faqs,
                'amenities' => $propertyAmenties,
        ]);

    }



     public function fetchTemplateData($template_id){
        $template = Template::find($template_id);
        if (!$template) {
            return response()->json([], 404);
        }


        $footer_line =  null;
        $footer_line = $template->name.' . All Rights Reserved';

        $logo_text = $template->name;
    


    

        return response()->json([
               'footer_line' => $footer_line,
                'logo_text' => $logo_text,
              
        ]);

    }



        public function dldTransactions(Request $request, BaseHttpResponse $response)
    {
        $result_array = array();
       // Step 1: Get latest 14 instance dates
        $latestDates = DldTransaction::selectRaw('DATE(instance_date) as date')
            ->groupBy('date')
            ->orderByDesc('date')
            ->limit(14)
            ->pluck('date')
            ->toArray();
   

             // Step 2: Aggregate transactions for those dates
        $records = DldTransaction::selectRaw('
                group_en,
                DATE(instance_date) as date,
                is_offplan_en,
                usage_en,
                prop_type_en,
                SUM(trans_value) as total_trans_value,
                COUNT(id) as total_count
            ')
            ->whereIn(DB::raw('DATE(instance_date)'), $latestDates)
            ->groupBy('group_en', 'date', 'is_offplan_en', 'usage_en', 'prop_type_en')
            ->orderBy('date', 'desc')
            ->get();


            // Step 3: Transform to desired structure
        $data = [];

        foreach ($records as $row) {
           
            $group = $row->group_en;
             
            $dateFormatted = Carbon::parse($row->date)->format('j-M'); // e.g. "8-Oct"
          
            // Initialize group if not exists
            if (!isset($data[$group])) {
                $data[$group] = [
                    "total_transactions" => 0,   // <-- Now count
                    "total_worth" => 0.00,       // <-- New: sum of trans_value
                    "total_units" => 0,
                    "total_residentials" => 0,
                    "total_commercials" => 0,
                ];
            }
        
             // --- Count total transactions ---
            $data[$group]["total_transactions"] += $row->total_count;

            // Global group sums
            // $data[$group]["sum_of_latest_14_instance_dates_of_{$group}_group_en_trans_value"] += $row->total_trans_value;
            $data[$group]["total_worth"] += $row->total_trans_value;
           
            // Property type counts
            if ($row->prop_type_en === 'Unit') {
                // $data[$group]["count_of_latest_14_instance_dates_of_{$group}_group_en_property_type_en(Unit)"] += $row->total_count;
                $data[$group]["total_units"] += $row->total_count;
            }

            // Usage counts
            if ($row->usage_en === 'Residential') {
                // $data[$group]["count_of_latest_14_instance_dates_of_{$group}_group_en_usage_en(Residential)"] += $row->total_count;
                $data[$group]["total_residentials"] += $row->total_count;
            } elseif ($row->usage_en === 'Commercial') {
                // $data[$group]["count_of_latest_14_instance_dates_of_{$group}_group_en_usage_en(Commercial)"] += $row->total_count;
                $data[$group]["total_commercials"] += $row->total_count;
            }

             
            // Daily breakdown (Ready / Off-Plan)
            // if (!isset($data[$group]["{$dateFormatted}(instance_date)"])) {
            //     $data[$group]["{$dateFormatted}(instance_date)"] = [
            //         "sum_of_trans_value_for_given_date_for_is_offplan_en(Ready)_for_{$group}_group_en" => 0,
            //         "sum_of_trans_value_for_given_date_for_is_offplan_en(Off-Plan)_for_{$group}_group_en" => 0,
            //     ];
            // }
            if (!isset($data[$group]["{$dateFormatted}"])) {
                $data[$group]["{$dateFormatted}"] = [
                    "total_existing_properties_transactions" => 0,
                    "total_offplan_properties_transactions" => 0,
                ];
            }

           
            // if ($row->is_offplan_en === 'Ready') {
            //     $data[$group]["{$dateFormatted}(instance_date)"]["sum_of_trans_value_for_given_date_for_is_offplan_en(Ready)_for_{$group}_group_en"] += $row->total_trans_value;
            // } elseif ($row->is_offplan_en === 'Off-Plan') {
            //     $data[$group]["{$dateFormatted}(instance_date)"]["sum_of_trans_value_for_given_date_for_is_offplan_en(Off-Plan)_for_{$group}_group_en"] += $row->total_trans_value;
            // }

            if ($row->is_offplan_en === 'Ready') {
                $data[$group]["{$dateFormatted}"]["total_existing_properties_transactions"] += $row->total_trans_value;
            } elseif ($row->is_offplan_en === 'Off-Plan') {
                $data[$group]["{$dateFormatted}"]["total_offplan_properties_transactions"] += $row->total_trans_value;
            }
              
        }
       

        // Step 4: Round all float values to 2 decimals
        foreach ($data as $group => &$values) {
            // Round top-level numeric values
            // $values["total_transactions"] = round($values["total_transactions"], 2);
              // Round worth
            $values["total_worth"] = round($values["total_worth"], 2);
        
            // Loop through per-date values
            foreach ($values as $key => &$val) {
                if (is_array($val) && isset($val["total_existing_properties_transactions"])) {
                    $val["total_existing_properties_transactions"] = round($val["total_existing_properties_transactions"], 2);
                    $val["total_offplan_properties_transactions"] = round($val["total_offplan_properties_transactions"], 2);
                }
            }
        }

     
        return $response
        ->setData($data)
     
        ->toApiResponse();

    }




    //       public function TESTTT(Request $request, BaseHttpResponse $response)
    // {

    //     $response = [
    //         'Sale' => [
    //             'sum_of_latest_14_instance_dates_of_sale_group_en_trans_value' => 500000000,
    //             'count_of_latest_14_instance_dates_of_sale_group_en_property_type_en(Unit)'=> 1327,
    //             'count_of_latest_14_instance_dates_of_sale_group_en_usage_en(Residential)'=> 1300,
    //             'count_of_latest_14_instance_dates_of_sale_group_en_usage_en(Commercial)'=> 1300,
    //             '8-Oct(instance_date)' => [
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Ready)_for_sale_group_en' => 430000,
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Off-Plan)_for_sale_group_en' => 480000,
    //             ],
    //             '7-Oct(instance_date)' => [
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Ready)_for_sale_group_en' => 490000,
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Off-Plan)_for_sale_group_en' => 440000,
    //             ],
    //             '6-Oct(instance_date)' => [
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Ready)_for_sale_group_en' => 490000,
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Off-Plan)_for_sale_group_en' => 440000,
    //             ],
    //             ....
    //             ....
    //             .... (Remaining 11 Dates)
    //         ],
    //         'Mortgage' => [
    //             'sum_of_latest_14_instance_dates_of_mortgage_group_en_trans_value' => 500000000,
    //             'count_of_latest_14_instance_dates_of_mortgage_group_en_property_type_en(Unit)'=> 1327,
    //             'count_of_latest_14_instance_dates_of_mortgage_group_en_usage_en(Residential)'=> 1300,
    //             'count_of_latest_14_instance_dates_of_mortgage_group_en_usage_en(Commercial)'=> 1300,
    //             '8-Oct(instance_date)' => [
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Ready)_for_mortgage_group_en' => 430000,
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Off-Plan)_for_mortgage_group_en' => 480000,
    //             ],
    //             '7-Oct(instance_date)' => [
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Ready)_for_mortgage_group_en' => 490000,
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Off-Plan)_for_mortgage_group_en' => 440000,
    //             ],
    //             '6-Oct(instance_date)' => [
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Ready)_for_mortgage_group_en' => 490000,
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Off-Plan)_for_mortgage_group_en' => 440000,
    //             ],
    //             ....
    //             ....
    //             .... (Remaining 11 Dates)
    //         ],
    //         'Gifts' => [
    //             'sum_of_latest_14_instance_dates_of_gifts_group_en_trans_value' => 500000000,
    //             'count_of_latest_14_instance_dates_of_gifts_group_en_property_type_en(Unit)'=> 1327,
    //             'count_of_latest_14_instance_dates_of_gifts_group_en_usage_en(Residential)'=> 1300,
    //             'count_of_latest_14_instance_dates_of_gifts_group_en_usage_en(Commercial)'=> 1300,
    //             '8-Oct(instance_date)' => [
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Ready)_for_gifts_group_en' => 430000,
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Off-Plan)_for_gifts_group_en' => 480000,
    //             ],
    //             '7-Oct(instance_date)' => [
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Ready)_for_gifts_group_en' => 490000,
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Off-Plan)_for_gifts_group_en' => 440000,
    //             ],
    //             '6-Oct(instance_date)' => [
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Ready)_for_gifts_group_en' => 490000,
    //                 'sum_of_trans_value_for_given_date_for_is_offplan_en(Off-Plan)_for_gifts_group_en' => 440000,
    //             ],
    //             ....
    //             ....
    //             .... (Remaining 11 Dates)
    //         ],
    //     ];
    // }




}
