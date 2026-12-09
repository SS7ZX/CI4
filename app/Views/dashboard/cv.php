<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
    <section class="mx-auto max-w-5xl">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-accent-900"><?= esc(lang('Dashboard.cv_detail_kicker')) ?></p>
        <div class="mt-3 flex flex-col gap-6 border-y border-line py-7 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <h1 class="font-display text-4xl font-semibold tracking-tight text-ink"><?= esc($cv->title) ?></h1>
                <p class="mt-3 max-w-xl text-sm leading-7 text-muted"><?= esc(lang('Dashboard.cv_detail_description')) ?></p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a class="atelier-primary-action inline-flex min-h-11 items-center justify-center rounded-md px-5 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" href="<?= esc(url_to('cv-step', $cv->id, 1), 'attr') ?>"><?= esc(lang('Dashboard.edit_cv')) ?></a>
                <a class="atelier-secondary-action inline-flex min-h-11 items-center justify-center rounded-md px-5 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" href="<?= esc(url_to('cv-preview', $cv->id), 'attr') ?>"><?= esc(lang('Dashboard.preview_cv')) ?></a>
            </div>
        </div>
        <p class="mt-6">
            <a class="text-sm font-medium text-muted underline decoration-line underline-offset-4 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" href="<?= esc(url_to('dashboard'), 'attr') ?>"><?= esc(lang('Dashboard.backToDashboard')) ?></a>
        </p>
    </section>
<?= $this->endSection() ?>
