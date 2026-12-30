<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/** Uses the application through a real server. The database in DB_NAME must be disposable. */
final class HttpTest extends TestCase
{
    private const URL = 'http://localhost:8091/';
    private const ADMIN = 'admin+test&1@example.com';

    private static PDO $pdo;
    private static string $password;
    private static string $log;
    /** @var array<int, resource> */
    private static array $servers = [];
    private string $cookies;

    public static function setUpBeforeClass(): void
    {
        $name = getenv('DB_NAME') ?: '';
        if (!str_ends_with($name, '_test')) {
            throw new RuntimeException('Set DB_NAME to a disposable database whose name ends with _test.');
        }
        self::$pdo = new PDO('mysql:host=' . (getenv('DB_HOST') ?: '127.0.0.1') . ';port=' . (getenv('DB_PORT') ?: 3306) . ";dbname=$name;charset=utf8mb4", getenv('DB_USER') ?: 'root', getenv('DB_PASSWORD') ?: '');
        foreach (['adms_users', 'adms_sits_users', 'adms_colors', 'adms_confs_emails'] as $table) {
            self::$pdo->exec("DROP TABLE IF EXISTS $table");
        }
        $output = (string) shell_exec('php ' . escapeshellarg(dirname(__DIR__) . '/setup.php') . ' ' . escapeshellarg(self::ADMIN));
        preg_match('/Senha: (\w+)/', $output, $match);
        self::$password = $match[1] ?? '';

        self::$log = (string) tempnam(sys_get_temp_dir(), 'adm');
        foreach (['8091' => 'false', '8092' => 'true'] as $port => $registration) {
            $process = proc_open(
                ['php', '-d', 'error_reporting=-1', '-d', 'display_errors=1', '-S', "localhost:$port", 'router.php'],
                [1 => ['file', self::$log, 'a'], 2 => ['file', self::$log, 'a']],
                $pipes,
                dirname(__DIR__),
                [...getenv(), 'APP_URL' => "http://localhost:$port", 'ALLOW_REGISTRATION' => $registration],
            );
            self::$servers[] = $process ?: throw new RuntimeException('The server did not start.');
            for ($try = 0; $try < 50 && !@fsockopen('localhost', (int) $port); $try++) {
                usleep(100_000);
            }
        }
    }

    public static function tearDownAfterClass(): void
    {
        array_map(proc_terminate(...), self::$servers);
        unlink(self::$log);
    }

    protected function setUp(): void
    {
        $this->cookies = (string) tempnam(sys_get_temp_dir(), 'jar');
    }

    protected function tearDown(): void
    {
        unlink($this->cookies);
        self::assertDoesNotMatchRegularExpression('/PHP (Warning|Fatal|Deprecated|Notice)/', (string) file_get_contents(self::$log));
    }

