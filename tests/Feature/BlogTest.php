<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'llave-de-prueba';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.blog_api.key' => self::KEY]);
    }

    private function api(string $uri)
    {
        return $this->getJson('/api'.$uri, ['X-API-KEY' => self::KEY]);
    }

    private function nota(array $attrs = []): Post
    {
        $post = new Post(array_merge([
            'title' => 'Nota '.uniqid(),
            'content' => '<p>Hola</p>',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ], $attrs));
        $post->slug = $attrs['slug'] ?? Post::uniqueSlug($post->title);
        $post->save();

        return $post;
    }

    public function test_api_requires_a_valid_key(): void
    {
        $this->getJson('/api/posts')->assertStatus(401);
        $this->getJson('/api/posts', ['X-API-KEY' => 'mala'])->assertStatus(401);
        $this->api('/posts')->assertOk();
    }

    public function test_api_rejects_everything_when_no_key_is_configured(): void
    {
        config(['services.blog_api.key' => null]);
        $this->getJson('/api/posts', ['X-API-KEY' => ''])->assertStatus(401);
    }

    public function test_only_published_posts_whose_date_arrived_are_listed(): void
    {
        $this->nota(['title' => 'Publicada']);
        $this->nota(['title' => 'Borrador', 'status' => 'draft']);
        $this->nota(['title' => 'Programada', 'published_at' => now()->addDay()]);
        $this->nota(['title' => 'Papelera'])->delete();

        $this->api('/posts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Publicada')
            ->assertJsonPath('meta.total', 1);
    }

    public function test_posts_can_be_filtered(): void
    {
        $food = Category::create(['name' => 'Food', 'slug' => 'food']);
        $this->nota(['title' => 'Tacos en el centro', 'category_id' => $food->id]);
        $this->nota(['title' => 'Portada', 'is_featured' => true]);
        $this->nota(['title' => 'Otra cosa']);

        $this->api('/posts?category=food')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Tacos en el centro');
        $this->api('/posts?featured=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Portada');
        $this->api('/posts?q=tacos')->assertJsonCount(1, 'data');
        $this->api('/posts?per_page=2')->assertJsonCount(2, 'data')->assertJsonPath('meta.last_page', 2);
    }

    public function test_single_post_includes_content_seo_and_related_from_same_section_first(): void
    {
        $ciudad = Category::create(['name' => 'Ciudad', 'slug' => 'ciudad']);
        $food = Category::create(['name' => 'Food', 'slug' => 'food']);
        $post = $this->nota(['title' => 'Principal', 'category_id' => $ciudad->id, 'content' => '<img src="/storage/editor/a.jpg">']);
        $this->nota(['title' => 'Misma sección', 'category_id' => $ciudad->id, 'published_at' => now()->subDays(10)]);
        $this->nota(['title' => 'Otra 1', 'category_id' => $food->id]);
        $this->nota(['title' => 'Otra 2', 'category_id' => $food->id]);
        $this->nota(['title' => 'Otra 3', 'category_id' => $food->id]);

        $res = $this->api('/posts/'.$post->slug)->assertOk()
            ->assertJsonPath('data.seo.title', 'Principal')
            ->assertJsonCount(3, 'related')
            ->assertJsonPath('related.0.title', 'Misma sección');

        $this->assertStringContainsString(rtrim(config('app.url'), '/').'/storage/editor/a.jpg', $res->json('data.content'));
    }

    public function test_draft_or_missing_post_returns_404(): void
    {
        $draft = $this->nota(['status' => 'draft']);
        $this->api('/posts/'.$draft->slug)->assertNotFound();
        $this->api('/posts/no-existe')->assertNotFound();
    }

    public function test_categories_count_only_published_posts(): void
    {
        $c = Category::create(['name' => 'Agenda', 'slug' => 'agenda']);
        $this->nota(['category_id' => $c->id]);
        $this->nota(['category_id' => $c->id, 'status' => 'draft']);

        $this->api('/categories')->assertOk()->assertJsonPath('data.0.posts_count', 1);
    }

    public function test_there_is_no_public_site_only_the_panel(): void
    {
        $post = $this->nota(['title' => 'Visible']);
        $this->get('/')->assertRedirect('/admin');
        $this->get('/articulos/'.$post->slug)->assertNotFound();
    }

    public function test_preview_shows_drafts_with_a_warning(): void
    {
        $user = User::factory()->create();
        $draft = $this->nota(['title' => 'Mi borrador', 'status' => 'draft']);

        $this->actingAs($user)->get("/admin/notas/{$draft->id}/vista-previa")
            ->assertOk()->assertSee('Mi borrador')->assertSee('todavía no está publicada');
    }

    public function test_admin_requires_login_and_registration_is_disabled(): void
    {
        $this->get('/admin/notas')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
    }

    public function test_admin_pages_render(): void
    {
        $user = User::factory()->create();
        $post = $this->nota(['status' => 'draft']);

        foreach (['/admin/notas', '/admin/notas/create', "/admin/notas/{$post->id}/edit",
            "/admin/notas/{$post->id}/vista-previa", '/admin/notas/papelera', '/admin/secciones', '/admin/api'] as $uri) {
            $this->actingAs($user)->get($uri)->assertOk();
        }
    }

    public function test_admin_can_create_edit_trash_and_restore_a_post(): void
    {
        Storage::fake('uploads');
        $user = User::factory()->create();
        $cat = Category::create(['name' => 'Ciudad', 'slug' => 'ciudad']);

        $this->actingAs($user)->post('/admin/notas', [
            'title' => 'Mi primera nota',
            'content' => '<p>Texto</p>',
            'category_id' => $cat->id,
            'status' => 'published',
            'is_featured' => 1,
            'cover' => UploadedFile::fake()->image('playa.jpg'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $post = Post::where('slug', 'mi-primera-nota')->firstOrFail();
        $this->assertNotNull($post->published_at);
        $this->assertTrue($post->is_featured);
        Storage::disk('uploads')->assertExists($post->cover_image);

        // Otra nota de portada quita la anterior
        $this->actingAs($user)->post('/admin/notas', [
            'title' => 'Nueva portada', 'content' => '<p>x</p>', 'status' => 'published', 'is_featured' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($post->fresh()->is_featured);

        // Mismo título -> slug distinto
        $this->actingAs($user)->post('/admin/notas', ['title' => 'Mi primera nota', 'content' => '<p>y</p>', 'status' => 'draft']);
        $this->assertTrue(Post::where('slug', 'mi-primera-nota-2')->exists());

        $this->actingAs($user)->put("/admin/notas/{$post->id}", [
            'title' => 'Título cambiado', 'slug' => 'mi-primera-nota', 'content' => '<p>Nuevo</p>', 'status' => 'published',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Título cambiado', $post->fresh()->title);

        $this->actingAs($user)->delete("/admin/notas/{$post->id}")->assertRedirect();
        $this->assertSoftDeleted($post);
        $this->api('/posts/mi-primera-nota')->assertNotFound();

        $this->actingAs($user)->put("/admin/notas/papelera/{$post->id}")->assertRedirect();
        $this->api('/posts/mi-primera-nota')->assertOk();

        $cover = $post->fresh()->cover_image;
        $post->delete();
        $this->actingAs($user)->delete("/admin/notas/papelera/{$post->id}")->assertRedirect();
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        Storage::disk('uploads')->assertMissing($cover);
    }

    public function test_post_validation(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/admin/notas', ['status' => 'otro'])
            ->assertSessionHasErrors(['title', 'content', 'status']);
    }

    public function test_editor_image_upload(): void
    {
        Storage::fake('uploads');
        $user = User::factory()->create();

        $res = $this->actingAs($user)->postJson('/admin/editor/imagenes', ['file' => UploadedFile::fake()->image('foto.png')])
            ->assertOk();
        $this->assertStringStartsWith('/storage/editor/', $res->json('location'));

        $this->actingAs($user)->postJson('/admin/editor/imagenes', ['file' => UploadedFile::fake()->create('x.pdf', 10)])
            ->assertStatus(422);
    }

    public function test_admin_can_manage_categories(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/admin/secciones', ['name' => 'Vida Nocturna'])->assertSessionHasNoErrors();
        $cat = Category::where('slug', 'vida-nocturna')->firstOrFail();

        $this->actingAs($user)->post('/admin/secciones', ['name' => 'Vida Nocturna'])->assertSessionHasErrors('slug');

        $post = $this->nota(['category_id' => $cat->id]);
        $this->actingAs($user)->put("/admin/secciones/{$cat->id}", ['name' => 'Noche'])->assertSessionHasNoErrors();
        $this->assertSame('noche', $cat->fresh()->slug);

        $this->actingAs($user)->delete("/admin/secciones/{$cat->id}");
        $this->assertNull($post->fresh()->category_id);
    }

    public function test_seeder_creates_admin_sections_and_sample_posts(): void
    {
        $this->seed();
        $this->assertSame(8, Category::count());
        $this->assertSame(3, Post::published()->count());
        $this->assertSame(1, User::count());
    }
}
