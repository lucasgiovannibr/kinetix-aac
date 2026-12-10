<?php

namespace App\Models;

use App\Models\Canary\Account;
use Database\Factories\PollFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Poll extends Model
{
    /** @use HasFactory<PollFactory> */
    use HasFactory;

    /** Situação no painel (ver status()). */
    public const STATUSES = ['scheduled' => 'Agendada', 'open' => 'Aberta', 'closed' => 'Encerrada'];

    /** Como se vota. */
    public const TYPES = ['single' => 'Escolha única', 'multiple' => 'Múltipla escolha', 'ranked' => 'Ranking', 'quiz' => 'Quiz'];

    /** Faixas de level para o resultado por segmento: [mínimo, rótulo]. */
    public const LEVEL_BANDS = [[400, '400+'], [200, '200 a 399'], [100, '100 a 199'], [50, '50 a 99'], [1, '1 a 49']];

    /** Quando o resultado aparece no site. */
    public const RESULTS = [
        'always' => 'Sempre, desde o início',
        'after_vote' => 'Depois que a pessoa vota',
        'after_close' => 'Só quando a enquete termina',
    ];

    protected $guarded = [];

    protected $attributes = ['type' => 'single', 'results_visibility' => 'after_vote'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime', 'ends_at' => 'datetime',
            'allow_vote_change' => 'boolean', 'vip_only' => 'boolean', 'featured' => 'boolean', 'reward_correct_only' => 'boolean',
            'reward_coins' => 'integer',
            'max_choices' => 'integer', 'min_account_days' => 'integer',
        ];
    }

    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('position')->orderBy('id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    /** Alguma opção tem imagem? (o site mostra as opções em cartões) */
    public function hasImages(): bool
    {
        return $this->options->contains(fn (PollOption $option) => $option->image_path !== null);
    }

    public function isOpen(): bool
    {
        return $this->starts_at->isPast() && $this->ends_at->isFuture();
    }

    /** scheduled (ainda não começou), open ou closed. */
    public function status(): string
    {
        return match (true) {
            $this->starts_at->isFuture() => 'scheduled',
            $this->ends_at->isFuture() => 'open',
            default => 'closed',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status()];
    }

    /** Variante do <x-badge> para a situação. */
    public function statusVariant(): string
    {
        return ['scheduled' => 'info', 'open' => 'success', 'closed' => 'neutral'][$this->status()];
    }

    /** "Começa em 2 dias", "Termina em 5 horas", "Encerrou há 1 semana". */
    public function timeLabel(): string
    {
        return match ($this->status()) {
            'scheduled' => 'Começa '.$this->starts_at->locale('pt_BR')->diffForHumans(),
            'open' => 'Termina '.$this->ends_at->locale('pt_BR')->diffForHumans(),
            default => 'Encerrou '.$this->ends_at->locale('pt_BR')->diffForHumans(),
        };
    }

    /** Quanto do período já passou, de 0 a 100. */
    public function progress(): int
    {
        $length = max(1, $this->ends_at->getTimestamp() - $this->starts_at->getTimestamp());

        return (int) round(min(100, max(0, (now()->getTimestamp() - $this->starts_at->getTimestamp()) / $length * 100)));
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? self::TYPES['single'];
    }

    /** Explicação curta de como votar ("Escolha até 3 opções."). */
    public function votingHint(): string
    {
        return match ($this->type) {
            'multiple' => $this->max_choices ? "Escolha até {$this->max_choices} opções." : 'Escolha quantas opções quiser.',
            'ranked' => 'Ordene as opções da sua preferida para a que você menos quer.',
            'quiz' => 'Escolha a resposta que você acha certa. Depois de responder, você vê a resposta e a explicação.',
            default => 'Escolha uma opção.',
        };
    }

    /** Pode trocar o voto? (nunca no quiz: daria para ver a resposta e trocar) */
    public function allowsVoteChange(): bool
    {
        return $this->allow_vote_change && $this->type !== 'quiz';
    }

    public function correctOption(): ?PollOption
    {
        return $this->type === 'quiz' ? $this->options->firstWhere('is_correct', true) : null;
    }

    /** Coins que esta resposta rende (0 sem recompensa, ou no quiz com "só para quem acertar" e resposta errada). */
    public function rewardFor(array $choices): int
    {
        if ($this->reward_coins <= 0) {
            return 0;
        }
        if ($this->type === 'quiz' && $this->reward_correct_only) {
            return in_array($this->correctOption()?->id, $choices, true) ? $this->reward_coins : 0;
        }

        return $this->reward_coins;
    }

    /** "Ganhe 10 coins por votar" (ou null sem recompensa). */
    public function rewardLabel(): ?string
    {
        if ($this->reward_coins <= 0) {
            return null;
        }
        $coins = number_format($this->reward_coins, 0, ',', '.').' coins';

        return $this->type === 'quiz' && $this->reward_correct_only ? "{$coins} para quem acertar" : "{$coins} por participar";
    }

    /** Enquete em destaque aberta mais recente (página inicial e client). */
    public function scopeFeaturedOpen($q)
    {
        return $q->active()->where('featured', true)->latest('starts_at')->latest('id');
    }

    /** O resultado pode aparecer no site para quem já votou ($hasVoted) ou não? */
    public function resultsVisibleTo(bool $hasVoted): bool
    {
        return ! $this->isOpen() || match ($this->results_visibility) {
            'always' => true,
            'after_close' => false,
            default => $hasVoted,
        };
    }

    /**
     * Regras de quem vota, em texto ("Level 50+", "Conta VIP", "Conta com 30 dias ou mais").
     *
     * @return list<string>
     */
    public function rules(): array
    {
        return array_values(array_filter([
            $this->min_level > 0 ? "personagem level {$this->min_level}+" : null,
            $this->vip_only ? 'conta VIP' : null,
            $this->min_account_days > 0 ? "conta com {$this->min_account_days} dias ou mais" : null,
        ]));
    }

    /** Por que esta conta não pode votar (null = pode). */
    public function ineligibilityReason(Account $account): ?string
    {
        if ($this->vip_only && $account->vip_days <= 0) {
            return 'Só contas VIP podem votar nesta enquete.';
        }
        if ($this->min_account_days > 0 && (int) $account->creation > now()->subDays($this->min_account_days)->getTimestamp()) {
            return "A conta precisa ter pelo menos {$this->min_account_days} dias para votar nesta enquete.";
        }
        if ($this->min_level > 0 && ! DB::connection('canary')->table('players')
            ->where('account_id', $account->id)->where('deletion', 0)->where('level', '>=', $this->min_level)->exists()) {
            return "É preciso ter um personagem de level {$this->min_level} ou mais para votar.";
        }

        return null;
    }

    /**
     * Votos por opção (id da opção => total). No ranking, conta só a 1ª escolha de cada conta.
     *
     * @return Collection<int, int>
     */
    public function voteCounts(): Collection
    {
        return PollVote::where('poll_id', $this->id)
            ->when($this->type === 'ranked', fn ($q) => $q->where('preference', 1))
            ->selectRaw('poll_option_id, count(*) as total')
            ->groupBy('poll_option_id')->pluck('total', 'poll_option_id')->map(fn ($total) => (int) $total);
    }

    /** Quantas contas votaram (na múltipla escolha, cada conta pode ter várias linhas). */
    public function voterCount(): int
    {
        return PollVote::where('poll_id', $this->id)->distinct()->count('account_id');
    }

    /** @return list<int> ids das opções escolhidas pela conta (no ranking, na ordem de preferência) */
    public function ballotOf(int $accountId): array
    {
        return PollVote::where('poll_id', $this->id)->where('account_id', $accountId)
            ->orderBy('preference')->orderBy('id')->pluck('poll_option_id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Apuração do ranking por eliminação (voto preferencial): a cada rodada, cada conta vale para a opção mais bem
     * colocada que ainda está no páreo; vence quem passar de 50% dos votos válidos, senão sai a menos votada.
     * Empate entre as menos votadas elimina todas, a não ser que isso tire todo mundo (aí é empate).
     *
     * @return array{rounds: list<array{counts: array<int, int>, eliminated: list<int>, total: int}>, winners: list<int>}
     */
    public function rankedResult(): array
    {
        $ballots = PollVote::where('poll_id', $this->id)->orderBy('preference')->get(['account_id', 'poll_option_id'])
            ->groupBy('account_id')->map(fn ($votes) => $votes->pluck('poll_option_id')->map(fn ($id) => (int) $id)->all())->values();
        $remaining = $this->options->pluck('id')->map(fn ($id) => (int) $id)->all();
        $rounds = [];

        while ($remaining !== [] && $ballots->isNotEmpty()) {
            $counts = array_fill_keys($remaining, 0);
            foreach ($ballots as $ballot) {
                foreach ($ballot as $optionId) {
                    if (isset($counts[$optionId])) {
                        $counts[$optionId]++;
                        break;
                    }
                }
            }
            $total = array_sum($counts);
            $top = max($counts);
            if ($total === 0) {
                break;
            }
            if ($top * 2 > $total || count($remaining) === 1) {
                $rounds[] = ['counts' => $counts, 'eliminated' => [], 'total' => $total];

                return ['rounds' => $rounds, 'winners' => array_keys($counts, $top, true)];
            }
            $lowest = array_keys($counts, min($counts), true);
            if (count($lowest) === count($remaining)) {
                $rounds[] = ['counts' => $counts, 'eliminated' => [], 'total' => $total];

                return ['rounds' => $rounds, 'winners' => $lowest];
            }
            $rounds[] = ['counts' => $counts, 'eliminated' => $lowest, 'total' => $total];
            $remaining = array_values(array_diff($remaining, $lowest));
        }

        return ['rounds' => $rounds, 'winners' => []];
    }

    /** Adiciona voters_count (contas distintas que votaram). */
    public function scopeWithVoterCount($q)
    {
        return $q->withCount(['votes as voters_count' => fn ($votes) => $votes->select(DB::raw('count(distinct account_id)'))]);
    }

    public function scopeActive($q)
    {
        return $q->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }

    public function scopeClosed($q)
    {
        return $q->where('ends_at', '<=', now());
    }
}
