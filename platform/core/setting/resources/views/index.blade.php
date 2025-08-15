@extends('core/base::layouts.master')
@section('content')
    <div id="main-settings">
        <license-component
            verify-url="{{ route('settings.license.verify') }}"
            activate-license-url="{{ route('settings.license.activate') }}"
            deactivate-license-url="{{ route('settings.license.deactivate') }}"
        ></license-component>
    </div>
    {!! Form::open(['route' => ['settings.edit']]) !!}
        <div class="max-width-1200">
            <div class="flexbox-annotated-section">

                <div class="flexbox-annotated-section-annotation">
                    <div class="annotated-section-title pd-all-20">
                        <h2>{{ trans('core/setting::setting.general.general_block') }}</h2>
                    </div>
                    <div class="annotated-section-description pd-all-20 p-none-t">
                        <p class="color-note">{{ trans('core/setting::setting.general.description') }}</p>
                    </div>
                </div>

                <div class="flexbox-annotated-section-content">
                    <div class="wrapper-content pd-all-20">
                        <div class="form-group">
                            <label class="text-title-field"
                                   for="admin_email">{{ trans('core/setting::setting.general.admin_email') }}</label>
                            <input type="email" class="next-input" name="admin_email" id="admin_email"
                                   value="{{ setting('admin_email') }}">
                        </div>

                        <div class="form-group">
                            <label class="text-title-field"
                                   for="time_zone">{{ trans('core/setting::setting.general.time_zone') }}
                            </label>
                            <div class="ui-select-wrapper">
                                <select name="time_zone" class="ui-select form-control select-search-full" id="time_zone">
                                    @foreach(DateTimeZone::listIdentifiers(DateTimeZone::ALL) as $timezone)
                                        <option value="{{ $timezone }}" @if (setting('time_zone', 'UTC') === $timezone) selected @endif>{{ $timezone }}</option>
                                    @endforeach
                                </select>
                                <svg class="svg-next-icon svg-next-icon-size-16">
                                    <use xmlns:xlink="http://www.w3.org/1999/xlink" xlink:href="#select-chevron"></use>
                                </svg>
                            </div>
                        </div>

                        <div class="form-group">
                            <input type="hidden" name="enable_send_error_reporting_via_email" value="0">
                            <label>
                                <input type="checkbox" class="hrv-checkbox" value="1" @if (setting('enable_send_error_reporting_via_email')) checked @endif name="enable_send_error_reporting_via_email">
                                {{ trans('core/setting::setting.general.enable_send_error_reporting_via_email') }}
                            </label>
                        </div>


                        <div class="form-group">
                            <label class="text-title-field"
                                   for="home_title">{{ trans('Home Title') }}</label>
                            <input type="text" class="next-input" name="home_title" id="home_title"
                                   value="{{ setting('home_title') }}">
                        </div>



                        <div class="form-group">
                            <label class="text-title-field"
                                   for="home_subtitle">{{ trans('Home Sub Title') }}</label>
                            <input type="text" class="next-input" name="home_sub_title" id="home_sub_title"
                                   value="{{ setting('home_sub_title') }}">
                        </div>



                            <!-- Add the media type selector -->
                        <div class="form-group">
                            <label class="text-title-field" for="homepage_media_type">{{ trans('Homepage Media Type') }}</label>
                            <div class="ui-select-wrapper">
                                <select name="homepage_media_type" id="homepage_media_type" class="ui-select form-control select-search-full">
                                    <option value="image" {{ setting('homepage_media_type', 'image') == 'image' ? 'selected' : '' }}>Image</option>
                                    <option value="video" {{ setting('homepage_media_type', 'video') == 'video' ? 'selected' : '' }}>Video</option>
                                </select>
                                <svg class="svg-next-icon svg-next-icon-size-16">
                                    <use xmlns:xlink="http://www.w3.org/1999/xlink" xlink:href="#select-chevron"></use>
                                </svg>
                            </div>
                        </div>





                           <!-- Image upload fields (visible when media type is image) -->
                        <div id="image-fields" style="{{ setting('homepage_media_type', 'image') !== 'image' ? 'display:none;' : '' }}">
                            @for($i = 1; $i <= 4; $i++)
                                <div class="form-group">
                                    <label class="text-title-field" for="homepage_image_{{ $i }}">{{ trans('Homepage Image ' . $i) }}</label>
                                    <div class="media-image-setting">
                                        {!! Form::mediaImage('homepage_image_' . $i, setting('homepage_image_' . $i)) !!}
                                    </div>
                                </div>
                            @endfor
                        </div>


                             <!-- Video upload fields (visible when media type is video) -->
                        <div id="video-fields" style="{{ setting('homepage_media_type', 'image') !== 'video' ? 'display:none;' : '' }}">
                            @for($i = 1; $i <= 4; $i++)
                                <div class="form-group">
                                    <label class="text-title-field" for="homepage_video_{{ $i }}">{{ trans('Homepage Video ' . $i) }}</label>
                                    <input type="text" class="next-input" name="homepage_video_{{ $i }}" 
                                           id="homepage_video_{{ $i }}" 
                                           value="{{ setting('homepage_video_' . $i) }}"
                                           placeholder="Enter video URL or path">
                                    @if(setting('homepage_video_' . $i))
                                    <div class="video-preview mt-2">
                                        <video width="320" height="240" controls>
                                            <source src="{{ setting('homepage_video_' . $i) }}" type="video/mp4">
                                            Your browser does not support the video tag.
                                        </video>
                                    </div>
                                    @endif
                                </div>
                            @endfor




                            <div class="form-group">
                                    <label class="text-title-field" for="middle_video">{{ trans('Middle Video') }}</label>
                                    <input type="text" class="next-input" name="middle_video" 
                                           id="middle_video" 
                                           value="{{ setting('middle_video') }}"
                                           placeholder="Enter video URL or path">
                                    @if(setting('middle_video'))
                                    <div class="video-preview mt-2">
                                        <video width="320" height="240" controls>
                                            <source src="{{ setting('middle_video') }}" type="video/mp4">
                                            Your browser does not support the video tag.
                                        </video>
                                    </div>
                                    @endif
                            </div>


                            <div class="form-group">
                            <label class="text-title-field"
                                   for="total_customers">{{ trans('Total Customers') }}</label>
                            <input type="number" class="next-input" name="total_customers" id="total_customers"
                                   value="{{ setting('total_customers') }}">
                            </div>



                            <div class="form-group">
                            <label class="text-title-field"
                                   for="total_revenue">{{ trans('Total Revenue') }}</label>
                            <input type="number" class="next-input" name="total_revenue" id="total_revenue"
                                   value="{{ setting('total_revenue') }}">
                            </div>



                            <div class="form-group">
                            <label class="text-title-field"
                                   for="total_years_of_work">{{ trans('Total Years Of Work') }}</label>
                            <input type="number" class="next-input" name="total_years_of_work" id="total_years_of_work"
                                   value="{{ setting('total_years_of_work') }}">
                            </div>



                            <div class="form-group">
                            <label class="text-title-field"
                                   for="top_performing_agents">{{ trans('Top Performing Agents') }}</label>
                            <input type="number" class="next-input" name="top_performing_agents" id="top_performing_agents"
                                   value="{{ setting('top_performing_agents') }}">
                            </div>



                            <div class="form-group">
                            <label class="text-title-field"
                                   for="total_languages">{{ trans('Total Languages') }}</label>
                            <input type="number" class="next-input" name="total_languages" id="total_languages"
                                   value="{{ setting('total_languages') }}">
                            </div>

                        </div>

                    </div>
                </div>

            </div>


            {{-- FAQ Settings --}}
            <div class="flexbox-annotated-section">
                <div class="flexbox-annotated-section-annotation">
                    <div class="annotated-section-title pd-all-20">
                        <h2>{{ __('FAQ (Question / Answer)') }}</h2>
                    </div>
                    <div class="annotated-section-description pd-all-20 p-none-t">
                        <p class="color-note">{{ __('Add Frequently Asked Questions. Use + to add a row and - to remove.') }}</p>
                    </div>
                </div>
            
                <div class="flexbox-annotated-section-content">
                    <div class="wrapper-content pd-all-20">
                        @php
                            $faqs = json_decode(setting('faqs', '[]'), true) ?: [];
                        @endphp

                        <div id="faq-section">
                            <table class="table table-bordered" id="faq-table">
                                <thead>
                                    <tr>
                                        <th style="width:40%">{{ __('Question') }}</th>
                                        <th style="width:50%">{{ __('Answer') }}</th>
                                        <th style="width:10%">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(count($faqs))
                                        @foreach($faqs as $f)
                                            <tr class="faq-row">
                                                <td>
                                                    <input type="text" name="faq_question[]" class="next-input" value="{{ old('faq_question[]', $f['question'] ?? '') }}" placeholder="{{ __('Enter question') }}">
                                                </td>
                                                <td>
                                                    <textarea name="faq_answer[]" class="next-input" rows="2" placeholder="{{ __('Enter answer') }}">{{ old('faq_answer[]', $f['answer'] ?? '') }}</textarea>
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-danger btn-sm remove-faq" title="{{ __('Remove') }}">−</button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                      
                                        <tr class="faq-row">
                                            <td>
                                                <input type="text" name="faq_question[]" class="next-input" value="" placeholder="{{ __('Enter question') }}">
                                            </td>
                                            <td>
                                                <textarea name="faq_answer[]" class="next-input" rows="2" placeholder="{{ __('Enter answer') }}"></textarea>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-danger btn-sm remove-faq" title="{{ __('Remove') }}">−</button>
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        
                            <div class="mt-2">
                                <button type="button" class="btn btn-success" id="add-faq-row">+ {{ __('Add FAQ') }}</button>
                            </div>
                            <p class="color-note mt-2">{{ __('Empty question + answer rows are ignored on save.') }}</p>
                        </div>
                    </div>
                </div>
            </div>




            {{-- FAQ Settings --}}
            {{-- <div class="flexbox-annotated-section">
                <div class="flexbox-annotated-section-annotation">
                    <div class="annotated-section-title pd-all-20">
                        <h2>{{ __('FAQ (Question / Answer)') }}</h2>
                    </div>
                    <div class="annotated-section-description pd-all-20 p-none-t">
                        <p class="color-note">{{ __('Add Frequently Asked Questions. Use + to add a row and - to remove.') }}</p>
                    </div>
                </div>
            
                <div class="flexbox-annotated-section-content">
                    <div class="wrapper-content pd-all-20">
                        @php
                            // saved faqs from DB (json string)
                            $savedFaqs = json_decode(setting('faqs', '[]'), true) ?: [];
                    
                            // old input (from previous submission / validation failure)
                            $oldQuestions = old('faq_question', []);
                            $oldAnswers = old('faq_answer', []);
                    
                            $rows = [];
                    
                            if (count($oldQuestions) || count($oldAnswers)) {
                                // build rows from old input so user edits persist after validation errors
                                $max = max(count($oldQuestions), count($oldAnswers));
                                for ($i = 0; $i < $max; $i++) {
                                    $rows[] = [
                                        'question' => $oldQuestions[$i] ?? '',
                                        'answer'   => $oldAnswers[$i] ?? '',
                                    ];
                                }
                            } else {
                                // no old input — use saved faqs, or default one empty row
                                if (count($savedFaqs)) {
                                    foreach ($savedFaqs as $f) {
                                        $rows[] = [
                                            'question' => $f['question'] ?? '',
                                            'answer'   => $f['answer'] ?? '',
                                        ];
                                    }
                                } else {
                                    $rows[] = ['question' => '', 'answer' => ''];
                                }
                            }
                        @endphp

                        <div id="faq-section">
                            <table class="table table-bordered" id="faq-table">
                                <thead>
                                    <tr>
                                        <th style="width:40%">{{ __('Question') }}</th>
                                        <th style="width:50%">{{ __('Answer') }}</th>
                                        <th style="width:10%">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($rows as $row)
                                        <tr class="faq-row">
                                            <td>
                                                <input type="text"
                                                       name="faq_question[]"
                                                       class="next-input"
                                                       value="{{ e($row['question']) }}"
                                                       placeholder="{{ __('Enter question') }}">
                                            </td>
                                            <td>
                                                <textarea name="faq_answer[]"
                                                          class="next-input"
                                                          rows="2"
                                                          placeholder="{{ __('Enter answer') }}">{{ e($row['answer']) }}</textarea>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-danger btn-sm remove-faq" title="{{ __('Remove') }}">−</button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        
                            <div class="mt-2">
                                <button type="button" class="btn btn-success" id="add-faq-row">+ {{ __('Add FAQ') }}</button>
                            </div>
                            <p class="color-note mt-2">{{ __('Empty question + answer rows are ignored on save.') }}</p>
                        </div>
                    </div>
                </div>
            </div> --}}



            <div class="flexbox-annotated-section">

                <div class="flexbox-annotated-section-annotation">
                    <div class="annotated-section-title pd-all-20">
                        <h2>{{ trans('core/setting::setting.general.admin_appearance_title') }}</h2>
                    </div>
                    <div class="annotated-section-description pd-all-20 p-none-t">
                        <p class="color-note">{{ trans('core/setting::setting.general.admin_appearance_description') }}</p>
                    </div>
                </div>

                <div class="flexbox-annotated-section-content">
                    <div class="wrapper-content pd-all-20">
                        <div class="form-group">
                            <label class="text-title-field"
                                   for="admin-logo">{{ trans('core/setting::setting.general.admin_logo') }}
                            </label>
                            <div class="admin-logo-image-setting">
                                {!! Form::mediaImage('admin_logo', setting('admin_logo'), ['allow_thumb' => false]) !!}
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="text-title-field"
                                   for="admin-favicon">{{ trans('core/setting::setting.general.admin_favicon') }}
                            </label>
                            <div class="admin-favicon-image-setting">
                                {!! Form::mediaImage('admin_favicon', setting('admin_favicon'), ['allow_thumb' => false]) !!}
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="text-title-field"
                                   for="admin_title">{{ trans('core/setting::setting.general.admin_title') }}</label>
                            <input data-counter="120" type="text" class="next-input" name="admin_title" id="admin_title"
                                   value="{{ setting('admin_title', config('app.name')) }}">
                        </div>

                        <div class="form-group">

                            <label class="text-title-field"
                                   for="rich_editor">{{ trans('core/setting::setting.general.rich_editor') }}
                            </label>
                            <label class="hrv-label">
                                <input type="radio" name="rich_editor" class="hrv-radio" value="ckeditor"
                                       @if (setting('rich_editor', 'ckeditor') == 'ckeditor') checked @endif>{{ __('CKEditor') }}
                            </label>
                            <label class="hrv-label">
                                <input type="radio" name="rich_editor" class="hrv-radio" value="tinymce"
                                       @if (setting('rich_editor', 'ckeditor') == 'tinymce') checked @endif>{{ __('TinyMCE') }}
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="text-title-field"
                                   for="default_admin_theme">{{ trans('core/setting::setting.general.default_admin_theme') }}
                            </label>
                            <div class="ui-select-wrapper">
                                <select name="default_admin_theme" class="ui-select" id="default_admin_theme">
                                    @foreach(Assets::getThemes() as $theme => $path)
                                        <option value="{{ $theme }}" @if (setting('default_admin_theme', config('core.base.general.default-theme')) === $theme) selected @endif>
                                            {{ Str::studly($theme) }}
                                        </option>
                                    @endforeach
                                </select>
                                <svg class="svg-next-icon svg-next-icon-size-16">
                                    <use xmlns:xlink="http://www.w3.org/1999/xlink" xlink:href="#select-chevron"></use>
                                </svg>
                            </div>
                        </div>

                        <div class="form-group">
                                <input type="hidden" name="enable_change_admin_theme" value="0">
                                <label><input type="checkbox" class="hrv-checkbox" value="1"
                                              @if (setting('enable_change_admin_theme')) checked @endif name="enable_change_admin_theme"> {{ trans('core/setting::setting.general.enable_change_admin_theme') }} </label>
                        </div>

                        <div class="form-group">
                            <input type="hidden" name="enable_multi_language_in_admin" value="0">
                            <label><input type="checkbox" class="hrv-checkbox" value="1"
                                          @if (setting('enable_multi_language_in_admin')) checked @endif name="enable_multi_language_in_admin"> {{ trans('core/setting::setting.general.enable_multi_language_in_admin') }} </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flexbox-annotated-section">
                <div class="flexbox-annotated-section-annotation">
                    <div class="annotated-section-title pd-all-20">
                        <h2>{{ trans('core/setting::setting.general.cache_block') }}</h2>
                    </div>
                    <div class="annotated-section-description pd-all-20 p-none-t">
                        <p class="color-note">{{ trans('core/setting::setting.general.cache_description') }}</p>
                    </div>
                </div>

                <div class="flexbox-annotated-section-content">
                    <div class="wrapper-content pd-all-20">

                        <div class="form-group">
                            <label class="text-title-field"
                                   for="enable_cache">{{ trans('core/setting::setting.general.enable_cache') }}
                            </label>
                            <label class="hrv-label">
                                <input type="radio" name="enable_cache" class="hrv-radio" value="1" @if (setting('enable_cache')) checked @endif>
                                {{ trans('core/setting::setting.general.yes') }}
                            </label>
                            <label class="hrv-label">
                                <input type="radio" name="enable_cache" class="hrv-radio" value="0" @if (!setting('enable_cache')) checked @endif>
                                {{ trans('core/setting::setting.general.no') }}
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="text-title-field"
                                   for="cache_time">{{ trans('core/setting::setting.general.cache_time') }}</label>
                            <input type="number" class="next-input" name="cache_time" id="cache_time"
                                   value="{{ setting('cache_time', 10) }}">
                        </div>

                        <div class="form-group">
                            <label class="text-title-field"
                                   for="enable_cache">{{ trans('core/setting::setting.general.cache_admin_menu') }}
                            </label>
                            <label class="hrv-label">
                                <input type="radio" name="cache_admin_menu_enable" class="hrv-radio" value="1" @if (setting('cache_admin_menu_enable')) checked @endif>
                                {{ trans('core/setting::setting.general.yes') }}
                            </label>
                            <label class="hrv-label">
                                <input type="radio" name="cache_admin_menu_enable" class="hrv-radio" value="0" @if (!setting('cache_admin_menu_enable')) checked @endif>
                                {{ trans('core/setting::setting.general.no') }}
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            {!! apply_filters(BASE_FILTER_AFTER_SETTING_CONTENT, null) !!}

            <div class="flexbox-annotated-section" style="border: none">
                <div class="flexbox-annotated-section-annotation">
                    &nbsp;
                </div>
                <div class="flexbox-annotated-section-content">
                    <button class="btn btn-info" type="submit">{{ trans('core/setting::setting.save_settings') }}</button>
                </div>
            </div>
        </div>
    {!! Form::close() !!}






