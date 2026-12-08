<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Canary\Account;
use App\Models\Canary\Player;
use App\Models\Canary\PlayerOnline;
use App\Support\CanaryWorld;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Serviço de criação de conta e personagem do client 15.40 (`accountCreationClientServices` oficial).
 *
 * Usado pelas janelas "Start Your Journey" (conta + personagem) e "Create a new Character" (personagem numa
 * conta já logada). Corpos dos pedidos iguais aos do client.exe; o campo `Type` (ou `type`) escolhe o pedido:
 *   getaccountcreationstatus, CheckEMail, checkpassword, CheckCharacterName, GenerateCharacterName,
 *   CreateAccountAndCharacter, createCharacter.
 * Sempre responde HTTP 200; falhas vão em {Success:false, errorCode, errorMessage}.
 * Formato completo: docs/funcionalidades/login-e-conta/analise.md (cliente), seção 2.3.
 */
class AccountCreationController extends Controller
{
    private const NAME_MIN = 2;

    private const NAME_MAX = 29;

    private const PASSWORD_MIN = 10;

    private const PASSWORD_MAX = 29;

    /** Cores da força da senha (0–4). A 0 é a vista numa resposta oficial; as outras são nossas. */
    private const STRENGTH_COLORS = ['#EC644B', '#EC644B', '#F5A623', '#F5D76E', '#76EE00'];

    public function handle(Request $request): JsonResponse
    {
        // O OTClient manda JSON rotulado como formulário.
        if (! $request->isJson() && is_array($body = json_decode($request->getContent(), true))) {
            $request->merge($body);
        }

        $response = $this->dispatchType($request);

        // O HTTP do OTClient não lê o corpo sem Content-Length.
        $response->headers->set('Content-Length', (string) strlen($response->getContent()));

        return $response;
    }

    private function dispatchType(Request $request): JsonResponse
    {
        $type = strtolower((string) ($request->input('Type') ?? $request->input('type') ?? ''));

        if (! config('ot.account_creation.enabled')) {
            return $this->failure(1, 'This Service is currently not available. Please try again later or use the website.');
        }

        try {
            return match ($type) {
                'getaccountcreationstatus' => $this->status(),
                'checkemail' => $this->checkEmailRequest($request),
                'checkpassword' => $this->checkPasswordRequest($request),
                'checkcharactername' => $this->checkNameRequest($request),
                'generatecharactername' => $this->generateNameRequest(),
                'createaccountandcharacter' => $this->createAccountAndCharacter($request),
                'createcharacter' => $this->createCharacter($request),
                default => $this->failure(3002, 'Unsupported request type.'),
            };
        } catch (Throwable $e) {
            report($e);

            return $this->failure(2001, 'Internal error. Please try again later or contact customer support if the problem persists.');
        }
    }

    // ---------------------------------------------------------------- pedidos

    private function status(): JsonResponse
    {
        $world = $this->world();

        return response()->json([
            'RecommendedWorld' => $world['Name'],
            // Não há reCAPTCHA neste site.
            'IsCaptchaDeactivated' => true,
            'Worlds' => [$world],
        ]);
    }

    private function checkEmailRequest(Request $request): JsonResponse
    {
        $email = trim((string) $request->input('EMail', ''));
        $error = $this->emailError($email);

        return response()->json(array_filter([
            'EMail' => $email,
            'IsValid' => $error === null,
            'errorCode' => $error[0] ?? null,
            'errorMessage' => $error[1] ?? null,
        ], fn ($v) => $v !== null));
    }

    private function checkPasswordRequest(Request $request): JsonResponse
    {
        $password = (string) $request->input('Password1', '');
        $requirements = $this->passwordRequirements($password);
        $valid = ! in_array(false, $requirements, true);
        $strength = $this->passwordStrength($password, $valid);

        // A senha não volta na resposta (o oficial devolve `Password1`; não é preciso).
        return response()->json([
            'PasswordValid' => $valid,
            'PasswordStrength' => $strength,
            'PasswordStrengthColor' => self::STRENGTH_COLORS[$strength],
            'PasswordRequirements' => $requirements,
        ]);
    }

    private function checkNameRequest(Request $request): JsonResponse
    {
        $name = (string) $request->input('CharacterName', '');
        $error = $this->nameError($name);

        return response()->json(array_filter([
            'CharacterName' => $name,
            'IsAvailable' => $error === null,
            'errorCode' => $error[0] ?? null,
            'errorMessage' => $error[1] ?? null,
        ], fn ($v) => $v !== null));
    }

    private function generateNameRequest(): JsonResponse
    {
        return response()->json(['GeneratedName' => $this->generateName()]);
    }

