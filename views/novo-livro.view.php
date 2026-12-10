<section class="mx-auto max-w-3xl space-y-6 py-8">
    <a href="/meus-livros" class="inline-flex items-center gap-2 text-sm font-semibold text-stone-400 transition hover:text-lime-400">
        <span aria-hidden="true">←</span> Voltar para meus livros
    </a>

    <div class="rounded-2xl border border-stone-800 bg-gradient-to-br from-stone-900 to-stone-950 p-6 shadow-lg sm:p-8">
        <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-lime-400">Sua biblioteca</p>
        <h1 class="text-3xl font-bold tracking-tight">Adicionar livro</h1>
        <p class="mt-2 text-stone-400">Preencha os dados para incluir um novo título na sua coleção.</p>
    </div>

    <?php if ($erro !== null): ?>
        <p role="alert" class="rounded-lg border border-red-800 bg-red-950/70 p-4 text-red-200"><?= e($erro) ?></p>
    <?php endif; ?>

    <form method="post" action="/novo-livro" class="grid gap-5 rounded-2xl border border-stone-800 bg-stone-900 p-6 shadow-lg sm:p-8">
        <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">

        <label class="grid gap-2 font-semibold">Título
            <input required maxlength="150" name="titulo" value="<?= e($livro['titulo']) ?>" class="rounded-lg border border-stone-700 bg-stone-950 px-4 py-3 font-normal outline-none transition focus:border-lime-500 focus:ring-2 focus:ring-lime-500/20">
        </label>
        <label class="grid gap-2 font-semibold">Autor
            <input required maxlength="120" name="autor" value="<?= e($livro['autor']) ?>" class="rounded-lg border border-stone-700 bg-stone-950 px-4 py-3 font-normal outline-none transition focus:border-lime-500 focus:ring-2 focus:ring-lime-500/20">
        </label>
        <label class="grid gap-2 font-semibold">Descrição
            <textarea required maxlength="2000" name="descricao" rows="5" class="rounded-lg border border-stone-700 bg-stone-950 px-4 py-3 font-normal outline-none transition focus:border-lime-500 focus:ring-2 focus:ring-lime-500/20"><?= e($livro['descricao']) ?></textarea>
        </label>
        <label class="grid gap-2 font-semibold">URL da capa <span class="font-normal text-stone-500">(opcional)</span>
            <input type="url" maxlength="500" name="imagem" value="<?= e($livro['imagem']) ?>" placeholder="https://exemplo.com/capa.jpg" class="rounded-lg border border-stone-700 bg-stone-950 px-4 py-3 font-normal outline-none transition focus:border-lime-500 focus:ring-2 focus:ring-lime-500/20">
        </label>

        <div class="flex flex-col-reverse gap-3 border-t border-stone-800 pt-5 sm:flex-row sm:justify-end">
            <a href="/meus-livros" class="inline-flex items-center justify-center rounded-lg border border-stone-700 px-5 py-3 font-semibold transition hover:bg-stone-800">Cancelar</a>
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-lime-500 px-5 py-3 font-bold text-stone-950 transition hover:bg-lime-400 focus:outline-none focus:ring-2 focus:ring-lime-300">Adicionar à coleção</button>
        </div>
    </form>
</section>
