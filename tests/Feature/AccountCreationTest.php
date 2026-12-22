<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Serviço de criação de conta e personagem do client (corpos iguais aos do client.exe 15.40). */
class AccountCreationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.client.auth_type' => 'session',
            'ot.client.world_name' => 'Lobera',
            'ot.client.canary_config' => null,
            'ot.account_creation.world_pvp_type' => null,
            'ot.account_creation.enabled' => true,
            'ot.account_creation.world_region' => 'South America',
        ]);

        $account = Account::create([
            'name' => 'tester', 'email' => 'tester@example.com',
            'password' => sha1('Segredo1234'), 'creation' => time(),
        ]);
        DB::connection('canary')->table('players')->insert([
            'name' => 'Rook Sample', 'account_id' => $account->id, 'level' => 2, 'health' => 155, 'healthmax' => 155,
            'experience' => 100, 'cap' => 410, 'sex' => 1, 'looktype' => 129, 'conditions' => '',
        ]);
    }

    private function service(array $body)
    {
        return $this->postJson('/api/accountcreation', $body)->assertOk();
    }

    public function test_status_lists_the_world_in_the_official_format(): void
    {
        $this->service(['type' => 'getaccountcreationstatus'])
            ->assertJsonPath('RecommendedWorld', 'Lobera')
            ->assertJsonPath('IsCaptchaDeactivated', true)
            ->assertJsonPath('Worlds.0.Name', 'Lobera')
            ->assertJsonPath('Worlds.0.Region', 'South America')
            ->assertJsonPath('Worlds.0.PvPType', 'Open PvP')
            ->assertJsonPath('Worlds.0.TransferType', 'Standard');
    }

    public function test_closed_service_answers_with_an_error(): void
    {
        config(['ot.account_creation.enabled' => false]);

        $this->service(['type' => 'getaccountcreationstatus'])
            ->assertJsonPath('Success', false)
            ->assertJsonPath('errorMessage', 'This Service is currently not available. Please try again later or use the website.');
    }

    public function test_check_email(): void
    {
        $this->service(['Type' => 'CheckEMail', 'EMail' => 'novo@example.com'])->assertJsonPath('IsValid', true);
        $this->service(['Type' => 'CheckEMail', 'EMail' => 'asdasd'])
            ->assertJsonPath('IsValid', false)->assertJsonPath('errorCode', 59);
        $this->service(['Type' => 'CheckEMail', 'EMail' => 'TESTER@example.com'])->assertJsonPath('IsValid', false);
    }

    public function test_check_password_rules(): void
    {
        $this->service(['Type' => 'checkpassword', 'Password1' => 'asdasd'])
            ->assertJsonPath('PasswordValid', false)
            ->assertJsonPath('PasswordStrength', 0)
            ->assertJsonPath('PasswordRequirements.PasswordLength', false)
            ->assertJsonPath('PasswordRequirements.HasLowerCase', true)
            ->assertJsonPath('PasswordRequirements.HasUpperCase', false)
            ->assertJsonPath('PasswordRequirements.HasNumber', false)
            ->assertJsonMissingPath('Password1');

        $this->service(['Type' => 'checkpassword', 'Password1' => 'Abcdefgh12'])->assertJsonPath('PasswordValid', true);
        $this->service(['Type' => 'checkpassword', 'Password1' => 'Abcdef gh12'])
            ->assertJsonPath('PasswordRequirements.InvalidCharacters', false);
    }

    public function test_check_character_name(): void
    {
        $this->service(['Type' => 'CheckCharacterName', 'CharacterName' => 'Clafolfus Caride'])->assertJsonPath('IsAvailable', true);
        $this->service(['Type' => 'CheckCharacterName', 'CharacterName' => 'asdasd'])
            ->assertJsonPath('IsAvailable', false)
            ->assertJsonPath('errorCode', 99)
            ->assertJsonPath('errorMessage', 'The first letter of a name has to be a capital letter.');
        $this->service(['Type' => 'CheckCharacterName', 'CharacterName' => 'rook sample'])->assertJsonPath('IsAvailable', false);
        $this->service(['Type' => 'CheckCharacterName', 'CharacterName' => 'Abc Def Ghi Jkl'])->assertJsonPath('IsAvailable', false);
        $this->service(['Type' => 'CheckCharacterName', 'CharacterName' => 'Abc1'])->assertJsonPath('IsAvailable', false);
    }

    public function test_generated_name_is_available(): void
    {
        $name = $this->service(['Type' => 'GenerateCharacterName'])->json('GeneratedName');

        $this->assertNotSame('', $name);
        $this->service(['Type' => 'CheckCharacterName', 'CharacterName' => $name])->assertJsonPath('IsAvailable', true);
    }

    public function test_create_account_and_character_then_login(): void
    {
        $this->service([
            'Type' => 'CreateAccountAndCharacter', 'ReCaptcha2Token' => '', 'ReCaptcha3Token' => '',
            'EMail' => 'novo@example.com', 'Password' => 'Abcdefgh12', 'CharacterName' => 'Clafolfus Caride',
            'CharacterSex' => 'female', 'SelectedWorld' => 'Lobera', 'ClientType' => 'Client',
            'PersonalizedAdsAccepted' => false, 'DistributionChannel' => 'Regular', 'OperatingSystem' => 'Windows',
        ])->assertJsonPath('Success', true);

        $player = DB::connection('canary')->table('players')->where('name', 'Clafolfus Caride')->first();
        $this->assertSame(0, (int) $player->sex);
        $this->assertSame(136, (int) $player->looktype);
        $this->assertSame(2, (int) $player->level);
        $this->assertSame(410, (int) $player->cap);

        $this->postJson('/api/login', ['type' => 'login', 'email' => 'novo@example.com', 'password' => 'Abcdefgh12'])
            ->assertOk()->assertJsonPath('playdata.characters.0.name', 'Clafolfus Caride')
            ->assertJsonPath('playdata.characters.0.tutorial', true);

        // depois da primeira entrada no jogo o tutorial não volta
        DB::connection('canary')->table('players')->where('name', 'Clafolfus Caride')->update(['lastlogin' => time()]);
        $this->postJson('/api/login', ['type' => 'login', 'email' => 'novo@example.com', 'password' => 'Abcdefgh12'])
            ->assertJsonPath('playdata.characters.0.tutorial', false);
    }

    public function test_create_account_refuses_bad_data_without_creating_anything(): void
    {
        $base = [
            'Type' => 'CreateAccountAndCharacter', 'EMail' => 'novo@example.com', 'Password' => 'Abcdefgh12',
            'CharacterName' => 'Clafolfus Caride', 'CharacterSex' => 'male', 'SelectedWorld' => 'Lobera',
        ];

        $this->service(['Password' => 'curta'] + $base)->assertJsonPath('Success', false);
        $this->service(['SelectedWorld' => 'Antica'] + $base)->assertJsonPath('Success', false);
        $this->service(['CharacterName' => 'Rook Sample'] + $base)->assertJsonPath('Success', false);
        $this->service(['EMail' => 'tester@example.com'] + $base)->assertJsonPath('Success', false);

        $this->assertSame(1, Account::count());
    }

    public function test_create_character_with_the_login_session(): void
    {
        $key = $this->postJson('/api/login', ['type' => 'login', 'email' => 'tester@example.com', 'password' => 'Segredo1234'])
            ->json('session.sessionkey');

        $body = [
            'Type' => 'createCharacter', 'SessionKey' => $key, 'CharacterName' => 'Novo Heroi', 'CharacterSex' => 'male',
            'SelectedWorld' => 'Lobera', 'PlayTutorial' => false, 'ClientType' => 'Client', 'NameIsGenerated' => false,
            'DistributionChannel' => 'Regular',
        ];
        $this->service($body)->assertJsonPath('Success', true);
        $this->assertSame(128, (int) DB::connection('canary')->table('players')->where('name', 'Novo Heroi')->value('looktype'));

        $this->assertSame(0, (int) DB::connection('canary')->table('players')->where('name', 'Novo Heroi')->value('istutorial'));
        $this->service(['CharacterName' => 'Outro Heroi', 'PlayTutorial' => true] + $body)->assertJsonPath('Success', true);
        $this->assertSame(1, (int) DB::connection('canary')->table('players')->where('name', 'Outro Heroi')->value('istutorial'));

        $this->service(['SessionKey' => 'invalida'] + $body)->assertJsonPath('Success', false)->assertJsonPath('errorCode', 5);
    }

    public function test_unknown_type_is_refused(): void
    {
        $this->service(['Type' => 'Outro'])->assertJsonPath('Success', false);
    }
}
