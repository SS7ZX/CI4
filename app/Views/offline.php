<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f0e8" data-light-color="#f4f0e8" data-dark-color="#0e0e10">
    <title><?= esc(lang('App.offline_title')) ?></title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/app.css'), 'attr') ?>">
    <script src="<?= esc(base_url('assets/js/theme.js'), 'attr') ?>"></script>
</head>
<body class="grid min-h-screen place-items-center bg-canvas px-6 font-sans text-ink">
    <main class="w-full max-w-md border-y border-line py-10 text-center" role="main">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-accent-900"><?= esc(lang('App.app_name')) ?></p>
        <h1 class="mt-4 text-3xl font-semibold tracking-tight"><?= esc(lang('App.offline_title')) ?></h1>
        <p class="mt-3 text-sm leading-7 text-muted"><?= esc(lang('App.offline_description')) ?></p>
        <a class="mt-7 inline-flex min-h-11 items-center rounded-md bg-accent-700 px-5 text-sm font-semibold text-white" href="<?= esc(base_url('/'), 'attr') ?>"><?= esc(lang('App.offline_action')) ?></a>
    </main>
</body>
</html>
