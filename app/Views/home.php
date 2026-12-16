<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$atsThemeCount = count(array_filter($themes, static fn (array $theme): bool => $theme['ats_friendly']));
$featuredTheme = array_values(array_filter($themes, static fn (array $theme): bool => $theme['key'] === 'ats-classic'))[0];
$loggedIn = auth()->loggedIn();
$primaryActionUrl = $loggedIn ? url_to('dashboard') : url_to('register');
$accountNoteKey = $loggedIn ? 'App.home_account_note_logged_in' : 'App.home_account_note';
$structuredData = [
    '@context' => 'https://schema.org',
    '@type' => 'WebApplication',
    'name' => lang('App.app_name'),
    'applicationCategory' => 'BusinessApplication',
    'operatingSystem' => 'Web',
    'description' => lang('App.home_description'),
    'inLanguage' => 'id-ID',
    'url' => base_url('/'),
];
?>
<script type="application/ld+json" {csp-script-nonce}>
<?= json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
<section class="home-hero overflow-hidden rounded-md border border-line" data-reveal>
    <div class="grid lg:grid-cols-[minmax(0,1fr)_minmax(22rem,0.82fr)]">
        <div class="flex flex-col justify-center px-6 py-10 sm:px-10 sm:py-14 lg:px-14 lg:py-16">
            <p class="inline-flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.16em] text-muted">
                <span class="h-px w-8 bg-accent-700" aria-hidden="true"></span>
                <?= esc(lang('App.home_kicker')) ?>
            </p>
            <h1 class="home-hero__title mt-6 max-w-xl text-3xl font-medium leading-[1.08] tracking-tight text-ink sm:text-5xl">
                <?= esc(lang('App.home_title')) ?>
            </h1>
            <p class="mt-5 max-w-lg text-base leading-7 text-muted">
                <?= esc(lang('App.home_intro')) ?>
            </p>
            <div class="mt-8 flex flex-wrap items-center gap-4">
                <a class="inline-flex min-h-12 items-center justify-center rounded-md bg-accent-700 px-5 text-sm font-semibold text-white hover:bg-accent-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-900" href="<?= esc($primaryActionUrl) ?>" data-home-primary-action>
                    <?= esc(lang('App.home_primary_action')) ?>
                </a>
                <a class="inline-flex min-h-12 items-center justify-center rounded-md border border-line px-5 text-sm font-semibold text-ink hover:bg-paper focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" href="#cara-kerja">
                    <?= esc(lang('App.home_learn_action')) ?>
                </a>
            </div>
            <p class="mt-5 text-xs leading-5 text-muted"><?= esc(lang($accountNoteKey)) ?></p>
        </div>
        <div class="home-hero__art relative flex min-h-[25rem] flex-col items-center justify-center overflow-hidden px-6 py-10 sm:min-h-[30rem]">
            <div class="home-hero__caption absolute left-5 top-5 flex items-center gap-3 text-xs font-medium uppercase tracking-[0.12em] text-muted sm:left-8 sm:top-8">
                <span class="home-hero__caption-mark" aria-hidden="true"></span>
                <?= esc(lang('App.home_preview_label')) ?>
            </div>
            <?= view('themes/thumbnail', ['theme' => $featuredTheme, 'featured' => true, 'compact' => false]) ?>
            <p class="home-hero__preview-note absolute bottom-5 left-5 right-5 text-center text-xs leading-5 text-muted sm:bottom-8"><?= esc(lang('App.home_preview_note')) ?></p>
        </div>
    </div>
</section>

