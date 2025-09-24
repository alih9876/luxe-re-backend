<?php

namespace Botble\Page\Models;

use Botble\ACL\Models\User;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Traits\EnumCastable;
use Botble\Revision\RevisionableTrait;
use Botble\Slug\Traits\SlugTrait;
use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Page extends BaseModel
{
    use RevisionableTrait;
    use SlugTrait;
    use EnumCastable;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'pages';

    /**
     * @var mixed
     */
    protected $revisionEnabled = true;

    /**
     * @var mixed
     */
    protected $revisionCleanup = true;

    /**
     * @var int
     */
    protected $historyLimit = 20;

    /**
     * @var array
     */
    protected $dontKeepRevisionOf = ['content'];

    /**
     * The date fields for the model.clear
     *
     * @var array
     */
    protected $dates = [
        'created_at',
        'updated_at',
    ];

    /**
     * @var array
     */
    protected $casts = [
        'status' => BaseStatusEnum::class,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'content',
        'image',
        'template',
        'description',
        'is_featured',
        'status',
        'page_title',
        'page_description',
        'about_us_video1',
        'about_us_video2',
        'about_us_video3',
        'about_us_video4',
        'about_us_image2',
        'about_us_image3',
        'about_us_image4',
        'about_us_video5',
        'about_us_image1',
        'about_us_image5',
        'about_us_media_type',
        'about_us_sectiontwo_video_1',
        'about_us_sectiontwo_image_1',
        'about_us_sectiontwo_video_2',
        'about_us_sectiontwo_image_2',
        'about_us_sectiontwo_video_3',
        'about_us_sectiontwo_image_3',
        'about_us_main_video',
        'about_us_assisting_section_image',
        'our_team_video',
        'our_team_title',
        'our_team_sub_title',
        'career_video',
        'commercial_video',
        'commercial_secondary_description',
        'user_id',
    ];

    /**
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class)->withDefault();
    }
}
