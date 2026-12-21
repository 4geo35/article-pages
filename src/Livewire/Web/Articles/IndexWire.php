<?php

namespace GIS\ArticlePages\Livewire\Web\Articles;

use GIS\ArticleLabels\Models\ArticleLabel;
use GIS\ArticlePages\Models\Article;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class IndexWire extends Component
{
    use WithPagination;

    /* ------------------------------------------------------------
     | Публичное состояние и query string
     * ----------------------------------------------------------- */

    public mixed $searchLabel = "";

    protected function queryString(): array
    {
        return [
            "searchLabel" => ["as" => "label", "except" => ""],
        ];
    }

    /* ------------------------------------------------------------
     | Lifecycle: что происходит при загрузке и обновлении
     * ----------------------------------------------------------- */

    public function mount(): void
    {
        if (is_array($this->searchLabel)) {
            $this->searchLabel = implode(",", array_values($this->searchLabel));
        }
    }

    public function updatedSearchLabel(mixed $value): void
    {
        if (is_array($value)) {
            $value = implode(',', array_values($value));
        }

        $this->searchLabel = $this->normalizeLabelString(
            explode(',', (string) $value)
        );
    }

    /* ------------------------------------------------------------
     | Действия пользователя (публичные экшены)
     * ----------------------------------------------------------- */

    public function switchLabel(string $slug): void
    {
        $this->resetPage();

        $slugs = $this->getLabelSlugs();
        if (in_array($slug, $slugs)) {
            $slugs = array_diff($slugs, [$slug]);
        } else {
            $slugs[] = $slug;
        }

        $this->searchLabel = $this->normalizeLabelString($slugs);
    }

    /* ------------------------------------------------------------
     | Рендер
     * ----------------------------------------------------------- */

    public function render(): View
    {
        $articleModelClass = config("article-pages.customArticleModel") ?? Article::class;
        $query = $articleModelClass::query()
            ->whereNotNull("published_at")
            ->where("published_at", "<", now(date_helper()->timeZone));

        $slugs = $this->getLabelSlugs();

        if (config("article-labels")) {
            if (! empty($slugs)) {
                $query->whereHas("labels", fn($q) => $q->whereIn("slug", $slugs));
            }
            $query->with([
                "image", "labels" => function ($builder) {
                    $builder->select("id", "title", "slug");
                    $builder->orderBy("priority");
                }
            ]);
        } else {
            $query->with("image");
        }

        $query->orderBy("fixed_at", "desc")
            ->orderBy("published_at", "desc");

        $articles = $query->paginate();

        if (config("article-labels")) {
            $labelModelClass = config("article-labels.customLabelModel") ?? ArticleLabel::class;
            $labels = $labelModelClass::query()
                ->select("id", "title", "slug")
                ->orderBy("priority")
                ->get();
        } else {
            $labels = null;
        }
        return view('ap::livewire.web.articles.index-wire', compact("articles", "labels"));
    }

    /* ------------------------------------------------------------
     | Вычисляемые свойства
     * ----------------------------------------------------------- */

    #[Computed]
    public function searchLabelSlugs(): array
    {
        return $this->getLabelSlugs();
    }

    /* ------------------------------------------------------------
     | Внутренняя логика (protected)
     * ----------------------------------------------------------- */

    protected function getLabelSlugs(): array
    {
        if (empty($this->searchLabel)) {
            return [];
        }

        $raw = is_array($this->searchLabel)
            ? $this->searchLabel
            : explode(',', (string) $this->searchLabel);

        $slugs = array_map('trim', $raw);
        $slugs = array_filter($slugs);

        // Оставляем только валидные slug: a-z, 0-9, -
        $slugs = array_filter($slugs, fn ($s) => preg_match('/^[a-z0-9-]+$/u', $s));

        // Защита от огромного количества меток
        return array_slice(array_values($slugs), 0, 10);
    }

    protected function normalizeLabelString(array $slugs): string
    {
        $slugs = array_filter(array_map('trim', $slugs));
        $slugs = array_filter($slugs, fn ($s) => preg_match('/^[a-z0-9-]+$/u', $s));

        $slugs = array_unique(array_values($slugs));
        sort($slugs);

        return implode(',', array_slice($slugs, 0, 10));
    }
}