<section class="landing-proof border-b border-line" aria-label="<?= esc(lang('App.home_themes_title')) ?>" data-reveal>
    <dl class="grid grid-cols-2 divide-x divide-line lg:grid-cols-4">
        <div class="landing-proof__item px-4 py-5 sm:px-6">
            <dt class="text-xs font-medium text-muted"><?= esc(lang('App.home_proof_themes')) ?></dt>
            <dd class="mt-2 text-2xl font-semibold tracking-tight text-ink tabular-nums"><?= count($themes) ?></dd>
        </div>
        <div class="landing-proof__item px-4 py-5 sm:px-6">
            <dt class="text-xs font-medium text-muted"><?= esc(lang('App.home_proof_ats')) ?></dt>
            <dd class="mt-2 text-2xl font-semibold tracking-tight text-ink tabular-nums"><?= $atsThemeCount ?></dd>
        </div>
        <div class="landing-proof__item px-4 py-5 sm:px-6">
            <dt class="text-xs font-medium text-muted"><?= esc(lang('App.home_proof_preview')) ?></dt>
            <dd class="mt-2 text-sm font-semibold leading-6 text-ink"><?= esc(lang('App.home_proof_preview_value')) ?></dd>
        </div>
        <div class="landing-proof__item px-4 py-5 sm:px-6">
            <dt class="text-xs font-medium text-muted"><?= esc(lang('App.home_proof_price')) ?></dt>
            <dd class="mt-2 text-sm font-semibold leading-6 text-ink tabular-nums"><?= esc(lang('App.home_proof_price_value', [number_format($downloadPriceIdr, 0, ',', '.')])) ?></dd>
        </div>
    </dl>
</section>

<section class="home-process mt-12 scroll-mt-20 border-y border-line sm:mt-16" id="cara-kerja" aria-labelledby="home-process-title" data-reveal>
    <h2 class="home-section-title border-b border-line py-5 text-2xl font-medium tracking-tight text-ink sm:text-3xl" id="home-process-title"><?= esc(lang('App.home_process_title')) ?></h2>
    <ol class="grid sm:grid-cols-2 xl:grid-cols-4">
        <?php foreach (lang('App.home_process') as $index => $item): ?>
            <li class="border-b border-line py-5 sm:px-5 xl:border-b-0 xl:border-r xl:first:pl-0 xl:last:border-0">
                <p class="home-process__number text-xs font-semibold text-muted tabular-nums"><?= sprintf('%02d', $index + 1) ?></p>
                <h3 class="mt-3 text-base font-semibold text-ink"><?= esc($item['title']) ?></h3>
                <p class="mt-2 text-sm leading-6 text-muted"><?= esc($item['description']) ?></p>
            </li>
        <?php endforeach; ?>
    </ol>
</section>

<section class="home-example mt-16 scroll-mt-20 border-y border-line sm:mt-20" aria-labelledby="home-example-title" data-reveal>
    <div class="grid gap-7 py-7 sm:py-9 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-14">
        <header class="max-w-xl">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-muted"><?= esc(lang('App.home_example_kicker')) ?></p>
            <h2 class="home-section-title mt-2 text-3xl font-medium tracking-tight text-ink sm:text-4xl" id="home-example-title"><?= esc(lang('App.home_example_title')) ?></h2>
            <p class="mt-4 text-sm leading-7 text-muted"><?= esc(lang('App.home_example_description')) ?></p>
        </header>
        <div class="grid border-t border-line sm:grid-cols-2 sm:divide-x sm:divide-line lg:border-t-0">
            <article class="py-5 sm:pr-7 sm:pt-0">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-muted"><?= esc(lang('App.home_example_source_label')) ?></p>
                <blockquote class="mt-4 max-w-sm font-display text-xl leading-8 text-ink">
                    “<?= esc(lang('App.home_example_source')) ?>”
                </blockquote>
            </article>
            <article class="border-t border-line py-5 sm:border-t-0 sm:pl-7 sm:pt-0">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-muted"><?= esc(lang('App.home_example_result_label')) ?></p>
                <ol class="mt-4 divide-y divide-line border-y border-line">
                    <?php foreach (lang('App.home_example_items') as $index => $item): ?>
                        <li class="flex gap-4 py-3 text-sm leading-6 text-ink">
                            <span class="text-xs font-semibold text-muted tabular-nums"><?= sprintf('%02d', $index + 1) ?></span>
                            <span><?= esc($item) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </article>
        </div>
        <p class="border-t border-line pt-4 text-xs leading-5 text-muted lg:col-start-2"><?= esc(lang('App.home_example_note')) ?></p>
    </div>
