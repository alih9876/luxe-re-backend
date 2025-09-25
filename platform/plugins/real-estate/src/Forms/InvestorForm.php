<?php

namespace Botble\RealEstate\Forms;
use Assets;
use Botble\Base\Forms\FormAbstract;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\RealEstate\Http\Requests\InvestorRequest;
use Botble\RealEstate\Models\Investor;
use Throwable;

class InvestorForm extends FormAbstract
{

    /**
     * @return mixed|void
     * @throws Throwable
     */
    public function buildForm()
    {
        Assets::addStyles(['datetimepicker'])
            ->addScriptsDirectly('vendor/core/plugins/real-estate/js/real-estate.js')
            ->addStylesDirectly('vendor/core/plugins/real-estate/css/real-estate.css');

        if ($this->getModel()) {
            $why = $this->getModel()->name;
        }
        else{
            $why = 'Developer';
        }

        $this
            ->setupModel(new Investor)
            ->setValidatorClass(InvestorRequest::class)
            ->withCustomFields()
            ->setFormOption('enctype', 'multipart/form-data')
            ->add('name', 'text', [
                'label'      => trans('core/base::forms.name'),
                'label_attr' => ['class' => 'control-label required'],
                'attr'       => [
                    'placeholder'  => trans('core/base::forms.name_placeholder'),
                    'data-counter' => 120,
                ],
            ])
            ->add('units_completed', 'text', [
                'label'      => 'Units Completed',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'Units Completed',
                    'data-counter' => 220,
                ],
            ])
            ->add('projects_annually', 'text', [
                'label'      => 'Projects Annually',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'Projects Annually',
                    'data-counter' => 220,
                ],
            ])
             ->add('active_projects', 'text', [
                'label'      => 'Active Projects',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'Active Projects',
                    'data-counter' => 220,
                ],
            ])
            ->add('video', 'text', [
                'label'      => 'Video',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'Video link',
                ],
            ])
            ->add('secondary_section_title', 'text', [
                'label'      => 'Secondary Section Title',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'Secondary Section Title',
                    'data-counter' => 220,
                ],
            ])

            ->addMetaBoxes([
                    'secondary_section_image'    => [
                        'title'    => 'Secondary Section Image',
                        'content'  => view('plugins/real-estate::partials.investor-form-secondary-image',
                            ['object' => $this->getModel()])->render(),
                        'priority' => 0,
                    ]
            ])


            ->add('secondary_section_desc', 'textarea', [
                'label'      => 'Secondary Section Description',
                'label_attr' => ['class' => 'control-label'],
                'attr'       => [
                    'placeholder'  => 'Secondary Section Description',
                ],
            ])

        
            ->addMetaBoxes([
                'json_content'    => [
                    'title'    => 'Why '.$why.'?',
                    'content'  => view('plugins/real-estate::partials.investor-form-json',
                        ['object' => $this->getModel(), 'json_content' => old('json_content', $this->getModel()->json_content)])->render(),
                    'priority' => 1,
                ]
            ])
            ->addMetaBoxes([
                    'qr_code'    => [
                        'title'    => 'QR Code',
                        'content'  => view('plugins/real-estate::partials.form-qr-code',
                            ['object' => $this->getModel()])->render(),
                        'priority' => 0,
                    ]
            ])

            ->add('description', 'editor', [
                'label'      => trans('core/base::forms.content'),
                'label_attr' => ['class' => 'control-label required'],
                'attr'       => [
                    'rows' => 4,
                ],
            ])
             ->addMetaBoxes([
                'developer_logo'    => [
                    'title'    => 'Developer Logo',
                    'content'  => view('plugins/real-estate::partials.form-developer-image',
                        ['object' => $this->getModel()])->render(),
                    'priority' => 1,
                ],
            ])
            ->addMetaBoxes([
                'banner_image'    => [
                    'title'    => 'Developer Banner Image',
                    'content'  => view('plugins/real-estate::partials.form-banner-image',
                        ['object' => $this->getModel()])->render(),
                    'priority' => 1,
                ],
            ])
            ->add('status', 'customSelect', [
                'label'      => trans('core/base::tables.status'),
                'label_attr' => ['class' => 'control-label required'],
                'attr'       => [
                    'class' => 'form-control select-full',
                ],
                'choices'    => BaseStatusEnum::labels(),
            ])
            ->setBreakFieldPoint('status');
    }
}
