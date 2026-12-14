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

        $this->actingAs($user)->get("/admin/articulos/{$draft->id}/vista-previa")
            ->assertOk()->assertSee('Mi borrador')->assertSee('todavía no está publicado');
    }

    public function test_admin_requires_login_and_registration_is_disabled(): void
    {
        $this->get('/admin/articulos')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
    }

    public function test_admin_pages_render(): void
    {
        $user = User::factory()->create();
        $post = $this->nota(['status' => 'draft']);

        $user->forceFill(['is_admin' => true])->save();

        foreach (['/admin/usuarios', '/admin/articulos', '/admin/articulos/create', "/admin/articulos/{$post->id}/edit",
            "/admin/articulos/{$post->id}/vista-previa", '/admin/articulos/papelera', '/admin/secciones', '/admin/api'] as $uri) {
            $this->actingAs($user)->get($uri)->assertOk();
        }
    }

    public function test_admin_can_create_edit_trash_and_restore_a_post(): void
    {
        Storage::fake('uploads');
        $user = User::factory()->create();
        $cat = Category::create(['name' => 'Ciudad', 'slug' => 'ciudad']);

        $this->actingAs($user)->post('/admin/articulos', [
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
        $this->actingAs($user)->post('/admin/articulos', [
            'title' => 'Nueva portada', 'content' => '<p>x</p>', 'status' => 'published', 'is_featured' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($post->fresh()->is_featured);

        // Mismo título -> slug distinto
        $this->actingAs($user)->post('/admin/articulos', ['title' => 'Mi primera nota', 'content' => '<p>y</p>', 'status' => 'draft']);
        $this->assertTrue(Post::where('slug', 'mi-primera-nota-2')->exists());

        $this->actingAs($user)->put("/admin/articulos/{$post->id}", [
            'title' => 'Título cambiado', 'slug' => 'mi-primera-nota', 'content' => '<p>Nuevo</p>', 'status' => 'published',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Título cambiado', $post->fresh()->title);

        $this->actingAs($user)->delete("/admin/articulos/{$post->id}")->assertRedirect();
        $this->assertSoftDeleted($post);
        $this->api('/posts/mi-primera-nota')->assertNotFound();

        $this->actingAs($user)->put("/admin/articulos/papelera/{$post->id}")->assertRedirect();
        $this->api('/posts/mi-primera-nota')->assertOk();

        $cover = $post->fresh()->cover_image;
        $post->delete();
        $this->actingAs($user)->delete("/admin/articulos/papelera/{$post->id}")->assertRedirect();
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        Storage::disk('uploads')->assertMissing($cover);
    }

    public function test_post_validation(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/admin/articulos', ['status' => 'otro'])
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

    public function test_seeder_creates_admin_and_sections_only(): void
    {
        $this->seed();
        $this->assertSame(8, Category::count());
        $this->assertSame(0, Post::count());
        $this->assertSame(1, User::count());
        $this->assertTrue(User::first()->is_admin);
    }

    public function test_notes_list_has_edit_and_delete_but_no_view_link(): void
    {
        $user = User::factory()->create();
        $post = $this->nota();

        $this->actingAs($user)->get('/admin/articulos')
            ->assertSee(route('admin.posts.edit', $post))
            ->assertDontSee(route('admin.posts.preview', $post))
            ->assertSee('Borrar');
    }

    public function test_forgot_password_is_disabled(): void
    {
        $this->get('/forgot-password')->assertNotFound();
        $this->get('/login')->assertOk()->assertDontSee('Forgot');
    }

    public function test_admin_can_create_edit_and_delete_users(): void
    {
        $me = User::factory()->admin()->create();

        $this->actingAs($me)->get('/admin/usuarios')->assertOk()->assertSee($me->email);

        $this->actingAs($me)->post('/admin/usuarios', [
            'name' => 'Ana', 'email' => 'ana@cancunmood.com', 'password' => 'secreta123', 'password_confirmation' => 'secreta123',
        ])->assertSessionHasNoErrors();
        $ana = User::where('email', 'ana@cancunmood.com')->firstOrFail();

        // La nueva usuaria puede entrar
        auth()->logout();
        $this->post('/login', ['email' => 'ana@cancunmood.com', 'password' => 'secreta123']);
        $this->assertAuthenticatedAs($ana);
        auth()->logout();

        // Correo repetido y contraseñas que no coinciden
        $this->actingAs($me)->post('/admin/usuarios', [
            'name' => 'X', 'email' => 'ana@cancunmood.com', 'password' => 'secreta123', 'password_confirmation' => 'otra12345',
        ])->assertSessionHasErrors(['email', 'password']);

        // Editar sin contraseña la conserva; con contraseña la cambia
        $hash = $ana->password;
        $this->actingAs($me)->put("/admin/usuarios/{$ana->id}", ['name' => 'Ana López', 'email' => 'ana@cancunmood.com'])
            ->assertSessionHasNoErrors();
        $this->assertSame($hash, $ana->fresh()->password);
        $this->assertSame('Ana López', $ana->fresh()->name);

        $this->actingAs($me)->put("/admin/usuarios/{$ana->id}", [
            'name' => 'Ana López', 'email' => 'ana@cancunmood.com', 'password' => 'nueva12345', 'password_confirmation' => 'nueva12345',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('nueva12345', $ana->fresh()->password));

        // No puedes borrarte a ti mismo
        $this->actingAs($me)->delete("/admin/usuarios/{$me->id}")->assertSessionHasErrors('user');
        $this->assertModelExists($me);

        // Borrar a otra persona deja sus notas sin autor
        $post = $this->nota();
        $post->user_id = $ana->id;
        $post->save();
        $this->actingAs($me)->delete("/admin/usuarios/{$ana->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($ana);
        $this->assertNull($post->fresh()->user_id);
    }

    public function test_users_page_requires_login(): void
    {
        $this->get('/admin/usuarios')->assertRedirect('/login');
    }

    public function test_only_admins_can_manage_users(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->create();

        // El editor no ve la opción ni puede entrar ni mandar cambios
        $this->actingAs($editor)->get('/admin/articulos')->assertOk()->assertDontSee(route('admin.users.index'));
        $this->actingAs($editor)->get('/admin/usuarios')->assertForbidden();
        $this->actingAs($editor)->post('/admin/usuarios', [
            'name' => 'Intruso', 'email' => 'x@x.com', 'password' => 'secreta123', 'password_confirmation' => 'secreta123',
        ])->assertForbidden();
        $this->actingAs($editor)->put("/admin/usuarios/{$editor->id}", ['name' => 'Yo', 'email' => $editor->email, 'is_admin' => 1])->assertForbidden();
        $this->actingAs($editor)->delete("/admin/usuarios/{$admin->id}")->assertForbidden();
        $this->assertFalse($editor->fresh()->is_admin);
        $this->assertModelExists($admin);

        // El admin sí ve la opción y puede hacer admin a otro
        $this->actingAs($admin)->get('/admin/articulos')->assertSee(route('admin.users.index'));
        $this->actingAs($admin)->put("/admin/usuarios/{$editor->id}", ['name' => 'Editor', 'email' => $editor->email, 'is_admin' => 1])
            ->assertSessionHasNoErrors();
        $this->assertTrue($editor->fresh()->is_admin);

        // Nadie se quita el permiso a sí mismo
        $this->actingAs($admin)->put("/admin/usuarios/{$admin->id}", ['name' => 'Admin', 'email' => $admin->email])
            ->assertSessionHasErrors('is_admin');
        $this->assertTrue($admin->fresh()->is_admin);

        // Los usuarios nuevos son editores salvo que se marque la casilla
        $this->actingAs($admin)->post('/admin/usuarios', [
            'name' => 'Nuevo', 'email' => 'nuevo@cancunmood.com', 'password' => 'secreta123', 'password_confirmation' => 'secreta123',
        ]);
        $this->assertFalse(User::where('email', 'nuevo@cancunmood.com')->first()->is_admin);
    }

    public function test_import_command_creates_the_cancunmood_notes_and_downloads_images(): void
    {
        Storage::fake('uploads');
        \Illuminate\Support\Facades\Http::fake([
            'blog.cancunmood.com/*' => \Illuminate\Support\Facades\Http::response('imagen', 200, ['Content-Type' => 'image/webp']),
        ]);
        $this->seed();
        $ejemplo = $this->nota(['slug' => 'nota-de-ejemplo-vieja', 'title' => 'Ejemplo', 'is_featured' => true]);

        $this->artisan('articulos:importar')->assertSuccessful();

        $this->assertSame(3, Post::published()->count());
        $this->assertModelMissing($ejemplo);

        $alo = Post::where('slug', 'alo-llega-a-cancun-apertura-la-isla')->firstOrFail();
        $this->assertTrue($alo->is_featured);
        $this->assertSame('ciudad', $alo->category->slug);
        $this->assertSame('posts/alo-llega-a-cancun-apertura-la-isla/TsZWv5reTGgNaHJ8sq2hJ9sLz66YKDC5SUuEQ2sA.jpg', $alo->cover_image);
        Storage::disk('uploads')->assertExists($alo->cover_image);
        $this->assertStringNotContainsString('blog.cancunmood.com', $alo->content);
        $this->assertStringContainsString('src="/storage/editor/alo-llega-a-cancun-apertura-la-isla/', $alo->content);
        $this->assertSame('2026-12-10 16:05', $alo->published_at->format('Y-m-d H:i'));

        // La API las entrega con URLs completas
        $this->api('/posts/alo-llega-a-cancun-apertura-la-isla')->assertOk()
            ->assertJsonPath('data.seo.title', 'ALO llega a Cancún: Michelle Salas e Irina Baeva celebran su apertura');
        $this->api('/posts?featured=1')->assertJsonPath('data.0.slug', 'alo-llega-a-cancun-apertura-la-isla');

        // Correrlo otra vez no duplica ni pisa cambios
        $alo->update(['title' => 'Título editado en el panel']);
        $this->artisan('articulos:importar')->assertSuccessful();
        $this->assertSame(3, Post::count());
        $this->assertSame('Título editado en el panel', $alo->fresh()->title);
    }

    public function test_import_keeps_remote_images_when_download_fails(): void
    {
        Storage::fake('uploads');
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response('', 404)]);

        $this->artisan('articulos:importar')->assertSuccessful();

        $post = Post::where('slug', 'la-experiencia-del-mundial-en-cancun')->firstOrFail();
        $this->assertStringStartsWith('https://blog.cancunmood.com/', $post->coverUrl());
        $this->assertStringContainsString('src="https://blog.cancunmood.com/storage/editor/', $post->content);
    }

    public function test_trash_empties_itself_after_30_days(): void
    {
        Storage::fake('uploads');
        $user = User::factory()->create();
        Storage::disk('uploads')->put('posts/viejo/portada.jpg', 'x');

        $viejo = $this->nota(['title' => 'Viejo']);
        $viejo->cover_image = 'posts/viejo/portada.jpg';
        $viejo->save();
        $viejo->delete();
        $reciente = $this->nota(['title' => 'Reciente']);
        $reciente->delete();

        $this->travel(31)->days();
        $otro = $this->nota(['title' => 'Recién borrado']);
        $otro->delete();

        // Al abrir la papelera se vacía lo vencido, aunque no corra el programador de tareas
        $this->actingAs($user)->get('/admin/articulos/papelera')
            ->assertOk()->assertDontSee('Viejo')->assertSee('Recién borrado')->assertSee('en 30 días');

        $this->assertModelMissing($viejo);
        $this->assertModelMissing($reciente);
        $this->assertSoftDeleted($otro);
        Storage::disk('uploads')->assertMissing('posts/viejo/portada.jpg');
    }

    public function test_model_prune_command_also_empties_the_trash(): void
    {
        $post = $this->nota();
        $post->delete();
        $publicado = $this->nota();

        $this->travel(31)->days();
        $this->artisan('model:prune')->assertSuccessful();

        $this->assertModelMissing($post);
        $this->assertModelExists($publicado);
    }

    public function test_success_message_closes_by_itself(): void
    {
        $user = User::factory()->create();
        $post = $this->nota();

        $this->actingAs($user)->followingRedirects()->delete("/admin/articulos/{$post->id}")
            ->assertSee('El artículo se mandó a la papelera.')
            ->assertSee('id="flash"', false)
            ->assertSee('}, 4000);', false);
    }
}
