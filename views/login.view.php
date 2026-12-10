<section class="max-w-md mx-auto p-6 rounded border-stone-800 border-2 bg-stone-900">
    <h1 class="text-xl font-bold mb-4">Entrar</h1>

    <?php if ($erro !== null): ?>
        <p class="mb-4 text-red-400" role="alert"><?= e($erro) ?></p>
    <?php endif; ?>

    <form method="post" action="/login" class="space-y-4">
        <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">

        <label class="block">
            <span class="block mb-1">E-mail</span>
            <input type="email" name="email" autocomplete="email" required
                class="w-full border border-stone-700 rounded px-3 py-2 bg-stone-950">
        </label>

        <label class="block">
            <span class="block mb-1">Senha</span>
            <input type="password" name="senha" autocomplete="current-password" maxlength="8" required
                class="w-full border border-stone-700 rounded px-3 py-2 bg-stone-950">
        </label>

        <button type="submit" class="rounded bg-lime-600 px-4 py-2 font-bold text-stone-950">Entrar</button>
    </form>

    <p class="mt-4 text-sm">Ainda não tem conta? <a href="/cadastro" class="underline">Cadastre-se</a>.</p>
</section>
