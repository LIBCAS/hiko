<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\Tenant;
use App\Models\TenantMedia;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Tests\TestCase;

class LetterMediaAccessTest extends TestCase
{
    private string $fixtureStorage;
    private string $originalStorage;
    private string $url = '/storage/example-team/1/scan.jpg';

    /** Create isolated tenant tables and media files for exercising the real HTTP routes */
    protected function setUp(): void
    {
        parent::setUp();
        // Exercise real routes, sessions, token authentication and file responses, with synthetic tenant tables and files instead of the local MySQL data
        $this->withoutMiddleware([InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class]);
        config(['database.default' => 'tenant', 'database.connections.tenant' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        tenancy()->tenant = new Tenant(['table_prefix' => 'example-team']);
        tenancy()->initialized = true;
        $this->originalStorage = storage_path();
        $this->fixtureStorage = sys_get_temp_dir() . '/letter-media-test-' . bin2hex(random_bytes(6));
        $this->app->useStoragePath($this->fixtureStorage);
        File::ensureDirectoryExists(storage_path('app/public/1/conversions'));
        config(['filesystems.disks.public.root' => storage_path('app/public'), 'hiko.show_watermark' => false]);
        Storage::forgetDisk('public');
        // A valid tiny PNG also lets us detect the content type
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jk1sAAAAASUVORK5CYII=');
        file_put_contents(storage_path('app/public/1/scan.jpg'), $image);
        file_put_contents(storage_path('app/public/1/conversions/scan-thumb.jpg'), $image);
        file_put_contents(storage_path('app/public/1/conversions/scan-watermark.jpg'), $image);

        Schema::create('example-team__letters', function (Blueprint $table) {
            $table->id();
            $table->string('uuid');
            $table->string('status');
        });
        Schema::create('example-team__media', function (Blueprint $table) {
            $table->id();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->string('collection_name');
            $table->string('name');
            $table->string('file_name');
            $table->string('disk');
            $table->string('mime_type');
            $table->json('custom_properties');
            $table->json('generated_conversions');
            $table->json('manipulations');
            $table->integer('order_column')->default(1);
        });
        Schema::create('example-team__users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->string('role');
            $table->timestamp('deactivated_at')->nullable();
        });
        Schema::create('example-team__personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
        DB::table('example-team__letters')->insert(['id' => 1, 'uuid' => 'example-letter', 'status' => 'publish']);
        DB::table('example-team__media')->insert([
            'id' => 1, 'model_type' => Letter::class, 'model_id' => 1,
            'collection_name' => 'default', 'name' => 'scan.jpg', 'file_name' => 'scan.jpg',
            'disk' => 'public', 'mime_type' => 'image/jpeg', 'manipulations' => '{}',
            'custom_properties' => json_encode(['status' => 'publish']),
            'generated_conversions' => json_encode(['thumb' => true, 'watermark' => true]),
        ]);
    }

    /** Reset tenant context, restore the storage path, and remove temporary media files */
    protected function tearDown(): void
    {
        tenancy()->initialized = false;
        tenancy()->tenant = null;
        $this->app->useStoragePath($this->originalStorage);
        File::deleteDirectory($this->fixtureStorage);
        parent::tearDown();
    }

    /** Verify published media is public through current and legacy URLs, with protective response headers */
    public function test_anonymous_original_and_conversions_are_served_without_cache(): void
    {
        foreach ([$this->url, '/storage/example-team/1/conversions/scan-thumb.jpg',
            '/storage/example-team/1/conversions/scan-watermark.jpg', '/tenancy/assets/1/scan.jpg',
            '/image/example-letter/1?size=full', '/image/example-letter/1'] as $url) {
            $response = $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('Authorization', $response->headers->get('Vary'));
        }
        $this->assertSame($this->url, parse_url(TenantMedia::find(1)->getUrl(), PHP_URL_PATH));
        $this->assertSame('/storage/example-team/1/conversions/scan-thumb.jpg', parse_url(TenantMedia::find(1)->getUrl('thumb'), PHP_URL_PATH));
        $this->head($this->url)->assertOk();
    }

    /** Ensure only an explicit publish status can grant anonymous access to originals and conversions */
    public function test_private_missing_and_unknown_status_deny_all_public_paths(): void
    {
        foreach (['private', null, 'unknown'] as $status) {
            $this->setMediaStatus($status);
            foreach ([$this->url, '/storage/example-team/1/conversions/scan-thumb.jpg',
                '/storage/example-team/1/conversions/scan-watermark.jpg', '/tenancy/assets/1/scan.jpg',
                '/image/example-letter/1?size=full'] as $url) {
                $this->getJson($url)->assertNotFound();
            }
        }
    }

    /** Require the parent letter to be published before granting anonymous access */
    public function test_published_media_on_draft_letter_is_not_public(): void
    {
        DB::table('example-team__letters')->update(['status' => 'draft']);
        foreach ([$this->url, '/tenancy/assets/1/scan.jpg', '/image/example-letter/1?size=full'] as $url) {
            $this->getJson($url)->assertNotFound();
        }
    }

    /** Ensure switching to private revokes access even when the caller sends cache validation headers */
    public function test_visibility_is_rechecked_for_the_same_url_and_conditional_requests(): void
    {
        $this->get($this->url)->assertOk();
        $this->setMediaStatus('private');
        $this->withHeaders(['If-Modified-Since' => gmdate('D, d M Y H:i:s') . ' GMT', 'If-None-Match' => '*'])
            ->getJson($this->url)->assertNotFound();
    }

    /** Preserve the attachment editor permissions for authenticated browser sessions */
    public function test_web_roles_keep_attachment_editor_access(): void
    {
        $this->setMediaStatus('private');
        foreach (['admin' => 200, 'developer' => 200, 'editor' => 200, 'contributor' => 200, 'guest' => 404] as $role => $status) {
            $this->actingAs($this->user($role))->getJson($this->url)->assertStatus($status);
        }
    }

    /** Restrict private bearer-token downloads to the V2 admin and developer roles */
    public function test_bearer_roles_keep_v2_private_media_rules(): void
    {
        $this->setMediaStatus('private');
        foreach (['admin' => 200, 'developer' => 200, 'editor' => 404, 'guest' => 404] as $role => $status) {
            $token = $this->user($role)->createToken('media-test')->plainTextToken;
            Auth::forgetGuards();
            $this->withToken($token)->getJson($this->url)->assertStatus($status);
        }
    }

    /** Reject invalid or expired credentials and tokens belonging to deactivated users */
    public function test_invalid_expired_and_deactivated_tokens_are_denied(): void
    {
        $this->setMediaStatus('private');
        $this->withToken('invalid')->getJson($this->url)->assertNotFound();
        $user = $this->user('admin');
        $token = $user->createToken('expired', ['*'], now()->subMinute())->plainTextToken;
        Auth::forgetGuards();
        $this->withToken($token)->getJson($this->url)->assertNotFound();
        DB::table('example-team__users')->where('id', $user->id)->update(['deactivated_at' => now()]);
        $token = $user->createToken('deactivated')->plainTextToken;
        Auth::forgetGuards();
        $this->withToken($token)->getJson($this->url)->assertNotFound();
    }

    /** Reject mismatched tenants and files outside the registered original and generated conversions */
    public function test_wrong_tenant_arbitrary_paths_and_unregistered_conversions_are_denied(): void
    {
        file_put_contents(storage_path('app/public/unregistered.jpg'), 'not registered');
        file_put_contents(storage_path('app/public/1/conversions/scan-secret.jpg'), 'not registered');
        foreach (['/storage/other-team/1/scan.jpg', '/storage/example-team/unregistered.jpg',
            '/tenancy/assets/unregistered.jpg', '/storage/example-team/1/wrong.jpg',
            '/storage/example-team/1/conversions/scan-secret.jpg', '/storage/example-team/1/../unregistered.jpg'] as $url) {
            $this->getJson($url)->assertNotFound();
        }
        DB::table('example-team__media')->update(['generated_conversions' => '{}']);
        $this->getJson('/storage/example-team/1/conversions/scan-thumb.jpg')->assertNotFound();
    }

    /** Require an existing media record attached to an existing letter */
    public function test_orphaned_and_non_letter_media_are_denied(): void
    {
        DB::table('example-team__media')->update(['model_type' => User::class]);
        $this->getJson($this->url)->assertNotFound();
        DB::table('example-team__media')->update(['model_type' => Letter::class, 'model_id' => 99]);
        $this->getJson($this->url)->assertNotFound();
        $this->getJson('/storage/example-team/99/scan.jpg')->assertNotFound();
    }

    /** Ensure a symlink cannot expose another file outside the requested media directory */
    public function test_symlink_escaping_the_media_directory_is_denied(): void
    {
        file_put_contents(storage_path('app/public/other.jpg'), 'other file');
        unlink(storage_path('app/public/1/scan.jpg'));
        symlink(storage_path('app/public/other.jpg'), storage_path('app/public/1/scan.jpg'));
        $this->getJson($this->url)->assertNotFound();
    }

    /** Verify a signed URL still requires media permissions, and privileged users still need a valid signature */
    public function test_signed_storage_route_still_checks_visibility_and_signature(): void
    {
        $this->actingAs($this->user('guest'));
        $url = URL::signedRoute('tenant.storage', ['path' => '1/scan.jpg']);
        $this->get($url)->assertOk();
        $this->setMediaStatus('private');
        $this->getJson($url)->assertNotFound();
        $this->actingAs($this->user('admin'));
        $this->get($url)->assertOk();
        $this->getJson('/tenant-storage/1/scan.jpg')->assertUnauthorized();
    }

    /** Prevent a user model from another tenant from granting private media access */
    public function test_wrong_tenant_session_does_not_grant_private_access(): void
    {
        $this->setMediaStatus('private');
        $user = $this->user('admin');
        $user->setTable('other-team__users');
        $this->actingAs($user)->getJson($this->url)->assertNotFound();
    }

    /** Update fixture visibility; null removes the status property to simulate legacy metadata */
    private function setMediaStatus(?string $status): void
    {
        DB::table('example-team__media')->update(['custom_properties' => json_encode($status === null ? [] : ['status' => $status])]);
    }

    /** Create an active synthetic tenant user with the requested role */
    private function user(string $role): User
    {
        $id = DB::table('example-team__users')->insertGetId([
            'name' => 'Example user', 'email' => $role . '-' . bin2hex(random_bytes(3)) . '@example.test',
            'password' => 'unused', 'role' => $role,
        ]);
        return User::findOrFail($id);
    }
}
