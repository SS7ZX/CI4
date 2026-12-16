<?php

declare(strict_types=1);

use App\Database\Seeds\CvExampleSeeder;
use App\Services\CvBuilderService;
use App\Services\CvService;
use App\Services\CvPaymentService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Demo;

/**
 * @internal
 */
final class DemoLoginTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = ['CodeIgniter\\Settings', 'CodeIgniter\\Shield', 'App'];

    public function testDemoLoginIsHiddenAndUnavailableWhenDisabled(): void
    {
        $config = config(Demo::class);
        $original = $config->loginEnabled;
        $config->loginEnabled = false;

        try {
            $page = $this->get('/login');
            $page->assertOK();
            $page->assertDontSee('Masuk dengan akun presentasi');

            try {
                $this->post('/demo/login', ['csrf_test_name' => csrf_hash()]);
                $this->fail('Endpoint demo harus ditolak saat fitur dinonaktifkan.');
            } catch (PageNotFoundException $exception) {
                $this->assertSame(404, $exception->getCode());
            }
        } finally {
            $config->loginEnabled = $original;
            auth()->logout();
        }
    }

    public function testOneClickDemoLoginSeedsExampleCvAndCreatesAuthenticatedSession(): void
    {
        $config = config(Demo::class);
        $original = $config->loginEnabled;
        $config->loginEnabled = true;

        try {
            $loginPage = $this->get('/login');
            $loginPage->assertOK();
            $loginPage->assertSee('Masuk dengan akun presentasi');
            preg_match(
                '/name=["\']csrf_test_name["\'][^>]*value=["\']([^"\']+)["\']/',
                $loginPage->getBody(),
                $matches,
            );
            $this->assertArrayHasKey(1, $matches);

            $response = $this->post('/demo/login', ['csrf_test_name' => $matches[1]]);
            $response->assertRedirectTo('/dashboard');
            $this->assertTrue(auth()->loggedIn());
            $this->assertSame(
                1,
                $this->db->table('cvs')
                    ->join('users', 'users.id = cvs.user_id')
                    ->join('auth_identities', 'auth_identities.user_id = users.id')
                    ->where('auth_identities.secret', CvExampleSeeder::SAMPLE_EMAIL)
                    ->where('cvs.title', 'CV Contoh - Administrasi dan Keuangan')
                    ->countAllResults(),
            );
            $this->assertFalse((new CvPaymentService())->isAdmin(CvExampleSeeder::SAMPLE_EMAIL));

            $this->withSession($_SESSION);
            $dashboard = $this->get('/dashboard');
            $dashboard->assertOK();
            $dashboard->assertSee('CV Contoh - Administrasi dan Keuangan');
        } finally {
            $config->loginEnabled = $original;
            auth()->logout();
        }
    }

    public function testAdminDemoCanOpenAdminPanelAndCreateAndSaveItsOwnCv(): void
    {
        $config = config(Demo::class);
        $original = $config->loginEnabled;
        $config->loginEnabled = true;

        try {
            $regularUserId = $this->createUser('regular-demo@example.test', 'regular-demo');
            auth()->loginById($regularUserId);
            $this->withSession($_SESSION);
            $loginPage = $this->get('/login');
            $loginPage->assertRedirectTo('/dashboard');
            $this->withSession($_SESSION);
            $dashboard = $this->get('/dashboard');
            $dashboard->assertSee('Buka admin demo');
            preg_match(
                '/name=["\']csrf_test_name["\'][^>]*value=["\']([^"\']+)["\']/',
                $dashboard->getBody(),
                $matches,
            );
            $this->assertArrayHasKey(1, $matches);

            $login = $this->post('/demo/admin-login', ['csrf_test_name' => $matches[1]]);
            $login->assertRedirectTo('/admin');
            $this->assertTrue(auth()->loggedIn());
            $admin = auth()->user();
            $this->assertNotNull($admin);
            $this->assertTrue((new CvPaymentService())->isAdmin((string) $admin->email));

            $this->withSession($_SESSION);
            $panel = $this->get('/admin');
            $panel->assertOK();
            $panel->assertSee('Ringkasan antrean pemeriksaan');

            $cvId = (new CvService())->create($admin->id, 'CV Admin Presentasi');
            (new CvBuilderService())->saveStep($admin->id, $cvId, 1, [
                'title' => 'CV Admin Presentasi',
                'profile' => ['full_name' => 'Admin Contoh'],
                'links' => [],
            ]);

            $this->assertSame(
                'Admin Contoh',
                $this->db->table('cv_profiles')->where('cv_id', $cvId)->get()->getRowArray()['full_name'],
            );
            $this->withSession($_SESSION);
            $editor = $this->get('/dashboard/cv/' . $cvId . '/step/1');
            $editor->assertOK();
            $editor->assertSee('CV Admin Presentasi');
            $editor->assertSee('Admin Contoh');
        } finally {
            $config->loginEnabled = $original;
            auth()->logout();
        }
    }

    private function createUser(string $email, string $username): int
    {
        $users = model(\CodeIgniter\Shield\Models\UserModel::class);
        $user = $users->createNewUser([
            'username' => $username,
            'email' => $email,
            'password' => 'AmanSekali!123',
        ]);
        $users->save($user);

        return $users->getInsertID();
    }
}
