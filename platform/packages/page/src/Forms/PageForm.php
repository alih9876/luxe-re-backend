<?php

namespace Botble\Page\Forms;

use Assets;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Forms\FormAbstract;
use Botble\Page\Http\Requests\PageRequest;
use Botble\Page\Models\Page;

class PageForm extends FormAbstract
{

    /**
     * @var string
     */
    protected $template = 'core/base::forms.form-tabs';

    /**
     * {@inheritDoc}
     */
    public function buildForm()
    {

         Assets::addStyles(['datetimepicker'])
        ->addScriptsDirectly('vendor/core/plugins/real-estate/js/real-estate.js')
        ->addStylesDirectly('vendor/core/plugins/real-estate/css/real-estate.css')
        ->addStylesDirectly('vendor/core/plugins/real-estate/css/about-us.css')
        ->addScriptsDirectly('vendor/core/plugins/real-estate/js/about-us.js');

        // Get the current page model to check its name
        $page = $this->getModel();
        $pageName = $page ? $page->name : null;
        // $pageName = $page instanceof Page ? $page->name : null;

        
        $selectedMediaTypeAboutPage = [
            'image'=>'Image',
            'video'=>'Video',
        ];
          // Start building form
        $form = $this
            ->setupModel(new Page)
            ->setValidatorClass(PageRequest::class)
            ->withCustomFields()
            ->add('name', 'text', [
                'label'      => trans('core/base::forms.name'),
                'label_attr' => ['class' => 'control-label required'],
                'attr'       => [
                    'placeholder'  => trans('core/base::forms.name_placeholder'),
                    'data-counter' => 120,
                ],
            ])
        ->add('page_title', 'text', [
                'label'      => trans('Page Title'),
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => trans('Page Title'),
                    'data-counter' => 120,
                ],
            ])
        ->add('page_description', 'textarea', [
                'label'      => trans('Page Description'),
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'rows'         => 4,
                    'placeholder'  => trans('Page Description'),
                    'data-counter' => 400,
                ],
            ])

        ->add('content', 'editor', [
                'label'      => trans('core/base::forms.content'),
                'label_attr' => ['class' => 'control-label required'],
                'attr'       => [
                    'placeholder'     => trans('core/base::forms.description_placeholder'),
                    'with-short-code' => true,
                ],
            ]);
     
        if ($pageName === 'About Us' || $pageName === 'About us' || $pageName === 'ABOUT US' || $pageName === 'about us') {
            $form->add('about_us_media_type', 'customSelect', [
                'label'      => trans('Media Type'),
                'label_attr' => ['class' => 'control-label'],
                'wrapper'    => [
                    'class' => 'form-group col-md-12',
                ],
                 'attr'       => [
                        'class' => 'form-control select-search-full media-type-selector', // ✅ Added here
                    ],
                'choices'    => $selectedMediaTypeAboutPage,
            ]);

             // Start: Video Fields (wrap them)
            $form->add('about_us_video_fields_start', 'html', [
                'html' => '<div id="about-us-video-fields" class="about-us-media-fields video-fields">',
            ]);
            
            $form->add('about_us_video1', 'text', [
                'label'      => 'About Us Video 1',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'About Us Video 1 link',
                    // 'data-counter' => 120,
                ],
            ]);

            $form->add('about_us_video2', 'text', [
                'label'      => 'About Us Video 2',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'About Us Video 2 link',
                    // 'data-counter' => 120,
                ],
            ]);

            $form->add('about_us_video3', 'text', [
                'label'      => 'About Us Video 3',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'About Us Video 3 link',
                    // 'data-counter' => 120,
                ],
            ]);

            $form->add('about_us_video4', 'text', [
                'label'      => 'About Us Video 4',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'About Us Video 4 link',
                    // 'data-counter' => 120,
                ],
            ]);

            $form->add('about_us_video5', 'text', [
                'label'      => 'About Us Video 5',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'About Us Video 5 link',
                    // 'data-counter' => 120,
                ],
            ]);

            $form->add('about_us_video_fields_end', 'html', [
                'html' => '</div>', // Close video fields
            ]);


              // Start: Image Fields (wrap them)
            $form->add('about_us_image_fields_start', 'html', [
                'html' => '<div id="about-us-image-fields" class="about-us-media-fields image-fields">',
            ]);
            $form->add('about_us_image1', 'mediaImage', [
                'label'      => trans('About Us Image 1'),
                'label_attr' => ['class' => 'control-label'],
            ]);
            $form->add('about_us_image2', 'mediaImage', [
                'label'      => trans('About Us Image 2'),
                'label_attr' => ['class' => 'control-label'],
            ]);

            $form->add('about_us_image3', 'mediaImage', [
                'label'      => trans('About Us Image 3'),
                'label_attr' => ['class' => 'control-label'],
            ]);

            $form->add('about_us_image4', 'mediaImage', [
                'label'      => trans('About Us Image 4'),
                'label_attr' => ['class' => 'control-label'],
            ]);

              $form->add('about_us_image5', 'mediaImage', [
                'label'      => trans('About Us Image 5'),
                'label_attr' => ['class' => 'control-label'],
            ]);

            $form->add('about_us_image_fields_end', 'html', [
                'html' => '</div>', // Close image fields
            ]);



            $form->add('about_us_main_video', 'text', [
                'label'      => 'About Page Main Video',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'About Page Main Video link',
                    // 'data-counter' => 120,
                ],
            ]);




            $form->add('about_us_assisting_section_image', 'mediaImage', [
                'label'      => trans('Assisting Individuals Section Image'),
                'label_attr' => ['class' => 'control-label'],
            ]);


            $form->add('br_tag_1', 'html', [
                'html' => '<br>',
            ]);

            $form->add('images_videos_section_2_start', 'html', [
                'html' => '<hr>',
            ]);

            $form->add('images_videos_section_2_title', 'html', [
                'html' => '<h5>We Are Available In Many Areas Section:</h5>',
            ]);


            $form->add('images_videos_section_2_end', 'html', [
                'html' => '<hr>',
            ]);





            $form->add('about_us_sectiontwo_video_1', 'text', [
                'label'      => 'Video 1',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'Video 1 link',
                    // 'data-counter' => 120,
                ],
            ]);

            $form->add('about_us_sectiontwo_image_1', 'mediaImage', [
                'label'      => trans('Image 1'),
                'label_attr' => ['class' => 'control-label'],
            ]);
       

            $form->add('about_us_sectiontwo_video_2', 'text', [
                'label'      => 'Video 2',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'Video 2 link',
                    // 'data-counter' => 120,
                ],
            ]);

            $form->add('about_us_sectiontwo_image_2', 'mediaImage', [
                'label'      => trans('Image 2'),
                'label_attr' => ['class' => 'control-label'],
            ]);

          
            $form->add('about_us_sectiontwo_video_3', 'text', [
                'label'      => 'Video 3',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'Video 3 link',
                    // 'data-counter' => 120,
                ],
            ]);
            $form->add('about_us_sectiontwo_image_3', 'mediaImage', [
                'label'      => trans('Image 3'),
                'label_attr' => ['class' => 'control-label'],
            ]);
           


        }
        if ($pageName === 'Our Team' || $pageName === 'Our team' || $pageName === 'OUR TEAM' || $pageName === 'our team') {
            $form->add('our_team_video', 'text', [
                'label'      => 'Video',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'Video link',
                    // 'data-counter' => 120,
                ],
            ]);


            $form->add('our_team_title', 'text', [
                'label'      => 'Title',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'Title',
                    'data-counter' => 300,
                ],
            ]);


            $form->add('our_team_sub_title', 'text', [
                'label'      => 'Sub Title',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'Sub Title',
                    'data-counter' => 120,
                ],
            ]);

        }
        if ($pageName === 'Career' || $pageName === 'career' || $pageName === 'CAREER') {
            $form->add('career_video', 'text', [
                'label'      => 'Video',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'Video link',
                    // 'data-counter' => 120,
                ],
            ]);
        }
        if ($pageName === 'Commercial' || $pageName === 'commercial' || $pageName === 'COMMERCIAL') {
            $form->add('commercial_video', 'text', [
                'label'      => 'Video',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'Video link',
                ],
            ])
            ->add('commercial_secondary_description', 'textarea', [
                'label'      => trans('Secondary Description'),
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'rows'         => 4,
                    'placeholder'  => trans('Secondary Description'),
                    'data-counter' => 500,
                ],
            ]);
        }
        $form->add('status', 'customSelect', [
                'label'      => trans('core/base::tables.status'),
                'label_attr' => ['class' => 'control-label required'],
                'choices'    => BaseStatusEnum::labels(),
            ])
        ->add('template', 'customSelect', [
                'label'      => trans('core/base::forms.template'),
                'label_attr' => ['class' => 'control-label required'],
                'choices'    => get_page_templates(),
            ])
        ->add('image', 'mediaImage', [
                'label'      => trans('core/base::forms.image'),
                'label_attr' => ['class' => 'control-label'],
            ])
            ->setBreakFieldPoint('status');


         

        }
    }