    private function createAccountAndCharacter(Request $request): JsonResponse
    {
        $email = trim((string) $request->input('EMail', ''));
        $password = (string) $request->input('Password', '');
        $name = (string) $request->input('CharacterName', '');

        if ($error = $this->emailError($email)) {
            return $this->failure(...$error);
        }
        if (in_array(false, $this->passwordRequirements($password), true)) {
            return $this->failure(60, 'The password does not meet the requirements.');
        }
        if ($error = $this->worldError((string) $request->input('SelectedWorld', ''))) {
            return $this->failure(...$error);
        }
        if ($error = $this->nameError($name)) {
            return $this->failure(...$error);
        }

        DB::connection('canary')->transaction(function () use ($email, $password, $name, $request) {
            $account = Account::create([
                'name' => $this->uniqueAccountName($email),
                'email' => $email,
                'password' => Account::hashPassword($password),
                'creation' => time(),
            ]);
            $this->insertPlayer($account->id, $name, $this->isFemale($request));
        });

        return response()->json(['Success' => true]);
    }

    private function createCharacter(Request $request): JsonResponse
    {
        $account = $this->accountFromSession((string) $request->input('SessionKey', ''));
        if (! $account) {
            return $this->failure(5, 'Your session has expired. Please log in again.');
        }

        $name = (string) $request->input('CharacterName', '');
        if ($error = $this->worldError((string) $request->input('SelectedWorld', ''))) {
            return $this->failure(...$error);
        }
        if ($error = $this->nameError($name)) {
            return $this->failure(...$error);
        }

        $max = (int) config('ot.account_creation.max_characters');
        if (Player::where('account_id', $account->id)->where('deletion', 0)->count() >= $max) {
            return $this->failure(70, "You cannot create more than {$max} characters on this account.");
        }

        $this->insertPlayer($account->id, $name, $this->isFemale($request));

        return response()->json(['Success' => true]);
    }

    // ---------------------------------------------------------------- regras

    /** @return array{0:int,1:string}|null */
    private function emailError(string $email): ?array
    {
        if ($email === '' || strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            // Texto de uma resposta oficial (errorCode 59).
            return [59, 'This email address has an invalid format. Please enter a correct email address!'];
        }
        if (Account::whereRaw('LOWER(email) = ?', [strtolower($email)])->exists()) {
            return [61, 'This email address is already used. Please enter another email address!'];
        }

        return null;
    }

    /** Critérios oficiais (balão "Password Requirements" do client). */
    private function passwordRequirements(string $password): array
    {
        $length = strlen($password);

        return [
            'PasswordLength' => $length >= self::PASSWORD_MIN && $length <= self::PASSWORD_MAX,
            // Só caracteres ASCII visíveis (sem espaço nem acento).
            'InvalidCharacters' => $length > 0 && preg_match('/^[\x21-\x7E]+$/', $password) === 1,
            'HasLowerCase' => preg_match('/[a-z]/', $password) === 1,
            'HasUpperCase' => preg_match('/[A-Z]/', $password) === 1,
            'HasNumber' => preg_match('/[0-9]/', $password) === 1,
        ];
    }

    /** 0–4 (very weak, very weak, weak, medium, strong). A fórmula é nossa: o oficial calcula no site. */
    private function passwordStrength(string $password, bool $valid): int
    {
        if (! $valid) {
            return 0;
        }
        $score = 2;
        if (strlen($password) >= 14) {
            $score++;
        }
        if (preg_match('/[^A-Za-z0-9]/', $password) === 1) {
            $score++;
        }

        return min(4, $score);
    }

    /**
     * Regras do tibia.com para nomes: 2 a 29 letras, só letras e espaço, no máximo 3 palavras, cada palavra
     * começando com maiúscula, sem espaço no começo/fim ou duplo. Também não pode existir no banco.
     *
     * @return array{0:int,1:string}|null
     */
    private function nameError(string $name): ?array
    {
        $length = strlen($name);
        if ($length === 0) {
            return [90, 'Please enter a name for your character.'];
        }
        if ($length < self::NAME_MIN || $length > self::NAME_MAX) {
            return [91, 'A name must have at least 2 and at most 29 letters.'];
        }
        if (preg_match('/^[A-Za-z ]+$/', $name) !== 1) {
            return [92, 'A name may only contain letters and spaces.'];
        }
        if (str_contains($name, '  ') || $name[0] === ' ' || $name[$length - 1] === ' ') {
            return [93, 'A name must not start or end with a space or contain two spaces in a row.'];
        }
        $words = explode(' ', $name);
        foreach ($words as $word) {
            if (! ctype_upper($word[0])) {
                // Texto de uma resposta oficial (errorCode 99).
                return [99, 'The first letter of a name has to be a capital letter.'];
            }
        }
        if (count($words) > 3) {
            return [94, 'A name must not consist of more than 3 words.'];
        }
        if (Player::whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
            return [95, 'This name is already used. Please choose another name!'];
        }

        return null;
    }

