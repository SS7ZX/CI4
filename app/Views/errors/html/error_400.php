<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#f4f0e8" data-light-color="#f4f0e8" data-dark-color="#0e0e10">
    <title><?= esc(lang('Errors.badRequest')) ?> | <?= esc(lang('App.app_name')) ?></title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/app.css'), 'attr') ?>">
    <script src="<?= esc(base_url('assets/js/theme.js'), 'attr') ?>"></script>
</head>
<body class="grid min-h-screen place-items-center bg-canvas px-5 py-10 font-sans text-ink">
    <main class="w-full max-w-xl border-y border-line bg-paper px-6 py-10 sm:px-10" aria-labelledby="error-title">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-accent-900"><?= esc(lang('App.app_name')) ?></p>
        <p class="mt-5 border-b border-line pb-4 font-display text-6xl font-semibold tabular-nums text-accent-700" aria-hidden="true">400</p>
        <h1 class="mt-5 font-display text-3xl font-semibold tracking-tight" id="error-title"><?= esc(lang('Errors.badRequest')) ?></h1>
        <p class="mt-3 text-sm leading-7 text-muted">
            <?php if (ENVIRONMENT !== 'production') : ?>
                <?= nl2br(esc($message)) ?>
            <?php else : ?>
                <?= esc(lang('Errors.sorryBadRequest')) ?>
            <?php endif; ?>
        </p>
        <a class="atelier-primary-action mt-7 inline-flex min-h-11 items-center justify-center rounded-md px-5 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" href="<?= esc(site_url('/'), 'attr') ?>"><?= esc(lang('Errors.return_home')) ?></a>
    </main>
</body>
</html>
