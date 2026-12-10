<section class="max-w-md mx-auto p-6 rounded border-stone-800 border-2 bg-stone-900">
    <h1 class="text-xl font-bold mb-4">Criar conta</h1>

    <?php if ($erro !== null): ?>
        <p class="mb-4 text-red-400" role="alert"><?= e($erro) ?></p>
    <?php endif; ?>

    <form method="post" action="/cadastro" class="space-y-4">
        <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">

        <label class="block">
            <span class="block mb-1">Nome</span>
            <input type="text" name="nome" autocomplete="name" maxlength="100" required
                class="w-full border border-stone-700 rounded px-3 py-2 bg-stone-950">
        </label>

        <label class="block">
            <span class="block mb-1">E-mail</span>
            <input type="email" name="email" autocomplete="email" maxlength="254" required
                class="w-full border border-stone-700 rounded px-3 py-2 bg-stone-950">
        </label>

        <label class="block">
            <span class="block mb-1">Senha (exatamente 8 caracteres)</span>
            <input type="password" name="senha" autocomplete="new-password" minlength="8" maxlength="8" required
                class="w-full border border-stone-700 rounded px-3 py-2 bg-stone-950">
        </label>

        <button type="submit" class="rounded bg-lime-600 px-4 py-2 font-bold text-stone-950">Criar conta</button>
    </form>
</section>
