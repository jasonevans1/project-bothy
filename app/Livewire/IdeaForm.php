<?php

namespace App\Livewire;

use App\Actions\FetchLinkPreview;
use App\Actions\SaveIdea;
use App\Enums\IdeaCategory;
use App\Enums\IdeaDuration;
use App\Models\Idea;
use App\Models\Trip;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class IdeaForm extends Component
{
    use WithFileUploads;

    private const PHOTO_URL_RULES = ['nullable', 'url:http,https', 'max:2048'];

    #[Locked]
    public Trip $trip;

    #[Locked]
    public ?Idea $idea = null;

    public string $title = '';

    public string $category = '';

    public string $url = '';

    public string $description = '';

    public string $region = '';

    public string $cost = '';

    public string $currency = 'GBP';

    public string $duration = '';

    public bool $bookingRequired = false;

    public string $bookAheadNote = '';

    public ?UploadedFile $photo = null;

    public bool $removePhoto = false;

    /** The preview image offered by the pasted link. Comes back from the browser, so SaveIdea treats it as untrusted. */
    public string $photoUrl = '';

    public function mount(): void
    {
        $this->authorizeSave();

        if ($idea = $this->idea) {
            $this->title = $idea->title;
            $this->category = $idea->category->value;
            $this->url = $idea->url ?? '';
            $this->description = $idea->description ?? '';
            $this->region = $idea->region ?? '';
            $this->cost = $idea->est_cost_pp_minor === null ? '' : number_format($idea->est_cost_pp_minor / 100, 2, '.', '');
            $this->currency = $idea->currency ?? 'GBP';
            $this->duration = $idea->duration->value ?? '';
            $this->bookingRequired = $idea->booking_required;
            $this->bookAheadNote = $idea->book_ahead_note ?? '';
        }
    }

    public function updatedUrl(FetchLinkPreview $preview): void
    {
        $this->authorize('create', [Idea::class, $this->trip]);

        // A photo found for the previous link doesn't belong to this one.
        $this->photoUrl = '';

        // Add form only; a half-typed link is left for save() to complain about, and costs no preview.
        if ($this->idea !== null || Validator::make(['url' => $this->url], ['url' => 'required|url:http,https'])->fails()) {
            return;
        }

        $member = auth()->user()?->memberIn($this->trip->id) ?? abort(403);
        $found = $preview->handle($member, $this->url);

        $this->title = $this->title ?: ($found['title'] ?? '');
        $this->description = $this->description ?: ($found['description'] ?? '');

        // A page can name an image our own rules would refuse, which would block the save.
        $image = $found['image'] ?? '';

        if ($this->photo === null && Validator::make(['photoUrl' => $image], ['photoUrl' => self::PHOTO_URL_RULES])->passes()) {
            $this->photoUrl = $image;
        }
    }

    public function dropPreviewPhoto(): void
    {
        $this->authorize('create', [Idea::class, $this->trip]);

        $this->photoUrl = '';
    }

    public function save(SaveIdea $saveIdea): void
    {
        $this->authorizeSave();

        $this->validate([
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::enum(IdeaCategory::class)],
            'url' => ['nullable', 'url:http,https', 'max:2048'],
            'description' => ['nullable', 'string', 'max:2000'],
            'region' => ['nullable', 'string', 'max:60'],
            'cost' => ['nullable', 'decimal:0,2', 'min:0', 'max:100000'],
            'currency' => ['required_with:cost', 'in:GBP,EUR,USD'],
            'duration' => ['nullable', Rule::enum(IdeaDuration::class)],
            'bookingRequired' => ['boolean'],
            'bookAheadNote' => ['nullable', 'string', 'max:200'],
            'photo' => ['nullable', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photoUrl' => self::PHOTO_URL_RULES,
        ]);

        // Livewire skips ConvertEmptyStringsToNull, and '' is not a valid duration or region.
        $blankToNull = fn (string $value): ?string => $value === '' ? null : $value;

        $data = [
            'title' => $this->title,
            'category' => $this->category,
            'url' => $blankToNull($this->url),
            'description' => $blankToNull($this->description),
            'region' => $blankToNull($this->region),
            'est_cost_pp_minor' => $this->cost === '' ? null : (int) round((float) $this->cost * 100),
            'currency' => $this->cost === '' ? null : $this->currency,
            'duration' => $blankToNull($this->duration),
            'booking_required' => $this->bookingRequired,
            'book_ahead_note' => $blankToNull($this->bookAheadNote),
        ];

        $by = auth()->user()?->memberIn($this->trip->id) ?? abort(403);
        $idea = $saveIdea->handle($this->trip, $by, $data, $this->photo, $this->removePhoto, $this->idea, $this->photoUrl === '' ? null : $this->photoUrl);

        $this->redirectRoute('trips.ideas.show', [$this->trip, $idea]);
    }

    public function render(): View
    {
        return view('livewire.idea-form', [
            'categories' => IdeaCategory::cases(),
            'durations' => IdeaDuration::cases(),
            'regions' => $this->trip->ideas()->whereNotNull('region')->distinct()->orderBy('region')->pluck('region'),
        ]);
    }

    private function authorizeSave(): void
    {
        if ($this->idea) {
            $this->authorize('update', $this->idea);
        } else {
            $this->authorize('create', [Idea::class, $this->trip]);
        }
    }
}
