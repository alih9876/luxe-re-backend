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
        $this
            ->setupModel(new Investor)
            ->setValidatorClass(InvestorRequest::class)
            ->withCustomFields()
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
