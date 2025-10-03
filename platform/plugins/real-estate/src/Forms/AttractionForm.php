<?php

namespace Botble\RealEstate\Forms;

use Assets;
use Botble\Base\Forms\FormAbstract;
use Botble\Location\Repositories\Interfaces\CityInterface;
use Botble\RealEstate\Repositories\Interfaces\CurrencyInterface;
use Botble\RealEstate\Repositories\Interfaces\FeatureInterface;
use Botble\RealEstate\Repositories\Interfaces\InvestorInterface;
use Botble\RealEstate\Repositories\Interfaces\AgentInterface;
use Botble\RealEstate\Enums\ProjectStatusEnum;
use Botble\RealEstate\Forms\Fields\LocationField;
use Botble\RealEstate\Http\Requests\ProjectRequest;
use Botble\RealEstate\Http\Requests\AttractionRequest;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Attractions;
use Botble\RealEstate\Repositories\Interfaces\CategoryInterface;
use Throwable;

class AttractionForm extends FormAbstract
{
    public function __construct(
    ) {
        parent::__construct();
    }

    /**
     * @return mixed|void
     * @throws Throwable
     */
    public function buildForm()
    {
        Assets::addStyles(['datetimepicker'])
        ->addScriptsDirectly('vendor/core/plugins/real-estate/js/real-estate.js')
        ->addStylesDirectly('vendor/core/plugins/real-estate/css/real-estate.css');


        $types = [
            'All'=>'All',
            'Attraction'=>'Attraction',
            'Education'=>'Education',
            'Hospital'=>'Hospital',
        ];
        $this
        ->setupModel(new Attractions)
        ->withCustomFields()
        ->addCustomField('location', LocationField::class)
        ->setValidatorClass(AttractionRequest::class)
        ->add('title', 'text', [
            'label'      => trans('Title'),
            'label_attr' => ['class' => 'control-label required'],
            'attr'       => [
                'placeholder'  => trans('Title'),
                'data-counter' => 120,
            ],
        ])
       

        ->add('type', 'customSelect', [
            'label'      => trans('Type'),
            'label_attr' => ['class' => 'control-label'],
            'wrapper'    => [
                'class' => 'form-group col-md-12',
            ],
             'attr'       => [
                    'class' => 'form-control select-search-full',
                    'data-counter' => 120,
                ],
            'choices'    => $types,
        ])

        // ->add('is_featured', 'onOff', [
        //     'label'         => trans('core/base::forms.is_featured'),
        //     'label_attr'    => ['class' => 'control-label'],
        //     'default_value' => false,
        // ])


        ->addMetaBoxes([
            'image'    => [
                'title'    => 'Image',
                'content'  => view('plugins/real-estate::partials.form-attraction-image',
                    ['object' => $this->getModel()])->render(),
                'priority' => 0,
            ]
        ])




     
        ->addMetaBoxes([
                'icon'    => [
                    'title'    => 'Icon',
                    'content'  => view('plugins/real-estate::partials.form-attraction-icon',
                        ['object' => $this->getModel()])->render(),
                    'priority' => 0,
                ]
        ])


        ->add('location', 'location', [
            'label'      => trans('plugins/real-estate::project.form.location'),
            'label_attr' => ['class' => 'control-label required'],
            'attr'       => [
                'placeholder'  => trans('plugins/real-estate::project.form.location'),
                'data-counter' => 300,
                'class' => 'form-control js-location-input',
                'id' => 'location',
            ],
        ])

        ->add('lat', 'hidden', [
            'attr' => ['class' => 'js-lat-field']
        ])
        ->add('long', 'hidden', [
            'attr' => ['class' => 'js-long-field']
        ])

     


     



            ->setBreakFieldPoint('status');
        }
    }
