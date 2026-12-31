<?php

declare(strict_types=1);

use App\Actions\AcceptInvite;
use App\Actions\SaveIdea;
use App\Enums\BlockStatus;
use App\Enums\EventType;
use App\Enums\IdeaStatus;
use App\Livewire\EventForm;
use App\Livewire\IdeaDetail;
use App\Livewire\IdeaForm;
use App\Livewire\ManageMembers;
use App\Livewire\StatusBlocks;
use App\Livewire\TodoForm;
use App\Livewire\TodoList;
use App\Livewire\TripSettings;
use App\Livewire\VoteButtons;
use App\Models\Event;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Invite;
use App\Models\Member;
use App\Models\StatusBlock;
use App\Models\Todo;
use App\Models\Trip;
use App\Models\User;
use App\Support\SafeFetch;
use Carbon\CarbonImmutable;
use Dom\HTMLDocument;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\AssertionFailedError;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Domain helpers for acceptance scenarios. Scenarios speak in trips, members,
 * ideas, votes, to-dos and deadlines; the plumbing lives here.
 */

/**
 * A trip organized by Alex, with the named members already on it.
 *
 * @return list<Traveller> [Alex the organizer, ...members in the order given]
 */
function aTripWith(string ...$memberNames): array
{
    $trip = Trip::factory()->create(['name' => 'Scotland 2028']);

    $alex = Member::factory()->organizer()->for($trip)
        ->for(User::factory()->state(['name' => 'Alex', 'email' => 'alex@example.test']))
        ->create();

    $travellers = [new Traveller($alex)];

    foreach ($memberNames as $name) {
        $member = Member::factory()->for($trip)
            ->for(User::factory()->state(['name' => $name, 'email' => Str::lower($name).'@example.test']))
            ->create();
        $travellers[] = new Traveller($member);
    }

    return $travellers;
}

/** Freeze the clock at a local time somewhere in the world. */
function itIsNow(string $localTime, string $timezone): void
{
    Carbon::setTestNow(CarbonImmutable::parse($localTime, $timezone)->utc());
}

function hoursPass(int $hours): void
{
    Carbon::setTestNow(Carbon::now()->addHours($hours));
}

final class Traveller
{
    private const VOTES = ['Skip' => 0, 'Skip it' => 0, 'Happy to go along' => 1, 'Keen' => 2, 'Must do' => 3];

    public function __construct(public Member $member) {}

    public function trip(): Trip
    {
        return $this->member->trip;
    }

    public function user(): User
    {
        return $this->member->user;
    }

    public function name(): string
    {
        return $this->user()->name;
    }

    // --- Things the app already supports -------------------------------------

    public function setsTripDates(string $startsOn, string $endsOn): void
    {
        $this->trip()->update(['starts_on' => $startsOn, 'ends_on' => $endsOn]);
    }

    /** An organizer invites someone and they follow their invite to join the trip. */
    public function invitesAndTheyJoin(string $name): Traveller
    {
        $token = Str::random(64);
        Invite::factory()->for($this->trip())->create([
            'name' => $name,
            'email' => Str::lower($name).'@example.test',
            'token_hash' => hash('sha256', $token),
            'invited_by' => $this->member->id,
        ]);

        $user = app(AcceptInvite::class)->handle($token) ?? throw new LogicException("{$name}'s invite was not accepted");

        return new Traveller($user->memberIn($this->trip()->id) ?? throw new LogicException("{$name} did not join"));
    }

    public function removes(Traveller $other): void
    {
        Livewire::actingAs($this->user())
            ->test(ManageMembers::class, ['trip' => $this->trip()])
            ->call('removeMember', $other->member->id);
    }

    /** Adds the idea through SaveIdea; scenarios that test the add-idea form use addsIdea(). */
    public function suggests(string $title, string $status = 'proposed'): Idea
    {
        $idea = app(SaveIdea::class)->handle($this->trip(), $this->member, ['title' => $title, 'category' => 'sight']);
        $idea->status = IdeaStatus::from($status);
        $idea->save();

        return $idea;
    }

    /** One of: Skip, Happy to go along, Keen, Must do. */
    public function votes(string $vote, Idea $on): void
    {
        IdeaVote::factory()->create([
            'idea_id' => $on->id,
            'member_id' => $this->member->id,
            'score' => self::VOTES[$vote] ?? throw new InvalidArgumentException("Unknown vote {$vote}"),
        ]);
    }

