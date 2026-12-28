<?php

namespace Tests\Feature\Site;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;
use App\Site\ContentType;
use App\Site\Editor;
use App\Site\PhotoForm;
use App\Site\Photos;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Photos, what shows when a page is shared, and visit counts. */
class FoundationsTest extends SiteTestCase
{
    private const BROWSER = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Safari/604.1';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(Photos::DISK);
        $this->withHeader('User-Agent', self::BROWSER);
    }

    private function eventForm(array $more = []): array
    {
        return $more + ['title' => 'Barrio Fiesta', 'parent_id' => $this->city()->id, 'starts_at' => '2027-01-26T10:00', 'publish' => '1'];
    }

    private function event(User $owner, array $metadata = []): Item
    {
        return $this->make(ContentType::EVENT, ['title' => 'Barrio Fiesta', 'slug' => 'barrio-fiesta', 'summary' => 'A day of food and dance.',
            'parent_id' => $this->city()->id, 'metadata' => $metadata + ['approved' => true, 'startsAt' => '2027-01-26T10:00']], $owner);
    }

    private function path(string $url): string
    {
        return substr($url, strlen(Photos::PREFIX));
    }

    public function test_photos_are_resized_kept_shown_and_deleted(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/account/new/event', $this->eventForm([
            'image_file' => UploadedFile::fake()->image('poster.jpg', 3000, 2000),
            'photos' => [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.png', 500, 500)],
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $event = Item::query()->where('content_type', ContentType::EVENT)->firstOrFail();
        $cover = $event->metadata['imageUrl'];
        $gallery = Photos::gallery($event->metadata);
        $this->assertSame([1600, 1067], Photos::size($cover));
        $this->assertSame([640, 427], Photos::size($cover) ? array_slice(getimagesize(Storage::disk(Photos::DISK)->path($this->path(Photos::card($cover)))), 0, 2) : null);
        $this->assertCount(2, $gallery);
        $this->assertStringEndsWith('.png', $gallery[1]['url']);
        $this->assertCount(6, Storage::disk(Photos::DISK)->allFiles());

        $page = '/cities/vic/melbourne/whats-happening/barrio-fiesta';
        $this->get($page)->assertOk()->assertSee('src="'.$cover.'"', false)->assertSee(Photos::card($gallery[0]['url']), false);
        $this->get("/account/items/{$event->id}/edit")->assertOk()->assertSee('photos[]', false);

        // A caption, one photo removed, and the cover left alone.
        $this->put("/account/items/{$event->id}", $this->eventForm([
            'image_url' => '',
            'captions' => [PhotoForm::idOf($gallery[0]['url']) => 'The <b>tinikling</b>'],
            'remove_photos' => [PhotoForm::idOf($gallery[1]['url'])],
        ]))->assertSessionHasNoErrors();
        $event->refresh();
        $this->assertSame($cover, $event->metadata['imageUrl']);
        $this->assertSame([['url' => $gallery[0]['url'], 'caption' => 'The <b>tinikling</b>']], Photos::gallery($event->metadata));
        $this->assertCount(4, Storage::disk(Photos::DISK)->allFiles());
        $this->get($page)->assertSee('The &lt;b&gt;tinikling&lt;/b&gt;', false);

        $this->delete("/account/items/{$event->id}")->assertRedirect('/account');
        $this->assertSame([], Storage::disk(Photos::DISK)->allFiles());
    }

    public function test_only_real_photos_are_taken_and_a_failed_form_keeps_none(): void
    {
        $this->actingAs($this->admin());
        $php = UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1;');
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->post('/account/new/event', $this->eventForm(['image_file' => $php]))->assertSessionHasErrors('image_file');
        $this->post('/account/new/event', $this->eventForm(['photos' => [$svg]]))->assertSessionHasErrors('photos.0');
        $this->post('/account/new/event', $this->eventForm(['title' => '', 'image_file' => UploadedFile::fake()->image('p.jpg')]))->assertSessionHasErrors('title');
        // Someone else's upload cannot be claimed by its address.
        $this->post('/account/new/event', $this->eventForm(['image_url' => '/uploads/2026/12/x.jpg']))->assertSessionHasErrors('image_url');
        $this->assertSame([], Storage::disk(Photos::DISK)->allFiles());
    }

    public function test_sideways_phone_photos_are_turned_and_lose_their_details(): void
    {
        $image = imagecreatetruecolor(60, 40);
        ob_start();
        imagejpeg($image);
        $jpeg = (string) ob_get_clean();
        // An EXIF block that says "turned 90 degrees" (orientation 6).
        $tiff = "II*\0\x08\0\0\0"."\x01\0"."\x12\x01\x03\0\x01\0\0\0\x06\0\0\0"."\0\0\0\0";
        $exif = "Exif\0\0".$tiff;
        $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);

        $url = app(Photos::class)->store(UploadedFile::fake()->createWithContent('phone.jpg', $jpeg));
        $this->assertSame([40, 60], Photos::size($url));
        $this->assertStringNotContainsString('Exif', Storage::disk(Photos::DISK)->get($this->path($url)));
    }

    public function test_an_outside_picture_can_be_taken_off_and_a_profile_has_a_photo(): void
    {
        $member = $this->member();
        $business = $this->business($member, metadata: ['logoUrl' => 'https://example.com/logo.png']);
        $form = ['title' => $business->title, 'slug' => $business->slug, 'parent_id' => $business->parent_id, 'categories' => ['bakeries-and-pastry-shops'], 'publish' => '1'];
        $this->actingAs($member)->put("/account/items/{$business->id}", $form + ['logo_url' => 'https://example.com/logo.png'])->assertSessionHasNoErrors();
        $this->assertSame('https://example.com/logo.png', $business->refresh()->metadata['logoUrl']);
        $this->put("/account/items/{$business->id}", $form + ['logo_url' => ''])->assertSessionHasNoErrors();
        $this->assertArrayNotHasKey('logoUrl', $business->refresh()->metadata);

        $this->put('/account/profile', ['name' => 'Juan', 'username' => 'juan', 'public' => '1', 'image_file' => UploadedFile::fake()->image('me.jpg', 300, 300)])->assertSessionHasNoErrors();
        $this->get('/users/juan')->assertOk()->assertSee('-card.jpg', false);
    }

    public function test_shared_pages_say_what_they_are(): void
    {
        $admin = $this->admin();
        $photo = app(Photos::class)->store(UploadedFile::fake()->image('p.jpg', 1200, 630));
        $event = $this->event($admin, ['imageUrl' => $photo]);
        $page = '/cities/vic/melbourne/whats-happening/barrio-fiesta';
        $this->get("{$page}?fbclid=abc")->assertOk()
            ->assertSee('<meta property="og:title" content="Barrio Fiesta" />', false)
            ->assertSee('<meta property="og:description" content="A day of food and dance." />', false)
            ->assertSee('<meta property="og:url" content="'.url($page).'" />', false)
            ->assertSee('<meta property="og:image" content="'.url($photo).'" />', false)
            ->assertSee('<meta property="og:image:width" content="1200" />', false)
            ->assertSee('sharer.php?u='.rawurlencode(url($page)), false);

        // With no summary, the start of the text; with no photo, Pinoy Central's own picture.
        $post = $this->make(ContentType::ARTICLE, ['title' => 'Bayanihan', 'slug' => 'bayanihan', 'content' => "## Hello\n\nNeighbours & **friends**.", 'parent_id' => $this->city()->id], $admin);
        $this->get('/cities/vic/melbourne/bayanihan')->assertOk()
            ->assertSee('<meta property="og:description" content="Hello Neighbours &amp; friends." />', false)
            ->assertSee('/img/pinoycentral-og.jpg', false)->assertSee('content="article"', false);

        // A page only its managers see has no share buttons.
        app(Editor::class)->setStatus($event, ItemStatus::Draft, $admin);
        $this->actingAs($admin)->get($page)->assertOk()->assertDontSee('sharer.php', false);
    }

    public function test_visits_are_counted_without_robots_or_admins(): void
    {
        $admin = $this->admin();
        $event = $this->event($admin, ['website' => 'https://tickets.example.com/fiesta']);
        $page = '/cities/vic/melbourne/whats-happening/barrio-fiesta';

        $this->withHeader('Referer', 'https://l.facebook.com/')->get($page)->assertOk()->assertSee("/out/{$event->id}", false);
        $this->withHeader('Referer', url('/'))->get($page)->assertOk();
        $this->get("/out/{$event->id}")->assertRedirect('https://tickets.example.com/fiesta');
        $this->withHeader('User-Agent', 'facebookexternalhit/1.1')->get($page)->assertOk();
        $this->withHeader('User-Agent', self::BROWSER);
        $this->get('/cities/vic/melbourne/whats-happening/nothing')->assertNotFound();
        $this->get('/login')->assertOk();

        $this->assertSame(2, (int) DB::table('page_stats')->where('kind', 'view')->where('item_id', $event->id)->sum('count'));
        $this->assertSame(2, (int) DB::table('page_stats')->where('kind', 'view')->sum('count'));
        $this->assertSame(['facebook'], DB::table('page_stats')->where('kind', 'visitor')->pluck('source')->all());
        $this->assertSame(1, (int) DB::table('page_stats')->where('kind', 'click')->sum('count'));

        $this->actingAs($admin)->get($page)->assertOk();
        $this->get('/account/stats')->assertOk()->assertSee('Barrio Fiesta')->assertSee('Facebook');
        $this->get("/account/items/{$event->id}/edit")->assertOk()->assertSee('<strong>2</strong> page views', false);
        $this->assertSame(2, (int) DB::table('page_stats')->where('kind', 'view')->sum('count'));

        $this->actingAs($this->member())->get('/account/stats')->assertForbidden();
    }

    public function test_out_links_lead_only_to_saved_websites_of_public_pages(): void
    {
        $admin = $this->admin();
        $none = $this->event($admin);
        $this->get("/out/{$none->id}")->assertNotFound();
        $draft = $this->make(ContentType::PARTNER, ['title' => 'P', 'slug' => 'p', 'status' => ItemStatus::Draft, 'metadata' => ['website' => 'https://example.com']], $admin);
        $this->get("/out/{$draft->id}")->assertNotFound();
        $this->get('/out/not-an-id')->assertNotFound();
    }
}