    /** @return array{0:int,1:string}|null */
    private function worldError(string $world): ?array
    {
        if (strcasecmp($world, $this->world()['Name']) !== 0) {
            return [80, 'Please select a game world.'];
        }

        return null;
    }

    // ---------------------------------------------------------------- dados

    /** O único mundo do servidor, no formato da lista `Worlds` oficial. */
    private function world(): array
    {
        $cfg = config('ot.account_creation');

        return [
            'Name' => config('ot.client.world_name'),
            'Region' => $cfg['world_region'],
            'PlayersOnline' => PlayerOnline::count(),
            'PvPType' => CanaryWorld::pvpTypeName(),
            'CreationDate' => (int) $cfg['world_creation'],
            'PremiumOnly' => 0,
            'BattlEyeInitiallyActive' => 0,
            'BattlEyeActivationTimestamp' => 0,
            'TransferType' => 'Standard',
        ];
    }

    private function generateName(): string
    {
        $start = ['Ba', 'Be', 'Bo', 'Ca', 'Da', 'Dre', 'El', 'Fa', 'Ga', 'Ha', 'Ka', 'Lo', 'Ma', 'Na', 'Ri', 'Sa', 'Ta', 'Vo', 'Za'];
        $middle = ['', 'la', 'ri', 'ne', 'do', 'mi', 'ra', 'lo', 'vi', 'sa'];
        $end = ['n', 'r', 's', 'x', 'th', 'dor', 'ria', 'mus', 'nia', 'ric'];

        for ($i = 0; $i < 50; $i++) {
            $first = $start[array_rand($start)].$middle[array_rand($middle)].$end[array_rand($end)];
            $name = $first;
            if (random_int(0, 1) === 1) {
                $name .= ' '.$start[array_rand($start)].$end[array_rand($end)];
            }
            if (strlen($name) <= self::NAME_MAX && $this->nameError($name) === null) {
                return $name;
            }
        }

        return '';
    }

    /** O client cria a conta só com e-mail; a tabela do Canary exige um `name` único. */
    private function uniqueAccountName(string $email): string
    {
        $base = substr(preg_replace('/[^A-Za-z0-9]/', '', strstr($email, '@', true) ?: 'account') ?: 'account', 0, 24);
        do {
            $name = $base.random_int(100000, 999999);
        } while (Account::where('name', $name)->exists());

        return $name;
    }

    private function isFemale(Request $request): bool
    {
        return strtolower((string) $request->input('CharacterSex', 'male')) === 'female';
    }

    /**
     * Personagem novo: copia o modelo "Rook Sample" do schema.sql do Canary (nível, vida, skills, cidade),
     * com o outfit de cidadão do sexo escolhido. Posição 0 = templo da cidade.
     */
    private function insertPlayer(int $accountId, string $name, bool $female): void
    {
        $sample = (array) (DB::connection('canary')->table('players')
            ->where('name', config('ot.account_creation.sample_character'))->first() ?? []);

        $copy = ['level', 'vocation', 'health', 'healthmax', 'experience', 'lookbody', 'lookfeet', 'lookhead',
            'looklegs', 'maglevel', 'mana', 'manamax', 'manaspent', 'soul', 'town_id', 'cap', 'stamina'];
        foreach (['fist', 'club', 'sword', 'axe', 'dist', 'shielding', 'fishing'] as $skill) {
            $copy[] = "skill_{$skill}";
            $copy[] = "skill_{$skill}_tries";
        }

        $row = [];
        foreach ($copy as $column) {
            if (array_key_exists($column, $sample)) {
                $row[$column] = $sample[$column];
            }
        }

        DB::connection('canary')->table('players')->insert($row + [
            'name' => $name,
            'account_id' => $accountId,
            'group_id' => 1,
            'sex' => $female ? 0 : 1,
            'looktype' => $female ? 136 : 128,
            'lookaddons' => 0,
            'posx' => 0,
            'posy' => 0,
            'posz' => 0,
            'conditions' => '',
        ]);
    }

    private function accountFromSession(string $key): ?Account
    {
        if ($key === '') {
            return null;
        }

        if (config('ot.client.auth_type') !== 'session') {
            // Formato legado "login\nsenha".
            [$login, $password] = array_pad(explode("\n", $key, 2), 2, '');
            $account = Account::where('email', $login)->orWhere('name', $login)->first();

            return $account && $account->checkPassword($password) ? $account : null;
        }

        $session = DB::connection('canary')->table('account_sessions')
            ->where('id', hash('sha256', $key))
            ->where('expires', '>', time())
            ->first();

        return $session ? Account::find($session->account_id) : null;
    }

    private function failure(int $code, string $message): JsonResponse
    {
        return response()->json(['Success' => false, 'errorCode' => $code, 'errorMessage' => $message]);
    }
}