    /** A to-do assigned to this traveller (no due date when $due is null). */
    public function hasToDo(string $title, ?string $due = null, bool $done = false): void
    {
        $todo = new Todo(['title' => $title, 'assignee_id' => $this->member->id, 'due_on' => $due]);
        $todo->trip_id = $this->trip()->id;
        $todo->created_by = $this->member->id;
        $todo->done_at = $done ? Carbon::now() : null;
        $todo->save();
    }

    /** A trip calendar entry: deadline, window or meeting. */
    public function addsToCalendar(string $kind, string $title, string $on): void
    {
        Event::factory()->for($this->trip())->create([
            'created_by' => $this->member->id,
            'type' => EventType::from($kind),
            'title' => $title,
            'date' => $on,
        ]);
    }

    /**
     * Status blocks that are already on the trip, in the order they were added.
     * Like real data, they have not been ordered by hand yet (all share the same position).
     *
     * @param  array<string, string>  $blocks  title => status as people say it ("under review")
     */
    public function hasStatusBlocks(array $blocks): void
    {
        foreach ($blocks as $title => $status) {
            StatusBlock::factory()->for($this->trip())->create([
                'title' => $title,
                'status' => BlockStatus::from(str_replace(' ', '_', $status)),
            ]);
        }
    }

    // --- New in the trip-home plan ---------------------------------------------

    /** What this traveller sees when they open the trip home. */
    public function home(): TripHome
    {
        $html = test()->actingAs($this->user())->get(route('trips.show', $this->trip()))->assertOk()->getContent();

        return new TripHome((string) $html, $this->trip());
    }

    /** What this traveller sees on the trip home after asking to see done planning items. */
    public function homeShowingDoneItems(): TripHome
    {
        $html = test()->actingAs($this->user())->get(route('trips.show', [$this->trip(), 'showDone' => 'true']))->assertOk()->getContent();

        return new TripHome((string) $html, $this->trip());
    }

    /** Move a status block one place up the list, as this traveller. */
    public function movesUp(string $blockTitle): void
    {
        $block = $this->trip()->statusBlocks()->where('title', $blockTitle)->firstOrFail();

        $response = Livewire::actingAs($this->user())
            ->test(StatusBlocks::class, ['trip' => $this->trip()])
            ->call('moveUp', $block->id);

        try {
            $response->assertForbidden();
        } catch (AssertionFailedError) {
            return;
        }

        throw new HttpException(403);
    }

    /**
     * Change a status block's status through its form on the trip home, as this traveller.
     * Status as people say it ("in progress"). Throws an HttpException(403) when refused.
     */
    public function updatesStatus(string $blockTitle, string $to): void
    {
        $block = $this->trip()->statusBlocks()->where('title', $blockTitle)->firstOrFail();

        $form = Livewire::actingAs($this->user())
            ->test(StatusBlocks::class, ['trip' => $this->trip()])
            ->call('edit', $block->id);

        try {
            $form->assertForbidden();
        } catch (AssertionFailedError) {
            $form->set('status', str_replace(' ', '_', $to))->call('save')->assertHasNoErrors();

            return;
        }

        throw new HttpException(403);
    }

    /** Where this traveller lands when they open the app: the path of the trip home. */
    public function homeAddress(): string
    {
        $landing = test()->actingAs($this->user())->get(route('home'))->assertRedirect()->headers->get('Location');

        return (string) parse_url((string) $landing, PHP_URL_PATH);
    }

    // --- New in the ideas-board plan --------------------------------------------

    /**
     * Add an idea through the add-idea form, as this traveller.
     * Category as people say it: Sight, Activity, Restaurant, Tour, Golf, Day trip,
     * Distillery, Shopping, Other.
     */
    public function addsIdea(string $title, string $category): Idea
    {
        Livewire::actingAs($this->user())
            ->test(IdeaForm::class, ['trip' => $this->trip()])
            ->set('title', $title)
            ->set('category', Str::snake(Str::lower($category)))
            ->call('save')
            ->assertHasNoErrors();

        return $this->trip()->ideas()->where('title', $title)->sole();
    }

