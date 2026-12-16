<?= $this->extend(config('Auth')->views['layout']) ?>

<?= $this->section('title') ?><?= esc(lang('Auth.login')) ?><?= $this->endSection() ?>

<?= $this->section('main') ?>
    <div class="auth-fields reveal-stagger" data-reveal>
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-accent-900"><?= esc(lang('Auth.form_kicker')) ?></p>
        <h1 class="mb-2 mt-2 text-3xl font-semibold tracking-tight text-ink"><?= esc(lang('Auth.login')) ?></h1>
        <p class="mb-6 text-sm leading-6 text-muted"><?= esc(lang('Auth.loginDescription')) ?></p>

        <?php if (session('error') !== null): ?>
            <p class="mb-4 rounded-md border border-red-700 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"><?= esc(session('error')) ?></p>
        <?php endif; ?>
        <?php if (is_array(session('errors'))): ?>
            <ul class="mb-4 rounded-md border border-red-700 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                <?php foreach (session('errors') as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if (session('message') !== null): ?>
            <p class="mb-4 rounded-md border border-green-700 bg-green-50 px-4 py-3 text-sm text-green-900" role="status"><?= esc(session('message')) ?></p>
        <?php endif; ?>

        <form action="<?= esc(same_origin_url((string) url_to('login'))) ?>" method="post" class="reveal-stagger space-y-4" data-reveal x-data="{ pending: false }" x-on:submit="pending = true" x-bind:aria-busy="pending.toString()">
            <?= csrf_field() ?>
            <div class="motion-field">
                <label for="email" class="mb-1 block text-sm font-medium"><?= esc(lang('Auth.email')) ?></label>
                <input class="min-h-12 w-full rounded-md border border-line bg-canvas px-3 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" id="email" name="email" type="email" inputmode="email" autocomplete="email" autocapitalize="none" spellcheck="false" maxlength="254" value="<?= esc(old('email')) ?>" autofocus required>
            </div>
            <div class="motion-field">
                <label for="password" class="mb-1 block text-sm font-medium"><?= esc(lang('Auth.password')) ?></label>
                <input class="min-h-12 w-full rounded-md border border-line bg-canvas px-3 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" id="password" name="password" type="password" autocomplete="current-password" maxlength="4096" required>
            </div>
            <?php if (setting('Auth.sessionConfig')['allowRemembering']): ?>
                <label class="flex items-center gap-2 text-sm">
                    <input class="size-4 accent-accent-700" type="checkbox" name="remember" value="1" <?= old('remember') ? 'checked' : '' ?>>
                    <?= esc(lang('Auth.rememberMe')) ?>
                </label>
            <?php endif; ?>
            <button class="motion-button min-h-12 w-full rounded-md bg-accent-700 px-4 font-semibold text-white hover:bg-accent-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-900 disabled:cursor-wait disabled:opacity-70" type="submit" x-bind:disabled="pending" x-bind:aria-busy="pending.toString()">
                <span class="motion-button-label" x-bind:hidden="!(!pending)"><?= esc(lang('Auth.login')) ?></span>
                <span class="sr-only" x-cloak x-bind:hidden="!(pending)"><?= esc(lang('Auth.processingLogin')) ?></span>
            </button>
        </form>

        <?php if ((new \App\Services\DemoAccountService())->isEnabled()): ?>
            <form action="<?= esc(same_origin_url((string) url_to('demo-login'))) ?>" method="post" class="mt-4 border-t border-line pt-4">
                <?= csrf_field() ?>
                <button class="inline-flex min-h-11 w-full items-center justify-center rounded-md border border-line bg-paper px-4 text-sm font-semibold text-ink hover:bg-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" type="submit"><?= esc(lang('Auth.demoLoginAction')) ?></button>
                <p class="mt-2 text-xs leading-5 text-muted"><?= esc(lang('Auth.demoLoginDescription')) ?></p>
            </form>
            <form action="<?= esc(same_origin_url((string) url_to('demo-admin-login'))) ?>" method="post" class="mt-3">
                <?= csrf_field() ?>
                <button class="inline-flex min-h-11 w-full items-center justify-center rounded-md border border-line px-4 text-sm font-semibold text-ink hover:bg-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" type="submit"><?= esc(lang('Auth.demoAdminLoginAction')) ?></button>
                <p class="mt-2 text-xs leading-5 text-muted"><?= esc(lang('Auth.demoAdminLoginDescription')) ?></p>
            </form>
        <?php endif; ?>

        <div class="mt-5 space-y-2 text-sm">
            <p><a class="font-medium text-accent-900 underline decoration-accent-700 underline-offset-4 hover:text-accent-700" href="<?= esc(url_to('magic-link')) ?>"><?= esc(lang('Auth.forgotPassword')) ?></a></p>
            <?php if (setting('Auth.allowRegistration')): ?>
                <p class="text-muted"><?= esc(lang('Auth.needAccount')) ?> <a class="font-medium text-accent-900 underline decoration-accent-700 underline-offset-4 hover:text-accent-700" href="<?= esc(url_to('register')) ?>"><?= esc(lang('Auth.register')) ?></a></p>
            <?php endif; ?>
        </div>
    </div>
<?= $this->endSection() ?>
