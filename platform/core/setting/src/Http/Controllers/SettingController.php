<?php

namespace Botble\Setting\Http\Controllers;

use Assets;
use Botble\Base\Supports\Core;
use Botble\Setting\Http\Requests\EmailTemplateRequest;
use Botble\Setting\Http\Requests\LicenseSettingRequest;
use Illuminate\Support\Str;
use Botble\Setting\Http\Requests\MediaSettingRequest;
use Botble\Setting\Http\Requests\SendTestEmailRequest;
use Illuminate\Support\Facades\Storage;
use Botble\Setting\Repositories\Interfaces\SettingInterface;
use Botble\Setting\Supports\SettingStore;
use Carbon\Carbon;
use EmailHandler;
use Exception;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Contracts\View\Factory;
use Illuminate\Support\Facades\File;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class SettingController extends BaseController
{
    /**
     * @var SettingInterface
     */
    protected $settingRepository;

    /**
     * @var SettingStore
     */
    protected $settingStore;

    /**
     * SettingController constructor.
     * @param SettingInterface $settingRepository
     * @param SettingStore $settingStore
     */
    public function __construct(SettingInterface $settingRepository, SettingStore $settingStore)
    {
        $this->settingRepository = $settingRepository;
        $this->settingStore = $settingStore;
    }

    /**
     * @return Factory|View
     */
    public function getOptions()
    {
        page_title()->setTitle(trans('core/setting::setting.title'));

        Assets::addScriptsDirectly('vendor/core/js/setting.js');

        return view('core/setting::index');
    }

    /**
     * @param Request $request
     * @param BaseHttpResponse $response
     * @return BaseHttpResponse
     */
    // public function postEdit(Request $request, BaseHttpResponse $response)
    // {
    //     $this->saveSettings($request->except(['_token']));

    //     return $response
    //         ->setPreviousUrl(route('settings.options'))
    //         ->setMessage(trans('core/base::notices.update_success_message'));
    // }


      public function postEdit(Request $request, BaseHttpResponse $response)
    {
          // Validate the request
        $validated = $request->validate([
            'home_title' => 'nullable|string|max:255',
            'home_sub_title' => 'nullable|string|max:255',
            'homepage_media_type' => 'required|in:image,video',
            // Add validation for image fields if needed
            'homepage_image_*' => 'nullable|string',
            'homepage_video_*' => 'nullable|url', // or appropriate validation
            'faq_question.*' => 'nullable|string|max:1000',
            'faq_answer.*'   => 'nullable|string|max:5000',
            'middle_video_type' => 'required|in:youtube,file',
            'middle_video_youtube' => 'nullable|url',
            'middle_video_file' => 'nullable|file|mimes:mp4|max:30480', // 30MB
        ]);
   
         // Build FAQ array from incoming arrays
        $questions = $request->input('faq_question', []);
        $answers = $request->input('faq_answer', []);
        $faqs = [];

         // iterate by index, keep rows that have at least question or answer
        $max = max(count($questions), count($answers));
        for ($i = 0; $i < $max; $i++) {
            $q = isset($questions[$i]) ? trim($questions[$i]) : '';
            $a = isset($answers[$i]) ? trim($answers[$i]) : '';

            // ignore completely empty rows
            if ($q === '' && $a === '') {
                continue;
            }

            $faqs[] = [
                'question' => $q,
                'answer'   => $a,
            ];
        }

        // Prepare data to save: take all request settings except token and faq arrays
        $all = $request->except(['_token', 'faq_question', 'faq_answer']);
         // Save faqs as a JSON string under key 'faqs'
        $all['faqs'] = json_encode($faqs, JSON_UNESCAPED_UNICODE);
          
        $type = $request->input('middle_video_type');
        if ($type === 'file' && $request->hasFile('middle_video_file')) {
            // store in storage/app/public/videos (make sure storage:link exists)
            $file = $request->file('middle_video_file');
            $filename = time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('video', $filename,'public'); // returns stored path
            // public URL
            // $publicUrl = Storage::url($path); // example: /storage/videos/xxx.mp4
            $all['middle_video_file'] = $path;
            $all['middle_video_youtube'] = null;
        } elseif ($type === 'youtube') {
            $url = $request->input('middle_video_youtube');
            $all['middle_video_youtube'] = $url;
            $all['middle_video_file'] = null;
            // optional: basic check/extract id (you can be stricter)
            // setting_save('middle_video', $url);
            // setting_save('middle_video_type', 'youtube');
        } else {
            // no file provided (and type=file) — optionally clear settings or keep existing
        }


    
        $this->saveSettings($all);

        return $response
            ->setPreviousUrl(route('settings.options'))
            ->setMessage(trans('core/base::notices.update_success_message'));
    }


    /**
     * @param array $data
     */
    protected function saveSettings(array $data)
    {
        foreach ($data as $settingKey => $settingValue) {
            $this->settingStore->set($settingKey, $settingValue);
        }

        $this->settingStore->save();
    }

    /**
     * @return Factory|View
     */
    public function getEmailConfig()
    {
        page_title()->setTitle(trans('core/base::layouts.setting_email'));
        Assets::addScriptsDirectly('vendor/core/js/setting.js');

        return view('core/setting::email');
    }

    /**
     * @param Request $request
     * @param BaseHttpResponse $response
     * @return BaseHttpResponse
     */
    public function postEditEmailConfig(Request $request, BaseHttpResponse $response)
    {
        $this->saveSettings($request->except(['_token']));

        return $response
            ->setPreviousUrl(route('settings.email'))
            ->setMessage(trans('core/base::notices.update_success_message'));
    }

    /**
     * @param string $type
     * @param string $module
     * @param string $template
     * @param Request $request
     * @param BaseHttpResponse $response
     * @return Factory|View
     * @throws FileNotFoundException
     */
    public function getEditEmailTemplate($type, $module, $template)
    {
        $title = trans(config($type . '.' . $module . '.email.templates.' . $template . '.title', ''));
        page_title()->setTitle($title);

        Assets::addStylesDirectly([
            'vendor/core/libraries/codemirror/lib/codemirror.css',
            'vendor/core/libraries/codemirror/addon/hint/show-hint.css',
            'vendor/core/css/setting.css',
        ])
            ->addScriptsDirectly([
                'vendor/core/libraries/codemirror/lib/codemirror.js',
                'vendor/core/libraries/codemirror/lib/css.js',
                'vendor/core/libraries/codemirror/addon/hint/show-hint.js',
                'vendor/core/libraries/codemirror/addon/hint/anyword-hint.js',
                'vendor/core/libraries/codemirror/addon/hint/css-hint.js',
                'vendor/core/js/setting.js',
            ]);


        $emailContent = get_setting_email_template_content($type, $module, $template);
        $emailSubject = get_setting_email_subject($type, $module, $template);
        $pluginData = [
            'type'          => $type,
            'name'          => $module,
            'template_file' => $template,
        ];

        return view('core/setting::email-template-edit', compact('emailContent', 'emailSubject', 'pluginData'));
    }

    /**
     * @param EmailTemplateRequest $request
     * @param BaseHttpResponse $response
     * @return BaseHttpResponse
     */
    public function postStoreEmailTemplate(EmailTemplateRequest $request, BaseHttpResponse $response)
    {
        if ($request->has('email_subject_key')) {
            $this->settingStore
                ->set($request->input('email_subject_key'), $request->input('email_subject'))
                ->save();
        }

        save_file_data($request->input('template_path'), $request->input('email_content'), false);

        return $response->setMessage(trans('core/base::notices.update_success_message'));
    }

    /**
     * @param Request $request
     * @param BaseHttpResponse $response
     * @return BaseHttpResponse
     * @throws Exception
     */
    public function postResetToDefault(Request $request, BaseHttpResponse $response)
    {
        $this->settingRepository->deleteBy(['key' => $request->input('email_subject_key')]);
        File::delete($request->input('template_path'));

        return $response->setMessage(trans('core/setting::setting.email.reset_success'));
    }

    /**
     * @param Request $request
     * @param BaseHttpResponse $response
     * @return BaseHttpResponse
     */
    public function postChangeEmailStatus(Request $request, BaseHttpResponse $response)
    {
        $this->settingStore
            ->set($request->input('key'), $request->input('value'))
            ->save();

        return $response->setMessage(trans('core/base::notices.update_success_message'));
    }

    /**
     * @param BaseHttpResponse $response
     * @param SendTestEmailRequest $request
     * @return BaseHttpResponse
     * @throws Throwable
     */
    public function postSendTestEmail(BaseHttpResponse $response, SendTestEmailRequest $request)
    {
        try {
            EmailHandler::send(
                file_get_contents(core_path('setting/resources/email-templates/test.tpl')),
                __('Test title'),
                $request->input('email'),
                [],
                true
            );

            return $response->setMessage(__('Send email successfully!'));
        } catch (Exception $exception) {
            return $response->setError()
                ->setMessage($exception->getMessage());
        }
    }

    /**
     * @return Factory|View
     */
    public function getMediaSetting()
    {
        page_title()->setTitle(trans('core/setting::setting.media.title'));

        return view('core/setting::media');
    }

    /**
     * @param Request $request
     * @param BaseHttpResponse $response
     * @return BaseHttpResponse
     */
    public function postEditMediaSetting(MediaSettingRequest $request, BaseHttpResponse $response)
    {
        $this->saveSettings($request->except(['_token']));

        return $response
            ->setPreviousUrl(route('settings.media'))
            ->setMessage(trans('core/base::notices.update_success_message'));
    }

    /**
     * @param Core $coreApi
     * @param BaseHttpResponse $response
     * @return BaseHttpResponse
     */
    public function getVerifyLicense(Core $coreApi, BaseHttpResponse $response)
    {
        /*if (!File::exists(storage_path('.license'))) {
            return $response->setError()->setMessage('Your license is invalid, please contact support.');
        }

        $result = $coreApi->verifyLicense(true);

        if (!$result['status']) {
            return $response->setError()->setMessage($result['message']);
        }

        $activatedAt = Carbon::createFromTimestamp(filectime($coreApi->getLicenseFilePath()));
*/
        $data = [
            'activated_at' => date('M d Y'),
            'licensed_to'  => 'Springfield RE',//$this->settingStore->get('licensed_to'),
        ];

        return $response->setMessage('Active')->setData($data);
    }

    /**
     * @param LicenseSettingRequest $request
     * @param BaseHttpResponse $response
     * @param Core $coreApi
     * @return BaseHttpResponse
     * @throws FileNotFoundException
     */
    public function activateLicense(LicenseSettingRequest $request, BaseHttpResponse $response, Core $coreApi)
    {
        $result = $coreApi->activateLicense($request->input('purchase_code'), $request->input('buyer'));

        if (!$result['status']) {
            return $response->setError()->setMessage($result['message']);
        }

        $this->settingStore
            ->set(['licensed_to' => $request->input('buyer')])
            ->save();

        $activatedAt = Carbon::createFromTimestamp(filectime($coreApi->getLicenseFilePath()));

        $data = [
            'activated_at' => $activatedAt->format('M d Y'),
            'licensed_to'  => $request->input('buyer'),
        ];

        return $response->setMessage($result['message'])->setData($data);
    }

    /**
     * @param BaseHttpResponse $response
     * @param Core $coreApi
     * @return BaseHttpResponse
     * @throws FileNotFoundException
     * @throws Exception
     */
    public function deactivateLicense(BaseHttpResponse $response, Core $coreApi)
    {
        $result = $coreApi->deactivateLicense();

        if (!$result['status']) {
            return $response->setError()->setMessage($result['message']);
        }

        $this->settingRepository->deleteBy(['key' => 'licensed_to']);

        return $response->setMessage($result['message']);
    }
}