    /** Change an idea's title through the edit form. Throws an HttpException(403) when refused. */
    public function renames(Idea $idea, string $to): void
    {
        $form = Livewire::actingAs($this->user())
            ->test(IdeaForm::class, ['trip' => $this->trip(), 'idea' => $idea->fresh()]);

        try {
            $form->assertForbidden();
        } catch (AssertionFailedError) {
            $form->set('title', $to)->call('save')->assertHasNoErrors();

            return;
        }

        throw new HttpException(403);
    }

    /** Delete an idea from its detail page. Throws an HttpException(403) when refused. */
    public function deletes(Idea $idea): void
    {
        $response = Livewire::actingAs($this->user())
            ->test(IdeaDetail::class, ['trip' => $this->trip(), 'idea' => $idea])
            ->call('delete');

        try {
            $response->assertForbidden();
        } catch (AssertionFailedError) {
            return;
        }

        throw new HttpException(403);
    }

    /**
     * Move an idea to a status (proposed, shortlisted, planned, booked, passed) from its
     * detail page. Throws an HttpException(403) when refused.
     */
    public function moves(Idea $idea, string $to): void
    {
        $response = Livewire::actingAs($this->user())
            ->test(IdeaDetail::class, ['trip' => $this->trip(), 'idea' => $idea])
            ->set('status', $to)
            ->call('changeStatus');

        try {
            $response->assertForbidden();
        } catch (AssertionFailedError) {
            $response->assertHasNoErrors();

            return;
        }

        throw new HttpException(403);
    }

    /** What this traveller sees on the ideas board with its default filters and sort. */
    public function ideasBoard(): Page
    {
        $html = test()->actingAs($this->user())->get(route('trips.ideas', $this->trip()))->assertOk()->getContent();

        return new Page((string) $html, $this->trip());
    }

    /** What this traveller sees on an idea's detail page. */
    public function ideaPage(Idea $idea): Page
    {
        $html = test()->actingAs($this->user())->get(route('trips.ideas.show', [$this->trip(), $idea]))->assertOk()->getContent();

        return new Page((string) $html, $this->trip());
    }
    // --- New in the link-preview plan -------------------------------------------

    /**
     * Add an idea through the add-idea form by pasting a link: types any title and
     * description first, pastes the link and leaves the field, picks the category
     * and saves. Fails if the form shows any error along the way.
     */
    public function addsIdeaFromLink(string $link, string $category, string $title = '', string $description = ''): Idea
    {
        Livewire::actingAs($this->user())
            ->test(IdeaForm::class, ['trip' => $this->trip()])
            ->set('title', $title)
            ->set('description', $description)
            ->set('url', $link)
            ->assertHasNoErrors()
            ->set('category', Str::snake(Str::lower($category)))
            ->call('save')
            ->assertHasNoErrors();

        return $this->trip()->ideas()->where('created_by', $this->member->id)->latest('id')->firstOrFail();
    }

    // --- New in the voting plan -------------------------------------------------

    /**
     * Tap a score (Skip, Happy to go along, Keen, Must do) on an idea, as this traveller,
     * through the real vote buttons. Tapping your current score again clears your vote.
     * Throws an HttpException(403) when refused.
     */
    public function tapsVote(string $vote, Idea $on): void
    {
        $vote = self::VOTES[$vote] ?? throw new InvalidArgumentException("Unknown vote {$vote}");
        $response = $this->voteButtons($on)->call('vote', $vote);

        try {
            $response->assertForbidden();
        } catch (AssertionFailedError) {
            $response->assertHasNoErrors();

            return;
        }

        throw new HttpException(403);
    }

    /** Add a note to this traveller's vote on an idea, through the real vote buttons. */
    public function addsNote(string $note, Idea $on): void
    {
        $this->voteButtons($on, withNote: true)->set('note', $note)->call('saveNote')->assertHasNoErrors();
    }

    /**
     * The vote buttons as a page would mount them, with this traveller's current vote.
     *
     * @return Testable<VoteButtons>
     */
    private function voteButtons(Idea $idea, bool $withNote = false): Testable
    {
        $current = $idea->votes()->where('member_id', $this->member->id)->first();

        return Livewire::actingAs($this->user())->test(VoteButtons::class, [
            'trip' => $this->trip(),
            'idea' => $idea->fresh(),
            'score' => $current?->score,
            'note' => (string) $current?->note,
            'withNote' => $withNote,
        ]);
    }

    /** What this traveller sees on the interest matrix with its default filters and sort. */
    public function interestMatrix(): Page
    {
        $html = test()->actingAs($this->user())->get(route('trips.matrix', $this->trip()))->assertOk()->getContent();

        return new Page((string) $html, $this->trip());
    }

