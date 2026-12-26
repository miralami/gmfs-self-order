<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesKiosk;
use Tests\TestCase;

/**
 * Fitur tambahan DM-18: a gerai uploads one photo per menu item.
 */
class MenuPhotoTest extends TestCase
{
    use CreatesKiosk;
    use RefreshDatabase;

    private Tenant $tenant;

    private Product $product;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        [$this->tenant, , $this->product] = $this->tenantWithProduct('Gerai Satu', 'gerai-satu', 30000);
        $this->manager = $this->managerFor($this->tenant)['user'];
    }

    /**
     * @param  array<string, mixed>  $more
     */
    private function save(array $more)
    {
        return $this->actingAs($this->manager)
            ->put(route('gerai.menu.update', $this->product), ['name' => $this->product->name, 'price' => 30000, ...$more]);
    }

    public function test_a_photo_is_shrunk_stored_and_shown_to_the_customer(): void
    {
        $this->get(route('menu.foto', $this->product))->assertNotFound();

        $this->save(['photo' => UploadedFile::fake()->image('bakso.png', 2400, 1200)])->assertSessionHas('status');

        $path = $this->product->fresh()->photo_path;
        Storage::disk('local')->assertExists($path);
        [$width, $height, $type] = getimagesizefromstring(Storage::disk('local')->get($path));
        $this->assertSame([800, 400, IMAGETYPE_JPEG], [$width, $height, $type]);

        $this->post(route('keluar'));
        $this->get(route('menu.foto', $this->product))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get('/meja/2');
        $this->get(route('menu'))->assertSee(route('menu.foto', $this->product), false);
    }

    public function test_replacing_or_removing_a_photo_deletes_the_old_file(): void
    {
        $this->save(['photo' => UploadedFile::fake()->image('a.jpg', 300, 300)]);
        $first = $this->product->fresh()->photo_path;

        $this->save(['photo' => UploadedFile::fake()->image('b.jpg', 300, 300)]);
        $second = $this->product->fresh()->photo_path;
        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first);

        // Saving the form without a new file keeps the photo.
        $this->save([]);
        $this->assertSame($second, $this->product->fresh()->photo_path);

        $this->save(['remove_photo' => '1']);
        $this->assertNull($this->product->fresh()->photo_path);
        Storage::disk('local')->assertMissing($second);
    }

    public function test_a_new_menu_item_can_be_created_with_a_photo(): void
    {
        $this->actingAs($this->manager)->post(route('gerai.menu.store'), [
            'name' => 'Bakso Baru', 'price' => 20000, 'photo' => UploadedFile::fake()->image('baru.webp', 500, 500),
        ])->assertSessionHas('status');

        Storage::disk('local')->assertExists(Product::query()->where('name', 'Bakso Baru')->sole()->photo_path);
    }

    public function test_files_that_are_not_photos_are_refused(): void
    {
        $this->save(['photo' => UploadedFile::fake()->create('skrip.php', 5, 'application/x-php')])->assertSessionHasErrors('photo');
        $this->save(['photo' => UploadedFile::fake()->createWithContent('gambar.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')])->assertSessionHasErrors('photo');
        // Named like a photo, but not one.
        $this->save(['photo' => UploadedFile::fake()->createWithContent('palsu.jpg', '<?php echo 1;')])->assertSessionHasErrors('photo');

        $this->assertNull($this->product->fresh()->photo_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_only_the_owning_gerai_may_change_a_photo(): void
    {
        [$other] = $this->tenantWithProduct('Gerai Dua', 'gerai-dua');
        $photo = fn (): array => ['name' => 'X', 'price' => 1, 'photo' => UploadedFile::fake()->image('x.jpg', 300, 300)];

        $this->actingAs($this->managerFor($other)['user'])->put(route('gerai.menu.update', $this->product), $photo())->assertForbidden();
        $this->actingAs(User::query()->create(['name' => 'P', 'email' => 'p@example.test', 'password' => 'password', 'role' => 'operator']))
            ->put(route('gerai.menu.update', $this->product), $photo())->assertForbidden();

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_additional_features_are_marked_for_staff_and_the_mark_can_be_hidden(): void
    {
        $this->actingAs($this->manager)->get(route('gerai.index'))->assertSee('Fitur tambahan');

        config(['kiosk.mark_additional_features' => false]);
        $this->actingAs($this->manager)->get(route('gerai.index'))->assertDontSee('Fitur tambahan');
    }
}
