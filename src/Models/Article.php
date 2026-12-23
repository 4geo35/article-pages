<?php

namespace GIS\ArticlePages\Models;

use GIS\ArticleLabels\Models\ArticleLabel;
use GIS\ArticlePages\Interfaces\ArticleModelInterface;
use GIS\Fileable\Traits\ShouldImage;
use GIS\Metable\Traits\ShouldMeta;
use GIS\TraitsHelpers\Traits\ShouldHumanDate;
use GIS\TraitsHelpers\Traits\ShouldHumanPublishDate;
use GIS\TraitsHelpers\Traits\ShouldSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model implements ArticleModelInterface
{
    use HasFactory, ShouldSlug, ShouldHumanDate, ShouldImage, ShouldMeta, ShouldHumanPublishDate;

    protected $fillable = [
        "title",
        "slug",
        "short",
        "published_at",
        "fixed_at",
    ];

    public function blocks(): HasMany
    {
        $blockModelClass = config("article-pages.customArticleBlockModel") ?? ArticleBlock::class;
        return $this->hasMany($blockModelClass, "article_id");
    }

    public function labels(): BelongsToMany
    {
        if (! config("article-labels")) {
            return new BelongsToMany($this->newQuery(), $this, "", "", "", "", "");
        } else {
            $labelModelClass = config("article-labels.customLabelModel") ?? ArticleLabel::class;
            return $this->belongsToMany($labelModelClass);
        }
    }

    public function metaImageUrl(): ?string
    {
        return $this->image ? $this->getMetaImageUrlByFileName($this->image->file_name) : null;
    }
}