    // --- New in the todos-and-dates plan ------------------------------------------

    /**
     * Add a to-do through the add-to-do form, as this traveller: title, optional assignee
     * (unassigned when null), optional due date (Y-m-d) and optional idea it is for.
     * Fails if the form shows any error.
     */
    public function addsToDo(string $title, ?Traveller $assignedTo = null, ?string $due = null, ?Idea $for = null): void
    {
        Livewire::actingAs($this->user())
            ->test(TodoForm::class, ['trip' => $this->trip()])
            ->set('title', $title)
            ->set('assigneeId', (string) $assignedTo?->member->id)
            ->set('dueOn', (string) $due)
            ->set('ideaId', (string) $for?->id)
            ->call('save')
            ->assertHasNoErrors();
    }

    /** What this traveller sees on the to-do list with a filter as people say it: Mine, All open, Done. */
    public function toDos(string $filter): Page
    {
        $filters = ['Mine' => 'mine', 'All open' => 'open', 'Done' => 'done'];
        $url = route('trips.todos', ['trip' => $this->trip(), 'filter' => $filters[$filter] ?? throw new InvalidArgumentException("Unknown filter {$filter}")]);
        $html = test()->actingAs($this->user())->get($url)->assertOk()->getContent();

        return new Page((string) $html, $this->trip());
    }

    /** Tick a to-do as done on the to-do list, as this traveller. */
    public function marksDone(string $toDoTitle): void
    {
        $this->togglesToDo($toDoTitle, true);
    }

    /** Untick a done to-do on the to-do list, as this traveller. */
    public function marksNotDone(string $toDoTitle): void
    {
        $this->togglesToDo($toDoTitle, false);
    }

    private function togglesToDo(string $title, bool $done): void
    {
        Livewire::actingAs($this->user())
            ->test(TodoList::class, ['trip' => $this->trip()])
            ->call('toggle', $this->trip()->todos()->where('title', $title)->sole()->id, $done)
            ->assertOk()
            ->assertHasNoErrors();
    }

    /**
     * Add a date through the add-date form, as this traveller: kind (trip, deadline, window,
     * meeting, personal), title, day (Y-m-d) and an optional time of day (H:i) in the
     * event's timezone. Fails if the form shows any error or refuses.
     */
    public function addsDate(string $kind, string $title, string $on, ?string $at = null): void
    {
        Livewire::actingAs($this->user())
            ->test(EventForm::class, ['trip' => $this->trip()])
            ->set('type', $kind)
            ->set('title', $title)
            ->set('date', $on)
            ->set('time', $at ?? '')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('trips.dates', $this->trip()));
    }

    /** What this traveller sees on the Dates page, without the calendar beside the list. */
    public function datesPage(): Page
    {
        $html = test()->actingAs($this->user())->get(route('trips.dates', $this->trip()))->assertOk()->getContent();

        return new Page((string) preg_replace('#<aside\b.*?</aside>#s', '', (string) $html), $this->trip());
    }

    /** Set the trip's start and end dates (Y-m-d) on the trip settings page and save. */
    public function setsTripDatesInSettings(string $startsOn, string $endsOn): void
    {
        $this->savesSettings(['starts_on' => $startsOn, 'ends_on' => $endsOn]);
    }

    /** Clear the trip's start and end dates on the trip settings page and save. */
    public function clearsTripDatesInSettings(): void
    {
        $this->savesSettings(['starts_on' => '', 'ends_on' => '']);
    }

    /** Write the trip description on the trip settings page and save. */
    public function describesTheTrip(string $description): void
    {
        $this->savesSettings(['description' => $description]);
    }

    /** Change the trip name on the trip settings page and save. */
    public function renamesTheTrip(string $name): void
    {
        $this->savesSettings(['name' => $name]);
    }

    /** Change the planning and trip timezones on the trip settings page and save. */
    public function setsTimezonesInSettings(string $planning, string $trip): void
    {
        $this->savesSettings(['planning_timezone' => $planning, 'timezone' => $trip]);
    }

    /** @param  array<string, string>  $values  TripSettings fields to change before saving */
    private function savesSettings(array $values): void
    {
        Livewire::actingAs($this->user())
            ->test(TripSettings::class, ['trip' => $this->trip()->fresh()])
            ->set($values)
            ->call('save')
            ->assertHasNoErrors();
    }
}