    /** @param array<string, mixed>|null $form */
    private function request(string $path, ?array $form = null, string $url = self::URL): string
    {
        $curl = curl_init($url . $path);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_COOKIEFILE => $this->cookies, CURLOPT_COOKIEJAR => $this->cookies]);
        if ($form !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $form);
        }
        $body = (string) curl_exec($curl);
        unset($curl);
        self::assertDoesNotMatchRegularExpression('/<b>(Warning|Fatal error|Deprecated|Notice)/', $body, $path);

        return $body;
    }

    /** @param array<string, mixed> $form */
    private function submit(string $path, array $form, string $url = self::URL): string
    {
        preg_match("/name='token' value='(\w+)'/", $this->request($path, null, $url), $match);

        return $this->request($path, ['token' => $match[1] ?? '', ...$form], $url);
    }

    private function login(?string $password = null): string
    {
        return $this->submit('login/index', ['user' => self::ADMIN, 'password' => $password ?? self::$password, 'SendLogin' => 'Acessar']);
    }

    private function value(string $sql): mixed
    {
        $result = self::$pdo->query($sql);

        return $result ? $result->fetchColumn() : null;
    }

    public function testPagesNeedASignIn(): void
    {
        self::assertStringContainsString('realize o login', $this->request('list-users/index'));
        self::assertStringContainsString('senha incorreta', $this->login('wrong'));
        self::assertStringContainsString('Dashboard', $this->login());
        foreach (['dashboard', 'list-users', 'view-users/index/1', 'edit-users/index/1', 'edit-users-password/index/1', 'edit-users-image/index/1', 'add-users', 'view-profile', 'edit-profile', 'edit-profile-password',
            'edit-profile-image', 'list-sits-users', 'view-sits-users/index/1', 'add-sits-users', 'edit-sits-users/index/1', 'list-colors', 'view-colors/index/1', 'add-colors', 'edit-colors/index/1', 'list-conf-emails',
            'view-conf-emails/index/1', 'add-conf-emails', 'edit-conf-emails/index/1', 'edit-conf-emails-password/index/1'] as $path) {
            $body = $this->request(str_contains($path, '/') ? $path : "$path/index");
            self::assertStringContainsString('</html>', $body, $path);
            self::assertStringNotContainsString('alert-danger', $body, $path);
        }
        self::assertStringContainsString('form-login', $this->request('logout/index'));
    }

    public function testOnlyTheFieldsOfTheFormAreSaved(): void
    {
        self::assertStringContainsString('desativado', $this->request('new-user/index'));
        $this->submit('new-user/index', ['name' => 'Ana Souza', 'email' => 'ana@example.com', 'password' => 'abc123', 'SendNewUser' => 'x', 'adms_sits_user_id' => '1', 'image' => 'x'], 'http://localhost:8092/');

        self::assertSame(['3', null], [(string) $this->value("SELECT adms_sits_user_id FROM adms_users WHERE email = 'ana@example.com'"), $this->value("SELECT image FROM adms_users WHERE email = 'ana@example.com'")]);
    }

    public function testTextIsShownAsText(): void
    {
        $this->login();
        $this->submit('add-colors/index', ['name' => "<script>alert(1)</script>'", 'color' => '#123456', 'SendAddColor' => 'x']);
        $id = $this->value("SELECT id FROM adms_colors WHERE color = '#123456'");
        self::assertSame("<script>alert(1)</script>'", $this->value("SELECT name FROM adms_colors WHERE id = $id"));
        foreach (['list-colors/index', "view-colors/index/$id", "edit-colors/index/$id", 'add-sits-users/index'] as $path) {
            self::assertStringNotContainsString('<script>alert(1)', $this->request($path), $path);
        }
    }

    public function testDeletingNeedsAFormOfTheSystem(): void
    {
        $this->login();
        self::$pdo->exec("INSERT INTO adms_colors (id, name, color, created) VALUES (900, 'Temp', '#fff', NOW())");
        $this->request('delete-colors/index/900');
        $this->request('delete-colors/index/900', []);
        $this->request('delete-colors/index/900', ['token' => 'wrong']);
        self::assertSame('Temp', $this->value('SELECT name FROM adms_colors WHERE id = 900'));

        preg_match("/name='token' value='(\w+)'/", $this->request('list-colors/index'), $match);
        $this->request('delete-colors/index/900', ['token' => $match[1] ?? '']);
        self::assertFalse($this->value('SELECT name FROM adms_colors WHERE id = 900'));
    }

    public function testResetLinksExpire(): void
    {
        $this->submit('recover-password/index', ['email' => self::ADMIN, 'SendRecoverPass' => 'x']);
        $key = (string) $this->value('SELECT recover_password FROM adms_users WHERE id = (SELECT MIN(id) FROM adms_users)');
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}-\d{10}$/', $key);
        self::assertStringContainsString('form-update-pass', $this->request("update-password/index?key=$key"));

        $expired = str_repeat('a', 64) . '-' . (time() - 1);
        self::$pdo->exec("UPDATE adms_users SET recover_password = '$expired' WHERE recover_password IS NOT NULL");
        self::assertStringContainsString('Link inválido', $this->request("update-password/index?key=$expired"));

        self::$pdo->exec("UPDATE adms_users SET recover_password = '$key' WHERE recover_password IS NOT NULL");
        self::assertStringContainsString('Senha atualizada', $this->submit("update-password/index?key=$key", ['password' => 'nova12345', 'SendUpPass' => 'x']));
        self::assertStringContainsString('Link inválido', $this->request("update-password/index?key=$key"));
        self::$password = 'nova12345';
        self::assertStringContainsString('Dashboard', $this->login());
    }

    public function testImagesAreCheckedByTheirContents(): void
    {
        $this->login();
        $file = (string) tempnam(sys_get_temp_dir(), 'img');
        $upload = fn () => $this->submit('edit-profile-image/index', ['new_image' => new CURLFile($file, 'image/jpeg', 'shell.php'), 'SendEditProfImage' => 'x']);

        file_put_contents($file, '<?php echo 1;');
        self::assertStringContainsString('JPEG ou PNG', $upload());

        $image = imagecreatetruecolor(20, 10);
        imagepng($image, $file);
        $upload();
        $name = (string) $this->value('SELECT image FROM adms_users WHERE image IS NOT NULL');
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}\.png$/', $name);
        $folder = dirname(__DIR__) . '/app/adms/assets/image/users/' . $this->value('SELECT id FROM adms_users WHERE image IS NOT NULL');
        self::assertSame([300, 300], array_slice((array) getimagesize("$folder/$name"), 0, 2));
        unlink("$folder/$name");
        rmdir($folder);
        unlink($file);
    }

    public function testCodeIsNotServed(): void
    {
        foreach (['composer.json', 'core/Config.php', 'app/adms/Models/AdmsLogin.php', 'setup.php'] as $path) {
            self::assertStringContainsString('form-login', $this->request($path), $path);
        }
    }
}
