<?php

declare(strict_types=1);

use App\Actions\AcceptInvite;
use App\Actions\SaveIdea;
use App\Enums\BlockStatus;
use App\Enums\EventType;
use App\Enums\IdeaStatus;
use App\Livewire\IdeaDetail;
use App\Livewire\IdeaForm;
use App\Livewire\ManageMembers;
use App\Livewire\StatusBlocks;
use App\Models\Event;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Invite;
use App\Models\Member;
use App\Models\StatusBlock;
use App\Models\Todo;
use App\Models\Trip;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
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
    private const VOTES = ['Skip' => 0, 'Happy to go along' => 1, 'Keen' => 2, 'Must do' => 3];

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

    /** A to-do assigned to this traveller. */
    public function hasToDo(string $title, string $due, bool $done = false): void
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
final class TripHome extends Page {}
