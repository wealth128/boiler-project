<?php

use App\Http\Controllers\Encode\ReturnToRecords;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Patient;
use App\Models\Visit;
use App\Services\PageAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;

/*
 * Step 7h-2: the text typed in a Patient Records search (a patient's name)
 * is never readable in the browser's address bar, history list (Ctrl + H)
 * or address suggestions, which stay on a shared PC after Log out.
 *
 * The search box sends ?q= in Inertia's own request, which the browser does
 * not keep. The address the page then shows has the text encrypted as ?s=
 * (PageAddress). Refresh, Back, the paging links and Edit's way back send
 * ?s=, and the server reads the text again. The other filters stay readable.
 */

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-10-09 14:00', 'Asia/Manila'));

    $this->admin = userWithRole('admin');
    $this->santos = Patient::factory()->create(['last_name' => 'Santos', 'first_name' => 'Maria']);
    $this->reyes = Patient::factory()->create(['last_name' => 'Reyes', 'first_name' => 'Jose']);
    $this->santosVisit = Visit::factory()->create(['patient_id' => $this->santos->id, 'visited_at' => now()->setTime(9, 0)]);
    $this->reyesVisit = Visit::factory()->create(['patient_id' => $this->reyes->id, 'visited_at' => now()->setTime(10, 0)]);
});

function siaInertiaHeaders(): array
{
    $version = (string) app(HandleInertiaRequests::class)->version(Request::create('/'));

    return ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'X-Inertia-Version' => $version];
}

/** The Inertia page object, from the page's HTML or the Inertia JSON. @return array<string, mixed> */
function siaPage(TestResponse $response): array
{
    return $response->headers->get('X-Inertia') === 'true' ? $response->json() : $response->inertiaPage();
}

/** The query of a page address as [key => value]. @return array<string, string> */
function siaQuery(string $url): array
{
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    return $query;
}

it('shows the typed search only encrypted in the address of Patient Records', function (string $path, array $headers) {
    $page = siaPage($this->actingAs($this->admin)->get("{$path}?q=Santos", $headers)->assertOk());
    $query = siaQuery($page['url']);

    expect($page['url'])->not->toContain('Santos')->not->toContain('santos')
        ->and($query)->not->toHaveKey('q')
        ->and($query)->toHaveKey('s')
        ->and(PageAddress::decrypt($query['s']))->toBe('Santos')
        // The search box still shows the text, and the paging links get the encrypted form.
        ->and($page['props']['filters']['q'])->toBe('Santos')
        ->and(PageAddress::decrypt($page['props']['searchToken']))->toBe('Santos');
})->with([
    'Visits tab' => '/records/visits',
    'Patients tab' => '/records/patients',
])->with([
    'typed in the search box (Inertia JSON)' => fn () => siaInertiaHeaders(),
    'opened as a whole page' => [[]],
]);

it('finds the same records again from the encrypted search (Refresh, Back, paging, Edit\'s way back)', function () {
    $token = PageAddress::encrypt('Santos');

    $page = siaPage($this->actingAs($this->admin)->get('/records/visits?s='.urlencode($token))->assertOk());
    $visitNos = array_column($page['props']['visits']['data'], 'visit_no');

    expect($page['props']['filters']['q'])->toBe('Santos')
        ->and($visitNos)->toBe([$this->santosVisit->visit_no]);

    $patients = siaPage($this->get('/records/patients?s='.urlencode($token))->assertOk());

    expect(array_column($patients['props']['patients']['data'], 'patient_no'))->toBe([$this->santos->patient_no]);
});

it('keeps the other filters and the page readable in the address', function () {
    $page = siaPage($this->actingAs($this->admin)
        ->get('/records/visits?from=2026-09-01&to=2026-10-09&category=ER&q=santos&per_page=20', siaInertiaHeaders())
        ->assertOk());

    expect(siaQuery($page['url']))->toMatchArray(['from' => '2026-09-01', 'to' => '2026-10-09', 'category' => 'ER', 'per_page' => '20'])
        ->not->toHaveKey('q')
        ->toHaveKey('s');
});