@endsection

@push('footer')
  <script>
    $(document).ready(function () {



        
           // --- FAQ dynamic rows ---
        function addFaqRow(question = '', answer = '') {
            var $row = $('<tr class="faq-row">\
                <td><input type="text" name="faq_question[]" class="next-input" placeholder="Enter question" /></td>\
                <td><textarea name="faq_answer[]" class="next-input" rows="2" placeholder="Enter answer"></textarea></td>\
                <td class="text-center"><button type="button" class="btn btn-danger btn-sm remove-faq" title="Remove">−</button></td>\
            </tr>');
        
            $row.find('input[name="faq_question[]"]').val(question);
            $row.find('textarea[name="faq_answer[]"]').val(answer);
            $('#faq-table tbody').append($row);
        }
    
        // Add new empty row
        $('#add-faq-row').on('click', function (e) {
            e.preventDefault();
            addFaqRow();
        });
    
        // Remove row (delegated)
        $(document).on('click', '.remove-faq', function (e) {
            e.preventDefault();
            // If only one row left, clear it instead of removing to keep form structure
            if ($('#faq-table tbody tr').length === 1) {
                $(this).closest('tr').find('input[name="faq_question[]"]').val('');
                $(this).closest('tr').find('textarea[name="faq_answer[]"]').val('');
                return;
            }
            $(this).closest('tr').remove();
        });
    
        // Optional: ensure there is at least one row on page load
        if ($('#faq-table tbody tr').length === 0) {
            addFaqRow();
        }





        // Function to handle media type change
        function handleMediaTypeChange() {
            var selectedValue = $('#homepage_media_type').val();
         
            if (selectedValue === 'image') {
                $('#image-fields').show();
                $('#video-fields').hide();
            } else {
                $('#image-fields').hide();
                $('#video-fields').show();
            }
        }

        // Function to handle video URL changes and preview
        function handleVideoUrlChange() {
            var inputId = $(this).attr('id');
            var videoNumber = inputId.replace('homepage_video_', '');
            var videoUrl = $(this).val();
            var previewElement = $('#video_preview_' + videoNumber);
            
            if (videoUrl) {
                previewElement.find('source').attr('src', videoUrl);
                previewElement.find('video')[0].load();
                previewElement.show();
            } else {
                previewElement.hide();
            }
        }

        // Initialize video previews with existing values
        function initializeVideoPreviews() {
            $('input[id^="homepage_video_"]').each(function() {
                var videoUrl = $(this).val();
                if (videoUrl) {
                    var videoNumber = $(this).attr('id').replace('homepage_video_', '');
                    $('#video_preview_' + videoNumber + ' source').attr('src', videoUrl);
                    $('#video_preview_' + videoNumber).show();
                }
            });
        }

        // Set up event handlers
        $(document).on('change', '#homepage_media_type', handleMediaTypeChange);
        $(document).on('change', 'input[id^="homepage_video_"]', handleVideoUrlChange);

        // Trigger the change event on page load
        $('#homepage_media_type').trigger('change');
        
        // Initialize video previews
        initializeVideoPreviews();
    });
</script>

<style>
    .video-preview {
        background: #f8f9fa;
        padding: 10px;
        border-radius: 4px;
        margin-top: 5px;
    }
    .video-preview video {
        max-width: 100%;
    }
</style>
@endpush
