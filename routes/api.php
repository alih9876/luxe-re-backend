<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;



Route::group([
    'middleware' => 'api',
], function () {


    Route::post('home', 'HomeController@home')->name('home');
    Route::post('projects', 'HomeController@getProjects');
    Route::post('properties', 'HomeController@getProperties');

    Route::post('commercial_properties', 'HomeController@getCommercialProperties');

    Route::get('project_detail/{id}', 'HomeController@getProjectDetail')->name('project_detail');
    Route::get('about-us', 'HomeController@about_us');
    Route::get('our-team', 'HomeController@ourTeam');
    Route::get('contact-us', 'HomeController@contact');
    Route::get('career', 'HomeController@career');
    Route::get('blog/{id}', 'HomeController@getBlogDetail');
    Route::post('subscribe_newsletter', 'HomeController@subscribeNewsLetter');
    Route::post('apply_for_job', 'HomeController@applyForJob');
     Route::get('blog_page', 'HomeController@blog');
    Route::post('post_contact', 'HomeController@postContact');
     Route::get('dld_transactions', 'HomeController@dldTransactions');
    
    Route::get('privacy', 'HomeController@privacy');
    Route::get('terms_condition', 'HomeController@terms_condition');
    Route::get('disclaimer', 'HomeController@disclaimer');
    Route::post('developers', 'HomeController@developers');
    Route::post('communities', 'HomeController@communities');
    //  Route::get('community/{id}', 'HomeController@getCommunityDetail');
    Route::post('community', 'HomeController@getCommunityDetail');
    Route::get('developer_detail/{id}', 'HomeController@getDeveloperDetail');
    Route::get('service', 'HomeController@service');
    Route::get('settings', 'HomeController@settings');


    Route::get('getTestmonials', 'HomeController@getTestmonials');
    Route::get('getTestmonialsData', 'HomeController@getTestmonialsData');
    Route::get('developers_list', 'HomeController@getDevelopers');
    Route::get('communities_list', 'HomeController@getCommunities');
    Route::get('communities_list_api', 'HomeController@getCommunitiesList');
    Route::post('search', 'HomeController@search');
    Route::post('import-investors/status', 'HomeController@checkInvestorImportStatus');
    Route::post('import_investors', 'HomeController@importInvestors');
    Route::post('import-projects/status', 'HomeController@checkProjectImportStatus');
    Route::post('import_projects', 'HomeController@importProjects');

    Route::post('post_consult', 'HomeController@postConsult');
    Route::get('property_types', 'HomeController@getPropertyTypes');
    Route::get('post_contact_purposes', 'HomeController@getPostContactPurposes');

    Route::get('property_detail/{id}', 'HomeController@getPropertyDetail');
    

    Route::get('blogs', 'HomeController@getBlogs');
  

 
    Route::get('update_communities_content', 'HomeController@updateCommunitiesContent');
    Route::get('delete_communities_slug', 'HomeController@deleteCommunitiesSlug');
    Route::get('update_community_content', 'HomeController@updateCommunityContent');

    // Route::get('project_site/{project_slug}', 'HomeController@getProjectSiteDetail');
    Route::get('project_site/{template_id}/{project_slug}', 'HomeController@getProjectSiteDetail');
    Route::get('get_templates', 'HomeController@getTemplates');
    Route::get('get_project_sites', 'HomeController@getProjectSites');

    Route::get('fetch_projects_data/{id}','HomeController@fetchProjectData');


    Route::get('fetch_template_data/{template_id}','HomeController@fetchTemplateData');


});




/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/




