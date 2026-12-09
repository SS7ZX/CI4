<?= $this->extend(config('Auth')->views['layout']) ?>

<?= $this->section('title') ?><?= esc(lang('Auth.checkYourEmail')) ?><?= $this->endSection() ?>

<?= $this->section('main') ?>
    <?php
    $confirmationType = isset($confirmationType) && is_string($confirmationType)
        ? $confirmationType
        : 'password_reset';
    $isMagicLink = $confirmationType === 'magic_link';
    $developmentActionUrl = isset($developmentActionUrl) && is_string($developmentActionUrl)
        ? $developmentActionUrl
        : '';
    ?>
    <section class="space-y-6" aria-labelledby="confirmation-title">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-accent-900"><?= esc(lang('Auth.form_kicker')) ?></p>
        <div class="border-b border-line pb-5">
            <h1 class="font-display text-3xl font-semibold tracking-tight text-ink" id="confirmation-title"><?= esc(lang('Auth.checkYourEmail')) ?></h1>
            <p class="mt-3 text-sm leading-7 text-muted"><?= esc($isMagicLink ? lang('Auth.magicLinkDetails', [setting('Auth.magicLinkLifetime') / 60]) : lang('Auth.passwordResetDetails')) ?></p>
        </div>
        <div>
            <h2 class="text-sm font-semibold text-ink"><?= esc(lang('Auth.confirmationNextSteps')) ?></h2>
            <ol class="mt-3 space-y-3">
                <?php foreach (lang($isMagicLink ? 'Auth.magicLinkNextSteps' : 'Auth.passwordResetNextSteps') as $index => $step): ?>
                    <li class="flex gap-3 border-b border-line pb-3 text-sm leading-6 text-muted last:border-0">
                        <span class="font-mono text-xs tabular-nums text-accent-900" aria-hidden="true"><?= esc(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                        <span><?= esc($step) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
        <?php if ($developmentActionUrl !== ''): ?>
            <aside class="border-l-2 border-amber-700 bg-amber-50 p-4 text-amber-950" aria-labelledby="development-link-title">
                <h2 class="text-sm font-semibold" id="development-link-title"><?= esc(lang('Auth.developmentResetTitle')) ?></h2>
                <p class="mt-1 text-sm leading-6"><?= esc(lang('Auth.developmentResetDescription')) ?></p>
                <a class="atelier-primary-action mt-4 inline-flex min-h-11 items-center justify-center rounded-md px-4 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" href="<?= esc($developmentActionUrl, 'attr') ?>"><?= esc(lang($isMagicLink ? 'Auth.developmentMagicLinkAction' : 'Auth.developmentResetAction')) ?></a>
            </aside>
        <?php endif; ?>
        <div class="flex flex-wrap items-center gap-x-5 gap-y-3 border-t border-line pt-5">
            <a class="atelier-secondary-action inline-flex min-h-11 items-center justify-center rounded-md px-4 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" href="<?= esc(url_to('login'), 'attr') ?>"><?= esc(lang('Auth.backToLogin')) ?></a>
            <?php if (! $isMagicLink): ?>
                <a class="text-sm font-medium text-muted underline decoration-line underline-offset-4 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" href="<?= esc(url_to('magic-link'), 'attr') ?>"><?= esc(lang('Auth.requestAnotherReset')) ?></a>
            <?php endif; ?>
        </div>
    </section>
<?= $this->endSection() ?>