it('puts a new encrypted value in the address every time, which never shows the text', function () {
    $first = PageAddress::encrypt('Santos');
    $second = PageAddress::encrypt('Santos');

    expect($first)->not->toBe($second)
        ->and($first)->not->toContain('Santos')
        ->and(PageAddress::decrypt($first))->toBe('Santos')
        ->and(PageAddress::encrypt(''))->toBeNull()
        ->and(PageAddress::encrypt('   '))->toBeNull();
});

it('treats a damaged or made-up encrypted search as no search', function (string $s) {
    $page = siaPage($this->actingAs($this->admin)->get('/records/visits?s='.urlencode($s))->assertOk());

    expect($page['props']['filters']['q'])->toBe('')
        ->and($page['props']['visits']['data'])->toHaveCount(2)
        ->and(siaQuery($page['url']))->not->toHaveKey('s');
})->with([
    'made up' => 'santos',
    'damaged' => fn () => substr(PageAddress::encrypt('Santos'), 0, -6).'AAAAAA',
]);

it('treats ?s[]= (a list) as no search', function () {
    $this->actingAs($this->admin)->get('/records/visits?s[]=x')->assertOk()
        ->assertInertia(fn ($page) => $page->where('filters.q', ''));
});

it('lets a newly typed search win over the encrypted one already in the address', function () {
    $old = PageAddress::encrypt('Santos');

    $page = siaPage($this->actingAs($this->admin)
        ->get('/records/visits?q=Reyes&s='.urlencode($old), siaInertiaHeaders())
        ->assertOk());

    expect($page['props']['filters']['q'])->toBe('Reyes')
        ->and(array_column($page['props']['visits']['data'], 'visit_no'))->toBe([$this->reyesVisit->visit_no])
        ->and(PageAddress::decrypt(siaQuery($page['url'])['s']))->toBe('Reyes');
});

it('adds nothing to the address when there is no search, and caps a very long search', function () {
    $plain = siaPage($this->actingAs($this->admin)->get('/records/visits?from=2026-09-01', siaInertiaHeaders()));

    expect(siaQuery($plain['url']))->not->toHaveKey('s')->not->toHaveKey('q');

    $long = siaPage($this->get('/records/visits?q='.str_repeat('a', 5000), siaInertiaHeaders())->assertOk());

    expect(mb_strlen(PageAddress::decrypt(siaQuery($long['url'])['s'])))->toBe(PageAddress::MAX_LENGTH);
});

it('leaves the address of other pages as Inertia makes it', function () {
    $this->actingAs($this->admin);

    expect(siaPage($this->get('/audit-log?record=V-000001&page=1', siaInertiaHeaders()))['url'])->toBe('/audit-log?page=1&record=V-000001')
        ->and(siaPage($this->get('/reports', siaInertiaHeaders()))['url'])->toBe('/reports');
});

it('goes back from Edit to Records with the encrypted search, and finds the same records', function () {
    $records = '/records/visits?from=2026-09-01&s='.urlencode(PageAddress::encrypt('Santos')).'&to=2026-10-09';

    expect(ReturnToRecords::from($records, $this->admin))->toBe($records);

    $page = siaPage($this->actingAs($this->admin)->get($records)->assertOk());

    expect($page['props']['filters']['q'])->toBe('Santos');
});

it('keeps the encrypted search when a page past the last one sends the browser back to the last page', function () {
    $token = PageAddress::encrypt('Santos');

    $location = $this->actingAs($this->admin)
        ->get('/records/visits?per_page=10&page=9&s='.urlencode($token))
        ->assertRedirect()
        ->headers->get('Location');

    expect($location)->not->toContain('Santos')
        ->and(PageAddress::decrypt(siaQuery($location)['s']))->toBe('Santos');
});