</section>

<section class="landing-features mt-16 grid overflow-hidden border-y border-line sm:mt-20 lg:grid-cols-2" data-reveal>
    <article class="landing-feature px-5 py-8 sm:px-8 sm:py-10 lg:border-r lg:border-line">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-muted"><?= esc(lang('App.home_ats_kicker')) ?></p>
        <h2 class="landing-feature__title mt-4 max-w-xl text-3xl font-medium tracking-tight text-ink sm:text-4xl"><?= esc(lang('App.home_ats_title')) ?></h2>
        <p class="mt-4 max-w-xl text-sm leading-7 text-muted"><?= esc(lang('App.home_ats_description')) ?></p>
        <ul class="mt-6 grid gap-3 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3">
            <?php foreach (lang('App.home_ats_points') as $point): ?>
                <li class="landing-feature__point border-t border-line pt-3 text-sm leading-6 text-ink"><?= esc($point) ?></li>
            <?php endforeach; ?>
        </ul>
        <a class="mt-7 inline-flex min-h-11 items-center rounded-md border border-line px-4 text-sm font-semibold text-ink hover:bg-paper focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" href="#themes">
            <?= esc(lang('App.home_ats_action')) ?>
        </a>
    </article>
    <article class="landing-feature border-t border-line px-5 py-8 sm:px-8 sm:py-10 lg:border-t-0" id="bantuan-ai">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-muted"><?= esc(lang('App.home_ai_kicker')) ?></p>
        <h2 class="landing-feature__title mt-4 max-w-xl text-3xl font-medium tracking-tight text-ink sm:text-4xl"><?= esc(lang('App.home_ai_title')) ?></h2>
        <p class="mt-4 max-w-xl text-sm leading-7 text-muted"><?= esc(lang('App.home_ai_description')) ?></p>
        <ul class="mt-6 grid gap-3 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3">
            <?php foreach (lang('App.home_ai_points') as $point): ?>
                <li class="landing-feature__point border-t border-line pt-3 text-sm leading-6 text-ink"><?= esc($point) ?></li>
            <?php endforeach; ?>
        </ul>
        <a class="mt-7 inline-flex min-h-11 items-center rounded-md border border-line px-4 text-sm font-semibold text-ink hover:bg-paper focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" href="#faq-ai">
            <?= esc(lang('App.home_ai_action')) ?>
        </a>
    </article>
</section>

<section class="mt-16 scroll-mt-20 sm:mt-20" id="themes">
    <div class="flex flex-col gap-4 border-b border-line pb-5 sm:flex-row sm:items-end sm:justify-between">
        <div class="max-w-2xl">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-muted"><?= esc(lang('App.home_themes_kicker')) ?></p>
            <h2 class="home-section-title mt-2 text-3xl font-medium tracking-tight text-ink sm:text-4xl"><?= esc(lang('App.home_themes_title')) ?></h2>
            <p class="mt-3 text-sm leading-6 text-muted"><?= esc(lang('App.home_themes_description')) ?></p>
        </div>
        <p class="text-xs font-medium uppercase tracking-[0.12em] text-muted"><?= esc(lang('App.home_theme_count', [count($themes), $atsThemeCount])) ?></p>
    </div>
    <ul class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <?php foreach ($themes as $index => $theme): ?>
            <li class="theme-card motion-card flex flex-col overflow-hidden border border-line bg-paper" data-reveal>
                <?= view('themes/thumbnail', ['theme' => $theme, 'featured' => false, 'compact' => true]) ?>
                <div class="flex flex-1 flex-col px-4 py-4 sm:px-5">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h3 class="text-lg font-semibold tracking-tight text-ink"><?= esc(lang($theme['name_key'])) ?></h3>
                        <span class="text-[0.68rem] font-semibold uppercase tracking-[0.08em] <?= $theme['ats_friendly'] ? 'text-accent-900' : 'text-muted' ?>">
                            <?= esc(lang($theme['ats_friendly'] ? 'Themes.ats_badge' : 'Themes.non_ats_badge')) ?>
                        </span>
                    </div>
                    <p class="mt-2 text-sm leading-5 text-muted"><?= esc(lang($theme['description_key'])) ?></p>
                    <?php if (! $theme['ats_friendly']): ?>
                        <p class="mt-3 text-xs leading-5 text-muted"><?= esc(lang('Themes.ats_visual_warning')) ?></p>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="mt-4 max-w-3xl text-xs leading-5 text-muted"><?= esc(lang('Themes.ats_scope_note')) ?></p>