/** A page as one traveller sees it. */
class Page
{
    public function __construct(public string $html, public Trip $trip) {}

    /** The visible text of the page, tags stripped and whitespace collapsed. */
    public function text(): string
    {
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#si', ' ', $this->html) ?? '';
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }
}

/** The trip home as one traveller sees it. */
final class TripHome extends Page
{
    /** Only the part of the home under this heading. */
    public function section(string $heading): self
    {
        foreach (HTMLDocument::createFromString($this->html, LIBXML_NOERROR)->querySelectorAll('section') as $section) {
            if (str_starts_with(trim((string) $section->querySelector('h2')?->textContent), $heading)) {
                return new self($section->innerHTML, $this->trip);
            }
        }

        throw new LogicException("The trip home has no \"{$heading}\" section.");
    }
}

/*
 * --- The web, as the app sees it in a scenario (link-preview plan) ---------------
 *
 * Scenarios never touch the real network or DNS. These helpers describe pages "out
 * there"; the app reaches them only through a faked Http client and a SafeFetch bound
 * with a fake resolver. Implementation notes for task 005:
 *  - Keep the registry of pages in the container (e.g. an app()->instance() holder), not
 *    in a static, so it resets with every test.
 *  - After each change, call Http::fake() with ONE closure that serves the registry
 *    (unknown URLs: 404), and bind app()->instance(SafeFetch::class, new SafeFetch(
 *    fn (string $host): array => ...)) resolving public hosts to 93.184.216.34 and
 *    internal hosts to 10.0.0.5 (IP-literal links need no resolver entry).
 *  - Pages are text/html with og:title, og:description and og:image meta tags. A photo
 *    link serves A_TINY_PNG (base64_decode) as image/png (host PHP has no GD).
 *  - Call Storage::fake(config()->string('filesystems.photos')) once, so copied photos
 *    land on a fake photos disk.
 */

/** A 1x1 PNG, for photos served by fake pages. */
const A_TINY_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

/** A page on the public internet with this title, description and photo. */
function aPublicPage(string $link, string $title, string $description, string $photo): void
{
    theWeb()->page($link, $title, $description, $photo, '93.184.216.34');
}

/**
 * A page on an internal address (a private-network host, or an IP literal such as the
 * cloud metadata address). It is served too, so a fetch that is not refused would leak it.
 */
function anInternalPage(string $link, string $title, string $description, string $photo): void
{
    theWeb()->page($link, $title, $description, $photo, '10.0.0.5');
}

/** A public link (say, a link shortener) that redirects to another address. */
function aLinkThatRedirects(string $link, string $to): void
{
    theWeb()->serve($link, '93.184.216.34', fn () => Http::response('', 302, ['Location' => $to]));
}

/** The pages "out there" for this test, set up the first time a scenario asks for one. */
function theWeb(): FakeWeb
{
    if (! app()->bound(FakeWeb::class)) {
        $web = new FakeWeb;
        app()->instance(FakeWeb::class, $web);
        Storage::fake(config()->string('filesystems.photos'));
        Http::fake(fn (Request $request) => isset($web->responses[$request->url()])
            ? $web->responses[$request->url()]()
            : Http::response('', 404));
        app()->instance(SafeFetch::class, new SafeFetch(
            fn (string $host): array => isset($web->hosts[$host]) ? [$web->hosts[$host]] : [],
        ));
    }

    return app(FakeWeb::class);
}

final class FakeWeb
{
    /** @var array<string, Closure> URL => response factory */
    public array $responses = [];

    /** @var array<string, string> hostname => the address it resolves to */
    public array $hosts = [];

    public function serve(string $url, string $ip, Closure $response): void
    {
        $this->responses[$url] = $response;
        $this->hosts[(string) parse_url($url, PHP_URL_HOST)] = $ip;
    }

    public function page(string $link, string $title, string $description, string $photo, string $ip): void
    {
        $html = sprintf(
            '<meta property="og:title" content="%s"><meta property="og:description" content="%s"><meta property="og:image" content="%s">',
            e($title), e($description), e($photo),
        );

        $this->serve($link, $ip, fn () => Http::response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']));
        $this->serve($photo, $ip, fn () => Http::response((string) base64_decode(A_TINY_PNG), 200, ['Content-Type' => 'image/png']));
    }
}
