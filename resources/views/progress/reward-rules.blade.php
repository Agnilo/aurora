<div class="ap-reward-rules" data-reward-rules>
    <button type="button" class="ap-reward-rules-trigger" data-reward-rules-open
        aria-haspopup="dialog" aria-controls="ap-reward-rules-dialog">
        <x-lucide-info class="aurora-icon" width="17" height="17" aria-hidden="true" />
        <span>{{ t('progress.reward_rules_title') }}</span>
    </button>
    <dialog id="ap-reward-rules-dialog" class="ap-reward-rules-dialog"
        aria-labelledby="ap-reward-rules-title">
        <div class="ap-reward-rules-heading">
            <h2 id="ap-reward-rules-title">{{ t('progress.reward_rules_title') }}</h2>
            <form method="dialog">
                <button type="submit" class="ap-reward-rules-close" aria-label="{{ t('plans.close') }}" autofocus>
                    <x-lucide-x class="aurora-icon" width="20" height="20" aria-hidden="true" />
                </button>
            </form>
        </div>
        <div class="ap-reward-rules-body ap-reward-rules-redesign">
            <section class="ap-reward-explainer">
                <span class="ap-reward-symbol ap-reward-symbol--xp"><x-lucide-star width="20" height="20" aria-hidden="true" /></span>
                <div>
                    <h3>XP</h3>
                    <p>{{ t('progress.reward_rules_xp') }}</p>
                </div>
            </section>
            <section class="ap-reward-coin-card">
                <h3>{{ t('progress.reward_rules_coin_intro') }}</h3>
                <dl class="ap-reward-coin-list">
                    @foreach (\App\Services\CoinRewardService::ACTIVITY_TYPES as $activity)
                        @if (array_key_exists($activity, $rewardRules))
                            <div class="ap-reward-coin-row">
                                <dt>@switch($activity)
                                    @case('task_completed')<x-lucide-list-checks width="17" height="17" aria-hidden="true" />@break
                                    @case('habit_completed')<x-lucide-repeat width="17" height="17" aria-hidden="true" />@break
                                    @case('milestone_completed')<x-lucide-flag width="17" height="17" aria-hidden="true" />@break
                                    @default<x-lucide-target width="17" height="17" aria-hidden="true" />
                                @endswitch<span>{{ t('progress.reward_rule_' . $activity) }}</span></dt>
                                <dd data-reward-activity="{{ $activity }}"><x-lucide-badge-cent width="18" height="18" aria-hidden="true" /><span>{{ $rewardRules[$activity] }}</span></dd>
                            </div>
                        @endif
                    @endforeach
                </dl>
            </section>
            <div class="ap-reward-notes">
                <div class="ap-reward-note"><x-lucide-circle-check width="18" height="18" aria-hidden="true" /><p>{{ t('progress.reward_rules_once') }}</p></div>
                <div class="ap-reward-note"><x-lucide-undo-2 width="18" height="18" aria-hidden="true" /><p>{{ t('progress.reward_rules_undo') }}</p></div>
            </div>
            @if ($showStreak)
                <section class="ap-reward-explainer ap-reward-streak" data-streak-reward-rules>
                    <span class="ap-reward-symbol ap-reward-symbol--streak"><x-lucide-flame width="20" height="20" aria-hidden="true" /></span>
                    <div>
                        <h3>{{ t('dashboard.ui.streak') }}</h3>
                        <p>{{ t('progress.reward_rules_streak') }}</p>
                        @if ($nextStreakReward !== null)
                            <p class="ap-reward-next" data-next-streak-reward>{{ t('progress.reward_rules_next_streak', ['days' => $nextStreakReward['day'], 'amount' => $nextStreakReward['coins'], 'xp' => $nextStreakReward['xp']]) }}</p>
                        @endif
                    </div>
                </section>
            @endif
            <div class="ap-reward-footer"><x-lucide-info width="15" height="15" aria-hidden="true" /><p>{{ t('progress.reward_rules_current') }}</p></div>
        </div>
    </dialog>
</div>