</section>

<section class="home-export mt-16 grid scroll-mt-20 gap-5 border-y border-line py-8 sm:mt-20 sm:grid-cols-[minmax(0,1fr)_minmax(15rem,0.65fr)] sm:items-center sm:gap-10" id="biaya" aria-labelledby="home-export-title" data-reveal>
    <div class="max-w-2xl">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-muted"><?= esc(lang('App.home_export_kicker')) ?></p>
        <h2 class="home-section-title mt-2 text-2xl font-medium tracking-tight text-ink sm:text-3xl" id="home-export-title"><?= esc(lang('App.home_export_title')) ?></h2>
        <p class="mt-3 text-sm leading-6 text-muted"><?= esc(lang('App.home_export_description')) ?></p>
        <p class="mt-3 text-sm leading-6 text-muted"><?= esc(lang('App.home_export_note')) ?></p>
    </div>
    <p class="border-t border-line pt-4 text-lg font-semibold text-ink tabular-nums sm:border-l sm:border-t-0 sm:py-3 sm:pl-6 sm:pt-3"><?= esc(lang('App.home_export_price', [number_format($downloadPriceIdr, 0, ',', '.')])) ?></p>
</section>

<section class="mt-16 scroll-mt-20 sm:mt-20" id="faq" aria-labelledby="home-faq-title" data-reveal>
    <div class="max-w-3xl border-b border-line pb-5">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-muted"><?= esc(lang('App.home_faq_kicker')) ?></p>
        <h2 class="home-section-title mt-2 text-3xl font-medium tracking-tight text-ink sm:text-4xl" id="home-faq-title"><?= esc(lang('App.home_faq_title')) ?></h2>
    </div>
    <div class="mt-2">
        <?php foreach (lang('App.home_faq') as $index => $item): ?>
            <details class="scroll-mt-20 border-b border-line py-4"<?= $index === 0 ? ' id="faq-ats"' : '' ?><?= $index === 2 ? ' id="faq-ai"' : '' ?>>
                <summary class="cursor-pointer rounded-sm text-base font-medium text-ink focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent-700"><?= esc($item['question']) ?></summary>
                <p class="max-w-3xl pt-3 text-sm leading-7 text-muted"><?= esc($item['answer']) ?></p>
            </details>
        <?php endforeach; ?>
    </div>
</section>

<section class="home-final mt-16 flex flex-col gap-5 border-t border-line py-8 sm:mt-20 sm:flex-row sm:items-center sm:justify-between" id="mulai" data-reveal>
    <div class="max-w-2xl">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-muted"><?= esc(lang('App.home_bottom_kicker')) ?></p>
        <h2 class="home-section-title mt-2 text-2xl font-medium tracking-tight text-ink sm:text-3xl"><?= esc(lang('App.home_bottom_title')) ?></h2>
        <p class="mt-2 text-sm leading-6 text-muted"><?= esc(lang('App.home_bottom_description')) ?></p>
    </div>
    <a class="inline-flex min-h-12 shrink-0 items-center justify-center rounded-md bg-accent-700 px-5 text-sm font-semibold text-white hover:bg-accent-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-900" href="<?= esc($primaryActionUrl) ?>">
        <?= esc(lang('App.home_primary_action')) ?>
    </a>
</section>
<?= $this->endSection() ?>
